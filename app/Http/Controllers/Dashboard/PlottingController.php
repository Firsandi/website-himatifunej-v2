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
use App\Services\ActivityLogger;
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

        // Rekap keaktifan & pemerataan pengurus aktif periode ini (sinkron 100% dengan pengaturan window & batas proker)
        // Draft tidak pernah dihitung; pasca Pengumuman hanya baris Ditetapkan yang dihitung agar total tidak melebihi batas.
        $countBphInLimit = (bool) ($window?->count_bph_proker_toward_limit ?? true);
        $isAnnouncedForRecap = (bool) ($window?->isAnnounced() ?? false);
        $rawActiveRows = $prokers
            ->flatMap(fn (Proker $p) => $p->prokerUsers->map(function (ProkerUser $pu) use ($p, $countBphInLimit): array {
                $prokerCounts = (bool) ($p->counts_toward_plotting_limit ?? true);
                $isBph = $pu->level === ProkerMemberLevel::BphProker;
                $counted = $prokerCounts && ($countBphInLimit || ! $isBph);

                return [
                    'user_id' => $pu->user_id,
                    'proker_id' => $p->id,
                    'proker_name' => $p->name,
                    'division_name' => $pu->prokerDivision?->name,
                    'level' => $pu->level,
                    'status' => $pu->status,
                    'is_draft' => $pu->isDraft(),
                    'counts_toward_limit' => $counted,
                ];
            }))
            ->filter(function (array $row) use ($isAnnouncedForRecap): bool {
                if ($row['user_id'] === null) {
                    return false;
                }

                if ($row['status'] === ProkerAssignmentStatus::Ditetapkan) {
                    return true;
                }

                if ($isAnnouncedForRecap) {
                    return false;
                }

                return $row['status'] === ProkerAssignmentStatus::Diajukan && ! $row['is_draft'];
            });

        $allAssignmentsByUser = $rawActiveRows
            ->filter(fn (array $row): bool => $row['counts_toward_limit'])
            ->groupBy('user_id');

        $excludedAssignmentsByUser = $rawActiveRows
            ->filter(fn (array $row): bool => ! $row['counts_toward_limit'])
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
            $items = $allAssignmentsByUser->get($u->id, collect())->values();
            $excludedItems = $excludedAssignmentsByUser->get($u->id, collect())->values();
            $official = $items->where('status', ProkerAssignmentStatus::Ditetapkan)->values();
            $totalCount = $items->count();
            $allOfficialCount = $items->merge($excludedItems)->where('status', ProkerAssignmentStatus::Ditetapkan)->count();
            $byProker = $items->merge($excludedItems)->keyBy('proker_id');

            return [
                'user' => $u,
                'delegation' => (string) ($delegationsByUser->get($u->id) ?? ''),
                'total_count' => $totalCount,
                'official_count' => $official->count(),
                'fulfilled_count' => $allOfficialCount,
                'non_limit_count' => $excludedItems->count(),
                'items' => $items,
                'excluded_items' => $excludedItems,
                'by_proker' => $byProker,
                'meets_min' => $window ? $totalCount >= $window->min_prokers : true,
                'at_max' => $window ? $totalCount >= $window->max_prokers : false,
            ];
        })->sortBy('total_count')->values();

        // Ringkasan jumlah data yang akan terhapus jika Reset Plotting dijalankan
        $allPeriodProkerUsers = $prokers->flatMap(fn (Proker $p) => $p->prokerUsers);
        $resetSummary = [
            'total' => $allPeriodProkerUsers->count(),
            'bph' => $allPeriodProkerUsers->where('level', ProkerMemberLevel::BphProker)->count(),
            'sie_official' => $allPeriodProkerUsers
                ->where('level', '!=', ProkerMemberLevel::BphProker)
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->count(),
            'pending' => $allPeriodProkerUsers->where('status', ProkerAssignmentStatus::Diajukan)->count(),
        ];

        // Struktur Penetapan per proker & per divisi (diurutkan dari prioritas, lalu paling sedikit terpenuhi)
        $fulfilledByUserId = $activityRecap->mapWithKeys(fn (array $row): array => [$row['user']->id => (int) $row['fulfilled_count']])->all();
        $tenureByUserId = $recapUsers->mapWithKeys(fn (User $u): array => [$u->id => $u->tenureInPeriod($activePeriod)])->all();
        $pendingChoicesByUserId = $prokers
            ->flatMap(fn (Proker $p) => $p->prokerUsers
                ->where('level', '!=', ProkerMemberLevel::BphProker)
                ->where('status', ProkerAssignmentStatus::Diajukan)
                ->map(fn (ProkerUser $pu): array => [
                    'proker_user_id' => $pu->id,
                    'user_id' => $pu->user_id,
                    'proker_id' => $p->id,
                    'proker_name' => $p->name,
                    'proker_division_id' => $pu->proker_division_id,
                    'division_name' => $pu->prokerDivision?->name ?? 'SIE',
                    'priority' => $pu->priority,
                ])
            )
            ->filter(fn (array $c): bool => $c['user_id'] !== null)
            ->groupBy('user_id');

        $openDivisionOptions = [];
        $assignmentGroups = $prokers->map(function (Proker $p) use ($fulfilledByUserId, $tenureByUserId, $pendingChoicesByUserId, $activePeriod, &$openDivisionOptions): array {
            $sieUsers = $p->prokerUsers->where('level', '!=', ProkerMemberLevel::BphProker);
            $quotaMap = $p->quotas->keyBy('proker_division_id');

            $divisionIds = $p->quotas
                ->filter(fn ($q): bool => $q->quota > 0 && $q->prokerDivision && ! $q->prokerDivision->is_bph_proker)
                ->pluck('proker_division_id')
                ->merge($sieUsers->pluck('proker_division_id'))
                ->filter()
                ->unique()
                ->values();

            $divisions = $divisionIds->map(function ($divId) use ($p, $sieUsers, $quotaMap, $fulfilledByUserId, $tenureByUserId, $pendingChoicesByUserId, $activePeriod, &$openDivisionOptions): ?array {
                $quotaRow = $quotaMap->get($divId);
                $division = $quotaRow?->prokerDivision ?? $sieUsers->firstWhere('proker_division_id', $divId)?->prokerDivision;
                if (! $division || $division->is_bph_proker) {
                    return null;
                }

                $quota = (int) ($quotaRow?->quota ?? 0);
                $candidatesRaw = $sieUsers->where('proker_division_id', $divId)->values();
                $filledCount = $candidatesRaw->where('status', ProkerAssignmentStatus::Ditetapkan)->count();

                if ($quota > 0 && $filledCount < $quota) {
                    $openDivisionOptions[] = [
                        'proker_id' => $p->id,
                        'proker_name' => $p->name,
                        'proker_division_id' => $division->id,
                        'division_name' => $division->name,
                        'remaining' => $quota - $filledCount,
                        'quota' => $quota,
                    ];
                }

                $pendingMinPriority = $candidatesRaw
                    ->filter(fn (ProkerUser $pu): bool => $pu->status === ProkerAssignmentStatus::Diajukan && ! $pu->isDraft() && $pu->priority !== null)
                    ->min('priority');

                $candidates = $candidatesRaw
                    ->sortBy(function (ProkerUser $pu) use ($fulfilledByUserId): array {
                        $fulfilled = $pu->user_id ? ($fulfilledByUserId[$pu->user_id] ?? 0) : 99;

                        return [
                            $pu->priority ?? 99,
                            $fulfilled,
                            $pu->isDraft() ? 1 : 0,
                            mb_strtolower((string) $pu->name),
                        ];
                    })
                    ->values()
                    ->map(function (ProkerUser $pu) use ($p, $fulfilledByUserId, $tenureByUserId, $pendingChoicesByUserId, $pendingMinPriority, $activePeriod): array {
                        $uid = $pu->user_id;
                        $tenure = $uid
                            ? ($tenureByUserId[$uid] ?? ($pu->user ? $pu->user->tenureInPeriod($activePeriod) : 2))
                            : 2;
                        $fulfilled = $uid ? ($fulfilledByUserId[$uid] ?? 0) : 0;
                        $canBeCo = $tenure !== 1
                            || (bool) ($p->allow_first_period_co ?? false)
                            || $pu->level === ProkerMemberLevel::Co;
                        $hasHigherPriorityWaiting = $pu->status === ProkerAssignmentStatus::Diajukan
                            && $pendingMinPriority !== null
                            && ($pu->priority === null || $pu->priority > $pendingMinPriority);

                        $otherChoices = $uid
                            ? collect($pendingChoicesByUserId->get($uid, []))
                                ->reject(fn (array $c): bool => $c['proker_user_id'] === $pu->id)
                                ->sortBy(fn (array $c): int => $c['priority'] ?? 99)
                                ->values()
                                ->all()
                            : [];

                        return [
                            'member' => $pu,
                            'tenure' => $tenure,
                            'fulfilled_count' => $fulfilled,
                            'can_be_co' => $canBeCo,
                            'has_higher_priority_waiting' => $hasHigherPriorityWaiting,
                            'is_draft_originated' => $pu->isDraftOriginatedOfficial(),
                            'other_choices' => $otherChoices,
                        ];
                    });

                return [
                    'division' => $division,
                    'quota' => $quota,
                    'filled_count' => $filledCount,
                    'is_over_quota' => $quota > 0 && $filledCount > $quota,
                    'candidates' => $candidates,
                ];
            })->filter()->sortBy(fn (array $d) => $d['division']->sort_order ?? 999)->values();

            return [
                'proker' => $p,
                'divisions' => $divisions,
                'pending_count' => $sieUsers->where('status', ProkerAssignmentStatus::Diajukan)->count(),
                'official_count' => $sieUsers->where('status', ProkerAssignmentStatus::Ditetapkan)->count(),
            ];
        })->filter(fn (array $g): bool => $g['divisions']->contains(fn (array $d): bool => $d['candidates']->isNotEmpty()))->values();

        // Daftar pengurus eligible yang belum mengisi sama sekali & yang masih berstatus Draft (belum dikirim)
        $allActiveUserIds = $prokers
            ->flatMap(fn (Proker $p) => $p->prokerUsers
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->pluck('user_id')
            )
            ->filter()
            ->unique()
            ->all();

        $draftUserIds = $prokers
            ->flatMap(fn (Proker $p) => $p->prokerUsers
                ->filter(fn (ProkerUser $pu): bool => $pu->isDraft())
                ->pluck('user_id')
            )
            ->filter()
            ->unique()
            ->all();

        $notYetFilledUsers = $eligibleUsers
            ->reject(fn (User $u): bool => in_array($u->id, $allActiveUserIds, true))
            ->values();

        $draftOnlyUsers = $eligibleUsers
            ->filter(fn (User $u): bool => in_array($u->id, $draftUserIds, true))
            ->values();

        $stage = $window ? $window->stage() : PlottingWindow::STAGE_NOT_STARTED;
        $stageLabel = $window ? $window->stageLabel() : 'Belum Dibuka';

        $unfilledForManualAssign = $notYetFilledUsers
            ->merge($draftOnlyUsers)
            ->unique('id')
            ->sortBy('name')
            ->values();

        $emptySeatRows = collect($openDivisionOptions)->values();
        $minProkersReq = (int) ($window?->min_prokers ?? 0);
        $underMinUsers = $activityRecap
            ->filter(fn (array $row): bool => (int) $row['official_count'] < $minProkersReq)
            ->map(fn (array $row): array => [
                'name' => $row['user']->name,
                'official_count' => (int) $row['official_count'],
                'min_prokers' => $minProkersReq,
            ])
            ->values();

        $draftOriginatedCount = $allPeriodProkerUsers
            ->filter(fn (ProkerUser $pu): bool => $pu->isDraftOriginatedOfficial())
            ->count();

        $pendingSubmittedCount = $allPeriodProkerUsers
            ->filter(fn (ProkerUser $pu): bool => $pu->status === ProkerAssignmentStatus::Diajukan && $pu->submitted_at !== null)
            ->count();

        $announcementSummary = [
            'empty_seats' => $emptySeatRows,
            'empty_seats_total' => (int) $emptySeatRows->sum('remaining'),
            'under_min_users' => $underMinUsers,
            'under_min_count' => $underMinUsers->count(),
            'pending_submitted_count' => $pendingSubmittedCount,
            'draft_originated_count' => $draftOriginatedCount,
        ];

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
            'stage',
            'stageLabel',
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
            'notYetFilledUsers',
            'draftOnlyUsers',
            'unfilledForManualAssign',
            'announcementSummary',
            'resetSummary',
            'assignmentGroups',
            'openDivisionOptions',
        ));
    }

    public function updateWindow(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'announcement_target_at' => ['nullable', 'date'],
            'max_same_division' => ['required', 'integer', 'min:1', 'max:20'],
            'min_prokers' => ['required', 'integer', 'min:0', 'max:20'],
            'max_prokers' => ['required', 'integer', 'min:1', 'max:20', 'gte:min_prokers'],
            'max_internal_per_proker' => ['nullable', 'integer', 'min:3', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $existingWindow = PlottingWindow::query()->where('period_id', $validated['period_id'])->first();
        if ($existingWindow && $existingWindow->is_finalized) {
            return $this->plottingErrorResponse(
                $request,
                'Hasil plotting sudah diumumkan dan bersifat final. Pengaturan jadwal tidak dapat diubah lagi.'
            );
        }

        $isOpen = $request->boolean('is_open');

        $window = PlottingWindow::query()->updateOrCreate(
            ['period_id' => $validated['period_id']],
            [
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'announcement_target_at' => $validated['announcement_target_at'] ?? null,
                'is_open' => $isOpen,
                'opened_at' => $existingWindow?->opened_at ?? ($isOpen ? now() : null),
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
                'stage' => $window->stage(),
                'stage_label' => $window->stageLabel(),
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
            'allow_first_period_co' => ['nullable', 'boolean'],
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
            $prokerUpdate = [
                'is_self_plotting_open' => $request->boolean('is_self_plotting_open'),
                'allowed_year_entry' => $secondYearOnly ? $secondYearCohort : null,
                'allows_external_committee' => $allowsExternal,
                'counts_toward_plotting_limit' => $countsTowardLimit,
            ];
            if ($request->has('allow_first_period_co')) {
                $prokerUpdate['allow_first_period_co'] = $request->boolean('allow_first_period_co');
            }
            $proker->update($prokerUpdate);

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

        if ($request->has('allow_first_period_co')) {
            $updates['allow_first_period_co'] = $request->boolean('allow_first_period_co');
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
            'priority_override_reason' => ['nullable', 'string', 'max:255'],
            'correction_reason' => ['nullable', 'string', 'max:255'],
            'is_transfer' => ['nullable', 'boolean'],
            'confirm_draft' => ['nullable', 'boolean'],
        ]);

        $oldStatus = $prokerUser->status;
        $oldProkerName = $prokerUser->proker?->name ?? 'Program Kerja';
        $oldDivisionName = $prokerUser->prokerDivision?->name ?? 'SIE';
        $oldLevelLabel = $prokerUser->level?->label() ?? 'Anggota';

        $targetProkerId = isset($validated['proker_id']) ? (int) $validated['proker_id'] : (int) $prokerUser->proker_id;
        $moved = $targetProkerId !== (int) $prokerUser->proker_id;
        $divisionChanged = (int) $validated['proker_division_id'] !== (int) $prokerUser->proker_division_id;
        $isTransfer = $moved || $divisionChanged || $request->boolean('is_transfer');

        $targetProker = $moved
            ? Proker::query()->findOrFail($targetProkerId)
            : $prokerUser->proker;

        if (! $targetProker || ! $targetProker->status) {
            return $this->plottingErrorResponse($request, 'Proker tujuan sedang tidak aktif.');
        }

        $period = $targetProker->period ?? Period::query()->where('is_active', true)->first();
        $window = $period ? PlottingWindow::query()->where('period_id', $period->id)->first() : null;
        $stage = $window ? $window->stage() : PlottingWindow::STAGE_NOT_STARTED;
        $targetUser = $prokerUser->user_id ? User::query()->find($prokerUser->user_id) : null;
        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);
        $newStatus = ProkerAssignmentStatus::from($validated['status']);
        $level = $division->is_bph_proker
            ? ProkerMemberLevel::BphProker
            : (ProkerMemberLevel::from($validated['level']) === ProkerMemberLevel::BphProker
                ? ProkerMemberLevel::Anggota
                : ProkerMemberLevel::from($validated['level']));

        $isBphOrDirect = $division->is_bph_proker || ! $targetProker->is_self_plotting_open;

        // Tahap Belum Dibuka & Tahap 1 (Pemilihan): BPH hanya memantau proker plotting mandiri; BPH Proker & penunjukan langsung tetap boleh diatur
        if (in_array($stage, [PlottingWindow::STAGE_NOT_STARTED, PlottingWindow::STAGE_PEMILIHAN], true) && ! $isBphOrDirect) {
            return $this->plottingErrorResponse(
                $request,
                "Pada {$window?->stageLabel()}, BPH hanya melihat pilihan peserta untuk proker plotting mandiri. Penetapan SIE dimulai otomatis pada Tahap 2 (Penetapan)."
            );
        }

        // Tahap 3 (Pengumuman): koreksi hanya oleh BPH Inti/Admin (sudah dijaga middleware) dan WAJIB menyertakan alasan koreksi
        $correctionReason = trim((string) ($validated['correction_reason'] ?? ''));
        if ($stage === PlottingWindow::STAGE_PENGUMUMAN && mb_strlen($correctionReason) < 3) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Hasil plotting sudah diumumkan. Masukkan alasan koreksi (minimal 3 karakter) untuk mengubah penetapan.',
                    'requires_correction_reason' => true,
                ], 422);
            }

            return redirect()->back()->withErrors([
                'plotting' => 'Hasil plotting sudah diumumkan. Masukkan alasan koreksi (minimal 3 karakter) untuk mengubah penetapan.',
            ]);
        }

        // Pada Tahap 2 (Penetapan), pilihan berstatus Draft dianggap belum mengisi dan tidak boleh langsung ditetapkan sebagai pilihan peserta
        if (
            $stage === PlottingWindow::STAGE_PENETAPAN
            && ! $isBphOrDirect
            && $prokerUser->isDraft()
            && $newStatus === ProkerAssignmentStatus::Ditetapkan
            && ! $isTransfer
        ) {
            return $this->plottingErrorResponse(
                $request,
                'Pilihan ini masih berstatus Draft (belum dikirim peserta) dan dianggap belum mengisi. Gunakan fitur Tempatkan Manual untuk menempatkan peserta ini.'
            );
        }

        // Validasi CO periode ke-1 per proker (hanya saat mempromosikan/menetapkan CO baru, tidak merusak CO periode 1 existing)
        $isPromotingToCo = $level === ProkerMemberLevel::Co
            && ($prokerUser->level !== ProkerMemberLevel::Co || $moved);
        if ($isPromotingToCo && $targetUser && $targetUser->tenureInPeriod($period) === 1 && ! ($targetProker->allow_first_period_co ?? false)) {
            return $this->plottingErrorResponse(
                $request,
                "Proker {$targetProker->name} belum mengizinkan CO untuk pengurus periode ke-1. Aktifkan opsi Izinkan CO periode 1 pada pengaturan proker terlebih dahulu."
            );
        }

        $divisionLabel = $this->formatDivisionLabel($division->name);
        $activeCountWarning = null;

        // Batas maksimal Ditetapkan wajib ditolak (422) pada Tetapkan maupun Alihkan
        if ($newStatus === ProkerAssignmentStatus::Ditetapkan && $targetUser && $window && ($targetProker->counts_toward_plotting_limit ?? true) && $period) {
            $otherOfficial = ProkerUser::query()
                ->with('proker:id,counts_toward_plotting_limit')
                ->where('user_id', $targetUser->id)
                ->where('id', '!=', $prokerUser->id)
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($period): void {
                    $sub->where('period_id', $period->id)->orWhereNull('period_id');
                }))
                ->get()
                ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                ->when(
                    ! $window->count_bph_proker_toward_limit,
                    fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                );

            if (($otherOfficial->count() + 1) > $window->max_prokers) {
                return $this->plottingErrorResponse(
                    $request,
                    "{$prokerUser->name} akan melebihi batas maksimal {$window->max_prokers} proker yang ditetapkan."
                );
            }

            $sameDivOfficialCount = $otherOfficial->where('proker_division_id', $division->id)->count();
            if (($sameDivOfficialCount + 1) > $window->max_same_division) {
                return $this->plottingErrorResponse(
                    $request,
                    "{$prokerUser->name} akan melebihi batas maksimal {$window->max_same_division} {$divisionLabel}."
                );
            }
        }

        // Validasi server untuk Alihkan (proker tidak ganda, kelayakan, maks. SIE sama, dan kuota tujuan)
        if ($isTransfer && $newStatus !== ProkerAssignmentStatus::Ditolak) {
            if ($targetUser) {
                $alreadyInTargetProker = ProkerUser::query()
                    ->where('proker_id', $targetProker->id)
                    ->where('user_id', $targetUser->id)
                    ->where('id', '!=', $prokerUser->id)
                    ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                    ->exists();

                if ($alreadyInTargetProker) {
                    return $this->plottingErrorResponse($request, "{$prokerUser->name} sudah terdaftar pada proker {$targetProker->name}.");
                }

                if ($moved) {
                    $eligibility = $this->eligibilityService->checkProkerEligibility($targetUser, $targetProker, $period);
                    if (! $eligibility['eligible']) {
                        return $this->plottingErrorResponse($request, (string) $eligibility['reason']);
                    }
                }

                if ($window && ($targetProker->counts_toward_plotting_limit ?? true) && $period) {
                    $otherActive = ProkerUser::query()
                        ->with('proker:id,counts_toward_plotting_limit')
                        ->where('user_id', $targetUser->id)
                        ->where('id', '!=', $prokerUser->id)
                        ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                        ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($period): void {
                            $sub->where('period_id', $period->id)->orWhereNull('period_id');
                        }))
                        ->get()
                        ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                        ->when(
                            ! $window->count_bph_proker_toward_limit,
                            fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                        );

                    if (($otherActive->count() + 1) > $window->max_prokers) {
                        $activeCountWarning = "Catatan: {$prokerUser->name} memiliki ".($otherActive->count() + 1)." baris aktif (termasuk yang masih Diajukan). Pastikan jumlah Ditetapkan tidak melebihi {$window->max_prokers}.";
                    }

                    $sameDivCount = $otherActive->where('proker_division_id', $division->id)->count();
                    if (($sameDivCount + 1) > $window->max_same_division) {
                        return $this->plottingErrorResponse(
                            $request,
                            "Pengalihan ditolak: {$prokerUser->name} akan melebihi batas maksimal {$window->max_same_division} {$divisionLabel}."
                        );
                    }
                }
            }

            if (! $division->is_bph_proker) {
                $targetQuota = $targetProker->quotas()
                    ->where('proker_division_id', $division->id)
                    ->first();

                if (! $targetQuota || $targetQuota->quota <= 0) {
                    return $this->plottingErrorResponse(
                        $request,
                        "{$divisionLabel} tidak memiliki kuota dibuka pada {$targetProker->name}."
                    );
                }

                $filledInTarget = ProkerUser::query()
                    ->where('proker_id', $targetProker->id)
                    ->where('proker_division_id', $division->id)
                    ->where('id', '!=', $prokerUser->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->count();

                if ($filledInTarget >= $targetQuota->quota) {
                    return $this->plottingErrorResponse(
                        $request,
                        "Kuota {$divisionLabel} pada {$targetProker->name} sudah penuh ({$filledInTarget}/{$targetQuota->quota})."
                    );
                }
            }
        }

        // Konfirmasi wajib saat menetapkan pilihan berstatus Draft ketika jadwal masih dibuka
        if (
            $newStatus === ProkerAssignmentStatus::Ditetapkan
            && $prokerUser->isDraft()
            && $window?->isCurrentlyOpen()
            && ! $request->boolean('confirm_draft')
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pilihan ini masih berstatus Draft dan jadwal masih dibuka. Konfirmasi terlebih dahulu sebelum menetapkan.',
                    'requires_draft_confirm' => true,
                ], 422);
            }

            return redirect()->back()->withErrors([
                'plotting' => 'Pilihan ini masih berstatus Draft dan jadwal masih dibuka. Konfirmasi terlebih dahulu sebelum menetapkan.',
            ]);
        }

        // Cek peringatan prioritas rendah mendahului prioritas lebih tinggi yang belum ditetapkan
        $overrideReason = trim((string) ($validated['priority_override_reason'] ?? '')) ?: null;
        if (! $isTransfer && $newStatus === ProkerAssignmentStatus::Ditetapkan && $oldStatus !== ProkerAssignmentStatus::Ditetapkan) {
            $higherPriorityWaiting = ProkerUser::query()
                ->where('proker_id', $targetProker->id)
                ->where('proker_division_id', $division->id)
                ->where('id', '!=', $prokerUser->id)
                ->where('status', ProkerAssignmentStatus::Diajukan)
                ->whereNotNull('submitted_at')
                ->whereNotNull('priority')
                ->when(
                    $prokerUser->priority !== null,
                    fn ($q) => $q->where('priority', '<', $prokerUser->priority)
                )
                ->exists();

            if ($higherPriorityWaiting && $overrideReason === null) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Ada kandidat berprioritas lebih tinggi yang belum ditetapkan. Masukkan alasan singkat terlebih dahulu.',
                        'requires_override_reason' => true,
                    ], 422);
                }

                return redirect()->back()->withErrors([
                    'plotting' => 'Ada kandidat berprioritas lebih tinggi yang belum ditetapkan. Masukkan alasan singkat terlebih dahulu.',
                ]);
            }
        }

        $updateData = [
            'proker_id' => $targetProkerId,
            'proker_division_id' => $division->id,
            'level' => $level,
            'status' => $newStatus->value,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ];

        if ($overrideReason !== null) {
            $updateData['priority_override_reason'] = $overrideReason;
        }

        if ($moved || $divisionChanged) {
            $updateData['assigned_by'] = 'bph';
        }

        $prokerUser->update($updateData);

        $recipient = $prokerUser->user_id ? User::query()->find($prokerUser->user_id) : null;
        $prokerName = ($targetProker ?? $prokerUser->proker)?->name ?? 'Program Kerja';

        if ($stage === PlottingWindow::STAGE_PENGUMUMAN) {
            ActivityLogger::record(
                action: 'plotting.post_announcement_correction',
                summary: "Koreksi plotting pasca pengumuman untuk {$prokerUser->name}: {$prokerName} ({$division->name}, {$level->label()}, {$newStatus->label()})",
                subject: $prokerUser,
                properties: [
                    'proker_user_id' => $prokerUser->id,
                    'user_id' => $prokerUser->user_id,
                    'before' => [
                        'proker' => $oldProkerName,
                        'division' => $oldDivisionName,
                        'level' => $oldLevelLabel,
                        'status' => $oldStatus?->value,
                    ],
                    'after' => [
                        'proker' => $prokerName,
                        'division' => $division->name,
                        'level' => $level->label(),
                        'status' => $newStatus->value,
                    ],
                    'reason' => $correctionReason,
                ],
                actor: $request->user(),
            );

            if ($recipient) {
                $notifications->notifyUser(
                    user: $recipient,
                    type: 'plotting_correction',
                    title: 'Koreksi Penetapan Plotting',
                    body: "BPH Inti melakukan koreksi penugasan Anda pada {$prokerName} ({$division->name}, {$level->label()} - {$newStatus->label()}). Alasan: {$correctionReason}",
                    actionUrl: route('dashboard.pengurus.plotting.index'),
                    relatedType: 'proker_user',
                    relatedId: $prokerUser->id,
                );
            }
        } elseif ($isBphOrDirect && $recipient && ($moved || $newStatus !== $oldStatus)) {
            if ($newStatus === ProkerAssignmentStatus::Ditetapkan) {
                $notifications->notifyUser(
                    user: $recipient,
                    type: 'plotting_status',
                    title: 'Penugasan Proker Ditetapkan',
                    body: "Anda ditetapkan pada {$prokerName} ({$division->name}).",
                    actionUrl: route('dashboard.pengurus.plotting.index'),
                    relatedType: 'proker_user',
                    relatedId: $prokerUser->id,
                );
            }
        }
        // Catatan: pada Tahap 2 (Penetapan) untuk proker plotting mandiri, notifikasi ditahan sampai BPH menekan "Umumkan hasil".

        $message = $moved
            ? "{$prokerUser->name} berhasil dipindahkan ke proker tujuan."
            : "Penetapan {$prokerUser->name} berhasil diperbarui.";

        if ($request->expectsJson()) {
            return response()->json([
                'moved' => $moved,
                'message' => $message,
                'warning' => $activeCountWarning,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $activeCountWarning ? "{$message} {$activeCountWarning}" : $message,
        ]);
    }

    public function manualAssign(Request $request, NotificationService $notifications): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'proker_id' => ['required', 'exists:prokers,id'],
            'proker_division_id' => ['required', 'exists:proker_divisions,id'],
            'level' => ['nullable', Rule::in([ProkerMemberLevel::Anggota->value, ProkerMemberLevel::Co->value])],
            'correction_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $targetUser = User::query()->findOrFail((int) $validated['user_id']);
        $targetProker = Proker::query()->findOrFail((int) $validated['proker_id']);
        $division = ProkerDivision::query()->findOrFail((int) $validated['proker_division_id']);

        if (! $targetProker->status) {
            return $this->plottingErrorResponse($request, 'Proker tujuan sedang tidak aktif.');
        }

        if ($division->is_bph_proker) {
            return $this->plottingErrorResponse($request, 'Gunakan panel BPH Proker untuk menetapkan Ketua Pelaksana, Sekretaris, atau Bendahara.');
        }

        $period = $targetProker->period ?? Period::query()->where('is_active', true)->first();
        $window = $period ? PlottingWindow::query()->where('period_id', $period->id)->first() : null;
        $stage = $window ? $window->stage() : PlottingWindow::STAGE_NOT_STARTED;

        if (in_array($stage, [PlottingWindow::STAGE_NOT_STARTED, PlottingWindow::STAGE_PEMILIHAN], true) && $targetProker->is_self_plotting_open) {
            return $this->plottingErrorResponse(
                $request,
                "Penempatan manual untuk proker plotting mandiri hanya dapat dilakukan mulai Tahap 2 (Penetapan). Tahap saat ini: {$window?->stageLabel()}."
            );
        }

        $correctionReason = trim((string) ($validated['correction_reason'] ?? ''));
        if ($stage === PlottingWindow::STAGE_PENGUMUMAN && mb_strlen($correctionReason) < 3) {
            return $this->plottingErrorResponse(
                $request,
                'Hasil plotting sudah diumumkan. Masukkan alasan koreksi (minimal 3 karakter) untuk menempatkan peserta secara manual.'
            );
        }

        $level = isset($validated['level'])
            ? ProkerMemberLevel::from($validated['level'])
            : ProkerMemberLevel::Anggota;

        if ($level === ProkerMemberLevel::Co && $targetUser->tenureInPeriod($period) === 1 && ! ($targetProker->allow_first_period_co ?? false)) {
            return $this->plottingErrorResponse(
                $request,
                "Proker {$targetProker->name} belum mengizinkan CO untuk pengurus periode ke-1."
            );
        }

        $eligibility = $this->eligibilityService->checkProkerEligibility($targetUser, $targetProker, $period);
        if (! $eligibility['eligible']) {
            return $this->plottingErrorResponse($request, (string) $eligibility['reason']);
        }

        $existingInProker = ProkerUser::query()
            ->where('proker_id', $targetProker->id)
            ->where('user_id', $targetUser->id)
            ->first();

        if ($existingInProker && $existingInProker->status === ProkerAssignmentStatus::Ditetapkan) {
            return $this->plottingErrorResponse($request, "{$targetUser->name} sudah ditetapkan pada proker {$targetProker->name}.");
        }

        $divisionLabel = $this->formatDivisionLabel($division->name);
        $activeCountWarning = null;

        if ($window && ($targetProker->counts_toward_plotting_limit ?? true) && $period) {
            $otherOfficial = ProkerUser::query()
                ->with('proker:id,counts_toward_plotting_limit')
                ->where('user_id', $targetUser->id)
                ->when($existingInProker, fn ($q) => $q->where('id', '!=', $existingInProker->id))
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($period): void {
                    $sub->where('period_id', $period->id)->orWhereNull('period_id');
                }))
                ->get()
                ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                ->when(
                    ! $window->count_bph_proker_toward_limit,
                    fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                );

            if (($otherOfficial->count() + 1) > $window->max_prokers) {
                return $this->plottingErrorResponse(
                    $request,
                    "{$targetUser->name} akan melebihi batas maksimal {$window->max_prokers} proker yang ditetapkan."
                );
            }

            $sameDivCount = $otherOfficial->where('proker_division_id', $division->id)->count();
            if (($sameDivCount + 1) > $window->max_same_division) {
                return $this->plottingErrorResponse(
                    $request,
                    "{$targetUser->name} akan melebihi batas maksimal {$window->max_same_division} {$divisionLabel}."
                );
            }

            $activeTotal = ProkerUser::query()
                ->with('proker:id,counts_toward_plotting_limit')
                ->where('user_id', $targetUser->id)
                ->when($existingInProker, fn ($q) => $q->where('id', '!=', $existingInProker->id))
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($period): void {
                    $sub->where('period_id', $period->id)->orWhereNull('period_id');
                }))
                ->get()
                ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                ->when(
                    ! $window->count_bph_proker_toward_limit,
                    fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                )
                ->count();

            if (($activeTotal + 1) > $window->max_prokers) {
                $activeCountWarning = "Catatan: {$targetUser->name} memiliki ".($activeTotal + 1)." baris aktif (sebagian masih Diajukan). Pastikan jumlah Ditetapkan tidak melebihi {$window->max_prokers}.";
            }
        }

        $targetQuota = $targetProker->quotas()
            ->where('proker_division_id', $division->id)
            ->first();

        if (! $targetQuota || $targetQuota->quota <= 0) {
            return $this->plottingErrorResponse(
                $request,
                "{$divisionLabel} tidak memiliki kuota dibuka pada {$targetProker->name}."
            );
        }

        $filledInTarget = ProkerUser::query()
            ->where('proker_id', $targetProker->id)
            ->where('proker_division_id', $division->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->count();

        if ($filledInTarget >= $targetQuota->quota) {
            return $this->plottingErrorResponse(
                $request,
                "Kuota {$divisionLabel} pada {$targetProker->name} sudah penuh ({$filledInTarget}/{$targetQuota->quota})."
            );
        }

        $prokerUser = ProkerUser::query()->updateOrCreate(
            [
                'proker_id' => $targetProker->id,
                'user_id' => $targetUser->id,
            ],
            [
                'proker_division_id' => $division->id,
                'level' => $level,
                'status' => ProkerAssignmentStatus::Ditetapkan,
                'assigned_by' => 'bph',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'name' => $targetUser->name,
                'nim' => $targetUser->nim ?: '-',
                'phone' => $targetUser->phone,
            ]
        );

        if ($stage === PlottingWindow::STAGE_PENGUMUMAN) {
            ActivityLogger::record(
                action: 'plotting.post_announcement_correction',
                summary: "Penempatan manual pasca pengumuman untuk {$targetUser->name}: {$targetProker->name} ({$division->name}, {$level->label()})",
                subject: $prokerUser,
                properties: [
                    'proker_user_id' => $prokerUser->id,
                    'user_id' => $targetUser->id,
                    'proker' => $targetProker->name,
                    'division' => $division->name,
                    'level' => $level->label(),
                    'reason' => $correctionReason,
                ],
                actor: $request->user(),
            );

            $notifications->notifyUser(
                user: $targetUser,
                type: 'plotting_correction',
                title: 'Koreksi Penetapan Plotting',
                body: "BPH Inti menempatkan Anda pada {$targetProker->name} ({$division->name}, {$level->label()}). Alasan: {$correctionReason}",
                actionUrl: route('dashboard.pengurus.plotting.index'),
                relatedType: 'proker_user',
                relatedId: $prokerUser->id,
            );
        }

        $message = "{$targetUser->name} berhasil ditempatkan pada {$targetProker->name} ({$division->name}).";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'warning' => $activeCountWarning,
            ]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => $activeCountWarning ? "{$message} {$activeCountWarning}" : $message,
        ]);
    }

    private function formatDivisionLabel(string $name): string
    {
        return preg_match('/^SIE\.?\s+/i', $name) === 1 ? $name : "SIE {$name}";
    }

    public function autoFillPreview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $period = Period::query()->findOrFail((int) $validated['period_id']);
        $window = PlottingWindow::query()->where('period_id', $period->id)->first();

        if (! $window || $window->stage() !== PlottingWindow::STAGE_PENETAPAN) {
            return response()->json([
                'message' => 'Penempatan otomatis hanya dapat dilakukan pada Tahap 2: Penetapan.',
            ], 422);
        }

        $plan = $this->computeAutoFillPlan($period, $window);

        return response()->json($plan);
    }

    public function autoFillCommit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'placements.*.proker_id' => ['required', 'integer', 'exists:prokers,id'],
            'placements.*.proker_division_id' => ['required', 'integer', 'exists:proker_divisions,id'],
            'placements.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $period = Period::query()->findOrFail((int) $validated['period_id']);
        $window = PlottingWindow::query()->where('period_id', $period->id)->first();

        if (! $window || $window->stage() !== PlottingWindow::STAGE_PENETAPAN) {
            return response()->json([
                'message' => 'Penempatan otomatis hanya dapat dilakukan pada Tahap 2: Penetapan.',
            ], 422);
        }

        $applied = 0;
        $skipped = 0;

        DB::transaction(function () use ($validated, $period, $window, $request, &$applied, &$skipped): void {
            foreach ($validated['placements'] as $item) {
                $user = User::query()->find((int) $item['user_id']);
                $proker = Proker::query()->active()->find((int) $item['proker_id']);
                $division = ProkerDivision::query()->find((int) $item['proker_division_id']);

                if (! $user || ! $proker || ! $division || $division->is_bph_proker) {
                    $skipped++;

                    continue;
                }

                $eligibility = $this->eligibilityService->checkProkerEligibility($user, $proker, $period);
                if (! $eligibility['eligible']) {
                    $skipped++;

                    continue;
                }

                $existing = ProkerUser::query()
                    ->where('proker_id', $proker->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($existing && $existing->status === ProkerAssignmentStatus::Ditetapkan) {
                    $skipped++;

                    continue;
                }

                $quota = $proker->quotas()
                    ->where('proker_division_id', $division->id)
                    ->lockForUpdate()
                    ->first();

                if (! $quota || $quota->quota <= 0) {
                    $skipped++;

                    continue;
                }

                $filled = ProkerUser::query()
                    ->where('proker_id', $proker->id)
                    ->where('proker_division_id', $division->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->count();

                if ($filled >= $quota->quota) {
                    $skipped++;

                    continue;
                }

                $otherOfficial = ProkerUser::query()
                    ->with('proker:id,counts_toward_plotting_limit')
                    ->where('user_id', $user->id)
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($period): void {
                        $sub->where('period_id', $period->id)->orWhereNull('period_id');
                    }))
                    ->get()
                    ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                    ->when(
                        ! $window->count_bph_proker_toward_limit,
                        fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                    );

                if (($proker->counts_toward_plotting_limit ?? true) && ($otherOfficial->count() + 1) > $window->max_prokers) {
                    $skipped++;

                    continue;
                }

                if (($proker->counts_toward_plotting_limit ?? true) && ($otherOfficial->where('proker_division_id', $division->id)->count() + 1) > $window->max_same_division) {
                    $skipped++;

                    continue;
                }

                $note = trim((string) ($item['note'] ?? '')) ?: 'Ditempatkan otomatis oleh sistem (tidak mengirim pilihan)';

                ProkerUser::query()->updateOrCreate(
                    [
                        'proker_id' => $proker->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'proker_division_id' => $division->id,
                        'level' => ProkerMemberLevel::Anggota,
                        'status' => ProkerAssignmentStatus::Ditetapkan,
                        'assigned_by' => 'bph',
                        'approved_by' => $request->user()->id,
                        'approved_at' => now(),
                        'name' => $user->name,
                        'nim' => $user->nim ?: '-',
                        'phone' => $user->phone,
                        'note' => $note,
                    ]
                );
                $applied++;
            }
        });

        ActivityLogger::record(
            action: 'plotting.auto_fill_unfilled',
            summary: "Penempatan otomatis Tahap 2: {$applied} penempatan diterapkan".($skipped > 0 ? " ({$skipped} dilewati)" : '').'.',
            subject: $window,
            properties: [
                'period_id' => $period->id,
                'applied' => $applied,
                'skipped' => $skipped,
            ],
            actor: $request->user(),
        );

        return response()->json([
            'applied' => $applied,
            'skipped' => $skipped,
            'message' => "{$applied} penempatan otomatis berhasil diterapkan".($skipped > 0 ? " ({$skipped} dilewati karena batas kuota/aturan)." : '.'),
        ]);
    }

    /**
     * @return array{placements: array<int, array<string, mixed>>, remaining_under_min: int, total_open_seats_left: int}
     */
    private function computeAutoFillPlan(Period $period, PlottingWindow $window): array
    {
        $prokers = Proker::query()
            ->active()
            ->where(function ($q) use ($period): void {
                $q->where('period_id', $period->id)->orWhereNull('period_id');
            })
            ->where('counts_toward_plotting_limit', true)
            ->with(['quotas.prokerDivision', 'prokerUsers'])
            ->get();

        $eligibleUsers = $this->eligibilityService->eligibleUsers($period);
        $countBph = (bool) $window->count_bph_proker_toward_limit;

        // Bangun daftar kursi SIE terbuka (sisa > 0)
        $slots = [];
        foreach ($prokers as $p) {
            foreach ($p->quotas as $q) {
                $div = $q->prokerDivision;
                if (! $div || $div->is_bph_proker || $q->quota <= 0) {
                    continue;
                }
                $filled = $p->prokerUsers
                    ->where('proker_division_id', $div->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->count();
                $remaining = max(0, (int) $q->quota - $filled);
                if ($remaining > 0) {
                    $slots[] = [
                        'proker' => $p,
                        'division' => $div,
                        'remaining' => $remaining,
                        'tie' => mt_rand(1, 100000),
                    ];
                }
            }
        }

        // Petakan status tiap user eligible (utamakan unfilled -> draft -> kurang dari minimal)
        $userState = [];
        foreach ($eligibleUsers as $u) {
            $uRows = $prokers->flatMap(fn (Proker $p) => $p->prokerUsers->where('user_id', $u->id));
            $officialRows = $uRows->where('status', ProkerAssignmentStatus::Ditetapkan);
            $countedOfficial = $officialRows->when(
                ! $countBph,
                fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
            );
            $hasSubmitted = $uRows->contains(
                fn (ProkerUser $pu): bool => $pu->status === ProkerAssignmentStatus::Diajukan && $pu->submitted_at !== null
            );
            $hasDraft = $uRows->contains(fn (ProkerUser $pu): bool => $pu->isDraft());

            if ($countedOfficial->count() >= $window->min_prokers) {
                continue;
            }

            if ($hasSubmitted) {
                continue; // Fokus pada yang tidak mengisi & hanya draft
            }

            $origin = $hasDraft ? 'draft' : 'unfilled';
            $note = $hasDraft
                ? 'Ditempatkan otomatis oleh sistem (pilihan hanya draft)'
                : 'Ditempatkan otomatis oleh sistem (tidak mengirim pilihan)';

            $userState[] = [
                'user' => $u,
                'origin' => $origin,
                'origin_label' => $hasDraft ? 'Hanya Draft' : 'Tidak Mengisi',
                'note' => $note,
                'proker_ids' => $officialRows->pluck('proker_id')->map(fn ($id): int => (int) $id)->all(),
                'div_counts' => $countedOfficial->groupBy('proker_division_id')->map->count()->all(),
                'official_count' => $countedOfficial->count(),
            ];
        }

        // Prioritaskan unfilled lalu draft, dan yang paling sedikit ditetapkan dulu
        usort($userState, static function (array $a, array $b): int {
            $oa = $a['origin'] === 'unfilled' ? 0 : 1;
            $ob = $b['origin'] === 'unfilled' ? 0 : 1;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }

            return $a['official_count'] <=> $b['official_count'];
        });

        $placements = [];
        $madeProgress = true;
        while ($madeProgress) {
            $madeProgress = false;
            foreach ($userState as &$st) {
                if ($st['official_count'] >= $window->min_prokers || $st['official_count'] >= $window->max_prokers) {
                    continue;
                }

                // Urutkan kursi paling kekurangan (remaining terbanyak), acak sebagai tie-breaker
                usort($slots, static fn (array $a, array $b): int => ($b['remaining'] <=> $a['remaining']) ?: ($a['tie'] <=> $b['tie']));

                foreach ($slots as &$slot) {
                    if ($slot['remaining'] <= 0) {
                        continue;
                    }
                    $p = $slot['proker'];
                    $div = $slot['division'];
                    if (in_array($p->id, $st['proker_ids'], true)) {
                        continue;
                    }
                    if (($st['div_counts'][$div->id] ?? 0) >= $window->max_same_division) {
                        continue;
                    }
                    $elig = $this->eligibilityService->checkProkerEligibility($st['user'], $p, $period);
                    if (! $elig['eligible']) {
                        continue;
                    }

                    // Cocok!
                    $slot['remaining']--;
                    $slot['tie'] = mt_rand(1, 100000);
                    $st['proker_ids'][] = $p->id;
                    $st['div_counts'][$div->id] = ($st['div_counts'][$div->id] ?? 0) + 1;
                    $st['official_count']++;
                    $madeProgress = true;

                    $placements[] = [
                        'user_id' => $st['user']->id,
                        'user_name' => $st['user']->name,
                        'origin_label' => $st['origin_label'],
                        'proker_id' => $p->id,
                        'proker_name' => $p->name,
                        'proker_division_id' => $div->id,
                        'division_name' => $div->name,
                        'note' => $st['note'],
                    ];
                    break;
                }
                unset($slot);
            }
            unset($st);
        }

        $remainingUnderMin = collect($userState)
            ->filter(fn (array $st): bool => $st['official_count'] < $window->min_prokers)
            ->count();

        $totalOpenSeatsLeft = (int) collect($slots)->sum('remaining');

        return [
            'placements' => $placements,
            'remaining_under_min' => $remainingUnderMin,
            'total_open_seats_left' => $totalOpenSeatsLeft,
        ];
    }

    public function finalize(Request $request, NotificationService $notifications): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $window = PlottingWindow::query()->firstOrCreate(['period_id' => $validated['period_id']]);
        $stage = $window->stage();

        if ($stage !== PlottingWindow::STAGE_PENETAPAN) {
            $message = match ($stage) {
                PlottingWindow::STAGE_NOT_STARTED => 'Hasil plotting belum dapat diumumkan karena jadwal belum dibuka. Pengumuman hanya dapat dilakukan pada Tahap 2: Penetapan.',
                PlottingWindow::STAGE_PEMILIHAN => 'Hasil plotting belum dapat diumumkan selama Tahap 1: Pemilihan masih berlangsung. Tunggu sampai masuk Tahap 2: Penetapan.',
                PlottingWindow::STAGE_PENGUMUMAN => 'Hasil plotting sudah diumumkan dan bersifat final.',
                default => 'Pengumuman hasil hanya dapat dilakukan pada Tahap 2: Penetapan.',
            };

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            abort(422, $message);
        }

        $usersToNotify = collect();
        $assignmentCountByUser = [];

        DB::transaction(function () use ($validated, $request, $window, &$usersToNotify, &$assignmentCountByUser): void {
            $lockedWindow = PlottingWindow::query()->whereKey($window->id)->lockForUpdate()->firstOrFail();
            $shouldSendAnnouncementNotifications = $lockedWindow->announced_notified_at === null;

            $lockedWindow->update([
                'is_open' => false,
                'opened_at' => $lockedWindow->opened_at ?? now(),
                'is_finalized' => true,
                'finalized_at' => $lockedWindow->finalized_at ?? now(),
                'finalized_by' => $request->user()->id,
                'announced_notified_at' => $lockedWindow->announced_notified_at ?? now(),
            ]);

            // Generate jobdesk template bawaan untuk tiap divisi yang memiliki panitia resmi pada proker aktif
            $prokers = Proker::query()
                ->active()
                ->where(function ($query) use ($validated): void {
                    $query->where('period_id', $validated['period_id'])
                        ->orWhereNull('period_id');
                })
                ->with(['quotas', 'prokerUsers' => fn ($q) => $q->whereIn('status', [
                    ProkerAssignmentStatus::Ditetapkan,
                    ProkerAssignmentStatus::Diajukan,
                ])->with(['prokerDivision', 'user'])])
                ->get();

            foreach ($prokers as $proker) {
                $officialMembers = $proker->prokerUsers->where('status', ProkerAssignmentStatus::Ditetapkan);
                $quotasByDiv = $proker->quotas->keyBy('proker_division_id');
                $divisionIds = $officialMembers->pluck('proker_division_id')->unique();

                foreach ($divisionIds as $divisionId) {
                    $division = $officialMembers->firstWhere('proker_division_id', $divisionId)?->prokerDivision;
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

            if ($shouldSendAnnouncementNotifications) {
                $allRows = $prokers->flatMap(fn (Proker $p) => $p->prokerUsers)
                    ->filter(fn (ProkerUser $pu): bool => $pu->user_id !== null && $pu->user?->is_active);

                $officialRows = $allRows->where('status', ProkerAssignmentStatus::Ditetapkan);
                $submittedRows = $allRows->filter(
                    fn (ProkerUser $pu): bool => $pu->status === ProkerAssignmentStatus::Diajukan && $pu->submitted_at !== null
                );

                $assignmentCountByUser = $officialRows->groupBy('user_id')->map->count()->all();
                $usersToNotify = $officialRows->merge($submittedRows)
                    ->pluck('user')
                    ->filter()
                    ->unique('id')
                    ->values();
            }
        });

        foreach ($usersToNotify as $recipient) {
            $count = (int) ($assignmentCountByUser[$recipient->id] ?? 0);
            $body = $count > 0
                ? "Hasil plotting periode ini telah diumumkan. Anda ditugaskan pada {$count} program kerja. Buka halaman Plotting Proker untuk melihat rincian penugasan Anda."
                : 'Hasil plotting periode ini telah diumumkan. Anda belum mendapatkan penempatan proker pada hasil pengumuman ini. Buka halaman Plotting Proker untuk melihat status pilihan Anda.';

            $notifications->notifyUser(
                user: $recipient,
                type: 'plotting_announced',
                title: 'Hasil Plotting Proker Resmi Diumumkan',
                body: $body,
                actionUrl: route('dashboard.pengurus.plotting.index'),
                relatedType: 'plotting_window',
                relatedId: $window->id,
            );
        }

        ActivityLogger::record(
            action: 'plotting.announced',
            summary: "Hasil plotting periode #{$validated['period_id']} resmi diumumkan ({$usersToNotify->count()} penerima notifikasi).",
            subject: $window,
            properties: [
                'period_id' => (int) $validated['period_id'],
                'notified_users_count' => $usersToNotify->count(),
            ],
            actor: $request->user(),
        );

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Hasil plotting resmi diumumkan! Notifikasi telah dikirim kepada panitia dan jobdesk template otomatis dibuat.',
        ]);
    }

    public function reopen(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
        ]);

        $window = PlottingWindow::query()->firstOrCreate(['period_id' => $validated['period_id']]);

        if ($window->is_finalized) {
            $message = 'Hasil plotting sudah diumumkan dan bersifat final sehingga tidak dapat dibuka kembali. Gunakan koreksi pasca pengumuman jika diperlukan.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            abort(422, $message);
        }

        $window->update([
            'is_open' => true,
            'opened_at' => $window->opened_at ?? now(),
        ]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Tahap pemilihan dibuka kembali. Penetapan yang sudah ada tetap aman dan tidak dapat ditimpa peserta.',
        ]);
    }

    public function reset(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'exists:periods,id'],
            'confirm_text' => ['required', 'string', 'in:RESET'],
        ], [
            'confirm_text.required' => 'Ketik RESET untuk mengonfirmasi penghapusan seluruh data plotting.',
            'confirm_text.in' => 'Konfirmasi tidak sesuai. Ketik tepat RESET (huruf kapital).',
        ]);

        $existingWindow = PlottingWindow::query()->where('period_id', $validated['period_id'])->first();
        if ($existingWindow && $existingWindow->is_finalized) {
            $message = 'Hasil plotting sudah diumumkan dan bersifat final sehingga data plotting tidak dapat direset.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            abort(422, $message);
        }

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
                    'is_open' => false,
                    'opened_at' => null,
                    'is_finalized' => false,
                    'finalized_at' => null,
                    'finalized_by' => null,
                    'announced_notified_at' => null,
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
