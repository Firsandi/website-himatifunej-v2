<?php

namespace App\Http\Controllers\Frontpage;

use App\Enums\ProkerAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(Request $request): View
    {
        $headerSetting = SiteSetting::query()->where('key', 'header-proker')->first();
        $header = $headerSetting?->data ?? [];

        $filter = $request->query('filter') === 'open' ? 'open' : 'all';

        $allActiveProkers = Proker::query()
            ->with([
                'division',
                'prokerUsers' => fn ($q) => $q
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant(null)
                    ->with('prokerDivision'),
                'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
            ])
            ->active()
            ->orderBy('id')
            ->get();

        $openProkers = $allActiveProkers
            ->filter(fn (Proker $proker): bool => $proker->isEffectivelyRegistrationOpen())
            ->values();

        $openCount = $openProkers->count();
        $totalCount = $allActiveProkers->count();

        $source = $filter === 'open' ? $openProkers : $allActiveProkers;
        $perPage = 8;
        $page = max(1, (int) $request->query('page', 1));
        $prokers = new LengthAwarePaginator(
            $source->forPage($page, $perPage)->values(),
            $source->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('frontpage.modules.proker', compact('header', 'prokers', 'filter', 'openCount', 'totalCount'));
    }

    public function show(string $identifier): View
    {
        $proker = Proker::query()
            ->with([
                'division',
                'prokerUsers' => fn ($q) => $q
                    ->where('status', ProkerAssignmentStatus::Ditetapkan)
                    ->visibleToParticipant(null)
                    ->with('prokerDivision'),
                'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
            ])
            ->when(
                is_numeric($identifier),
                fn ($q) => $q->where('id', (int) $identifier),
                fn ($q) => $q->where('slug', $identifier)
            )
            ->firstOrFail();

        return view('frontpage.modules.proker-show', compact('proker'));
    }
}
