<?php

namespace Tests\Feature;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Models\IthingsBatch;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Models\User;
use App\Services\IthingsPromoService;
use App\Services\IthingsSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditM5SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private IthingsCategory $category;

    private IthingsProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'role' => UserRole::Admin,
            'name' => 'Admin M5 Reg',
            'nim' => '242410102001',
            'email' => 'admin-m5-reg@example.test',
            'password' => 'Password123',
            'is_active' => true,
            'onboarded_at' => now(),
            'password_set_at' => now(),
        ]);

        $this->category = IthingsCategory::query()->create(['name' => 'Merch Reg', 'slug' => 'merch-reg']);
        $this->product = IthingsProduct::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Jaket Regresi',
            'slug' => 'jaket-regresi',
            'price' => 150000,
            'order_type' => 'ready',
            'stock' => 5,
            'status' => true,
        ]);

        app(IthingsSettingsService::class)->update([
            'is_open' => true,
            'whatsapp_number' => '6281234567890',
            'cp_name' => 'Admin iThings',
            'store_notice' => '',
            'payment_instruction' => '',
            'auto_cancel_unpaid_days' => 3,
            'wa_template_confirm' => 'Halo',
            'wa_template_ready' => 'Siap',
        ]);
    }

    private function asActor(User $user): static
    {
        Auth::forgetGuards();
        $this->flushSession();

        return $this->actingAs($user);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'idempotency_key' => 'k-reg-1',
            'buyer_type' => 'umum',
            'buyer_name' => 'Pembeli Sah',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'sah@example.test',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ], $overrides);
    }

    public function test_m5_01_reused_idempotency_key_does_not_leak_victim_order(): void
    {
        $this->post(route('frontpage.ithings.checkout.store'), $this->payload(['idempotency_key' => 'shared-key']))
            ->assertRedirect();
        $victimOrder = IthingsOrder::query()->firstOrFail();

        // Same session retry still redirects to order success cleanly
        $this->post(route('frontpage.ithings.checkout.store'), $this->payload(['idempotency_key' => 'shared-key']))
            ->assertRedirect(route('frontpage.ithings.order.success', $victimOrder->order_code));

        // Attacker in a fresh session gets rejected without gaining session access
        $this->flushSession();
        $this->post(route('frontpage.ithings.checkout.store'), $this->payload([
            'idempotency_key' => 'shared-key',
            'buyer_name' => 'Penyerang',
            'buyer_whatsapp' => '089999990000',
        ]))->assertRedirect(route('frontpage.ithings.index'));

        $this->get(route('frontpage.ithings.order.success', $victimOrder->order_code))
            ->assertRedirect(route('frontpage.ithings.track', ['order_code' => $victimOrder->order_code]));
    }

    public function test_m5_02_m5_03_paid_and_processed_orders_protected_from_overwrite_and_cancel(): void
    {
        Storage::fake('local');
        $png = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('local')->put('ithings/payment-proofs/asli.png', $png);

        $this->post(route('frontpage.ithings.checkout.store'), $this->payload(['idempotency_key' => 'm5-02-key']))
            ->assertRedirect();
        $order = IthingsOrder::query()->firstOrFail();
        $order->update([
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Paid,
            'payment_proof_path' => 'ithings/payment-proofs/asli.png',
        ]);

        // M5-02: Paid order proof cannot be overwritten
        $this->post(route('frontpage.ithings.track.payment-proof', $order->order_code), [
            'payment_proof' => UploadedFile::fake()->createWithContent('palsu.png', $png),
        ])->assertSessionHasErrors('payment_proof');
        $this->assertSame('ithings/payment-proofs/asli.png', $order->fresh()->payment_proof_path);

        // M5-03: Paid (even if Pending) order cannot be cancelled/deleted by buyer
        $this->post(route('frontpage.ithings.order.cancel', $order->order_code))
            ->assertSessionHasErrors('order');
        $this->assertDatabaseHas('ithings_orders', ['id' => $order->id]);
    }

    public function test_m5_04_admin_reopen_rejects_insufficient_stock_and_exhausted_promo(): void
    {
        $promo = IthingsPromo::query()->create([
            'code' => 'SATU10',
            'name' => 'Satu Kali',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_subtotal' => 50000,
            'max_uses' => 1,
            'used_count' => 0,
            'max_uses_per_buyer' => 1,
            'buyer_type_restriction' => 'all',
            'is_active' => true,
        ]);

        $this->post(route('frontpage.ithings.checkout.store'), $this->payload([
            'idempotency_key' => 'm5-04-a',
            'promo_code' => 'SATU10',
            'items' => [['product_id' => $this->product->id, 'quantity' => 4]],
        ]))->assertRedirect();
        $order1 = IthingsOrder::query()->firstOrFail();

        $this->asActor($this->admin)->put(route('dashboard.admin.ithings-orders.update', $order1), [
            'status' => IthingsOrderStatus::Cancelled->value,
            'payment_status' => IthingsPaymentStatus::Unpaid->value,
        ])->assertRedirect();

        $this->flushSession();
        $this->post(route('frontpage.ithings.checkout.store'), $this->payload([
            'idempotency_key' => 'm5-04-b',
            'buyer_whatsapp' => '085555555555',
            'promo_code' => 'SATU10',
            'items' => [['product_id' => $this->product->id, 'quantity' => 5]],
        ]))->assertRedirect();

        // Re-opening cancelled order1 fails because stock=0 & promo exhausted
        $this->asActor($this->admin)->put(route('dashboard.admin.ithings-orders.update', $order1), [
            'status' => IthingsOrderStatus::Confirmed->value,
            'payment_status' => IthingsPaymentStatus::Paid->value,
        ])->assertSessionHasErrors('status');

        $this->assertSame(IthingsOrderStatus::Cancelled, $order1->fresh()->status);
        $this->assertSame(0, $this->product->fresh()->stock);
        $this->assertSame(1, $promo->fresh()->used_count);
    }

    public function test_m5_05_m5_06_m5_07_m5_08_hardening(): void
    {
        // M5-05: checkPromo returns identical generic message for missing vs restricted promo
        IthingsPromo::query()->create([
            'code' => 'RAHASIA50',
            'name' => 'Rahasia',
            'discount_type' => 'percent',
            'discount_value' => 50,
            'min_subtotal' => 999000,
            'max_uses' => 5,
            'used_count' => 0,
            'max_uses_per_buyer' => 1,
            'buyer_type_restriction' => 'ti',
            'is_active' => true,
        ]);

        $res = $this->postJson(route('frontpage.ithings.promo.check'), [
            'promo_code' => 'RAHASIA50',
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertStatus(422);
        $this->assertSame(IthingsPromoService::GENERIC_INVALID_MESSAGE, $res->json('message'));

        // M5-06: max 3 active unpaid Pending orders per WhatsApp number
        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('frontpage.ithings.checkout.store'), $this->payload([
                'idempotency_key' => "unpaid-{$i}",
            ]))->assertRedirect();
        }
        $this->post(route('frontpage.ithings.checkout.store'), $this->payload([
            'idempotency_key' => 'unpaid-4',
        ]))->assertSessionHasErrors('buyer_whatsapp');

        // M5-07: ?wa= query auth disabled; no-store & no-referrer headers present
        $order = IthingsOrder::query()->firstOrFail();
        $this->flushSession();
        $this->get(route('frontpage.ithings.order.success', ['orderCode' => $order->order_code, 'wa' => '7890']))
            ->assertRedirect(route('frontpage.ithings.track', ['order_code' => $order->order_code]));

        $trackRes = $this->get(route('frontpage.ithings.track'));
        $trackRes->assertOk();
        $this->assertStringContainsString('no-store', (string) $trackRes->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $trackRes->headers->get('Referrer-Policy'));

        // M5-08: invalid payment_method rejected; batch/category in use cannot be deleted
        $this->asActor($this->admin)->put(route('dashboard.admin.ithings-orders.update', $order), [
            'status' => IthingsOrderStatus::Pending->value,
            'payment_status' => IthingsPaymentStatus::Unpaid->value,
            'payment_method' => 'bypass-prune',
        ])->assertSessionHasErrors('payment_method');

        $batch = IthingsBatch::query()->create(['name' => 'Batch 1', 'slug' => 'batch-1', 'is_active' => true]);
        $order->update(['batch_id' => $batch->id]);
        $this->asActor($this->admin)->delete(route('dashboard.admin.ithings-batches.destroy', $batch))
            ->assertRedirect();
        $this->assertDatabaseHas('ithings_batches', ['id' => $batch->id]);

        $this->asActor($this->admin)->delete(route('dashboard.admin.ithings-categories.destroy', $this->category))
            ->assertRedirect();
        $this->assertDatabaseHas('ithings_categories', ['id' => $this->category->id]);
    }
}
