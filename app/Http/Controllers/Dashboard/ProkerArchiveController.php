<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ProkerAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerArchive;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProkerArchiveController extends Controller
{
    /**
     * Bank Referensi Proker Lintas Periode (Opsi B: BPH Umum/PEMTEK/Admin lihat semua;
     * panitia hanya lihat proker yang mereka ikuti beserta edisi periode sebelumnya).
     */
    public function bankIndex(Request $request): View
    {
        $user = $request->user();
        $periodId = $request->query('period_id');
        $search = trim((string) $request->query('q', ''));
        $canSeeAll = $this->canBrowseAllArchives($user);
        $allowedProkerIds = $canSeeAll ? null : $this->accessibleArchiveProkerIds($user);

        $periods = Period::query()->orderByDesc('slug')->get(['id', 'name', 'slug', 'is_active']);

        $prokers = Proker::query()
            ->with(['period:id,name,slug', 'division:id,name'])
            ->withCount(['archives', 'jobdesks', 'officialMembers'])
            ->when($allowedProkerIds !== null, fn ($q) => $q->whereIn('id', $allowedProkerIds))
            ->when($periodId, fn ($q) => $q->where('period_id', (int) $periodId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('period_id')
            ->orderBy('name')
            ->paginate(18)
            ->withQueryString();

        return view('dashboard.archives.index', compact('prokers', 'periods', 'periodId', 'search', 'canSeeAll'));
    }

    /**
     * Detail Referensi Proker Lintas Periode (Read-Only: Panitia, Jobdesk, & Seluruh Arsip).
     */
    public function bankShow(Request $request, Proker $proker): View
    {
        $user = $request->user();
        if (! $this->canBrowseAllArchives($user)) {
            $allowedIds = $this->accessibleArchiveProkerIds($user);
            abort_unless(
                in_array((int) $proker->id, $allowedIds, true),
                403,
                'Arsip proker ini hanya dapat diakses oleh panitia proker terkait, BPH Umum, atau PEMTEK.'
            );
        }

        $proker->load([
            'period',
            'division',
            'archives.creator:id,name',
            'officialMembers.prokerDivision',
            'jobdesks' => fn ($q) => $q->with('prokerDivision')->orderBy('proker_division_id')->orderBy('id'),
        ]);

        $coreArchives = $proker->archives->whereNotNull('slot_key')->keyBy('slot_key');
        $customArchives = $proker->archives->whereNull('slot_key')->values();
        $jobdesksByDivision = $proker->jobdesks->groupBy(fn ($j) => $j->prokerDivision?->shortName() ?? 'Umum');

        return view('dashboard.archives.show', compact(
            'proker',
            'coreArchives',
            'customArchives',
            'jobdesksByDivision'
        ));
    }

    /**
     * Simpan / perbarui 6 slot arsip utama proker (Proposal, RAB, LPJ, Notulensi, Dokumentasi, Sertifikat).
     */
    public function saveCoreSlots(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canManageCoreArchives($user, $proker), 403, 'Hanya BPH Proker, BPH Umum, PEMTEK, atau Admin yang dapat memperbarui arsip utama.');

        $rules = [];
        foreach (array_keys(ProkerArchive::CORE_SLOTS) as $slotKey) {
            $rules["slots.{$slotKey}"] = ['nullable', 'url:http,https', 'max:2048'];
        }

        $validated = $request->validate($rules, [
            'slots.*.url' => 'Setiap tautan arsip harus diawali dengan http:// atau https://.',
        ]);

        $slots = $validated['slots'] ?? [];
        foreach (ProkerArchive::CORE_SLOTS as $slotKey => $meta) {
            $url = trim((string) ($slots[$slotKey] ?? ''));
            if ($url === '') {
                $proker->archives()->where('slot_key', $slotKey)->delete();
            } else {
                $proker->archives()->updateOrCreate(
                    ['slot_key' => $slotKey],
                    [
                        'created_by' => $user->id,
                        'category' => $meta['category'],
                        'title' => $meta['label'],
                        'url' => $url,
                    ]
                );
            }
        }

        // Sinkronkan kolom legacy storage links jika diisi
        $proker->forceFill([
            'link_storage_pdd_documentation' => trim((string) ($slots['dokumentasi'] ?? '')) ?: $proker->link_storage_pdd_documentation,
            'link_storage_certificate' => trim((string) ($slots['sertifikat'] ?? '')) ?: $proker->link_storage_certificate,
            'link_storage_document' => trim((string) ($slots['proposal'] ?? '')) ?: $proker->link_storage_document,
        ])->save();

        return redirect()
            ->route('dashboard.pengurus.prokers.edit', ['proker' => $proker->id, 'tab' => 'archive'])
            ->with([
                'type' => 'success',
                'message' => 'Arsip utama proker berhasil diperbarui.',
            ]);
    }

    /**
     * Tambah item arsip kebutuhan proker fleksibel (Skrip MC, Rundown, ToR, Surat, MoU, Desain, dll.).
     */
    public function store(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canManageAnyArchive($user, $proker), 403, 'Anda tidak memiliki izin menambahkan arsip pada proker ini.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(ProkerArchive::CATEGORIES)],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'url.url' => 'Tautan dokumen harus diawali dengan http:// atau https://.',
        ]);

        $proker->archives()->create([
            'created_by' => $user->id,
            'slot_key' => null,
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'url' => trim($validated['url']),
            'note' => trim((string) ($validated['note'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('dashboard.pengurus.prokers.edit', ['proker' => $proker->id, 'tab' => 'archive'])
            ->with([
                'type' => 'success',
                'message' => "Dokumen \"{$validated['title']}\" berhasil diarsipkan.",
            ]);
    }

    public function destroy(Request $request, Proker $proker, ProkerArchive $archive): RedirectResponse
    {
        abort_unless((int) $archive->proker_id === (int) $proker->id, 404);
        $user = $request->user();

        $canDelete = $this->canManageCoreArchives($user, $proker)
            || ($this->canManageAnyArchive($user, $proker) && (int) $archive->created_by === (int) $user->id);

        abort_unless($canDelete, 403, 'Anda tidak memiliki izin menghapus arsip ini.');

        $archive->delete();

        return redirect()
            ->route('dashboard.pengurus.prokers.edit', ['proker' => $proker->id, 'tab' => 'archive'])
            ->with([
                'type' => 'success',
                'message' => 'Item arsip berhasil dihapus.',
            ]);
    }

    /**
     * @return array<int, int>
     */
    public static function accessibleProkerIdsFor(User $user): array
    {
        return (new self)->accessibleArchiveProkerIds($user);
    }

    private function canBrowseAllArchives(User $user): bool
    {
        return $user->isAdmin() || $user->isBphUmum();
    }

    /**
     * @return array<int, int>
     */
    private function accessibleArchiveProkerIds(User $user): array
    {
        $myProkers = Proker::query()
            ->with('period:id,slug')
            ->whereHas('prokerUsers', function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant($user);
            })
            ->get(['id', 'name', 'period_id']);

        if ($myProkers->isEmpty()) {
            return [];
        }

        $ids = $myProkers->pluck('id')->map(fn ($id): int => (int) $id);
        $normalizeBaseName = static fn (string $name): string => mb_strtolower(
            trim((string) preg_replace('/\s*(20\d{2}|19\d{2})(\s*\/\s*20\d{2})?\s*$/', '', $name))
        );

        $maxYearByBaseName = [];
        foreach ($myProkers as $proker) {
            $base = $normalizeBaseName((string) $proker->name);
            if (mb_strlen($base) < 3) {
                continue;
            }
            $year = $proker->period?->startYear();
            if ($year === null) {
                continue;
            }
            $maxYearByBaseName[$base] = max($maxYearByBaseName[$base] ?? 0, $year);
        }

        if ($maxYearByBaseName !== []) {
            $relatedIds = Proker::query()
                ->with('period:id,slug')
                ->get(['id', 'name', 'period_id'])
                ->filter(function (Proker $candidate) use ($normalizeBaseName, $maxYearByBaseName): bool {
                    $base = $normalizeBaseName((string) $candidate->name);
                    if (! array_key_exists($base, $maxYearByBaseName)) {
                        return false;
                    }
                    $candYear = $candidate->period?->startYear();

                    return $candYear !== null && $candYear <= $maxYearByBaseName[$base];
                })
                ->pluck('id')
                ->map(fn ($id): int => (int) $id);

            $ids = $ids->merge($relatedIds);
        }

        return $ids->unique()->values()->all();
    }

    private function canManageCoreArchives(User $user, Proker $proker): bool
    {
        return $user->isAdmin()
            || $user->isBphUmum()
            || $user->isBphProker($proker);
    }

    private function canManageAnyArchive(User $user, Proker $proker): bool
    {
        return $this->canManageCoreArchives($user, $proker)
            || $user->isCoInProker($proker);
    }
}
