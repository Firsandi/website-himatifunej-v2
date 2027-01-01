<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\PlottingEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlottingController extends Controller
{
    public function __construct(
        private readonly PlottingEligibilityService $eligibilityService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->first();
        $window = $activePeriod?->plottingWindow;

        $eligibility = $this->eligibilityService->checkUserEligibility($user, $activePeriod);
        $latestCohorts = $this->eligibilityService->latestTwoCohorts($activePeriod);

        $prokers = $activePeriod
            ? Proker::query()
                ->active()
                ->where(function ($query) use ($activePeriod): void {
                    $query->where('period_id', $activePeriod->id)
                        ->orWhereNull('period_id');
                })
                ->with([
                    'quotas.prokerDivision',
                    'prokerUsers' => fn ($q) => $q->whereIn('status', [
                        ProkerAssignmentStatus::Diajukan,
                        ProkerAssignmentStatus::Ditetapkan,
                    ])->with(['prokerDivision', 'user:id,name']),
                ])
                ->orderBy('name')
                ->get()
            : collect();

        $myAssignments = $activePeriod
            ? ProkerUser::query()
                ->where('user_id', $user->id)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)->orWhereNull('period_id');
                }))
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan, ProkerAssignmentStatus::Ditolak])
                ->with(['proker', 'prokerDivision'])
                ->orderByRaw('CASE WHEN priority IS NULL THEN 1 ELSE 0 END, priority ASC, id ASC')
                ->get()
            : collect();

        $stage = $window ? $window->stage() : PlottingWindow::STAGE_NOT_STARTED;
        $stageLabel = $window ? $window->stageLabel() : 'Belum Dibuka';
        $isAnnounced = $stage === PlottingWindow::STAGE_PENGUMUMAN;

        // Hasil SIE plotting disembunyikan sebelum Tahap 3 (Pengumuman) agar tidak bocor lebih awal
        $officialAssignments = $myAssignments
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->filter(fn (ProkerUser $pu): bool => $pu->isVisibleToParticipant($user))
            ->values();

        // Setelah pengumuman, baris "diajukan" yang sudah di-submit (bukan draft) ditampilkan sebagai "Tidak terpilih"
        $notSelectedSelections = $isAnnounced
            ? $myAssignments
                ->filter(fn (ProkerUser $pu): bool => $pu->status === ProkerAssignmentStatus::Diajukan && $pu->submitted_at !== null)
                ->values()
            : collect();

        // Sebelum pengumuman, pilihan yang dikirim sendiri tetap tampil netral sebagai "Terkirim" meski BPH sudah memetakan
        $editableSelections = $myAssignments
            ->filter(function (ProkerUser $pu) use ($isAnnounced): bool {
                if ($pu->assigned_by !== 'self') {
                    return false;
                }

                if ($pu->status === ProkerAssignmentStatus::Diajukan) {
                    return true;
                }

                return ! $isAnnounced && $pu->submitted_at !== null;
            })
            ->values();

        $visibleAssignmentsForCount = $officialAssignments->merge($editableSelections)->unique('id')->values();

        $myBphProkerIds = $officialAssignments
            ->where('level', ProkerMemberLevel::BphProker)
            ->pluck('proker_id')
            ->all();

        $officialCountedAssignments = $officialAssignments
            ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
            ->when(
                $window && ! $window->count_bph_proker_toward_limit,
                fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
            );

        $countedAssignments = $visibleAssignmentsForCount
            ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
            ->when(
                $window && ! $window->count_bph_proker_toward_limit,
                fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
            );

        $myTotalCount = $countedAssignments->count();
        $myDivisionCounts = $countedAssignments->groupBy('proker_division_id')->map->count();
        $myProkerIds = $visibleAssignmentsForCount->pluck('proker_id')->all();

        $isWindowOpen = $stage === PlottingWindow::STAGE_PEMILIHAN;
        $windowClosedReason = $this->resolveWindowClosedReason($window);

        $hasSubmittedSelections = $editableSelections->contains(fn (ProkerUser $pu): bool => $pu->submitted_at !== null);
        $hasDraftSelections = $editableSelections->contains(fn (ProkerUser $pu): bool => $pu->submitted_at === null);
        $lastSubmittedAt = $editableSelections->max('submitted_at');

        if ($isAnnounced) {
            $submissionStatus = 'finalized';
            $submissionStatusLabel = 'Hasil telah diumumkan';
        } elseif ($hasSubmittedSelections && ! $hasDraftSelections) {
            $submissionStatus = 'submitted';
            $submissionStatusLabel = $stage === PlottingWindow::STAGE_PENETAPAN
                ? 'Terkirim, sedang dipetakan BPH Inti'
                : 'Terkirim, menunggu tahap penetapan';
        } elseif ($stage === PlottingWindow::STAGE_PENETAPAN) {
            $submissionStatus = 'draft';
            $submissionStatusLabel = 'Belum mengirim pilihan (draft tidak dihitung)';
        } else {
            $submissionStatus = 'draft';
            $submissionStatusLabel = 'Belum dikirim';
        }

        $officialProkerMap = $officialAssignments->keyBy('proker_id');
        $prokerCatalog = $prokers->map(function (Proker $proker) use ($user, $activePeriod, $officialProkerMap, $isWindowOpen, $windowClosedReason, $eligibility): array {
            $officialHere = $officialProkerMap->get($proker->id);
            $prokerElig = $this->eligibilityService->checkProkerEligibility($user, $proker, $activePeriod);

            $openQuotas = $proker->quotas
                ->filter(fn ($q): bool => $q->quota > 0 && $q->prokerDivision && ! $q->prokerDivision->is_bph_proker)
                ->sortBy(fn ($q) => $q->prokerDivision->sort_order ?? 999)
                ->values();

            $bphList = $proker->prokerUsers
                ->where('level', ProkerMemberLevel::BphProker)
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->map(fn (ProkerUser $pu): array => [
                    'role' => $pu->prokerDivision?->name ?? 'BPH Proker',
                    'name' => $pu->user?->name ?? $pu->name,
                ])
                ->values()
                ->all();

            $disabledReason = null;
            if (! $isWindowOpen) {
                $disabledReason = $windowClosedReason;
            } elseif (! ($eligibility['eligible'] ?? false)) {
                $disabledReason = $eligibility['reason'] ?? 'Anda tidak memenuhi syarat plotting periode ini.';
            } elseif ($officialHere) {
                $roleLabel = $officialHere->level === ProkerMemberLevel::BphProker
                    ? 'BPH Proker'
                    : ($officialHere->prokerDivision?->shortName() ?? 'Panitia');
                $disabledReason = "Anda sudah ditetapkan di proker ini ({$roleLabel}).";
            } elseif (! $proker->is_self_plotting_open) {
                $disabledReason = 'Penunjukan langsung oleh BPH Proker.';
            } elseif (! $prokerElig['eligible']) {
                $disabledReason = $prokerElig['reason'];
            } elseif ($openQuotas->isEmpty()) {
                $disabledReason = 'Belum ada kuota SIE dibuka untuk proker ini.';
            }

            return [
                'id' => $proker->id,
                'name' => $proker->name,
                'description' => trim(strip_tags((string) ($proker->description ?? ''))),
                'counts_toward_limit' => (bool) ($proker->counts_toward_plotting_limit ?? true),
                'is_self_plotting_open' => (bool) $proker->is_self_plotting_open,
                'second_year_only' => (bool) $proker->allowed_year_entry,
                'selectable' => $disabledReason === null,
                'disabled_reason' => $disabledReason,
                'bph' => $bphList,
                'divisions' => $openQuotas->map(function ($q): array {
                    $div = $q->prokerDivision;
                    $jobdeskText = trim((string) ($q->custom_jobdesk ?: $div->default_jobdesk ?: ''));

                    return [
                        'id' => $div->id,
                        'name' => $div->name,
                        'short_name' => $div->shortName(),
                        'quota' => (int) $q->quota,
                        'jobdesk' => $jobdeskText,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $initialSelections = $editableSelections->values()->map(function (ProkerUser $pu, int $idx): array {
            return [
                'proker_id' => (int) $pu->proker_id,
                'proker_name' => $pu->proker?->name ?? 'Proker',
                'proker_division_id' => (int) $pu->proker_division_id,
                'division_name' => $pu->prokerDivision?->name ?? 'SIE',
                'division_short_name' => $pu->prokerDivision?->shortName() ?? 'SIE',
                'counts_toward_limit' => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true),
                'priority' => $pu->priority ?? ($idx + 1),
                'wants_co' => (bool) $pu->wants_co,
                'is_draft' => $pu->submitted_at === null,
            ];
        })->all();

        $plottingConfig = [
            'stage' => $stage,
            'stage_label' => $stageLabel,
            'is_open' => $isWindowOpen,
            'is_finalized' => $isAnnounced,
            'can_edit' => $isWindowOpen && (bool) ($eligibility['eligible'] ?? false),
            'min_prokers' => (int) ($window?->min_prokers ?? 0),
            'max_prokers' => (int) ($window?->max_prokers ?? 3),
            'max_same_division' => (int) ($window?->max_same_division ?? 2),
            'official_counted' => $officialCountedAssignments->count(),
            'official_division_counts' => $officialCountedAssignments->groupBy('proker_division_id')->map->count()->all(),
            'submission_status' => $submissionStatus,
            'draft_url' => route('dashboard.pengurus.plotting.draft'),
            'submit_url' => route('dashboard.pengurus.plotting.submit'),
        ];

        return view('dashboard.pengurus.plotting.index', compact(
            'activePeriod',
            'window',
            'stage',
            'stageLabel',
            'isAnnounced',
            'eligibility',
            'latestCohorts',
            'prokers',
            'myAssignments',
            'officialAssignments',
            'notSelectedSelections',
            'editableSelections',
            'myBphProkerIds',
            'myTotalCount',
            'myDivisionCounts',
            'myProkerIds',
            'isWindowOpen',
            'windowClosedReason',
            'submissionStatus',
            'submissionStatusLabel',
            'lastSubmittedAt',
            'prokerCatalog',
            'initialSelections',
            'plottingConfig',
        ));
    }

    public function saveDraft(Request $request): RedirectResponse|JsonResponse
    {
        return $this->persistPrioritySelections($request, isSubmit: false);
    }

    public function submit(Request $request): RedirectResponse|JsonResponse
    {
        return $this->persistPrioritySelections($request, isSubmit: true);
    }

    private function persistPrioritySelections(Request $request, bool $isSubmit): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->first();
        $window = $activePeriod ? PlottingWindow::query()->where('period_id', $activePeriod->id)->first() : null;

        if (! $activePeriod || ! $window || ! $window->isCurrentlyOpen()) {
            $reason = $this->resolveWindowClosedReason($window);

            return $this->respondError($request, $reason);
        }

        $eligibility = $this->eligibilityService->checkUserEligibility($user, $activePeriod);
        if (! $eligibility['eligible']) {
            return $this->respondError($request, (string) $eligibility['reason']);
        }

        $validated = $request->validate([
            'selections' => ['present', 'array'],
            'selections.*.proker_id' => ['required', 'integer', 'exists:prokers,id'],
            'selections.*.proker_division_id' => ['required', 'integer', 'exists:proker_divisions,id'],
            'selections.*.wants_co' => ['nullable', 'boolean'],
        ], [
            'selections.present' => 'Daftar pilihan tidak valid.',
            'selections.*.proker_id.required' => 'Program kerja wajib dipilih.',
            'selections.*.proker_division_id.required' => 'SIE kepanitiaan wajib dipilih.',
        ]);

        $rawSelections = collect($validated['selections'] ?? [])->values();

        $prokerIds = $rawSelections->pluck('proker_id')->map(fn ($id): int => (int) $id);
        if ($prokerIds->count() !== $prokerIds->unique()->count()) {
            return $this->respondError($request, 'Program kerja tidak boleh dipilih lebih dari satu kali.');
        }

        $errorMessage = DB::transaction(function () use ($user, $activePeriod, $window, $rawSelections, $isSubmit): ?string {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $officialAssignments = ProkerUser::query()
                ->with('proker:id,name,period_id,is_self_plotting_open,counts_toward_plotting_limit')
                ->where('user_id', $user->id)
                ->where('status', ProkerAssignmentStatus::Ditetapkan)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)->orWhereNull('period_id');
                }))
                ->get();

            $officialByProkerId = $officialAssignments->keyBy('proker_id');

            $officialCounted = $officialAssignments
                ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                ->when(
                    ! $window->count_bph_proker_toward_limit,
                    fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                );

            $countedTotal = $officialCounted->count();
            $divisionCounts = $officialCounted
                ->groupBy('proker_division_id')
                ->map->count()
                ->all();

            $validatedRows = [];
            foreach ($rawSelections as $idx => $item) {
                $prokerId = (int) $item['proker_id'];
                $divisionId = (int) $item['proker_division_id'];
                $wantsCo = filter_var($item['wants_co'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $existingOfficial = $officialByProkerId->get($prokerId);
                if ($existingOfficial) {
                    // Jika sudah ditetapkan & terlihat (mis. BPH Proker), tolak pengajuan ulang.
                    // Jika penetapan SIE belum diumumkan (mis. saat deadline diperpanjang), pertahankan baris Ditetapkan tanpa menimpa atau membocorkan.
                    if ($existingOfficial->isVisibleToParticipant($user)) {
                        return 'Salah satu proker yang dipilih sudah ditetapkan untuk Anda dan tidak dapat diajukan ulang.';
                    }

                    continue;
                }

                $proker = Proker::query()
                    ->whereKey($prokerId)
                    ->where('status', true)
                    ->where(function ($q) use ($activePeriod): void {
                        $q->where('period_id', $activePeriod->id)->orWhereNull('period_id');
                    })
                    ->first();

                if (! $proker) {
                    return 'Salah satu program kerja sudah tidak aktif atau bukan bagian dari periode berjalan.';
                }

                if (! $proker->is_self_plotting_open) {
                    return "Proker {$proker->name} menggunakan penunjukan langsung oleh BPH Proker dan tidak dapat dipilih sendiri.";
                }

                $prokerElig = $this->eligibilityService->checkProkerEligibility($user, $proker, $activePeriod);
                if (! $prokerElig['eligible']) {
                    return (string) $prokerElig['reason'];
                }

                $division = ProkerDivision::query()->find($divisionId);
                if (! $division || $division->is_bph_proker) {
                    return 'Jabatan BPH Proker hanya ditetapkan oleh BPH Umum.';
                }

                $quota = $proker->quotas()
                    ->where('proker_division_id', $division->id)
                    ->first();

                $divLabel = preg_match('/^SIE\.?\s+/i', $division->name) === 1 ? $division->name : "SIE {$division->name}";
                if (! $quota || $quota->quota <= 0) {
                    return "{$divLabel} tidak dibuka pada proker {$proker->name}.";
                }

                if ($proker->counts_toward_plotting_limit ?? true) {
                    $countedTotal++;
                    $divisionCounts[$division->id] = ($divisionCounts[$division->id] ?? 0) + 1;

                    if ($countedTotal > $window->max_prokers) {
                        return "Pilihan melebihi batas maksimal {$window->max_prokers} proker pada periode ini.";
                    }

                    if ($divisionCounts[$division->id] > $window->max_same_division) {
                        return "Anda memilih {$divLabel} lebih dari batas maksimal {$window->max_same_division} kali. Silakan pilih SIE lain.";
                    }
                }

                $validatedRows[] = [
                    'proker_id' => $proker->id,
                    'proker_division_id' => $division->id,
                    'priority' => $idx + 1,
                    'wants_co' => $wantsCo,
                ];
            }

            if ($isSubmit && $countedTotal < $window->min_prokers) {
                return "Minimal memilih {$window->min_prokers} proker sebelum mengirim pilihan (saat ini {$countedTotal}).";
            }

            $existingSelfPending = ProkerUser::query()
                ->where('user_id', $user->id)
                ->where('assigned_by', 'self')
                ->where('status', ProkerAssignmentStatus::Diajukan)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)->orWhereNull('period_id');
                }))
                ->get()
                ->keyBy('proker_id');

            $keptProkerIds = [];
            $submittedAt = $isSubmit ? now() : null;

            foreach ($validatedRows as $row) {
                $keptProkerIds[] = $row['proker_id'];
                $existing = $existingSelfPending->get($row['proker_id']);

                if ($existing) {
                    $existing->update([
                        'proker_division_id' => $row['proker_division_id'],
                        'priority' => $row['priority'],
                        'wants_co' => $row['wants_co'],
                        'submitted_at' => $submittedAt,
                        'name' => $user->name,
                        'nim' => $user->nim ?: '-',
                        'phone' => $user->phone,
                    ]);
                } else {
                    $existingRejected = ProkerUser::query()
                        ->where('proker_id', $row['proker_id'])
                        ->where('user_id', $user->id)
                        ->where('status', ProkerAssignmentStatus::Ditolak)
                        ->first();

                    if ($existingRejected) {
                        $existingRejected->update([
                            'proker_division_id' => $row['proker_division_id'],
                            'level' => ProkerMemberLevel::Anggota,
                            'status' => ProkerAssignmentStatus::Diajukan,
                            'assigned_by' => 'self',
                            'priority' => $row['priority'],
                            'wants_co' => $row['wants_co'],
                            'submitted_at' => $submittedAt,
                            'approved_by' => null,
                            'approved_at' => null,
                            'name' => $user->name,
                            'nim' => $user->nim ?: '-',
                            'phone' => $user->phone,
                        ]);
                    } else {
                        ProkerUser::query()->create([
                            'proker_id' => $row['proker_id'],
                            'proker_division_id' => $row['proker_division_id'],
                            'user_id' => $user->id,
                            'level' => ProkerMemberLevel::Anggota,
                            'status' => ProkerAssignmentStatus::Diajukan,
                            'assigned_by' => 'self',
                            'priority' => $row['priority'],
                            'wants_co' => $row['wants_co'],
                            'submitted_at' => $submittedAt,
                            'name' => $user->name,
                            'nim' => $user->nim ?: '-',
                            'phone' => $user->phone,
                        ]);
                    }
                }
            }

            foreach ($existingSelfPending as $prokerId => $staleRow) {
                if (! in_array((int) $prokerId, $keptProkerIds, true)) {
                    $staleRow->delete();
                }
            }

            return null;
        });

        if ($errorMessage !== null) {
            return $this->respondError($request, $errorMessage);
        }

        $message = $isSubmit
            ? 'Pilihan prioritas Anda berhasil dikirim dan menunggu pemetaan BPH Umum.'
            : 'Draft pilihan berhasil disimpan. Jangan lupa kirim sebelum batas waktu berakhir.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $isSubmit ? 'submitted' : 'draft',
                'status_label' => $isSubmit ? 'Terkirim, menunggu BPH Umum' : 'Belum dikirim',
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard.pengurus.plotting.index')->with([
            'type' => 'success',
            'message' => $message,
        ]);
    }

    public function apply(Request $request, Proker $proker): RedirectResponse
    {
        if (! $proker->status) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} sedang tidak aktif sehingga tidak dapat dipilih.",
            ]);
        }

        $user = $request->user();
        $period = $proker->period ?? Period::query()->where('is_active', true)->first();
        $periodId = $period?->id;
        $window = $periodId ? PlottingWindow::query()->where('period_id', $periodId)->first() : null;

        if (! $window || ! $window->isCurrentlyOpen()) {
            return redirect()->back()->withErrors([
                'plotting' => 'Jadwal pemilihan proker sedang ditutup.',
            ]);
        }

        $eligibility = $this->eligibilityService->checkProkerEligibility($user, $proker, $period);
        if (! $eligibility['eligible']) {
            return redirect()->back()->withErrors([
                'plotting' => $eligibility['reason'],
            ]);
        }

        if (! $proker->is_self_plotting_open) {
            return redirect()->back()->withErrors([
                'plotting' => "Proker {$proker->name} menggunakan penunjukan langsung oleh BPH Proker dan tidak dapat dipilih sendiri.",
            ]);
        }

        $validated = $request->validate([
            'proker_division_id' => ['required', 'exists:proker_divisions,id'],
            'wants_co' => ['nullable', 'boolean'],
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);

        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'plotting' => 'Jabatan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) hanya ditetapkan oleh BPH Umum.',
            ]);
        }

        $errorMessage = DB::transaction(function () use ($proker, $division, $user, $periodId, $window, $validated): ?string {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $quota = $proker->quotas()
                ->where('proker_division_id', $division->id)
                ->lockForUpdate()
                ->first();

            if (! $quota || $quota->quota <= 0) {
                return "Divisi {$division->name} tidak dibuka pada proker {$proker->name}.";
            }

            $alreadyInProker = ProkerUser::query()
                ->where('proker_id', $proker->id)
                ->where('user_id', $user->id)
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->exists();

            if ($alreadyInProker) {
                return "Anda sudah terdaftar atau mengajukan diri pada proker {$proker->name}.";
            }

            $periodAssignments = ProkerUser::query()
                ->with('proker:id,counts_toward_plotting_limit')
                ->where('user_id', $user->id)
                ->whereHas('proker', fn ($q) => $q->active()->where(function ($sub) use ($periodId): void {
                    $sub->where('period_id', $periodId)->orWhereNull('period_id');
                }))
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->get();

            if ($proker->counts_toward_plotting_limit ?? true) {
                $counted = $periodAssignments
                    ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
                    ->when(
                        ! $window->count_bph_proker_toward_limit,
                        fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
                    );

                if ($counted->count() >= $window->max_prokers) {
                    return "Anda sudah mencapai batas maksimal {$window->max_prokers} proker pada periode ini.";
                }

                $sameDivisionCount = $counted->where('proker_division_id', $division->id)->count();

                if ($sameDivisionCount >= $window->max_same_division) {
                    return "Anda sudah memilih divisi {$division->name} sebanyak {$sameDivisionCount} kali (maksimal {$window->max_same_division} kali). Silakan pilih divisi lain.";
                }
            }

            $nextPriority = ((int) $periodAssignments->where('status', ProkerAssignmentStatus::Diajukan)->max('priority')) + 1;
            $wantsCo = filter_var($validated['wants_co'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $existingRejected = ProkerUser::query()
                ->where('proker_id', $proker->id)
                ->where('user_id', $user->id)
                ->where('status', ProkerAssignmentStatus::Ditolak)
                ->first();

            if ($existingRejected) {
                $existingRejected->update([
                    'proker_division_id' => $division->id,
                    'level' => ProkerMemberLevel::Anggota,
                    'status' => ProkerAssignmentStatus::Diajukan,
                    'assigned_by' => 'self',
                    'priority' => $nextPriority,
                    'wants_co' => $wantsCo,
                    'submitted_at' => now(),
                    'approved_by' => null,
                    'approved_at' => null,
                    'name' => $user->name,
                    'nim' => $user->nim ?: '-',
                    'phone' => $user->phone,
                ]);
            } else {
                ProkerUser::query()->create([
                    'proker_id' => $proker->id,
                    'proker_division_id' => $division->id,
                    'user_id' => $user->id,
                    'level' => ProkerMemberLevel::Anggota,
                    'status' => ProkerAssignmentStatus::Diajukan,
                    'assigned_by' => 'self',
                    'priority' => $nextPriority,
                    'wants_co' => $wantsCo,
                    'submitted_at' => now(),
                    'name' => $user->name,
                    'nim' => $user->nim ?: '-',
                    'phone' => $user->phone,
                ]);
            }

            return null;
        });

        if ($errorMessage !== null) {
            return redirect()->back()->withErrors(['plotting' => $errorMessage]);
        }

        return redirect()->back()->with([
            'type' => 'success',
            'message' => "Pengajuan Anda ke divisi {$division->name} pada proker {$proker->name} berhasil dikirim. Menunggu penetapan BPH.",
        ]);
    }

    public function cancel(Request $request, ProkerUser $prokerUser): RedirectResponse
    {
        if ($prokerUser->user_id !== $request->user()->id) {
            abort(403);
        }

        $periodId = $prokerUser->proker->period_id ?? Period::query()->where('is_active', true)->value('id');
        $window = $periodId ? PlottingWindow::query()->where('period_id', $periodId)->first() : null;

        if (! $window || ! $window->isCurrentlyOpen() || $prokerUser->status !== ProkerAssignmentStatus::Diajukan) {
            return redirect()->back()->withErrors([
                'plotting' => 'Pengajuan tidak dapat dibatalkan karena sudah ditetapkan atau jadwal pemilihan sudah ditutup.',
            ]);
        }

        $prokerUser->delete();

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Pengajuan proker berhasil dibatalkan.',
        ]);
    }

    private function resolveWindowClosedReason(?PlottingWindow $window): string
    {
        if (! $window) {
            return 'Plotting belum dibuka oleh BPH Umum.';
        }

        return match ($window->stage()) {
            PlottingWindow::STAGE_PENGUMUMAN => 'Hasil plotting periode ini telah resmi diumumkan dan bersifat final.',
            PlottingWindow::STAGE_NOT_STARTED => $window->starts_at && now()->lt($window->starts_at)
                ? 'Tahap pemilihan belum dimulai. Akan dibuka pada '.$window->starts_at->translatedFormat('d M Y H:i').' WIB.'
                : 'Plotting periode ini belum dibuka oleh BPH Umum.',
            PlottingWindow::STAGE_PENETAPAN => $window->ends_at && now()->gt($window->ends_at)
                ? 'Tahap pemilihan berakhir pada '.$window->ends_at->translatedFormat('d M Y H:i').' WIB. Saat ini masuk Tahap 2 (Penetapan oleh BPH Inti).'
                : 'Tahap pemilihan sedang ditutup. Saat ini masuk Tahap 2 (Penetapan oleh BPH Inti).',
            default => 'Jadwal plotting sedang ditutup.',
        };
    }

    private function respondError(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return redirect()->back()->withErrors(['plotting' => $message]);
    }
}
