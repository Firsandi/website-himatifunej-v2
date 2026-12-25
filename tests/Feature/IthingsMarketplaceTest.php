<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Mail\IthingsOrderConfirmationMail;
use App\Models\Division;
use App\Models\IthingsBatch;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Models\Period;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\IthingsSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IthingsMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function createPeriodWithDivisions(): array
    {
        $period = Period::query()->create([
            'name' => 'Kabinet 2026',
            'slug' => 'kabinet-2026',
            'is_active' => true,
        ]);

        $bph = Division::query()->create([
            'name' => 'Badan Pengurus Harian',
            'short_name' => 'BPH',
            'slug' => 'bph',
        ]);

        $pemtek = Division::query()->create([
            'name' => 'Pengembangan Teknologi',
            'short_name' => 'PEMTEK',
            'slug' => 'pengembangan-teknologi',
        ]);

        $humas = Division::query()->create([
            'name' => 'Hubungan Masyarakat',
            'short_name' => 'HUMAS',
            'slug' => 'humas',
        ]);

        return compact('period', 'bph', 'pemtek', 'humas');
    }

    private function createUserInDivision(Period $period, Division $division, DivisionPosition $position, UserRole $role = UserRole::Pengurus): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $user->periods()->attach($period->id, [
            'division_id' => $division->id,
            'position' => $position->value,
        ]);

        return $user;
    }

    private function createSampleProduct(array $overrides = []): IthingsProduct
    {
        $category = IthingsCategory::query()->firstOrCreate(
            ['slug' => 'apparel'],
            ['name' => 'Apparel']
        );

        return IthingsProduct::query()->create(array_merge([
            'category_id' => $category->id,
            'name' => 'Kaos HIMATIF',
            'slug' => 'kaos-himatif-'.uniqid(),
            'price' => 100000,
            'size' => 'S, M, L, XL',
            'status' => true,
            'order_type' => 'po',
            'stock' => null,
        ], $overrides));
    }

    public function test_ithings_management_permissions_allow_admin_pemtek_bph_and_committee_only(): void
    {
        $env = $this->createPeriodWithDivisions();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $pemtek = $this->createUserInDivision($env['period'], $env['pemtek'], DivisionPosition::KepalaSubdivisi);
        $bph = $this->createUserInDivision($env['period'], $env['bph'], DivisionPosition::Bendahara);
        $regular = $this->createUserInDivision($env['period'], $env['humas'], DivisionPosition::Anggota);
        $external = User::factory()->create(['role' => UserRole::External, 'is_active' => true, 'must_change_password' => false]);

        $committee = $this->createUserInDivision($env['period'], $env['humas'], DivisionPosition::Anggota);
        $ithingsProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'iThings Merchandise',
            'slug' => 'ithings-merchandise',
            'status' => true,
        ]);
        $prokerDiv = ProkerDivision::query()->create([
            'proker_id' => $ithingsProker->id,
            'name' => 'Operasional',
            'slug' => 'operasional',
        ]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'user_id' => $committee->id,
            'name' => $committee->name,
            'nim' => $committee->nim ?? '242410102099',
            'proker_division_id' => $prokerDiv->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        foreach ([$admin, $pemtek, $bph, $committee] as $allowed) {
            $this->actingAs($allowed)
                ->get(route('dashboard.admin.ithings-orders.index'))
                ->assertOk();
        }

        $this->actingAs($regular)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertForbidden();

        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertRedirect(route('login'));

        // Only Admin / PEMTEK (canManageSystem) can delete orders
        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-TEST-0001',
            'buyer_name' => 'Budi',
            'buyer_whatsapp' => '6281234567890',
            'delivery_method' => 'pickup',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        $this->actingAs($bph)
            ->delete(route('dashboard.admin.ithings-orders.destroy', $order))
            ->assertForbidden();

        $this->actingAs($committee)
            ->delete(route('dashboard.admin.ithings-orders.destroy', $order))
            ->assertForbidden();

        $this->actingAs($pemtek)
            ->delete(route('dashboard.admin.ithings-orders.destroy', $order))
            ->assertRedirect(route('dashboard.admin.ithings-orders.index'));

        $this->assertDatabaseMissing('ithings_orders', ['id' => $order->id]);
    }

    public function test_public_checkout_trusts_server_price_decrements_ready_stock_and_notifies_managers(): void
    {
        Mail::fake();

        $env = $this->createPeriodWithDivisions();
        $pemtek = $this->createUserInDivision($env['period'], $env['pemtek'], DivisionPosition::KepalaSubdivisi);
        $bph = $this->createUserInDivision($env['period'], $env['bph'], DivisionPosition::KetuaUmum);

        $batch = IthingsBatch::query()->create([
            'name' => 'PO Batch 1',
            'slug' => 'po-batch-1',
            'pickup_schedule' => '25-27 Mei 2026',
            'pickup_location' => 'Sekretariat HIMATIF',
            'is_active' => true,
        ]);

        $product = $this->createSampleProduct([
            'name' => 'Lanyard Ready',
            'slug' => 'lanyard-ready',
            'price' => 25000,
            'order_type' => 'ready',
            'stock' => 5,
        ]);

        $response = $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Siti Aminah',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'siti@example.com',
            'buyer_nim' => '242410102001',
            'buyer_angkatan' => '2024',
            'delivery_method' => 'pickup',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant' => 'Default',
                    'quantity' => 2,
                    'price' => 1, // Attempted price tampering (must be ignored)
                ],
            ],
        ]);

        $order = IthingsOrder::query()->firstOrFail();
        $response->assertRedirect(route('frontpage.ithings.order.success', $order->order_code));
        Mail::assertSent(IthingsOrderConfirmationMail::class, fn ($mail) => $mail->hasTo('siti@example.com'));

        $this->assertEquals($batch->id, $order->batch_id);
        $this->assertEquals('6281234567890', $order->buyer_whatsapp);
        $this->assertEquals(50000.0, (float) $order->subtotal);
        $this->assertEquals(50000.0, (float) $order->total_amount);
        $this->assertEquals(3, $product->fresh()->stock);

        $this->assertTrue(PortalNotification::query()->where('user_id', $pemtek->id)->where('type', 'ithings_order_created')->exists());
        $this->assertTrue(PortalNotification::query()->where('user_id', $bph->id)->where('type', 'ithings_order_created')->exists());

        // Missing buyer_email rejected
        $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'umum',
            'buyer_name' => 'Tanpa Email',
            'buyer_whatsapp' => '089876543211',
            'delivery_method' => 'pickup',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('buyer_email');

        // Over-stock purchase rejected
        $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'umum',
            'buyer_name' => 'Andi Luar',
            'buyer_whatsapp' => '089876543210',
            'buyer_email' => 'andi@example.com',
            'delivery_method' => 'shipping',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Kota Surabaya',
            'shipping_district' => 'Tegalsari',
            'shipping_village' => 'Dr. Soetomo',
            'shipping_postal_code' => '60264',
            'shipping_address' => 'Jl. Diponegoro No. 1',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_honeypot_and_closed_store_block_orders(): void
    {
        $product = $this->createSampleProduct();

        // Honeypot filled (silently redirects without creating an order)
        $this->post(route('frontpage.ithings.checkout.store'), [
            'website' => 'https://spam.example',
            'buyer_type' => 'ti',
            'buyer_name' => 'Bot',
            'buyer_whatsapp' => '081234567890',
            'delivery_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect(route('frontpage.ithings.index'));

        app(IthingsSettingsService::class)->update([
            'is_open' => false,
            'whatsapp_number' => '6289503739107',
            'cp_name' => 'Admin iThings',
        ]);

        $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Pembeli',
            'buyer_whatsapp' => '081234567890',
            'delivery_method' => 'pickup',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('store');

        $this->assertEquals(0, IthingsOrder::query()->count());
    }

    public function test_order_success_privacy_tracking_and_private_payment_proof(): void
    {
        Storage::fake('local');

        $env = $this->createPeriodWithDivisions();
        $bph = $this->createUserInDivision($env['period'], $env['bph'], DivisionPosition::Bendahara);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-261221-ABCD',
            'buyer_type' => 'umum',
            'buyer_name' => 'Rina',
            'buyer_whatsapp' => '6281122334455',
            'delivery_method' => 'shipping',
            'shipping_address' => 'Jl. Malioboro 10',
            'shipping_city' => 'Yogyakarta',
            'subtotal' => 150000,
            'total_amount' => 150000,
            'status' => IthingsOrderStatus::Confirmed,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        // Unauthorized visitor without session / wa last4 is redirected to track page
        $this->get(route('frontpage.ithings.order.success', $order->order_code))
            ->assertRedirect(route('frontpage.ithings.track', ['order_code' => $order->order_code]));

        // Wrong last 4 digits fails
        $this->post(route('frontpage.ithings.track.lookup'), [
            'order_code' => $order->order_code,
            'wa_last4' => '9999',
        ])->assertSessionHasErrors('order_code');

        // Correct last 4 digits succeeds
        $this->post(route('frontpage.ithings.track.lookup'), [
            'order_code' => $order->order_code,
            'wa_last4' => '4455',
        ])->assertOk()->assertSee('ITH-261221-ABCD');

        // Upload payment proof (use minimal valid 1x1 PNG to avoid requiring GD)
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('bukti.png', $png);
        $this->post(route('frontpage.ithings.track.payment-proof', $order->order_code), [
            'wa_last4' => '4455',
            'payment_proof' => $file,
        ])->assertRedirect(route('frontpage.ithings.track', ['order_code' => $order->order_code]));

        $order->refresh();
        $this->assertNotNull($order->payment_proof_path);
        Storage::disk('local')->assertExists($order->payment_proof_path);

        // Guest cannot access private payment proof endpoint
        $this->get(route('dashboard.admin.ithings-orders.payment-proof', $order))
            ->assertRedirect();

        // Manager can view payment proof
        $this->actingAs($bph)
            ->get(route('dashboard.admin.ithings-orders.payment-proof', $order))
            ->assertOk();
    }

    public function test_admin_update_recalculates_total_restores_stock_on_cancel_and_exports_csv(): void
    {
        $env = $this->createPeriodWithDivisions();
        $bph = $this->createUserInDivision($env['period'], $env['bph'], DivisionPosition::Sekretaris);

        $product = $this->createSampleProduct([
            'name' => 'Totebag Ready',
            'slug' => 'totebag-ready',
            'price' => 50000,
            'order_type' => 'ready',
            'stock' => 4,
        ]);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-261221-WXYZ',
            'buyer_type' => 'umum',
            'buyer_name' => 'Dedi',
            'buyer_whatsapp' => '6285566778899',
            'delivery_method' => 'shipping',
            'shipping_address' => 'Jl. Sudirman 5',
            'shipping_city' => 'Bandung',
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'total_amount' => 100000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant' => 'Hitam',
            'unit_price' => 50000,
            'quantity' => 2,
            'subtotal' => 100000,
        ]);

        // Update shipping cost & status
        $this->actingAs($bph)
            ->put(route('dashboard.admin.ithings-orders.update', $order), [
                'status' => IthingsOrderStatus::Shipped->value,
                'payment_status' => IthingsPaymentStatus::Paid->value,
                'shipping_cost' => 22000,
                'tracking_number' => 'JP99887766',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertEquals(122000.0, (float) $order->total_amount);
        $this->assertEquals('JP99887766', $order->tracking_number);

        // XLSX exports
        $xlsxRes = $this->actingAs($bph)->get(route('dashboard.admin.ithings-orders.export'));
        $xlsxRes->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxRes->headers->get('content-disposition'));
        $this->assertStringContainsString('ITH-261221-WXYZ', $this->extractXlsxXml($xlsxRes->streamedContent()));

        $recapRes = $this->actingAs($bph)->get(route('dashboard.admin.ithings-orders.export-recap'));
        $recapRes->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $recapRes->headers->get('content-disposition'));
        $this->assertStringContainsString('Totebag Ready', $this->extractXlsxXml($recapRes->streamedContent()));

        // Cancel restores ready stock
        $this->actingAs($bph)
            ->put(route('dashboard.admin.ithings-orders.update', $order), [
                'status' => IthingsOrderStatus::Cancelled->value,
                'payment_status' => IthingsPaymentStatus::Unpaid->value,
                'shipping_cost' => 22000,
            ])
            ->assertRedirect();

        $this->assertEquals(6, $product->fresh()->stock);

        // Quick complete rejected for cancelled order
        $this->actingAs($bph)
            ->patch(route('dashboard.admin.ithings-orders.complete', $order))
            ->assertRedirect();
        $this->assertEquals(IthingsOrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_frontpage_catalog_and_static_routes_do_not_collide_with_slug(): void
    {
        $product = $this->createSampleProduct(['name' => 'Jaket HIMATIF', 'slug' => 'jaket-himatif']);

        $this->get(route('frontpage.ithings.index'))->assertOk()->assertSee('Jaket HIMATIF');
        $this->get(route('frontpage.ithings.checkout'))->assertOk()->assertSee('Form Pemesanan');
        $this->get(route('frontpage.ithings.track'))->assertOk()->assertSee('Status Pesanan iThings');
        $this->get(route('frontpage.ithings.show', $product->slug))->assertOk()->assertSee('Pesan Produk Ini');
    }

    public function test_variant_options_expand_clothing_size_ranges(): void
    {
        $rangeProduct = $this->createSampleProduct(['name' => 'Jacket Range', 'size' => 'S - XXL']);
        $this->assertSame(['S', 'M', 'L', 'XL', 'XXL'], $rangeProduct->variant_options);

        $aliasProduct = $this->createSampleProduct(['name' => 'Kaos 3XL', 'size' => 'M - 3XL']);
        $this->assertSame(['M', 'L', 'XL', 'XXL', 'XXXL'], $aliasProduct->variant_options);

        $nonSizeProduct = $this->createSampleProduct(['name' => 'Stiker', 'size' => '10 - 20 cm, Hitam']);
        $this->assertSame(['10 - 20 cm', 'Hitam'], $nonSizeProduct->variant_options);
    }

    public function test_promo_management_permissions_and_checkout_security(): void
    {
        $env = $this->createPeriodWithDivisions();
        $pemtek = $this->createUserInDivision($env['period'], $env['pemtek'], DivisionPosition::KepalaSubdivisi);
        $bph = $this->createUserInDivision($env['period'], $env['bph'], DivisionPosition::KetuaUmum);
        $committee = $this->createUserInDivision($env['period'], $env['humas'], DivisionPosition::Anggota);

        $ithingsProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'iThings Merch',
            'slug' => 'ithings-merch',
            'status' => true,
        ]);
        $prokerDiv = ProkerDivision::query()->create([
            'proker_id' => $ithingsProker->id,
            'name' => 'Operasional',
            'slug' => 'operasional',
        ]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'user_id' => $committee->id,
            'name' => $committee->name,
            'nim' => $committee->nim ?? '242410102088',
            'proker_division_id' => $prokerDiv->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // Regular committee member CANNOT manage promos (only Admin, PEMTEK, BPH Umum)
        $this->actingAs($committee)->get(route('dashboard.admin.ithings-promos.index'))->assertForbidden();
        $this->actingAs($pemtek)->get(route('dashboard.admin.ithings-promos.index'))->assertOk();
        $this->actingAs($bph)->get(route('dashboard.admin.ithings-promos.index'))->assertOk();

        // Create TI-only percentage promo capped at Rp 25.000, global quota 2, max 1 per buyer
        $this->actingAs($bph)->post(route('dashboard.admin.ithings-promos.store'), [
            'code' => 'earlyti',
            'name' => 'Early Bird TI',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'max_discount' => 25000,
            'min_subtotal' => 50000,
            'max_uses' => 2,
            'max_uses_per_buyer' => 1,
            'buyer_type_restriction' => 'ti',
            'is_active' => 1,
        ])->assertRedirect();

        $promo = IthingsPromo::query()->where('code', 'EARLYTI')->firstOrFail();
        $product = $this->createSampleProduct(['name' => 'Jacket Promo', 'price' => 200000, 'order_type' => 'po']);

        // Non-existent promo returns generic message (anti-enumeration)
        $this->postJson(route('frontpage.ithings.promo.check'), [
            'promo_code' => 'TIDAKADA',
            'buyer_type' => 'ti',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJson(['valid' => false, 'message' => 'Kode promo tidak valid atau tidak memenuhi syarat.']);

        // Umum buyer rejected on TI-only promo
        $this->postJson(route('frontpage.ithings.promo.check'), [
            'promo_code' => 'EARLYTI',
            'buyer_type' => 'umum',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJson(['valid' => false]);

        // Valid TI buyer gets capped discount of 25000 (not 20% of 200000 = 40000)
        $this->postJson(route('frontpage.ithings.promo.check'), [
            'promo_code' => 'EARLYTI',
            'buyer_type' => 'ti',
            'buyer_nim' => '242410102001',
            'buyer_whatsapp' => '081234567890',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 999999]],
        ])->assertOk()->assertJson([
            'valid' => true,
            'subtotal' => 200000,
            'discount' => 25000,
            'net_total' => 175000,
        ]);

        // Checkout applies discount atomically & increments used_count
        Mail::fake();
        $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Mahasiswa TI',
            'buyer_nim' => '242410102001',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'mhs@example.com',
            'delivery_method' => 'pickup',
            'promo_code' => 'EARLYTI',
            'items' => [['product_id' => $product->id, 'variant' => 'L', 'quantity' => 1]],
        ])->assertRedirect();

        $order = IthingsOrder::query()->firstOrFail();
        $this->assertEquals(25000.0, (float) $order->discount_amount);
        $this->assertEquals(175000.0, (float) $order->total_amount);
        $this->assertEquals(1, $promo->fresh()->used_count);

        // Same buyer trying again with 628... format is blocked by max_uses_per_buyer
        $this->post(route('frontpage.ithings.checkout.store'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Mahasiswa TI',
            'buyer_nim' => '242410102099',
            'buyer_whatsapp' => '6281234567890',
            'buyer_email' => 'mhs2@example.com',
            'delivery_method' => 'pickup',
            'promo_code' => 'EARLYTI',
            'items' => [['product_id' => $product->id, 'variant' => 'M', 'quantity' => 1]],
        ])->assertSessionHasErrors('promo_code');

        // Admin updating shipping cost preserves discount_amount
        $this->actingAs($bph)->put(route('dashboard.admin.ithings-orders.update', $order), [
            'status' => IthingsOrderStatus::Confirmed->value,
            'payment_status' => IthingsPaymentStatus::Unpaid->value,
            'shipping_cost' => 15000,
        ])->assertRedirect();
        $this->assertEquals(190000.0, (float) $order->fresh()->total_amount);

        // Cancelling order restores promo used_count
        $this->actingAs($bph)->put(route('dashboard.admin.ithings-orders.update', $order), [
            'status' => IthingsOrderStatus::Cancelled->value,
            'payment_status' => IthingsPaymentStatus::Unpaid->value,
            'shipping_cost' => 15000,
        ])->assertRedirect();
        $this->assertEquals(0, $promo->fresh()->used_count);
    }

    public function test_catalog_sorting_compare_price_sold_count_and_og_meta(): void
    {
        $cheap = $this->createSampleProduct([
            'name' => 'Stiker Pack',
            'slug' => 'stiker-pack',
            'price' => 15000,
            'compare_price' => 25000,
            'badge_label' => 'Terlaris',
            'order_type' => 'ready',
        ]);
        $expensive = $this->createSampleProduct([
            'name' => 'Hoodie HIMATIF',
            'slug' => 'hoodie-himatif',
            'price' => 250000,
            'order_type' => 'po',
        ]);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-SOLD-0001',
            'buyer_name' => 'Pembeli',
            'buyer_whatsapp' => '6281234567890',
            'delivery_method' => 'pickup',
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => IthingsOrderStatus::Confirmed,
            'payment_status' => IthingsPaymentStatus::Paid,
        ]);
        $order->items()->create([
            'product_id' => $cheap->id,
            'product_name' => $cheap->name,
            'unit_price' => 15000,
            'quantity' => 5,
            'subtotal' => 75000,
        ]);

        $this->assertSame(40, $cheap->discount_percent);

        $this->get(route('frontpage.ithings.index', ['sort' => 'price_asc', 'order_type' => 'ready']))
            ->assertOk()
            ->assertSee('Stiker Pack')
            ->assertSee('Terlaris')
            ->assertSee('Terjual 5')
            ->assertViewHas('products', fn ($p) => $p->pluck('name')->all() === ['Stiker Pack']);

        $this->get(route('frontpage.ithings.show', $cheap->slug))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('Hemat 40%')
            ->assertSee('Sudah dipesan 5 pcs');

        $this->assertNotNull($expensive);
    }

    private function extractXlsxXml(string $binary): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmpPath, $binary);

        $zip = new \ZipArchive;
        $opened = $zip->open($tmpPath);
        $this->assertTrue($opened === true, 'Expected valid XLSX zip archive.');

        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml')
            .(string) $zip->getFromName('xl/sharedStrings.xml');

        $zip->close();
        @unlink($tmpPath);

        return $xml;
    }
}
