<?php

namespace Tests\Feature;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Mail\CertificateMail;
use App\Mail\IthingsOrderAutoCancelledMail;
use App\Mail\IthingsPaymentReminderMail;
use App\Models\Certificate;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Models\PortalNotification;
use App\Models\User;
use App\Services\IthingsSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class BatchOneHardeningAndIthingsPruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificate_send_email_rejects_numeric_id_and_requires_public_token(): void
    {
        Mail::fake();

        $cert = Certificate::query()->create([
            'title' => 'Peserta Seminar 2026',
            'category' => 'Peserta',
            'recipient_name' => 'Rina Kartika',
            'recipient_email' => 'rina@example.com',
            'public_token' => Str::random(32),
        ]);

        // Numeric ID must return 404 (prevents numeric ID enumeration)
        $this->post('/sertifikat/'.$cert->id.'/send-email', [
            'email' => 'rina@example.com',
        ])->assertNotFound();

        // Route helper generates public_token URL and succeeds
        $url = route('frontpage.certificates.send-email', $cert);
        $this->assertStringContainsString($cert->public_token, $url);

        $this->post($url, [
            'email' => 'rina@example.com',
        ])->assertRedirect();

        Mail::assertSent(CertificateMail::class, fn (CertificateMail $mail): bool => $mail->hasTo('rina@example.com'));
    }

    public function test_ithings_order_success_and_custom_short_url_have_throttle_middleware(): void
    {
        $orderSuccessRoute = Route::getRoutes()->getByName('frontpage.ithings.order.success');
        $customShortUrlRoute = Route::getRoutes()->getByName('frontpage.short-url.custom');

        $this->assertNotNull($orderSuccessRoute);
        $this->assertNotNull($customShortUrlRoute);
        $this->assertContains('throttle:15,1', $orderSuccessRoute->gatherMiddleware());
        $this->assertContains('throttle:90,1', $customShortUrlRoute->gatherMiddleware());
    }

    public function test_pemilu_vote_form_sets_no_store_headers_and_submit_throttles_per_nim(): void
    {
        $election = Election::query()->create([
            'name' => 'Pemilu HIMATIF 2026',
            'theme' => 'Pemilu HIMATIF 2026',
            'year' => 2026,
            'campaign_start_at' => now()->subDays(3),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHours(5),
            'is_active' => true,
        ]);

        $candidate = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Calon Satu',
            'nim' => '232410102001',
            'visi' => 'Visi',
            'misi' => 'Misi',
        ]);

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102056',
            'token' => 'VALID999',
        ]);

        $response = $this->get('/pemilu/vote?nim=242410102056&token=VALID999');
        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));

        // Simulate 5 failed attempts from 5 different IPs targeting the same NIM
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->from('/pemilu/vote')
                ->post('/pemilu/vote/submit', [
                    'nim' => '242410102056',
                    'token' => 'WRONG00'.$i,
                    'candidate_id' => $candidate->id,
                ])
                ->assertRedirect('/pemilu/vote')
                ->assertSessionHas('type', 'error');
        }

        // 6th attempt from yet another IP is blocked by per-NIM rate limiter even with valid token
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->from('/pemilu/vote')
            ->post('/pemilu/vote/submit', [
                'nim' => '242410102056',
                'token' => 'VALID999',
                'candidate_id' => $candidate->id,
            ])
            ->assertRedirect('/pemilu/vote')
            ->assertSessionHas('type', 'error');

        $this->assertDatabaseHas('election_voters', [
            'nim' => '242410102056',
            'has_voted' => false,
        ]);
    }

    public function test_login_personal_email_rejection_hits_rate_limiter(): void
    {
        User::factory()->create([
            'name' => 'Pengurus Aktif',
            'nim' => '242410102011',
            'email' => 'pribadi@gmail.com',
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'pribadi@gmail.com',
                'password' => 'WrongPass123',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'pribadi@gmail.com',
            'password' => 'WrongPass123',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', (string) session('errors')->first('email'));
    }

    public function test_ithings_prune_unpaid_orders_deletes_expired_qris_restores_stock_promo_and_sends_emails(): void
    {
        Mail::fake();

        $category = IthingsCategory::query()->create(['name' => 'Kaos', 'slug' => 'kaos']);
        $product = IthingsProduct::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos HIMATIF',
            'slug' => 'kaos-himatif',
            'price' => 100000,
            'order_type' => 'ready',
            'stock' => 10,
            'status' => true,
        ]);

        $promo = IthingsPromo::query()->create([
            'code' => 'HEMAT10',
            'name' => 'Promo Hemat',
            'discount_type' => 'fixed',
            'discount_value' => 10000,
            'max_uses' => 50,
            'used_count' => 1,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        // 1. Expired unpaid QRIS order (4 days old, no payment proof) -> MUST be hard-deleted + restore stock & promo + email sent
        $expiredOrder = $this->createOrder([
            'order_code' => 'ITH-EXP01',
            'buyer_email' => 'expired@example.com',
            'payment_method' => 'qris',
            'promo_id' => $promo->id,
            'promo_code' => $promo->code,
            'created_at' => now()->subDays(4),
        ], $product, 2);

        PortalNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'ithings_order',
            'title' => 'Pesanan Baru',
            'body' => 'Pesanan ITH-EXP01',
            'related_type' => 'ithings_order',
            'related_id' => $expiredOrder->id,
        ]);

        // 2. Unpaid QRIS order within 24h before 3-day deadline (50h old) -> MUST receive reminder once and stay alive
        $reminderOrder = $this->createOrder([
            'order_code' => 'ITH-REM01',
            'buyer_email' => 'remind@example.com',
            'payment_method' => 'qris',
            'created_at' => now()->subHours(50),
        ], $product, 1);

        // 3. Expired Cash (COD) order (5 days old) -> MUST NOT be deleted or reminded
        $cashOrder = $this->createOrder([
            'order_code' => 'ITH-CASH1',
            'buyer_email' => 'cash@example.com',
            'payment_method' => 'cash',
            'created_at' => now()->subDays(5),
        ], $product, 1);

        // 4. Expired QRIS order WITH payment proof uploaded -> MUST NOT be deleted or reminded
        $proofOrder = $this->createOrder([
            'order_code' => 'ITH-PR00F',
            'buyer_email' => 'proof@example.com',
            'payment_method' => 'qris',
            'payment_proof_path' => 'ithings/payment-proofs/sample.jpg',
            'payment_proof_uploaded_at' => now()->subDays(4),
            'created_at' => now()->subDays(5),
        ], $product, 1);

        $this->artisan('ithings:prune-unpaid-orders')->assertSuccessful();

        // Expired order is hard-deleted, notification cleaned, stock & promo restored
        $this->assertDatabaseMissing('ithings_orders', ['order_code' => 'ITH-EXP01']);
        $this->assertDatabaseMissing('portal_notifications', [
            'related_type' => 'ithings_order',
            'related_id' => $expiredOrder->id,
        ]);
        $this->assertSame(12, $product->fresh()->stock);
        $this->assertSame(0, $promo->fresh()->used_count);

        // Other 3 orders remain intact
        $this->assertDatabaseHas('ithings_orders', ['order_code' => 'ITH-REM01']);
        $this->assertDatabaseHas('ithings_orders', ['order_code' => 'ITH-CASH1']);
        $this->assertDatabaseHas('ithings_orders', ['order_code' => 'ITH-PR00F']);
        $this->assertNotNull($reminderOrder->fresh()->payment_reminder_sent_at);

        Mail::assertSent(IthingsOrderAutoCancelledMail::class, fn (IthingsOrderAutoCancelledMail $mail): bool => $mail->hasTo('expired@example.com')
            && $mail->orderSnapshot['order_code'] === 'ITH-EXP01');
        Mail::assertSent(IthingsPaymentReminderMail::class, fn (IthingsPaymentReminderMail $mail): bool => $mail->hasTo('remind@example.com')
            && $mail->order->order_code === 'ITH-REM01');
        Mail::assertNotSent(IthingsOrderAutoCancelledMail::class, fn (IthingsOrderAutoCancelledMail $mail): bool => $mail->hasTo('cash@example.com') || $mail->hasTo('proof@example.com'));

        // Re-running command must NOT send duplicate reminder
        Mail::fake();
        $this->artisan('ithings:prune-unpaid-orders')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_ithings_prune_unpaid_orders_does_nothing_when_disabled(): void
    {
        Mail::fake();

        app(IthingsSettingsService::class)->update([
            'auto_cancel_unpaid_days' => 0,
        ]);

        $category = IthingsCategory::query()->create(['name' => 'Stiker', 'slug' => 'stiker']);
        $product = IthingsProduct::query()->create([
            'category_id' => $category->id,
            'name' => 'Stiker Pack',
            'slug' => 'stiker-pack',
            'price' => 15000,
            'order_type' => 'ready',
            'stock' => 20,
            'status' => true,
        ]);

        $this->createOrder([
            'order_code' => 'ITH-KEEP1',
            'buyer_email' => 'keep@example.com',
            'payment_method' => 'qris',
            'created_at' => now()->subDays(10),
        ], $product, 1);

        $this->artisan('ithings:prune-unpaid-orders')->assertSuccessful();

        $this->assertDatabaseHas('ithings_orders', ['order_code' => 'ITH-KEEP1']);
        Mail::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrder(array $overrides, IthingsProduct $product, int $qty): IthingsOrder
    {
        $createdAt = $overrides['created_at'] ?? now();
        unset($overrides['created_at']);

        $order = IthingsOrder::query()->create(array_merge([
            'order_code' => 'ITH-'.Str::upper(Str::random(5)),
            'buyer_type' => 'ti',
            'buyer_name' => 'Pembeli Uji',
            'buyer_whatsapp' => '6281234567890',
            'buyer_email' => 'buyer@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'subtotal' => $product->price * $qty,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => $product->price * $qty,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ], $overrides));

        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $qty,
            'subtotal' => $product->price * $qty,
        ]);

        return $order;
    }
}
