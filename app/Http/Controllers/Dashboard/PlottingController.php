<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionQuota;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PlottingEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $isHistoricalPeriod = $activePeriod && ! $activePeriod->is_active;

        $prokers = $activePeriod
            ? Proker::query()
                ->when(! $isHistoricalPeriod, function ($query) use ($activePeriod): void {
                    $query->active()->where(function ($sub) use ($activePeriod): void {
                        $sub->where('period_id', $activePeriod->id)
                            ->orWhereNull('period_id');
                    });
                })
                ->when($isHistoricalPeriod, function ($query) use ($activePeriod): void {
                    $query->where('period_id', $activePeriod->id);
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
        $eligibleSecondPeriodUsers = $this->eligibilityService->eligibleSecondPeriodUsers($activePeriod);
        $latestCohorts = $this->eligibilityService->latestTwoCohorts($activePeriod);
        $secondYearCohort = $this->eligibilityService->secondYearCohort($activePeriod);

        $pendingCount = $prokers->sum(fn (Proker $p) => $p->prokerUsers->where('status', ProkerAssignmentStatus::Diajukan)->count());
        $officialCount = $prokers->sum(fn (Proker $p) => $p->prokerUsers->where('status', ProkerAssignmentStatus::Ditetapkan)->count());

        // Rekap keaktifan & pemerataan pengurus aktif periode ini (hanya menghitung proker yang counts_toward_plotting_limit = true)
        $allAssignmentsByUser = $prokers
            ->filter(fn (Proker $p): bool => (bool) ($p->counts_toward_plotting_limit ?? true))
            ->flatMap(fn (Proker $p) => $p->prokerUsers->map(fn (ProkerUser $pu) => [
                'user_id' => $pu->user_id,
                'proker_id' => $p->id,
                'proker_name' => $p->name,
                'division_name' => $pu->prokerDivision?->name,
                'level' => $pu->level,
                'status' => $pu->status,
                'counts_toward_limit' => true,
            ]))
            ->filter(fn (array $row): bool => $row['user_id'] !== null && in_array($row['status'], [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan], true))
            ->groupBy('user_id');

        $excludedAssignmentsByUser = $prokers
            ->filter(fn (Proker $p): bool => ! (bool) ($p->counts_toward_plotting_limit ?? true))
            ->flatMap(fn (Proker $p) => $p->prokerUsers->map(fn (ProkerUser $pu) => [
                'user_id' => $pu->user_id,
                'proker_id' => $p->id,
                'proker_name' => $p->name,
                'division_name' => $pu->prokerDivision?->name,
                'level' => $pu->level,
                'status' => $pu->status,
                'counts_toward_limit' => false,
            ]))
            ->filter(fn (array $row): bool => $row['user_id'] !== null && in_array($row['status'], [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan], true))
            ->groupBy('user_id');

        $recapUsers = $eligibleUsers;
        if ($isHistoricalPeriod) {
            $historicalUserIds = $prokers
                ->flatMap(fn (Proker $p) => $p->prokerUsers->pluck('user_id'))
                ->filter()
                ->unique()
                ->values();
            if ($historicalUserIds->isNotEmpty()) {
                $historicalUsers = User::query()
                    ->whereIn('id', $historicalUserIds)
                    ->orderBy('name')
                    ->get();
                $recapUsers = $historicalUsers->merge($eligibleUsers)->unique('id')->values();
            }
        }

        $delegationsByUser = PeriodUser::query()
            ->where('period_id', $activePeriod->id)
            ->whereIn('user_id', $recapUsers->pluck('id'))
            ->pluck('delegation', 'user_id');

        $activityRecap = $recapUsers->map(function (User $u) use ($allAssignmentsByUser, $excludedAssignmentsByUser, $delegationsByUser, $window): array {
            $items = $allAssignmentsByUser->get($u->id, collect());
            $excludedItems = $excludedAssignmentsByUser->get($u->id, collect());
            $official = $items->where('status', ProkerAssignmentStatus::Ditetapkan)->values();
            $totalCount = $items->count();
            $byProker = $items->merge($excludedItems)->keyBy('proker_id');

            return [
                'user' => $u,
                'delegation' => (string) ($delegationsByUser->get($u->id) ?? ''),
                'total_count' => $totalCount,
                'official_count' => $official->count(),
                'items' => $items,
                'excluded_items' => $excludedItems,
                'by_proker' => $byProker,
                'meets_min' => $window ? $totalCount >= $window->min_prokers : true,
                'at_max' => $window ? $totalCount >= $window->max_prokers : false,
            ];
        })->sortBy('total_count')->values();

        // Keseimbangan Kuota & Panduan Pembagian SDM Ideal
        $quotaBalance = $this->buildQuotaBalance(
            $window,
            $prokers,
            $eligibleUsers->count(),
            $eligibleSecondPeriodUsers->count()
        );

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
            'eligibleSecondPeriodUsers',
            'latestCohorts',
            'secondYearCohort',
            'pendingCount',
            'officialCount',
            'activityRecap',
            'quotaBalance',
        ));
    }

    public function updateWindow(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_same_division' => ['required', 'integer', 'min:1', 'max:20'],
            'min_prokers' => ['required', 'integer', 'min:0', 'max:20'],
            'max_prokers' => ['required', 'integer', 'min:1', 'max:20', 'gte:min_prokers'],
            'max_internal_per_proker' => ['nullable', 'integer', 'min:3', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $window = PlottingWindow::query()->updateOrCreate(
            ['period_id' => $validated['period_id']],
            [
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'is_open' => $request->boolean('is_open'),
                'max_same_division' => $validated['max_same_division'],
                'min_prokers' => $validated['min_prokers'],
                'max_prokers' => $validated['max_prokers'],
                'max_internal_per_proker' => $validated['max_internal_per_proker'] ?? null,
                'count_bph_proker_toward_limit' => $request->boolean('count_bph_proker_toward_limit'),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $message = 'Pengaturan jadwal & aturan plotting berhasil disimpan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'is_finalized' => (bool) $window->is_finalized,
                'is_currently_open' => $window->isCurrentlyOpen(),
                'max_internal_per_proker' => $window->max_internal_per_proker,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $message,
        ]);
    }

    public function updateQuotas(Request $request, Proker $proker): RedirectResponse
    {
        if (! $proker->status) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat diatur di plotting.",
            ]);
        }

        $this->normalizeQuotaInputs($request);

        $validated = $request->validate([
            'quotas' => ['required', 'array'],
            'quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
            'external_quotas' => ['nullable', 'array'],
            'external_quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
            'custom_jobdesks' => ['nullable', 'array'],
            'custom_jobdesks.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $window = $period ? PlottingWindow::query()->where('period_id', $period->id)->first() : null;
        if (($proker->counts_toward_plotting_limit ?? true) && $window?->max_internal_per_proker) {
            $totalSie = array_sum(array_map(static fn ($q): int => max(0, (int) ($q ?? 0)), $validated['quotas']));
            $totalInternal = 3 + $totalSie;
            if ($totalInternal > $window->max_internal_per_proker) {
                return redirect()->back()->withErrors([
                    'plotting' => "Total panitia internal {$proker->name} ({$totalInternal} orang: 3 BPH + {$totalSie} SIE) melebihi standar maksimal {$window->max_internal_per_proker} orang per proker.",
                ]);
            }
        }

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

    public function saveProkerPlotting(Request $request, Proker $proker): RedirectResponse|JsonResponse
    {
        if (! $proker->status) {
            return $this->plottingErrorResponse($request, "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat diatur di plotting.");
        }

        $this->normalizeQuotaInputs($request);

        $validated = $request->validate([
            'is_self_plotting_open' => ['nullable', 'boolean'],
            'second_year_only' => ['nullable', 'boolean'],
            'allows_external_committee' => ['nullable', 'boolean'],
            'counts_toward_plotting_limit' => ['nullable', 'boolean'],
            'ketua_pelaksana_id' => ['nullable', 'exists:users,id'],
            'sekretaris_id' => ['nullable', 'exists:users,id'],
            'bendahara_id' => ['nullable', 'exists:users,id'],
            'quotas' => ['nullable', 'array'],
            'quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
            'external_quotas' => ['nullable', 'array'],
            'external_quotas.*' => ['nullable', 'integer', 'min:0', 'max:200'],
        ], [
            'quotas.*.integer' => 'Kuota internal SIE harus berupa angka bulat (0–200).',
            'external_quotas.*.integer' => 'Kuota eksternal SIE harus berupa angka bulat (0–200).',
        ]);

        $countsTowardLimit = $request->has('counts_toward_plotting_limit')
            ? $request->boolean('counts_toward_plotting_limit')
            : (bool) ($proker->counts_toward_plotting_limit ?? true);

        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $window = $period ? PlottingWindow::query()->where('period_id', $period->id)->first() : null;
        if ($countsTowardLimit && $window?->max_internal_per_proker && isset($validated['quotas']) && is_array($validated['quotas'])) {
            $totalSie = array_sum(array_map(static fn ($q): int => max(0, (int) ($q ?? 0)), $validated['quotas']));
            $totalInternal = 3 + $totalSie;
            if ($totalInternal > $window->max_internal_per_proker) {
                return $this->plottingErrorResponse(
                    $request,
                    "Total panitia internal {$proker->name} ({$totalInternal} orang: 3 BPH + {$totalSie} SIE) melebihi standar maksimal {$window->max_internal_per_proker} orang per proker."
                );
            }
        }

        $secondYearCohort = $this->eligibilityService->secondYearCohort($period);
        $allowsExternal = $request->boolean('allows_external_committee');
        $secondYearOnly = $request->boolean('second_year_only');

        if (! $allowsExternal) {
            $hasExternalMembers = $proker->prokerUsers()
                ->where('assigned_by', 'external')
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->exists();

            if ($hasExternalMembers) {
                return $this->plottingErrorResponse($request, "Tidak dapat menonaktifkan panitia eksternal karena masih ada panitia eksternal terdaftar pada {$proker->name}.");
            }
        }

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
            return $this->plottingErrorResponse($request, 'Satu pengurus tidak dapat merangkap lebih dari satu jabatan BPH Proker pada proker yang sama.');
        }

        // Gunakan state allowed_year_entry terbaru untuk validasi kelayakan BPH Proker
        $simulatedProker = clone $proker;
        $simulatedProker->allowed_year_entry = $secondYearOnly ? $secondYearCohort : null;

        $usersById = User::query()->whereIn('id', $selectedIds)->get()->keyBy('id');
        foreach ($slotMap as $field => $slug) {
            $candidateId = isset($validated[$field]) ? (int) $validated[$field] : null;
            if (! $candidateId) {
                continue;
            }
            $candidate = $usersById->get($candidateId);
            if (! $candidate) {
                continue;
            }
            $check = $this->eligibilityService->checkBphProkerEligibility($candidate, $period, $simulatedProker, $slug);
            if (! $check['eligible']) {
                return $this->plottingErrorResponse($request, (string) $check['reason']);
            }
        }

        $divisionsBySlug = ProkerDivision::query()
            ->whereIn('slug', array_values($slotMap))
            ->get()
            ->keyBy('slug');

        DB::transaction(function () use ($request, $proker, $validated, $allowsExternal, $secondYearOnly, $secondYearCohort, $countsTowardLimit, $slotMap, $divisionsBySlug, $usersById): void {
            // 1. Update mode proker
            $proker->update([
                'is_self_plotting_open' => $request->boolean('is_self_plotting_open'),
                'allowed_year_entry' => $secondYearOnly ? $secondYearCohort : null,
                'allows_external_committee' => $allowsExternal,
                'counts_toward_plotting_limit' => $countsTowardLimit,
            ]);

            if (! $allowsExternal) {
                $proker->quotas()->update(['external_quota' => 0]);
            }

            // 2. Update 3 BPH Proker
            foreach ($slotMap as $field => $slug) {
                $division = $divisionsBySlug->get($slug);
                if (! $division) {
                    continue;
                }

                $userId = isset($validated[$field]) ? (int) $validated[$field] : null;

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

            // 3. Update kuota divisi SIE
            foreach ($validated['quotas'] ?? [] as $divisionId => $quota) {
                ProkerDivisionQuota::query()->updateOrCreate(
                    [
                        'proker_id' => $proker->id,
                        'proker_division_id' => (int) $divisionId,
                    ],
                    [
                        'quota' => (int) ($quota ?? 0),
                        'external_quota' => $allowsExternal
                            ? (int) ($validated['external_quotas'][$divisionId] ?? 0)
                            : 0,
                    ]
                );
            }
        });

        $proker->refresh()->load([
            'quotas.prokerDivision',
            'prokerUsers.prokerDivision',
        ]);

        $message = "Mode, BPH Proker, dan kuota {$proker->name} berhasil disimpan.";

        if ($request->expectsJson()) {
            $periodProkers = $period
                ? Proker::query()
                    ->where('period_id', $period->id)
                    ->where('status', true)
                    ->with(['quotas.prokerDivision', 'prokerUsers'])
                    ->orderBy('name')
                    ->get()
                : collect([$proker]);

            $window = $period
                ? PlottingWindow::query()->where('period_id', $period->id)->first()
                : null;

            $eligibleCount = $this->eligibilityService->eligibleUsers($period)->count();
            $secondPeriodCount = $this->eligibilityService->eligibleSecondPeriodUsers($period)->count();
            $quotaBalance = $this->buildQuotaBalance($window, $periodProkers, $eligibleCount, $secondPeriodCount);

            $bphSummary = $proker->prokerUsers
                ->where('level', ProkerMemberLevel::BphProker)
                ->map(fn (ProkerUser $pu): string => ($pu->prokerDivision?->name ?? 'BPH').': '.$pu->name)
                ->values()
                ->all();

            $prokerInternalQuota = $proker->quotas
                ->filter(fn (ProkerDivisionQuota $q): bool => ! $q->prokerDivision?->is_bph_proker)
                ->sum('quota');

            $prokerExternalQuota = $proker->allows_external_committee
                ? $proker->quotas
                    ->filter(fn (ProkerDivisionQuota $q): bool => ! $q->prokerDivision?->is_bph_proker)
                    ->sum('external_quota')
                : 0;

            return response()->json([
                'message' => $message,
                'proker' => [
                    'id' => $proker->id,
                    'is_self_plotting_open' => (bool) $proker->is_self_plotting_open,
                    'allows_external_committee' => (bool) $proker->allows_external_committee,
                    'counts_toward_plotting_limit' => (bool) ($proker->counts_toward_plotting_limit ?? true),
                    'second_year_only' => (bool) $proker->allowed_year_entry,
                    'bph_summary' => $bphSummary,
                    'total_internal_quota' => (int) $prokerInternalQuota,
                    'total_external_quota' => (int) $prokerExternalQuota,
                ],
                'quota_balance' => [
                    'eligible_count' => $quotaBalance['eligible_count'],
                    'period1_count' => $quotaBalance['period1_count'],
                    'period2_count' => $quotaBalance['period2_count'],
                    'active_prokers_count' => $quotaBalance['active_prokers_count'],
                    'excluded_prokers_count' => $quotaBalance['excluded_prokers_count'],
                    'internal_only_prokers_count' => $quotaBalance['internal_only_prokers_count'],
                    'external_enabled_prokers_count' => $quotaBalance['external_enabled_prokers_count'],
                    'second_period_prokers_count' => $quotaBalance['second_period_prokers_count'],
                    'internal_only_proker_slots' => $quotaBalance['internal_only_proker_slots'],
                    'external_proker_internal_slots' => $quotaBalance['external_proker_internal_slots'],
                    'min_capacity' => $quotaBalance['min_capacity'],
                    'max_capacity' => $quotaBalance['max_capacity'],
                    'per_proker_min' => $quotaBalance['per_proker_min'],
                    'per_proker_max' => $quotaBalance['per_proker_max'],
                    'remaining_max_slots' => $quotaBalance['remaining_max_slots'],
                    'total_internal_slots' => $quotaBalance['total_internal_slots'],
                    'total_external_slots' => $quotaBalance['total_external_slots'],
                    'bph_slots_needed' => $quotaBalance['bph_slots_needed'],
                    'bph_filled_slots' => $quotaBalance['bph_filled_slots'],
                    'bph_counted_in_limit' => $quotaBalance['bph_counted_in_limit'],
                    'effective_internal_demand' => $quotaBalance['effective_internal_demand'],
                    'avg_prokers_per_person' => $quotaBalance['avg_prokers_per_person'],
                    'recommended_min' => $quotaBalance['recommended_min'],
                    'recommended_max' => $quotaBalance['recommended_max'],
                    'status' => $quotaBalance['status'],
                ],
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $message,
            'open_proker' => $proker->id,
        ]);
    }

    /**
     * @param  Collection<int, Proker>  $prokers
     * @return array<string, mixed>
     */
    private function buildQuotaBalance(?PlottingWindow $window, Collection $prokers, int $eligibleCount, int $secondPeriodCount = 0): array
    {
        $minProkers = $window?->min_prokers ?? 1;
        $maxProkers = $window?->max_prokers ?? 3;
        $bphCountedInLimit = (bool) ($window?->count_bph_proker_toward_limit ?? false);

        $period2Count = min($eligibleCount, max(0, $secondPeriodCount));
        $period1Count = max(0, $eligibleCount - $period2Count);

        $minCapacity = $eligibleCount * $minProkers;
        $maxCapacity = $eligibleCount * $maxProkers;

        $divisionDemand = [];
        $prokerDemand = [];
        $totalInternalSlots = 0;
        $totalExternalSlots = 0;
        $bphFilledSlots = 0;
        $internalOnlyProkersCount = 0;
        $externalEnabledProkersCount = 0;
        $secondPeriodProkersCount = 0;
        $internalOnlyProkerSlots = 0;
        $externalProkerInternalSlots = 0;

        $countedProkers = $prokers->filter(fn (Proker $p): bool => (bool) ($p->counts_toward_plotting_limit ?? true))->values();
        $excludedProkersCount = $prokers->count() - $countedProkers->count();

        foreach ($countedProkers as $p) {
            $pInt = 0;
            $pExt = 0;
            $pBphFilled = $p->prokerUsers
                ->where('level', ProkerMemberLevel::BphProker)
                ->count();
            $bphFilledSlots += $pBphFilled;

            if ($p->allows_external_committee) {
                $externalEnabledProkersCount++;
            } else {
                $internalOnlyProkersCount++;
            }

            if ($p->allowed_year_entry) {
                $secondPeriodProkersCount++;
            }

            foreach ($p->quotas as $q) {
                if ($q->prokerDivision?->is_bph_proker) {
                    continue;
                }
                $intSlot = (int) $q->quota;
                $extSlot = $p->allows_external_committee ? (int) $q->external_quota : 0;
                $pInt += $intSlot;
                $pExt += $extSlot;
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

            if ($p->allows_external_committee) {
                $externalProkerInternalSlots += $pInt;
            } else {
                $internalOnlyProkerSlots += $pInt;
            }

            $prokerDemand[] = [
                'id' => $p->id,
                'name' => $p->name,
                'allows_external' => (bool) $p->allows_external_committee,
                'bph_filled' => $pBphFilled,
                'sie_internal' => $pInt,
                'sie_external' => $pExt,
                'total_internal' => $pInt + 3,
            ];
        }

        $bphSlotsNeeded = $countedProkers->count() * 3;
        $effectiveInternalDemand = $totalInternalSlots + ($bphCountedInLimit ? $bphSlotsNeeded : 0);

        $activeProkersCount = $countedProkers->count();
        $perProkerMin = $activeProkersCount > 0 ? round($minCapacity / $activeProkersCount, 1) : 0.0;
        $perProkerMax = $activeProkersCount > 0 ? round($maxCapacity / $activeProkersCount, 1) : 0.0;
        $remainingMaxSlots = $maxCapacity - $effectiveInternalDemand;

        $avgPerPerson = $eligibleCount > 0 ? round($effectiveInternalDemand / $eligibleCount, 2) : 0.0;
        $recommendedMin = $eligibleCount > 0 && $effectiveInternalDemand > 0
            ? max(1, (int) floor($effectiveInternalDemand / $eligibleCount))
            : 1;
        $recommendedMax = $eligibleCount > 0 && $effectiveInternalDemand > 0
            ? max($recommendedMin, (int) ceil($effectiveInternalDemand / $eligibleCount))
            : 1;

        $maxInternalPerProker = $window?->max_internal_per_proker ? (int) $window->max_internal_per_proker : null;
        $standardTotalSlots = $maxInternalPerProker ? ($activeProkersCount * $maxInternalPerProker) : null;

        $estimatedBaseSlots = $standardTotalSlots ?? max(
            $effectiveInternalDemand,
            ($internalOnlyProkersCount * 10) + ($externalEnabledProkersCount * 7)
        );

        $midIdeal = $eligibleCount > 0 && $estimatedBaseSlots > 0
            ? max(2, (int) round($estimatedBaseSlots / $eligibleCount))
            : 2;

        $scenarios = collect([
            [
                'key' => 'light',
                'label' => 'Ramping',
                'min' => max(1, $midIdeal - 1),
                'max' => $midIdeal,
                'note' => 'Lebih hemat beban pengurus (perlu perampingan kuota / optimalkan eksternal)',
                'recommended' => false,
            ],
            [
                'key' => 'balanced',
                'label' => 'Ideal',
                'min' => $midIdeal,
                'max' => $midIdeal + 1,
                'note' => $maxInternalPerProker
                    ? "Paling pas untuk standar maks. {$maxInternalPerProker} orang/proker"
                    : 'Paling seimbang dengan jumlah SDM dan proker aktif periode ini',
                'recommended' => true,
            ],
            [
                'key' => 'dense',
                'label' => 'Padat',
                'min' => $midIdeal + 1,
                'max' => $midIdeal + 2,
                'note' => 'Slot panitia per proker lebih lega, tetapi beban per pengurus lebih tinggi',
                'recommended' => false,
            ],
        ])->map(function (array $sc) use ($eligibleCount, $activeProkersCount): array {
            $minSlots = $eligibleCount * $sc['min'];
            $maxSlots = $eligibleCount * $sc['max'];

            return [
                ...$sc,
                'min_slots' => $minSlots,
                'max_slots' => $maxSlots,
                'per_proker_min' => $activeProkersCount > 0 ? round($minSlots / $activeProkersCount, 1) : 0.0,
                'per_proker_max' => $activeProkersCount > 0 ? round($maxSlots / $activeProkersCount, 1) : 0.0,
            ];
        })->values()->all();

        $balanceStatus = 'balanced';
        if ($effectiveInternalDemand > $maxCapacity) {
            $balanceStatus = 'shortage';
        } elseif ($effectiveInternalDemand < $minCapacity) {
            $balanceStatus = 'surplus';
        }

        return [
            'eligible_count' => $eligibleCount,
            'period1_count' => $period1Count,
            'period2_count' => $period2Count,
            'active_prokers_count' => $activeProkersCount,
            'excluded_prokers_count' => $excludedProkersCount,
            'internal_only_prokers_count' => $internalOnlyProkersCount,
            'external_enabled_prokers_count' => $externalEnabledProkersCount,
            'second_period_prokers_count' => $secondPeriodProkersCount,
            'internal_only_proker_slots' => $internalOnlyProkerSlots,
            'external_proker_internal_slots' => $externalProkerInternalSlots,
            'max_internal_per_proker' => $maxInternalPerProker,
            'standard_total_slots' => $standardTotalSlots,
            'mid_ideal' => $midIdeal,
            'high_load_warning' => $midIdeal >= 5,
            'min_capacity' => $minCapacity,
            'max_capacity' => $maxCapacity,
            'per_proker_min' => $perProkerMin,
            'per_proker_max' => $perProkerMax,
            'remaining_max_slots' => $remainingMaxSlots,
            'total_internal_slots' => $totalInternalSlots,
            'total_external_slots' => $totalExternalSlots,
            'bph_slots_needed' => $bphSlotsNeeded,
            'bph_filled_slots' => $bphFilledSlots,
            'bph_counted_in_limit' => $bphCountedInLimit,
            'effective_internal_demand' => $effectiveInternalDemand,
            'avg_prokers_per_person' => $avgPerPerson,
            'recommended_min' => $recommendedMin,
            'recommended_max' => $recommendedMax,
            'scenarios' => $scenarios,
            'status' => $balanceStatus,
            'by_division' => collect($divisionDemand)->sortByDesc('internal')->values(),
            'by_proker' => collect($prokerDemand)->sortByDesc('sie_internal')->values(),
        ];
    }

    private function normalizeQuotaInputs(Request $request): void
    {
        foreach (['quotas', 'external_quotas'] as $field) {
            $raw = $request->input($field);
            if (! is_array($raw)) {
                continue;
            }

            $normalized = [];
            foreach ($raw as $key => $val) {
                if (is_string($val)) {
                    $trimmed = trim($val);
                    $normalized[$key] = $trimmed === ''
                        ? 0
                        : (ctype_digit($trimmed) ? (int) $trimmed : $trimmed);
                } else {
                    $normalized[$key] = $val;
                }
            }

            $request->merge([$field => $normalized]);
        }
    }

    private function plottingErrorResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->withErrors(['plotting' => $message]);
    }

    public function updateDelegation(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'delegation' => ['nullable', 'string', 'max:255'],
        ]);

        $delegation = trim((string) ($validated['delegation'] ?? '')) ?: null;

        $assignment = PeriodUser::query()
            ->where('period_id', (int) $validated['period_id'])
            ->where('user_id', $user->id)
            ->first();

        if (! $assignment) {
            return $this->plottingErrorResponse($request, "{$user->name} tidak terdaftar pada periode kepengurusan ini.");
        }

        $assignment->update(['delegation' => $delegation]);

        if ($request->expectsJson()) {
            return response()->json([
                'delegation' => $delegation ?? '',
                'message' => "Delegasi {$user->name} tersimpan.",
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Delegasi {$user->name} berhasil diperbarui.",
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
        $window = $period ? PlottingWindow::query()->where('period_id', $period->id)->first() : null;
        if ($window?->max_internal_per_proker && isset($validated['quotas']) && is_array($validated['quotas'])) {
            $totalSie = array_sum(array_map(static fn ($q): int => max(0, (int) ($q ?? 0)), $validated['quotas']));
            $totalInternal = 3 + $totalSie;
            if ($totalInternal > $window->max_internal_per_proker) {
                return $this->plottingErrorResponse(
                    $request,
                    "Total panitia internal {$proker->name} ({$totalInternal} orang: 3 BPH + {$totalSie} SIE) melebihi standar maksimal {$window->max_internal_per_proker} orang per proker."
                );
            }
        }

        $secondYearCohort = $this->eligibilityService->secondYearCohort($period);

        $updates = [
            'is_self_plotting_open' => $request->boolean('is_self_plotting_open'),
            'allowed_year_entry' => $request->boolean('second_year_only') ? $secondYearCohort : null,
        ];

        if ($request->has('counts_toward_plotting_limit')) {
            $updates['counts_toward_plotting_limit'] = $request->boolean('counts_toward_plotting_limit');
        }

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

        foreach ($slotMap as $field => $slug) {
            $candidateId = isset($validated[$field]) ? (int) $validated[$field] : null;
            if (! $candidateId) {
                continue;
            }
            $candidate = $usersById->get($candidateId);
            if (! $candidate) {
                continue;
            }
            $check = $this->eligibilityService->checkBphProkerEligibility($candidate, $period, $proker, $slug);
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

    public function updateAssignment(Request $request, ProkerUser $prokerUser, NotificationService $notifications): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'proker_division_id' => ['required', 'exists:proker_divisions,id'],
            'level' => ['required', Rule::enum(ProkerMemberLevel::class)],
            'status' => ['required', Rule::enum(ProkerAssignmentStatus::class)],
        ]);

        $oldStatus = $prokerUser->status;
        $targetProkerId = isset($validated['proker_id']) ? (int) $validated['proker_id'] : (int) $prokerUser->proker_id;
        $moved = $targetProkerId !== (int) $prokerUser->proker_id;
        $targetProker = null;

        if ($moved) {
            $targetProker = Proker::query()->findOrFail($targetProkerId);
            if (! $targetProker->status) {
                return $this->plottingErrorResponse($request, "Proker tujuan {$targetProker->name} sedang tidak aktif.");
            }

            if ($prokerUser->user_id) {
                $alreadyExists = ProkerUser::query()
                    ->where('proker_id', $targetProker->id)
                    ->where('user_id', $prokerUser->user_id)
                    ->where('id', '!=', $prokerUser->id)
                    ->exists();

                if ($alreadyExists) {
                    return $this->plottingErrorResponse($request, "{$prokerUser->name} sudah terdaftar pada proker {$targetProker->name}.");
                }

                $targetUser = User::query()->find($prokerUser->user_id);
                if ($targetUser) {
                    $period = $targetProker->period ?? Period::query()->where('is_active', true)->first();
                    $eligibility = $this->eligibilityService->checkProkerEligibility($targetUser, $targetProker, $period);
                    if (! $eligibility['eligible']) {
                        return $this->plottingErrorResponse($request, (string) $eligibility['reason']);
                    }
                }
            }
        }

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
        $newStatus = ProkerAssignmentStatus::from($validated['status']);
        $level = $division->is_bph_proker
            ? ProkerMemberLevel::BphProker
            : (ProkerMemberLevel::from($validated['level']) === ProkerMemberLevel::BphProker
                ? ProkerMemberLevel::Anggota
                : ProkerMemberLevel::from($validated['level']));

        $updateData = [
            'proker_id' => $targetProkerId,
            'proker_division_id' => $division->id,
            'level' => $level,
            'status' => $newStatus->value,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ];

        if ($moved) {
            $updateData['assigned_by'] = 'bph';
        }

        $prokerUser->update($updateData);

        $recipient = $prokerUser->user_id ? User::query()->find($prokerUser->user_id) : null;
        if ($recipient && ($moved || $newStatus !== $oldStatus)) {
            $prokerName = ($targetProker ?? $prokerUser->proker)?->name ?? 'Program Kerja';

            if ($newStatus === ProkerAssignmentStatus::Ditolak) {
                $notifications->notifyUser(
                    user: $recipient,
                    type: 'plotting_status',
                    title: 'Pengajuan Plotting Ditolak',
                    body: "Pengajuan Anda pada {$prokerName} ({$division->name}) belum dapat disetujui. Silakan ajukan pilihan proker atau divisi lain.",
                    actionUrl: route('dashboard.pengurus.plotting.index'),
                    relatedType: 'proker_user',
                    relatedId: $prokerUser->id,
                );
            } elseif ($moved) {
                $notifications->notifyUser(
                    user: $recipient,
                    type: 'plotting_status',
                    title: 'Penempatan Plotting Dialihkan',
                    body: "BPH Inti mengalihkan kepanitiaan Anda ke {$prokerName} ({$division->name}) dengan status {$newStatus->label()}.",
                    actionUrl: route('dashboard.pengurus.plotting.index'),
                    relatedType: 'proker_user',
                    relatedId: $prokerUser->id,
                );
            } elseif ($newStatus === ProkerAssignmentStatus::Ditetapkan) {
                $notifications->notifyUser(
                    user: $recipient,
                    type: 'plotting_status',
                    title: 'Plotting Proker Ditetapkan',
                    body: "Anda ditetapkan pada {$prokerName} ({$division->name}).",
                    actionUrl: route('dashboard.pengurus.plotting.index'),
                    relatedType: 'proker_user',
                    relatedId: $prokerUser->id,
                );
            }
        }

        $message = $moved
            ? "{$prokerUser->name} berhasil dipindahkan ke proker tujuan."
            : "Penetapan {$prokerUser->name} berhasil diperbarui.";

        if ($request->expectsJson()) {
            return response()->json([
                'moved' => $moved,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $message,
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
