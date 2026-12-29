<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $actionFilter = trim((string) $request->query('action', ''));

        $logs = ActivityLog::query()
            ->with('user:id,name,nim')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('summary', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('nim', 'like', "%{$search}%"));
                });
            })
            ->when($actionFilter !== '', fn ($query) => $query->where('action', $actionFilter))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $availableActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('dashboard.admin.audit-logs.index', compact(
            'logs',
            'search',
            'actionFilter',
            'availableActions'
        ));
    }
}
