<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\ExternalCommitteeAccountService;
use App\Services\HtmlSanitizer;
use App\Services\ImageOptimizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $periods = Period::query()
            ->orderByDesc('is_active')
            ->orderByDesc('slug')
            ->get(['id', 'name', 'slug', 'is_active']);
        $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();
        $periodFilter = (string) $request->query('period', 'active');

        $prokers = Proker::query()
            ->with([
                'division',
                'period',
                'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
            ])
            ->when($periodFilter === 'active' && $activePeriod, function ($q) use ($activePeriod): void {
                $q->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)
                        ->orWhereNull('period_id');
                });
            })
            ->when(ctype_digit($periodFilter), fn ($q) => $q->where('period_id', (int) $periodFilter))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('status')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.admin.prokers.index', compact('prokers', 'search', 'periods', 'activePeriod', 'periodFilter'));
    }

    public function create(): View
    {
        return view('dashboard.admin.prokers.form', [
            'proker' => new Proker(['status' => true]),
            'divisions' => Division::query()->whereNull('parent_id')->orderBy('sort_order')->get(),
            'periods' => Period::query()->orderByDesc('slug')->get(),
            'prokerDivisions' => collect(),
            'users' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_registration' => ['nullable', 'url:http,https', 'max:500'],
            'link_instagram' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_document' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_certificate' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_pdd_documentation' => ['nullable', 'url:http,https', 'max:500'],
            'link_contact_person' => ['nullable', 'string', 'max:64'],
        ]);

        if (! $request->user()?->canManageCriticalSystem() && $this->isPrivilegedModuleProker($validated['name'])) {
            abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat membuat proker dengan hak modul Pemilu atau iThings.');
        }

        $logoPath = $request->hasFile('logo')
            ? app(ImageOptimizerService::class)->storeOptimized($request->file('logo'), 'prokers', 800)
            : null;

        $proker = Proker::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'period_id' => $validated['period_id'] ?? null,
            'division_id' => $validated['division_id'] ?? null,
            'description' => isset($validated['description']) ? app(HtmlSanitizer::class)->sanitize($validated['description']) : null,
            'logo' => $logoPath,
            'status' => $request->boolean('status', true),
            'is_registration_open' => $request->boolean('is_registration_open'),
            'is_timeline_open' => $request->boolean('is_timeline_open'),
            'is_dokumentasi_open' => $request->boolean('is_dokumentasi_open'),
            'link_registration' => $validated['link_registration'] ?? null,
            'link_instagram' => $validated['link_instagram'] ?? null,
            'link_storage_document' => $validated['link_storage_document'] ?? null,
            'link_storage_certificate' => $validated['link_storage_certificate'] ?? null,
            'link_storage_pdd_documentation' => $validated['link_storage_pdd_documentation'] ?? null,
            'link_contact_person' => $validated['link_contact_person'] ?? null,
        ]);

        return redirect()->route('dashboard.admin.prokers.edit', $proker)->with([
            'type' => 'success',
            'message' => 'Program kerja berhasil ditambahkan.',
        ]);
    }

    public function edit(Proker $proker): View
    {
        $proker->load([
            'prokerUsers.prokerDivision',
            'prokerUsers.user',
            'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
        ]);

        $usersQuery = User::query()
            ->where('is_active', true)
            ->with('periodAssignments:id,period_id,user_id')
            ->orderBy('name');

        if ($proker->period_id) {
            $periodUsers = (clone $usersQuery)
                ->whereHas('periodAssignments', fn ($q) => $q->where('period_id', $proker->period_id))
                ->get();
            $users = $periodUsers->isNotEmpty() ? $periodUsers : $usersQuery->get();
        } else {
            $users = $usersQuery->get();
        }

        return view('dashboard.admin.prokers.form', [
            'proker' => $proker,
            'divisions' => Division::query()->whereNull('parent_id')->orderBy('sort_order')->get(),
            'periods' => Period::query()->orderByDesc('slug')->get(),
            'prokerDivisions' => ProkerDivision::query()->forProker($proker->id)->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => $users,
        ]);
    }

    public function update(Request $request, Proker $proker): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'period_id' => ['nullable', 'exists:periods,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_registration' => ['nullable', 'url:http,https', 'max:500'],
            'link_instagram' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_document' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_certificate' => ['nullable', 'url:http,https', 'max:500'],
            'link_storage_pdd_documentation' => ['nullable', 'url:http,https', 'max:500'],
            'link_contact_person' => ['nullable', 'string', 'max:64'],
            'timeline_titles' => ['nullable', 'array'],
            'timeline_starts' => ['nullable', 'array'],
            'timeline_ends' => ['nullable', 'array'],
            'dokumentasi_files' => ['nullable', 'array', 'max:10'],
            'dokumentasi_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_dokumentasi' => ['nullable', 'array'],
        ]);

        if (! $request->user()?->canManageCriticalSystem()) {
            $currentlyPrivileged = $this->isPrivilegedModuleProker($proker->name, $proker->slug);
            $willBePrivileged = $this->isPrivilegedModuleProker($validated['name'], $proker->slug);

            if (! $currentlyPrivileged && $willBePrivileged) {
                abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat memberi nama proker terkait modul Pemilu atau iThings.');
            }

            if ($currentlyPrivileged) {
                $structuralChanged = $validated['name'] !== $proker->name
                    || (int) ($validated['period_id'] ?? 0) !== (int) ($proker->period_id ?? 0)
                    || (int) ($validated['division_id'] ?? 0) !== (int) ($proker->division_id ?? 0)
                    || $request->boolean('status') !== (bool) $proker->status;

                if ($structuralChanged) {
                    abort(403, 'Hanya Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin yang dapat mengubah identitas, periode, divisi, atau status proker Pemilu/iThings.');
                }
            }
        }

        $logoPath = $proker->logo;
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = app(ImageOptimizerService::class)->storeOptimized($request->file('logo'), 'prokers', 800);
        }

        $timeline = [];
        foreach ($request->input('timeline_titles', []) as $idx => $title) {
            $title = trim((string) $title);
            if ($title === '') {
                continue;
            }
            $timeline[] = [
                $title,
                (string) ($request->input("timeline_starts.{$idx}") ?? ''),
                (string) ($request->input("timeline_ends.{$idx}") ?? ''),
            ];
        }

        $existingGallery = is_array($proker->dokumentasi) ? array_values($proker->dokumentasi) : [];
        $toRemove = (array) $request->input('remove_dokumentasi', []);
        $gallery = [];
        foreach ($existingGallery as $path) {
            if (in_array($path, $toRemove, true)) {
                Storage::disk('public')->delete($path);
            } else {
                $gallery[] = $path;
            }
        }
        if ($request->hasFile('dokumentasi_files')) {
            foreach ($request->file('dokumentasi_files') as $file) {
                if ($file) {
                    $gallery[] = app(ImageOptimizerService::class)->storeOptimized($file, 'prokers/gallery', 1400);
                }
            }
        }

        $proker->update([
            'name' => $validated['name'],
            'period_id' => $validated['period_id'] ?? null,
            'division_id' => $validated['division_id'] ?? null,
            'description' => isset($validated['description']) ? app(HtmlSanitizer::class)->sanitize($validated['description']) : null,
            'logo' => $logoPath,
            'status' => $request->boolean('status'),
            'is_registration_open' => $request->boolean('is_registration_open'),
            'is_timeline_open' => $request->boolean('is_timeline_open'),
            'is_dokumentasi_open' => $request->boolean('is_dokumentasi_open'),
            'link_registration' => $validated['link_registration'] ?? null,
            'link_instagram' => $validated['link_instagram'] ?? null,
            'link_storage_document' => $validated['link_storage_document'] ?? null,
            'link_storage_certificate' => $validated['link_storage_certificate'] ?? null,
            'link_storage_pdd_documentation' => $validated['link_storage_pdd_documentation'] ?? null,
            'link_contact_person' => $validated['link_contact_person'] ?? null,
            'timeline' => $request->boolean('timeline_submitted') ? $timeline : ($timeline !== [] ? $timeline : $proker->timeline),
            'dokumentasi' => $gallery,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Program kerja berhasil diperbarui.',
                'proker_name' => $proker->name,
            ]);
        }

        return redirect()->route('dashboard.admin.prokers.edit', $proker)->with([
            'type' => 'success',
            'message' => 'Program kerja berhasil diperbarui.',
        ]);
    }

    public function storeCommittee(Request $request, Proker $proker, ExternalCommitteeAccountService $externalService): RedirectResponse
    {
        $validated = $request->validate([
            'proker_division_id' => [
                'required',
                Rule::exists('proker_divisions', 'id')->where(function ($query) use ($proker): void {
                    $query->where('is_active', true)
                        ->where(function ($sub) use ($proker): void {
                            $sub->whereNull('proker_id')->orWhere('proker_id', $proker->id);
                        });
                }),
            ],
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);

        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'committee' => 'Panitia eksternal hanya dapat ditempatkan pada divisi SIE, bukan BPH Proker.',
            ]);
        }

        if (! $proker->allows_external_committee) {
            $proker->update(['allows_external_committee' => true]);
        }

        $result = $externalService->provisionForProker($proker, $division, $validated, $request->user());

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Panitia eksternal {$validated['name']} ({$division->name}) berhasil ditambahkan.",
            'external_credentials' => $externalService->buildCredentialsFlash($result, $proker, $division),
        ]);
    }

    public function destroyCommittee(Proker $proker, ProkerUser $prokerUser): RedirectResponse
    {
        if ($prokerUser->proker_id === $proker->id) {
            $prokerUser->delete();
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Anggota panitia berhasil dihapus.',
        ]);
    }

    public function destroy(Proker $proker): RedirectResponse
    {
        $proker->jobdesks()
            ->whereNotNull('submission_file_path')
            ->get()
            ->each
            ->deleteSubmissionFile();

        if ($proker->logo) {
            Storage::disk('public')->delete($proker->logo);
        }

        if (is_array($proker->dokumentasi)) {
            foreach ($proker->dokumentasi as $path) {
                if (filled($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $proker->delete();

        return redirect()->route('dashboard.admin.prokers.index')->with([
            'type' => 'success',
            'message' => 'Program kerja berhasil dihapus.',
        ]);
    }

    private function isPrivilegedModuleProker(string $name, ?string $slug = null): bool
    {
        $haystack = strtolower($name.' '.(string) $slug);

        return str_contains($haystack, 'pemilu') || str_contains($haystack, 'ithings');
    }
}
