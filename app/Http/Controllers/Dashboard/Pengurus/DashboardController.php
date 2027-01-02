<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\PublicationTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\PublicationTicket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->first();
        $activeAssignment = $user->activePeriodAssignment($activePeriod);
        $divisionIds = $activePeriod && $activeAssignment?->division_id && $activeAssignment?->position !== DivisionPosition::Demisioner
            ? collect([$activeAssignment->division_id])
            : collect();

        $myProkerCount = Proker::query()
            ->when($activePeriod, function ($q) use ($activePeriod): void {
                $q->where(function ($sub) use ($activePeriod): void {
                    $sub->where('period_id', $activePeriod->id)
                        ->orWhereNull('period_id');
                });
            })
            ->where(function ($query) use ($user, $divisionIds): void {
                $query->whereHas('prokerUsers', fn ($q) => $q
                    ->where('user_id', $user->id)
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant($user))
                    ->when($divisionIds->isNotEmpty(), fn ($q) => $q->orWhereIn('division_id', $divisionIds));
            })
            ->count();

        $window = $activePeriod
            ? PlottingWindow::query()->where('period_id', $activePeriod->id)->first()
            : null;

        $myAssignments = ProkerUser::query()
            ->with(['proker', 'prokerDivision'])
            ->where('user_id', $user->id)
            ->whereIn('status', [ProkerAssignmentStatus::Diajukan, ProkerAssignmentStatus::Ditetapkan])
            ->when($activePeriod, function ($q) use ($activePeriod): void {
                $q->whereHas('proker', fn ($pq) => $pq->where('period_id', $activePeriod->id)->orWhereNull('period_id'));
            })
            ->get();

        // Collect jobdesks relevant to the user's official proker memberships (respecting pre-announcement lock)
        $officialAssignments = $myAssignments
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->filter(fn (ProkerUser $pu): bool => $pu->isVisibleToParticipant($user))
            ->values();

        // Setelah pengumuman, baris "diajukan" (Tidak terpilih) tidak boleh lagi ikut dihitung pada plottingTakenCount
        $plottingTakenCount = $window?->isAnnounced()
            ? $officialAssignments->count()
            : $myAssignments->count();
        $bphProkerIds = $officialAssignments
            ->where('level', ProkerMemberLevel::BphProker)
            ->pluck('proker_id')
            ->unique()
            ->values();

        $divisionPairs = $officialAssignments
            ->where('level', '!=', ProkerMemberLevel::BphProker)
            ->map(fn (ProkerUser $pu): array => [
                'proker_id' => $pu->proker_id,
                'proker_division_id' => $pu->proker_division_id,
            ])
            ->values();

        $jobdeskQuery = ProkerJobdesk::query()
            ->with(['proker:id,name', 'prokerDivision:id,name'])
            ->where(function ($query) use ($bphProkerIds, $divisionPairs): void {
                $hasCondition = false;

                if ($bphProkerIds->isNotEmpty()) {
                    $query->whereIn('proker_id', $bphProkerIds);
                    $hasCondition = true;
                }

                foreach ($divisionPairs as $pair) {
                    $method = $hasCondition ? 'orWhere' : 'where';
                    $query->{$method}(function ($q) use ($pair): void {
                        $q->where('proker_id', $pair['proker_id'])
                            ->where('proker_division_id', $pair['proker_division_id']);
                    });
                    $hasCondition = true;
                }

                if (! $hasCondition) {
                    $query->whereRaw('1 = 0');
                }
            });

        $activeJobdeskCount = (clone $jobdeskQuery)
            ->where('status', '!=', JobdeskStatus::Done)
            ->count();

        $doneJobdeskCount = (clone $jobdeskQuery)
            ->where('status', JobdeskStatus::Done)
            ->count();

        $upcomingJobdesks = (clone $jobdeskQuery)
            ->where('status', '!=', JobdeskStatus::Done)
            ->orderByRaw('deadline_at IS NULL')
            ->orderBy('deadline_at')
            ->orderBy('id')
            ->take(6)
            ->get();

        $showPlottingMode = (bool) ($window?->isCurrentlyOpen() && $user->canParticipateInPlotting($activePeriod));

        $upcomingMeetings = Meeting::query()
            ->with(['division:id,name', 'proker:id,name,status'])
            ->upcoming()
            ->get()
            ->filter(fn (Meeting $m): bool => $m->isVisibleTo($user))
            ->take(3)
            ->values();

        $allActionTickets = PublicationTicket::query()
            ->with(['proker:id,name'])
            ->where('status', '!=', PublicationTicketStatus::Published->value)
            ->latest('updated_at')
            ->get()
            ->filter(fn (PublicationTicket $t): bool => $t->needsActionFrom($user))
            ->values();

        $pendingPubCount = $allActionTickets->count();
        $pendingPubTickets = $allActionTickets->take(4);

        $isSupervisor = $user->isBphUmum($activePeriod);
        $myOfficialProkerIds = $officialAssignments->pluck('proker_id')->unique()->values();

        $ongoingProkers = Proker::query()
            ->active()
            ->when($activePeriod, fn ($q) => $q->where(fn ($sub) => $sub->where('period_id', $activePeriod->id)->orWhereNull('period_id')))
            ->when(! $isSupervisor, fn ($q) => $q->whereIn('id', $myOfficialProkerIds))
            ->withCount([
                'jobdesks',
                'jobdesks as done_jobdesks_count' => fn ($q) => $q->where('status', JobdeskStatus::Done->value),
                'archives as core_archives_count' => fn ($q) => $q->whereNotNull('slot_key'),
            ])
            ->orderBy('name')
            ->take(4)
            ->get();

        return view('dashboard.pengurus.index', compact(
            'user',
            'activePeriod',
            'activeAssignment',
            'myProkerCount',
            'window',
            'showPlottingMode',
            'plottingTakenCount',
            'activeJobdeskCount',
            'doneJobdeskCount',
            'upcomingJobdesks',
            'upcomingMeetings',
            'pendingPubCount',
            'pendingPubTickets',
            'ongoingProkers',
            'isSupervisor'
        ));
    }
}
