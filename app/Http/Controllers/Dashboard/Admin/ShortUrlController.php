<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\ShortUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShortUrlController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageAll = $user?->canManageAllShortUrls() ?? false;
        $search = trim((string) $request->query('q', ''));

        $baseQuery = ShortUrl::query()
            ->when(! $canManageAll, fn ($q) => $q->where('created_by', $user?->id));

        $shortUrls = (clone $baseQuery)
            ->with(['creator', 'proker.period'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('original_url', 'like', "%{$search}%")
                        ->orWhereHas('proker', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $prokers = Proker::query()
            ->with('period:id,name,is_active')
            ->select(['id', 'period_id', 'name', 'logo', 'status'])
            ->orderByDesc('status')
            ->orderByDesc('period_id')
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'clicks' => (int) (clone $baseQuery)->sum('clicks'),
        ];

        return view('dashboard.admin.short-urls.index', compact('shortUrls', 'prokers', 'search', 'stats'));
    }

    private const RESERVED_FIRST_SEGMENTS = [
        'admin', 'dashboard', 'login', 'logout', 'auth', 'password',
        'forgot-password', 'reset-password', 'vendors',
        'api', 'storage', 'img', 'build', 'up', 's', 'f',
        'proker', 'ithings', 'berita', 'pengurus', 'pemilu',
        'sertifikat', 'nim-checker', 'tentang', 'kontak',
        'manifest.webmanifest', 'sw.js',
    ];

    public function store(Request $request): RedirectResponse
    {
        $rawCode = trim((string) $request->input('code', ''), "/ \t\n\r\0\x0B");
        if ($rawCode !== (string) $request->input('code', '')) {
            $request->merge(['code' => $rawCode === '' ? null : $rawCode]);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/', 'unique:short_urls,code'],
            'original_url' => ['required', 'url', 'regex:/^https?:\/\//i', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
            'proker_id' => ['nullable', 'integer', 'exists:prokers,id'],
        ], [
            'code.regex' => 'Alias hanya boleh berisi huruf, angka, tanda hubung (-), garis bawah (_), atau garis miring (/) seperti oprec/namalink.',
            'code.unique' => 'Alias short URL sudah dipakai, silakan pilih alias lain.',
            'original_url.required' => 'URL tujuan wajib diisi.',
            'original_url.url' => 'URL tujuan harus berupa tautan valid (diawali http:// atau https://).',
        ]);

        if (! empty($validated['code']) && $this->isReservedAlias($validated['code'])) {
            return back()->withInput()->withErrors([
                'code' => 'Awalan alias tersebut digunakan oleh halaman sistem. Gunakan awalan lain, misalnya oprec/namalink.',
            ]);
        }

        $code = ! empty($validated['code'])
            ? $validated['code']
            : $this->generateUniqueCode();

        ShortUrl::query()->create([
            'code' => $code,
            'title' => $validated['title'] ?? null,
            'original_url' => $validated['original_url'],
            'is_active' => $request->boolean('is_active', true),
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by' => $request->user()?->id,
            'proker_id' => $validated['proker_id'] ?? null,
        ]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil dibuat: '.url('/'.$code),
        ]);
    }

    public function update(Request $request, ShortUrl $shortUrl): RedirectResponse
    {
        $this->authorizeManage($request, $shortUrl);

        $rawCode = trim((string) $request->input('code', ''), "/ \t\n\r\0\x0B");
        if ($rawCode !== (string) $request->input('code', '')) {
            $request->merge(['code' => $rawCode]);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/',
                Rule::unique('short_urls', 'code')->ignore($shortUrl->id),
            ],
            'original_url' => ['required', 'url', 'regex:/^https?:\/\//i', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
            'proker_id' => ['nullable', 'integer', 'exists:prokers,id'],
        ], [
            'code.regex' => 'Alias hanya boleh berisi huruf, angka, tanda hubung (-), garis bawah (_), atau garis miring (/) seperti oprec/namalink.',
            'code.unique' => 'Alias short URL sudah dipakai.',
            'original_url.required' => 'URL tujuan wajib diisi.',
            'original_url.url' => 'URL tujuan harus berupa tautan valid.',
        ]);

        if ($this->isReservedAlias($validated['code'])) {
            return back()->withInput()->withErrors([
                'code' => 'Awalan alias tersebut digunakan oleh halaman sistem. Gunakan awalan lain, misalnya oprec/namalink.',
            ]);
        }

        $shortUrl->update([
            'code' => $validated['code'],
            'title' => $validated['title'] ?? null,
            'original_url' => $validated['original_url'],
            'is_active' => $request->boolean('is_active'),
            'expires_at' => $validated['expires_at'] ?? null,
            'proker_id' => $validated['proker_id'] ?? null,
        ]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil diperbarui.',
        ]);
    }

    public function toggleStatus(Request $request, ShortUrl $shortUrl): RedirectResponse
    {
        $this->authorizeManage($request, $shortUrl);

        $shortUrl->update(['is_active' => ! $shortUrl->is_active]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Status Short URL berhasil diubah.',
        ]);
    }

    public function destroy(Request $request, ShortUrl $shortUrl): RedirectResponse
    {
        $this->authorizeManage($request, $shortUrl);

        $shortUrl->delete();

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil dihapus.',
        ]);
    }

    private function authorizeManage(Request $request, ShortUrl $shortUrl): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user->canManageAllShortUrls()) {
            return;
        }

        if ((int) $shortUrl->created_by !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengelola Short URL yang Anda buat sendiri.');
        }
    }

    private function isReservedAlias(string $code): bool
    {
        $firstSegment = strtolower(explode('/', $code)[0]);

        return in_array($firstSegment, self::RESERVED_FIRST_SEGMENTS, true);
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = Str::lower(Str::random(6));
        } while ($this->isReservedAlias($code) || ShortUrl::query()->where('code', $code)->exists());

        return $code;
    }
}
