<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\PortalNotification;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, WebPushService $webPush): View
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');

        $unreadCount = $user->portalNotifications()->whereNull('read_at')->count();
        $pushDeviceCount = $user->pushSubscriptions()->count();
        $vapidPublicKey = $webPush->getPublicKey();

        $notifications = $user->portalNotifications()
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.notifications.index', compact(
            'notifications',
            'filter',
            'unreadCount',
            'pushDeviceCount',
            'vapidPublicKey'
        ));
    }

    public function open(Request $request, PortalNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        if (filled($notification->action_url) && $this->isSafeInternalRedirect((string) $notification->action_url, $request)) {
            return redirect()->to($notification->action_url);
        }

        return redirect()->route('dashboard.notifications.index');
    }

    private function isSafeInternalRedirect(string $url, Request $request): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\r\n]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        $allowedHosts = array_filter([
            strtolower((string) $request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        return in_array($host, $allowedHosts, true);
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

    public function subscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2000'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $endpoint = $validated['endpoint'];
        if (! WebPushService::isAllowedPushEndpoint($endpoint)) {
            return response()->json([
                'ok' => false,
                'message' => 'Endpoint layanan Web Push tidak diizinkan.',
            ], 422);
        }

        $endpointHash = hash('sha256', $endpoint);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'device_count' => $request->user()->pushSubscriptions()->count(),
            'message' => 'Notifikasi Push berhasil diaktifkan untuk perangkat ini.',
        ]);
    }

    public function unsubscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
        ]);

        $endpointHash = hash('sha256', $validated['endpoint']);

        $deleted = PushSubscription::query()
            ->where('endpoint_hash', $endpointHash)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted > 0,
            'device_count' => $request->user()->pushSubscriptions()->count(),
            'message' => 'Notifikasi Push dinonaktifkan untuk perangkat ini.',
        ]);
    }

    public function testPush(Request $request, WebPushService $webPush): JsonResponse
    {
        $user = $request->user();
        $count = $user->pushSubscriptions()->count();

        if ($count === 0) {
            return response()->json([
                'ok' => false,
                'sent' => 0,
                'message' => 'Belum ada perangkat terdaftar. Aktifkan notifikasi perangkat terlebih dahulu.',
            ], 422);
        }

        $sent = $webPush->sendToUser(
            user: $user,
            title: 'Tes Notifikasi HIMATIF',
            body: 'Notifikasi Push PWA di perangkat Anda sudah aktif dan berfungsi!',
            url: route('dashboard.notifications.index'),
            tag: 'himatif-test-push'
        );

        return response()->json([
            'ok' => $sent > 0,
            'sent' => $sent,
            'message' => $sent > 0
                ? "Notifikasi tes dikirim ke {$sent} perangkat."
                : 'Gagal mengirim notifikasi tes. Coba nonaktifkan lalu aktifkan ulang di perangkat ini.',
        ], $sent > 0 ? 200 : 500);
    }
}
