<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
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
        $search = trim((string) $request->query('q', ''));

        $shortUrls = ShortUrl::query()
            ->with('creator')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('original_url', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => ShortUrl::query()->count(),
            'active' => ShortUrl::query()->where('is_active', true)->count(),
            'clicks' => (int) ShortUrl::query()->sum('clicks'),
        ];

        return view('dashboard.admin.short-urls.index', compact('shortUrls', 'search', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:short_urls,code'],
            'original_url' => ['required', 'url', 'regex:/^https?:\/\//i', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.regex' => 'Alias hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Alias short URL sudah dipakai, silakan pilih alias lain.',
            'original_url.required' => 'URL tujuan wajib diisi.',
            'original_url.url' => 'URL tujuan harus berupa tautan valid (diawali http:// atau https://).',
        ]);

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
        ]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil dibuat: '.url('/s/'.$code),
        ]);
    }

    public function update(Request $request, ShortUrl $shortUrl): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('short_urls', 'code')->ignore($shortUrl->id),
            ],
            'original_url' => ['required', 'url', 'regex:/^https?:\/\//i', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.regex' => 'Alias hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Alias short URL sudah dipakai.',
            'original_url.required' => 'URL tujuan wajib diisi.',
            'original_url.url' => 'URL tujuan harus berupa tautan valid.',
        ]);

        $shortUrl->update([
            'code' => $validated['code'],
            'title' => $validated['title'] ?? null,
            'original_url' => $validated['original_url'],
            'is_active' => $request->boolean('is_active'),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil diperbarui.',
        ]);
    }

    public function toggleStatus(ShortUrl $shortUrl): RedirectResponse
    {
        $shortUrl->update(['is_active' => ! $shortUrl->is_active]);

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Status Short URL berhasil diubah.',
        ]);
    }

    public function destroy(ShortUrl $shortUrl): RedirectResponse
    {
        $shortUrl->delete();

        return redirect()->route('dashboard.admin.short-urls.index')->with([
            'type' => 'success',
            'message' => 'Short URL berhasil dihapus.',
        ]);
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = Str::lower(Str::random(6));
        } while (ShortUrl::query()->where('code', $code)->exists());

        return $code;
    }
}
