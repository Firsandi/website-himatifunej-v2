<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\AlumniReview;
use App\Models\Division;
use App\Models\Proker;
use App\Models\SiteSetting;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function homepage(): View
    {
        $reviews = AlumniReview::query()->active()->get();
        $prokers = Proker::query()->active()->latest('id')->get();
        $divisions = Division::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $homeBphPhotos = SiteSetting::homeBphPhotos();

        return view('frontpage.modules.beranda', compact('prokers', 'reviews', 'divisions', 'homeBphPhotos'));
    }

    public function about(): View
    {
        $headerSetting = SiteSetting::query()->where('key', 'header-about')->first();
        $visionSetting = SiteSetting::query()->where('key', 'section-vision-mission')->first();

        $header = $headerSetting?->data ?? [];
        $visionMission = $visionSetting?->data ?? [];
        $homeBphPhotos = SiteSetting::homeBphPhotos();

        return view('frontpage.modules.tentang', compact('header', 'visionMission', 'homeBphPhotos'));
    }
}
