<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionQuota;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\PlottingEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlottingController extends Controller
{
    public function __construct(
        private readonly PlottingEligibilityService $eligibilityService,
    ) {}

    public function index(Request $request): View
    {
        $periods = Period::query()->orderByDesc('is_active')->orderByDesc('slug')->get();
        $activePeriod = $request->filled('period_id')
            ? $periods->firstWhere('id', (int) $request->query('period_id'))
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $window = $activePeriod
            ? PlottingWindow::query()->firstOrCreate(
                ['period_id' => $activePeriod->id],
                [
                    'is_open' => false,
                    'is_finalized' => false,
                    'max_same_division' => 2,
                    'min_prokers' => 1,
                    'max_prokers' => 3,
                    'count_bph_proker_toward_limit' => true,
                ]
            )
            : null;

        $prokers = $activePeriod
            ? Proker::query()
                ->active()
                ->where(function ($query) use ($activePeriod): void {
                    $query->where('period_id', $activePeriod->id)
                        ->orWhereNull('period_id');
                })
                ->with([
                    'quotas.prokerDivision',
                    'jobdesks:id,proker_id,status',
                    'prokerUsers' => fn ($q) => $q->with(['user', 'prokerDivision'])->orderBy('status')->orderBy('level'),
                ])
                ->orderBy('name')
                ->get()
            : collect();

        $prokerDivisions = ProkerDivision::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $bphDivisions = $prokerDivisions->where('is_bph_proker', true)->values();
        $memberDivisions = $prokerDivisions->where('is_bph_proker', false)->whereNull('proker_id')->values();
        $customDivisionsByProker = $prokerDivisions
            ->where('is_bph_proker', false)
            ->whereNotNull('proker_id')
            ->groupBy('proker_id');

        $bphSlots = [
            'ketua_pelaksana_id' => [
                'label' => 'Ketua Pelaksana',
                'slug' => 'ketua-panitia',
                'division' => $bphDivisions->firstWhere('slug', 'ketua-panitia'),
            ],
            'sekretaris_id' => [
                'label' => 'Sekretaris',
                'slug' => 'sekretaris',
                'division' => $bphDivisions->firstWhere('slug', 'sekretaris'),
            ],
            'bendahara_id' => [
                'label' => 'Bendahara',
                'slug' => 'bendahara',
                'division' => $bphDivisions->firstWhere('slug', 'bendahara'),
            ],
        ];

        $eligibleUsers = $this->eligibilityService->eligibleUsers($activePeriod);
        $eligibleBphUsers = $this->eligibilityService->eligibleBphProkerUsers($activePeriod);
        $latestCohorts = $this->eligibilityService->latestTwoCohorts($activePeriod);
        $secondYearCohort = $this->eligibilityService->secondYearCohort($activePeriod);

        $pendingCount = $prokers->sum(fn (Proker $p) => $p->prokerUsers->where('status', ProkerAssignmentStatus::Diajukan)->count());
        $officialCount = $prokers->sum(fn (Proker $p) => $p->prokerUsers->where('status', ProkerAssignmentStatus::Ditetapkan)->count());

        // Rekap keaktifan & pemerataan pengurus aktif periode ini
        $allAssignmentsByUser = $prokers
            ->flatMap(fn (Proker $p) => $p->prokerUsers->map(fn (ProkerUser $pu) => [
                'user_id' => $pu->user_id,
                'proker_name' => $p->name,
                'division_name' => $pu->prokerDivision?->name,
                'level' => $pu->level,
                'status' => $pu->status,
            ]))
            ->filter(fn (array $row): bool => $row['user_id'] !== null && in_array($row['status'], [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan], true))
            ->groupBy('user_id');

        $activityRecap = $eligibleUsers->map(function (User $u) use ($allAssignmentsByUser, $window): array {
            $items = $allAssignmentsByUser->get($u->id, collect());
            $official = $items->where('status', ProkerAssignmentStatus::Ditetapkan)->values();
            $totalCount = $items->count();

            return [
                'user' => $u,
                'total_count' => $totalCount,
                'official_count' => $official->count(),
                'items' => $items,
                'meets_min' => $window ? $totalCount >= $window->min_prokers : true,
                'at_max' => $window ? $totalCount >= $window->max_prokers : false,
            ];
        })->sortBy('total_count')->values();

        // Keseimbangan Kuota (Supply vs Demand) sebelum plotting dibuka
        $eligibleCount = $eligibleUsers->count();
        $minCapacity = $eligibleCount * ($window?->min_prokers ?? 1);
        $maxCapacity = $eligibleCount * ($window?->max_prokers ?? 3);

        $divisionDemand = [];
        $totalInternalSlots = 0;
        $totalExternalSlots = 0;

        foreach ($prokers as $p) {
            foreach ($p->quotas as $q) {
                if ($q->prokerDivision?->is_bph_proker) {
                    continue;
                }
                $intSlot = (int) $q->quota;
                $extSlot = $p->allows_external_committee ? (int) $q->external_quota : 0;
                $totalInternalSlots += $intSlot;
                $totalExternalSlots += $extSlot;

                if ($intSlot > 0 || $extSlot > 0) {
                    $divName = $q->prokerDivision?->name ?? 'SIE Lainnya';
                    if (! isset($divisionDemand[$divName])) {
                        $divisionDemand[$divName] = ['name' => $divName, 'internal' => 0, 'external' => 0];
                    }
                    $divisionDemand[$divName]['internal'] += $intSlot;
                    $divisionDemand[$divName]['external'] += $extSlot;
                }
            }
        }

        $balanceStatus = 'balanced';
        if ($totalInternalSlots > $maxCapacity) {
            $balanceStatus = 'shortage';
        } elseif ($totalInternalSlots < $minCapacity) {
            $balanceStatus = 'surplus';
        }

        $quotaBalance = [
            'eligible_count' => $eligibleCount,
            'min_capacity' => $minCapacity,
            'max_capacity' => $maxCapacity,
            'total_internal_slots' => $totalInternalSlots,
            'total_external_slots' => $totalExternalSlots,
            'status' => $balanceStatus,
            'by_division' => collect($divisionDemand)->sortByDesc('internal')->values(),
        ];

        return view('dashboard.plotting.index', compact(
            'periods',
            'activePeriod',
            'window',
            'prokers',
            'prokerDivisions',
            'bphDivisions',
            'bphSlots',
            'memberDivisions',
            'customDivisionsByProker',
            'eligibleUsers',
            'eligibleBphUsers',
            'latestCohorts',
            'secondYearCohort',
            'pendingCount',
            'officialCount',
            'activityRecap',
            'quotaBalance',
        ));
    }

    public function updateWindow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_same_division' => ['required', 'integer', 'min:1', 'max:20'],
            'min_prokers' => ['required', 'integer', 'min:0', 'max:20'],
            'max_prokers' => ['required', 'integer', 'min:1', 'max:20', 'gte:min_prokers'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        PlottingWindow::query()->updateOrCreate(
            ['period_id' => $validated['period_id']],
            [
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'is_open' => $request->boolean('is_open'),
                'max_same_division' => $validated['max_same_division'],
                'min_prokers' => $validated['min_prokers'],
                'max_prokers' => $validated['max_prokers'],
                'count_bph_proker_toward_limit' => $request->boolean('count_bph_proker_toward_limit'),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Pengaturan jadwal & aturan plotting berhasil disimpan.',
        ]);
    }

    public function updateQuotas(Request $request, Proker $proker): RedirectResponse
    {
        if (! $proker->status) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat diatur di plotting.",
            ]);
        }

        $validated = $request->validate([
            'quotas' => ['required', 'array'],
            'quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
            'external_quotas' => ['nullable', 'array'],
            'external_quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
            'custom_jobdesks' => ['nullable', 'array'],
            'custom_jobdesks.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['quotas'] as $divisionId => $quota) {
            ProkerDivisionQuota::query()->updateOrCreate(
                [
                    'proker_id' => $proker->id,
                    'proker_division_id' => (int) $divisionId,
                ],
                [
                    'quota' => (int) ($quota ?? 0),
                    'external_quota' => $proker->allows_external_committee
                        ? (int) ($validated['external_quotas'][$divisionId] ?? 0)
                        : 0,
                    'custom_jobdesk' => trim((string) ($validated['custom_jobdesks'][$divisionId] ?? '')) ?: null,
                ]
            );
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Kuota divisi untuk {$proker->name} berhasil diperbarui.",
        ]);
    }

    public function updateProkerSettings(Request $request, Proker $proker): RedirectResponse
    {
        if (! $proker->status) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat diatur di plotting.",
            ]);
        }

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $secondYearCohort = $this->eligibilityService->secondYearCohort($period);

        $updates = [
            'is_self_plotting_open' => $request->boolean('is_self_plotting_open'),
            'allowed_year_entry' => $request->boolean('second_year_only') ? $secondYearCohort : null,
        ];

        if ($request->has('allows_external_committee')) {
            $allowsExternal = $request->boolean('allows_external_committee');

            if (! $allowsExternal) {
                $hasExternalMembers = $proker->prokerUsers()
                    ->where('assigned_by', 'external')
                    ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                    ->exists();

                if ($hasExternalMembers) {
                    return redirect()->back()->withErrors([
                        'plotting' => "Tidak dapat menonaktifkan panitia eksternal karena masih ada panitia eksternal terdaftar pada {$proker->name}.",
                    ]);
                }

                $proker->quotas()->update(['external_quota' => 0]);
            }

            $updates['allows_external_committee'] = $allowsExternal;
        }

        $proker->update($updates);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Pengaturan mode plotting untuk {$proker->name} berhasil diperbarui.",
        ]);
    }

    public function assignBphProker(Request $request, Proker $proker): RedirectResponse
    {
        if (! $proker->status) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat dilakukan penunjukan BPH Proker.",
            ]);
        }

        $validated = $request->validate([
            'ketua_pelaksana_id' => ['nullable', 'exists:users,id'],
            'sekretaris_id' => ['nullable', 'exists:users,id'],
            'bendahara_id' => ['nullable', 'exists:users,id'],
        ]);

        $slotMap = [
            'ketua_pelaksana_id' => 'ketua-panitia',
            'sekretaris_id' => 'sekretaris',
            'bendahara_id' => 'bendahara',
        ];

        $selectedIds = array_values(array_filter([
            $validated['ketua_pelaksana_id'] ?? null,
            $validated['sekretaris_id'] ?? null,
            $validated['bendahara_id'] ?? null,
        ]));

        if (count($selectedIds) !== count(array_unique($selectedIds))) {
            return redirect()->back()->withErrors([
                'plotting' => 'Satu pengurus tidak dapat merangkap lebih dari satu jabatan BPH Proker pada proker yang sama.',
            ]);
        }

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $usersById = User::query()->whereIn('id', $selectedIds)->get()->keyBy('id');

        foreach ($usersById as $candidate) {
            $check = $this->eligibilityService->checkBphProkerEligibility($candidate, $period);
            if (! $check['eligible']) {
                return redirect()->back()->withErrors([
                    'plotting' => $check['reason'],
                ]);
            }
        }

        $divisionsBySlug = ProkerDivision::query()
            ->whereIn('slug', array_values($slotMap))
            ->get()
            ->keyBy('slug');

        DB::transaction(function () use ($slotMap, $validated, $divisionsBySlug, $usersById, $proker, $request): void {
            foreach ($slotMap as $field => $slug) {
                $division = $divisionsBySlug->get($slug);
                if (! $division) {
                    continue;
                }

                $userId = isset($validated[$field]) ? (int) $validated[$field] : null;

                // Remove any previous holder of this BPH slot on this proker
                ProkerUser::query()
                    ->where('proker_id', $proker->id)
                    ->where('proker_division_id', $division->id)
                    ->when($userId, fn ($q) => $q->where('user_id', '!=', $userId))
                    ->delete();

                if (! $userId) {
                    continue;
                }

                $user = $usersById->get($userId);
                if (! $user) {
                    continue;
                }

                ProkerUser::query()->updateOrCreate(
                    [
                        'proker_id' => $proker->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'proker_division_id' => $division->id,
                        'level' => ProkerMemberLevel::BphProker,
                        'status' => ProkerAssignmentStatus::Ditetapkan,
                        'assigned_by' => 'bph',
                        'approved_by' => $request->user()->id,
                        'approved_at' => now(),
                        'name' => $user->name,
                        'nim' => $user->nim ?: '-',
                        'phone' => $user->phone,
                    ]
                );
            }
        });

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Penetapan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) untuk {$proker->name} berhasil disimpan.",
        ]);
    }

    public function updateAssignment(Request $request, ProkerUser $prokerUser): RedirectResponse
    {
        $validated = $request->validate([
            'proker_division_id' => ['required', 'exists:proker_divisions,id'],
            'level' => ['required', Rule::enum(ProkerMemberLevel::class)],
            'status' => ['required', Rule::enum(ProkerAssignmentStatus::class)],
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
        $level = $division->is_bph_proker
            ? ProkerMemberLevel::BphProker
            : (ProkerMemberLevel::from($validated['level']) === ProkerMemberLevel::BphProker
                ? ProkerMemberLevel::Anggota
                : ProkerMemberLevel::from($validated['level']));

        $prokerUser->update([
            'proker_division_id' => $division->id,
            'level' => $level,
            'status' => $validated['status'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Penetapan {$prokerUser->name} berhasil diperbarui.",
        ]);
    }

    public function finalize(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $window = PlottingWindow::query()->firstOrCreate(['period_id' => $validated['period_id']]);

        DB::transaction(function () use ($validated, $request, $window): void {
            $lockedWindow = PlottingWindow::query()->whereKey($window->id)->lockForUpdate()->firstOrFail();

            $lockedWindow->update([
                'is_open' => false,
                'is_finalized' => true,
                'finalized_at' => now(),
                'finalized_by' => $request->user()->id,
            ]);

            // Generate jobdesk template bawaan untuk tiap divisi yang memiliki panitia resmi pada proker aktif
            $prokers = Proker::query()
                ->active()
                ->where(function ($query) use ($validated): void {
                    $query->where('period_id', $validated['period_id'])
                        ->orWhereNull('period_id');
                })
                ->with(['quotas', 'prokerUsers' => fn ($q) => $q->where('status', ProkerAssignmentStatus::Ditetapkan)->with('prokerDivision')])
                ->get();

            foreach ($prokers as $proker) {
                $quotasByDiv = $proker->quotas->keyBy('proker_division_id');
                $divisionIds = $proker->prokerUsers->pluck('proker_division_id')->unique();

                foreach ($divisionIds as $divisionId) {
                    $division = $proker->prokerUsers->firstWhere('proker_division_id', $divisionId)?->prokerDivision;
                    $rawTemplate = $quotasByDiv->get($divisionId)?->custom_jobdesk ?: $division?->default_jobdesk;

                    if (! $rawTemplate) {
                        continue;
                    }

                    $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawTemplate) ?: [])));

                    foreach ($lines as $title) {
                        ProkerJobdesk::query()->firstOrCreate(
                            [
                                'proker_id' => $proker->id,
                                'proker_division_id' => $divisionId,
                                'title' => $title,
                                'is_from_template' => true,
                            ],
                            [
                                'status' => JobdeskStatus::Pending,
                                'created_by' => $request->user()->id,
                            ]
                        );
                    }
                }
            }
        });

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Plotting periode berhasil difinalisasi dan jobdesk template otomatis dibuat untuk seluruh panitia resmi.',
        ]);
    }

    public function reopen(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $window = PlottingWindow::query()->firstOrCreate(['period_id' => $validated['period_id']]);
        $window->update([
            'is_finalized' => false,
            'is_open' => true,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Plotting dibuka kembali (Override BPH Umum).',
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $deletedCount = 0;

        DB::transaction(function () use ($validated, &$deletedCount): void {
            $prokerIds = Proker::query()
                ->active()
                ->where(function ($query) use ($validated): void {
                    $query->where('period_id', $validated['period_id'])
                        ->orWhereNull('period_id');
                })
                ->pluck('id');

            $deletedCount = ProkerUser::query()
                ->whereIn('proker_id', $prokerIds)
                ->delete();

            PlottingWindow::query()
                ->where('period_id', $validated['period_id'])
                ->update([
                    'is_finalized' => false,
                    'finalized_at' => null,
                    'finalized_by' => null,
                ]);
        });

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Data plotting berhasil direset ({$deletedCount} penetapan/pengajuan panitia dihapus).",
        ]);
    }

    public function storeDivision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'name' => ['required', 'string', 'max:100'],
            'default_jobdesk' => ['nullable', 'string', 'max:2000'],
        ]);

        $name = trim($validated['name']);
        $proker = ! empty($validated['proker_id'])
            ? Proker::query()->findOrFail((int) $validated['proker_id'])
            : null;

        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            return redirect()->back()->withErrors([
                'plotting' => 'Nama divisi SIE tidak valid.',
            ]);
        }

        if ($proker) {
            $duplicateInProker = ProkerDivision::query()
                ->forProker($proker->id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicateInProker) {
                return redirect()->back()->withErrors([
                    'plotting' => "Divisi SIE \"{$name}\" sudah tersedia pada proker {$proker->name}.",
                ]);
            }

            $slug = "{$baseSlug}-p{$proker->id}";
            if (ProkerDivision::query()->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }
        } else {
            if (ProkerDivision::query()->where('slug', $baseSlug)->exists()) {
                return redirect()->back()->withErrors([
                    'plotting' => "Divisi SIE \"{$name}\" sudah ada.",
                ]);
            }

            $slug = $baseSlug;
        }

        $nextOrder = ((int) ProkerDivision::query()->max('sort_order')) + 1;

        ProkerDivision::query()->create([
            'proker_id' => $proker?->id,
            'name' => $name,
            'slug' => $slug,
            'default_jobdesk' => trim((string) ($validated['default_jobdesk'] ?? '')) ?: null,
            'is_bph_proker' => false,
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $proker
                ? "Divisi SIE khusus \"{$name}\" berhasil ditambahkan hanya untuk proker {$proker->name}."
                : "Divisi SIE \"{$name}\" berhasil ditambahkan sebagai preset umum.",
        ]);
    }

    public function destroyDivision(ProkerDivision $prokerDivision): RedirectResponse
    {
        if ($prokerDivision->is_bph_proker) {
            return redirect()->back()->withErrors([
                'plotting' => 'Jabatan BPH Proker bawaan tidak dapat dihapus.',
            ]);
        }

        $isUsed = $prokerDivision->prokerUsers()->exists() || $prokerDivision->jobdesks()->exists();
        if ($isUsed) {
            return redirect()->back()->withErrors([
                'plotting' => "Divisi \"{$prokerDivision->name}\" sudah digunakan pada panitia/jobdesk sehingga tidak dapat dihapus.",
            ]);
        }

        $prokerDivision->quotas()->delete();
        $prokerDivision->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Divisi SIE \"{$prokerDivision->name}\" berhasil dihapus.",
        ]);
    }
}
