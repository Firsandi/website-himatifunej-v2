<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdoptionMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        abort_unless($actor->canViewAdoptionMonitor(), 403, 'Hanya Admin, BPH Umum, atau PEMTEK yang dapat mengakses Pantauan Adopsi.');

        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));
        $activePeriod = Period::query()->where('is_active', true)->first();

        $allMembers = User::query()
            ->where('role', UserRole::Pengurus)
            ->where('is_active', true)
            ->when($activePeriod, function ($query) use ($activePeriod): void {
                $query->whereHas('periodAssignments', fn ($q) => $q->where('period_id', $activePeriod->id));
            })
            ->with(['periodAssignments' => function ($query) use ($activePeriod): void {
                $query->with('division')
                    ->when($activePeriod, fn ($q) => $q->where('period_id', $activePeriod->id));
            }])
            ->withCount('pushSubscriptions')
            ->orderBy('name')
            ->get();

        $totalMembers = $allMembers->count();
        $loggedInCount = $allMembers->filter(fn (User $u): bool => $u->last_login_at !== null)->count();
        $onboardedCount = $allMembers->filter(fn (User $u): bool => $u->onboarded_at !== null)->count();
        $passwordSetCount = $allMembers->filter(fn (User $u): bool => $u->password_set_at !== null)->count();
        $profileDoneCount = $allMembers->filter(fn (User $u): bool => $u->hasCompletedPersonalProfile())->count();
        $pushActiveCount = $allMembers->filter(fn (User $u): bool => ($u->push_subscriptions_count ?? 0) > 0)->count();

        $members = $allMembers->filter(function (User $u) use ($filter, $search): bool {
            if ($search !== '') {
                $haystack = mb_strtolower($u->name.' '.$u->nim.' '.$u->email);
                if (! str_contains($haystack, mb_strtolower($search))) {
                    return false;
                }
            }

            return match ($filter) {
                'never_logged_in' => $u->last_login_at === null,
                'not_onboarded' => $u->onboarded_at === null,
                'incomplete_profile' => ! $u->hasCompletedPersonalProfile(),
                'no_push' => ($u->push_subscriptions_count ?? 0) === 0,
                'ready' => $u->last_login_at !== null && $u->onboarded_at !== null && $u->hasCompletedPersonalProfile(),
                default => true,
            };
        })->values();

        return view('dashboard.adoption.index', compact(
            'activePeriod',
            'members',
            'filter',
            'search',
            'totalMembers',
            'loggedInCount',
            'onboardedCount',
            'passwordSetCount',
            'profileDoneCount',
            'pushActiveCount'
        ));
    }
}
