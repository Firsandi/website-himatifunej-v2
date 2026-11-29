<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\NimRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NimCheckerController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $limit = max(8, min(100, (int) $request->query('limit', 8)));

        $nims = collect();
        $hasMore = false;

        if ($query !== '') {
            $baseQuery = NimRecord::query()
                ->where(function ($sub) use ($query): void {
                    $sub->where('nim', 'like', "%{$query}%")
                        ->orWhere('name', 'like', "%{$query}%");
                })
                ->orderBy('nim');

            $total = (clone $baseQuery)->count();
            $nims = $baseQuery->limit($limit)->get();
            $hasMore = $total > $limit;
        }

        return view('frontpage.modules.nim-checker', compact('nims', 'query', 'limit', 'hasMore'));
    }
}
