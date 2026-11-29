<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Election;
use App\Models\IthingsProduct;
use App\Models\Period;
use App\Models\Post;
use App\Models\Proker;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activePeriod = Period::query()->where('is_active', true)->first();
        $activeElection = Election::query()->where('is_active', true)->first();

        $stats = [
            'users' => User::query()->where('is_active', true)->count(),
            'prokers' => Proker::query()->where('status', true)->count(),
            'posts' => Post::query()->where('status', PostStatus::Published)->count(),
            'products' => IthingsProduct::query()->count(),
        ];

        return view('dashboard.admin.index', compact('activePeriod', 'activeElection', 'stats'));
    }
}
