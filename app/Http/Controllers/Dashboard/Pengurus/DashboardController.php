<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->first();
        $activeAssignment = $user->activePeriodAssignment($activePeriod);
        $divisionIds = $user->periodAssignments()->pluck('division_id')->filter()->unique();

        $myProkerCount = Proker::query()
            ->where(function ($query) use ($user, $divisionIds): void {
                $query->whereHas('prokerUsers', fn ($q) => $q->where('user_id', $user->id))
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

        $plottingTakenCount = $myAssignments->count();

        // Collect jobdesks relevant to the user's official proker memberships
        $officialAssignments = $myAssignments->where('status', ProkerAssignmentStatus::Ditetapkan);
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

        return view('dashboard.pengurus.index', compact(
            'user',
            'activePeriod',
            'activeAssignment',
            'myProkerCount',
            'window',
            'plottingTakenCount',
            'activeJobdeskCount',
            'doneJobdeskCount',
            'upcomingJobdesks'
        ));
    }
}
