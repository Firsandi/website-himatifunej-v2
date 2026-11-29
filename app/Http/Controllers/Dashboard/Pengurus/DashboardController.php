<?php

namespace App\Http\Controllers\Dashboard\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Proker;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $divisionIds = $user->periodAssignments()->pluck('division_id')->filter()->unique();

        $myProkerCount = Proker::query()
            ->where(function ($query) use ($user, $divisionIds): void {
                $query->whereHas('prokerUsers', fn ($q) => $q->where('user_id', $user->id))
                    ->when($divisionIds->isNotEmpty(), fn ($q) => $q->orWhereIn('division_id', $divisionIds));
            })
            ->count();

        return view('dashboard.pengurus.index', compact('user', 'myProkerCount'));
    }
}
