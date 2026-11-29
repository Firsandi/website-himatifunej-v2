<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\PengurusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengurusController extends Controller
{
    public function __construct(
        private readonly PengurusService $pengurusService
    ) {}

    public function index(): View
    {
        $headerSetting = SiteSetting::query()->where('key', 'header-pengurus')->first();
        $header = $headerSetting?->data ?? [];

        $periods = $this->pengurusService->getAvailablePeriods();
        $defaultPeriod = $this->pengurusService->getDefaultPeriod();
        $initialYear = $defaultPeriod?->slug ?? '2025';
        $initialPengurus = $this->pengurusService->byPeriodSlug($initialYear)['data'];

        return view('frontpage.modules.pengurus', compact(
            'header',
            'periods',
            'initialYear',
            'initialPengurus'
        ));
    }

    public function filter(Request $request): JsonResponse
    {
        $year = (string) $request->query('year', '');

        return response()->json(
            $this->pengurusService->byPeriodSlug($year)
        );
    }
}
