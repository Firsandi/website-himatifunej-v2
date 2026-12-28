<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\IthingsOrder;
use App\Models\Period;
use App\Models\PushSubscription;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function generateSubscriberKeys(): array
    {
        $service = app(WebPushService::class);
        $pair = $service->generateVapidKeyPair();
        $auth = $service->base64UrlEncode(random_bytes(16));

        return [
            'p256dh' => $pair['public_key'],
            'auth' => $auth,
        ];
    }

    public function test_vapid_keys_are_generated_once_and_persisted_encrypted(): void
    {
        $service = app(WebPushService::class);
        $first = $service->getVapidKeys();
        $second = $service->getVapidKeys();

        $this->assertSame($first['public_key'], $second['public_key']);
        $this->assertSame($first['private_key'], $second['private_key']);
        $this->assertSame(65, strlen($service->base64UrlDecode($first['public_key'])));
        $this->assertSame(32, strlen($service->base64UrlDecode($first['private_key'])));

        $setting = SiteSetting::query()->where('key', WebPushService::SETTING_KEY)->firstOrFail();
        $this->assertNotEquals($first['private_key'], $setting->data['private_key_encrypted']);
    }

    public function test_rfc8291_encryption_and_vapid_header_generation(): void
    {
        $service = app(WebPushService::class);
        $subKeys = $this->generateSubscriberKeys();
        $vapid = $service->getVapidKeys();

        $ciphertext = $service->encryptPayload('{"title":"Halo"}', $subKeys['p256dh'], $subKeys['auth']);
        // Minimum length: 16 (salt) + 4 (rs) + 1 (idlen) + 65 (keyid) + 1 (delim) + 16 (tag)
        $this->assertGreaterThan(103, strlen($ciphertext));
        $this->assertSame(65, ord($ciphertext[20]));

        $authHeader = $service->buildVapidAuthorizationHeader('https://fcm.googleapis.com/fcm/send/test-token', $vapid);
        $this->assertStringStartsWith('vapid t=', $authHeader);
        $this->assertStringContainsString(', k='.$vapid['public_key'], $authHeader);
    }

    public function test_user_can_subscribe_test_and_unsubscribe_push_notifications(): void
    {
        Http::fake(['https://fcm.googleapis.com/*' => Http::response('', 201)]);

        $user = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $otherUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $keys = $this->generateSubscriberKeys();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/device-123';

        // Guest rejected
        $this->postJson(route('dashboard.notifications.push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => $keys,
        ])->assertUnauthorized();

        // Authenticated user subscribes
        $this->actingAs($user)->postJson(route('dashboard.notifications.push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => $keys,
            'content_encoding' => 'aes128gcm',
        ])->assertOk()->assertJson(['ok' => true, 'device_count' => 1]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        // Test push sends HTTP POST to push service
        $this->actingAs($user)
            ->postJson(route('dashboard.notifications.push.test'))
            ->assertOk()
            ->assertJson(['ok' => true, 'sent' => 1]);

        Http::assertSent(function (Request $req) use ($endpoint): bool {
            return $req->url() === $endpoint
                && $req->hasHeader('Authorization')
                && $req->header('Content-Encoding')[0] === 'aes128gcm';
        });

        // Other user cannot unsubscribe someone else's endpoint
        $this->actingAs($otherUser)
            ->deleteJson(route('dashboard.notifications.push.unsubscribe'), ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['deleted' => false]);

        // Owner can unsubscribe
        $this->actingAs($user)
            ->deleteJson(route('dashboard.notifications.push.unsubscribe'), ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['deleted' => true, 'device_count' => 0]);
    }

    public function test_ithings_order_notification_dispatches_web_push_and_cleans_up_gone_subscriptions(): void
    {
        Http::fake([
            'https://fcm.googleapis.com/fcm/send/active-1' => Http::response('', 201),
            'https://fcm.googleapis.com/fcm/send/stale-2' => Http::response('', 410),
        ]);

        $period = Period::query()->create(['name' => 'Kabinet 2026', 'slug' => 'kabinet-2026', 'is_active' => true]);
        $bphDiv = Division::query()->create(['name' => 'BPH', 'short_name' => 'BPH', 'slug' => 'bph']);
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'must_change_password' => false]);
        $bph->periods()->attach($period->id, ['division_id' => $bphDiv->id, 'position' => DivisionPosition::Bendahara->value]);

        $activeKeys = $this->generateSubscriberKeys();
        $staleKeys = $this->generateSubscriberKeys();

        $activeSub = PushSubscription::query()->create([
            'user_id' => $bph->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/active-1',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/active-1'),
            'public_key' => $activeKeys['p256dh'],
            'auth_token' => $activeKeys['auth'],
            'content_encoding' => 'aes128gcm',
        ]);

        $staleSub = PushSubscription::query()->create([
            'user_id' => $bph->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/stale-2',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/stale-2'),
            'public_key' => $staleKeys['p256dh'],
            'auth_token' => $staleKeys['auth'],
            'content_encoding' => 'aes128gcm',
        ]);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-PUSH-0001',
            'buyer_name' => 'Nadia',
            'buyer_whatsapp' => '6281234567890',
            'delivery_method' => 'pickup',
            'subtotal' => 120000,
            'total_amount' => 120000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        app(NotificationService::class)->notifyIthingsOrderCreated($order);

        $this->assertDatabaseHas('push_subscriptions', ['id' => $activeSub->id]);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $staleSub->id]);
        Http::assertSentCount(2);

        $this->actingAs($bph)
            ->get(route('dashboard.notifications.index'))
            ->assertOk()
            ->assertSee('Notifikasi Push di Perangkat Anda')
            ->assertSee('Pesanan iThings');
    }
}
