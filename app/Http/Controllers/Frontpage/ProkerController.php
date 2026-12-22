<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\Proker;
use App\Models\SiteSetting;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(): View
    {
        $headerSetting = SiteSetting::query()->where('key', 'header-proker')->first();
        $header = $headerSetting?->data ?? [];

        $prokers = Proker::query()
            ->with([
                'division',
                'prokerUsers.prokerDivision',
                'forms' => fn ($q) => $q->withCount('submissions')->latest('id'),
            ])
            ->active()
            ->orderBy('id')
            ->paginate(8);

        return view('frontpage.modules.proker', compact('header', 'prokers'));
    }

    public function show(string $identifier): View
    {
        $proker = Proker::query()
            ->with([
                'division',
                'prokerUsers.prokerDivision',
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
