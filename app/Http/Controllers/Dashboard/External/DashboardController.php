<?php

namespace App\Http\Controllers\Dashboard\External;

use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Meeting;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $assignments = ProkerUser::query()
            ->with(['proker.period', 'prokerDivision'])
            ->where('user_id', $user->id)
            ->where('status', ProkerAssignmentStatus::Ditetapkan)
            ->whereHas('proker', fn ($q) => $q->where('status', true))
            ->get();

        $divisionPairs = $assignments->map(fn (ProkerUser $pu): array => [
            'proker_id' => $pu->proker_id,
            'proker_division_id' => $pu->proker_division_id,
        ])->values();

        $jobdeskQuery = ProkerJobdesk::query()
            ->with(['proker:id,name,slug', 'prokerDivision:id,name'])
            ->where(function ($query) use ($divisionPairs): void {
                if ($divisionPairs->isEmpty()) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                foreach ($divisionPairs as $index => $pair) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $query->{$method}(function ($q) use ($pair): void {
                        $q->where('proker_id', $pair['proker_id'])
                            ->where('proker_division_id', $pair['proker_division_id']);
                    });
                }
            });

        $totalJobdeskCount = (clone $jobdeskQuery)->count();
        $activeJobdeskCount = (clone $jobdeskQuery)
            ->where('status', '!=', JobdeskStatus::Done)
            ->count();
        $doneJobdeskCount = (clone $jobdeskQuery)
            ->where('status', JobdeskStatus::Done)
            ->count();

        $urgentJobdesks = (clone $jobdeskQuery)
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [JobdeskStatus::Done->value])
            ->orderByRaw('deadline_at IS NULL')
            ->orderBy('deadline_at')
            ->orderBy('id')
            ->take(5)
            ->get();

        $upcomingMeetings = Meeting::query()
            ->with(['proker:id,name,status'])
            ->where('scope', 'proker')
            ->upcoming()
            ->get()
            ->filter(fn (Meeting $m): bool => $m->isVisibleTo($user))
            ->take(3)
            ->values();

        $pastMeetings = Meeting::query()
            ->with(['proker:id,name,status'])
            ->where('scope', 'proker')
            ->where('scheduled_at', '<', now()->subHours(2))
            ->orderByDesc('scheduled_at')
            ->get()
            ->filter(fn (Meeting $m): bool => $m->isVisibleTo($user))
            ->take(2)
            ->values();

        $myCertificates = Certificate::query()
            ->with(['proker:id,name', 'template'])
            ->where(function ($q) use ($user): void {
                $hasCondition = false;
                $validNim = User::normalizeValidNim($user->nim);
                if ($validNim !== null) {
                    $q->where('nim', $validNim);
                    $hasCondition = true;
                }
                if (filled($user->email)) {
                    $method = $hasCondition ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}('LOWER(recipient_email) = ?', [strtolower(trim((string) $user->email))]);
                    $hasCondition = true;
                }
                if (! $hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->latest('issued_at')
            ->latest('id')
            ->take(10)
            ->get();

        return view('dashboard.external.index', compact(
            'user',
            'assignments',
            'totalJobdeskCount',
            'activeJobdeskCount',
            'doneJobdeskCount',
            'urgentJobdesks',
            'upcomingMeetings',
            'pastMeetings',
            'myCertificates',
        ));
    }
}
