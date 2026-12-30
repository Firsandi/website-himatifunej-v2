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
                    ])->with('prokerDivision'),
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
                ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
                ->with(['proker', 'prokerDivision'])
                ->get()
            : collect();

        $myBphProkerIds = $myAssignments
            ->where('level', ProkerMemberLevel::BphProker)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->pluck('proker_id')
            ->all();

        $countedAssignments = $myAssignments
            ->filter(fn (ProkerUser $pu): bool => (bool) ($pu->proker?->counts_toward_plotting_limit ?? true))
            ->when(
                $window && ! $window->count_bph_proker_toward_limit,
                fn ($col) => $col->reject(fn (ProkerUser $pu): bool => $pu->level === ProkerMemberLevel::BphProker)
            );

        $myTotalCount = $countedAssignments->count();
        $myDivisionCounts = $countedAssignments->groupBy('proker_division_id')->map->count();
        $myProkerIds = $myAssignments->pluck('proker_id')->all();

        return view('dashboard.pengurus.plotting.index', compact(
            'activePeriod',
            'window',
            'eligibility',
            'latestCohorts',
            'prokers',
            'myAssignments',
            'myBphProkerIds',
            'myTotalCount',
            'myDivisionCounts',
            'myProkerIds',
        ));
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
        ]);

        $division = ProkerDivision::query()->findOrFail($validated['proker_division_id']);

        if ($division->is_bph_proker) {
            return redirect()->back()->withErrors([
                'plotting' => 'Jabatan BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) hanya ditetapkan oleh BPH Umum.',
            ]);
        }

        $errorMessage = DB::transaction(function () use ($proker, $division, $user, $periodId, $window): ?string {
            // Lock user & division quota rows to prevent concurrent double-apply / quota oversubscription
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

            // Jika sebelumnya pernah ditolak di proker yang sama, perbarui baris lama agar tidak terjadi duplikat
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
            'message' => "Pengajuan Anda ke divisi {$division->name} pada proker {$proker->name} berhasil dikirim. Menunggu penetapan BPH Proker.",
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
}
