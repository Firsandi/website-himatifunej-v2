<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\PortalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');

        $unreadCount = $user->portalNotifications()->whereNull('read_at')->count();

        $notifications = $user->portalNotifications()
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.notifications.index', compact(
            'notifications',
            'filter',
            'unreadCount'
        ));
    }

    public function open(Request $request, PortalNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        if (filled($notification->action_url)) {
            return redirect()->to($notification->action_url);
        }

        return redirect()->route('dashboard.notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->portalNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->back()->with([
            'type' => 'success',
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }
}
