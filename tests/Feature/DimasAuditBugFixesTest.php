<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\Division;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use App\Services\IthingsSettingsService;
use App\Services\SimpleXlsxExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DimasAuditBugFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_xlsx_export_strips_illegal_xml_control_characters_and_handles_unknown_types(): void
    {
        $service = app(SimpleXlsxExportService::class);
        $response = $service->download(
            'audit-test.xlsx',
            "Sheet\x00Test",
            "Heading \x0B With Control",
            ["Meta \x08 Line"],
            ['Nama', 'Catatan'],
            [
                ["Budi\x00\x07Santoso", ['value' => "Halo\x1FDunia", 'type' => 'unknown_type']],
            ],
            null
        );

        ob_start();
        $response->sendContent();
        $binary = (string) ob_get_clean();
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_audit_');
        file_put_contents($tmp, $binary);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);

        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmp);

        // Must parse cleanly as valid XML 1.0 without control character errors
        $this->assertNotFalse(simplexml_load_string($sheetXml));
        $this->assertNotFalse(simplexml_load_string($workbookXml));
        $this->assertStringContainsString('BudiSantoso', $sheetXml);
        $this->assertStringContainsString('HaloDunia', $sheetXml);
        $this->assertStringContainsString('<autoFilter ref="A4:B5"/>', $sheetXml);
    }

    public function test_admin_and_pengurus_dashboard_cards_link_to_authorized_routes(): void
    {
        $this->seed();

        $admin = User::query()->create([
            'name' => 'Admin Audit Card',
            'email' => 'admin.card@example.com',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.index'))
            ->assertOk()
            ->assertSee(route('dashboard.admin.prokers.index'))
            ->assertDontSee(route('dashboard.pengurus.prokers.index'));

        $period = Period::ensureCurrentYearExists();
        $div = Division::query()->firstOrCreate(['slug' => 'psdm-audit'], ['name' => 'PSDM Audit']);
        $pengurus = User::query()->create([
            'name' => 'Pengurus Biasa',
            'nim' => '242410102099',
            'email' => '242410102099@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $pengurus->id,
            'division_id' => $div->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $this->actingAs($pengurus)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('dashboard.plotting.index').'"', false)
            ->assertDontSee('href="'.route('dashboard.publications.index').'"', false);
    }

    public function test_ithings_checkout_preview_enforces_cumulative_stock_and_place_draft_checks_store_open(): void
    {
        $category = IthingsCategory::query()->create([
            'name' => 'Apparel Audit',
            'slug' => 'apparel-audit',
        ]);

        $product = IthingsProduct::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Ready Audit',
            'slug' => 'kaos-ready-audit',
            'price' => 50000,
            'order_type' => 'ready',
            'stock' => 3,
            'status' => true,
            'variants' => ['M', 'L'],
        ]);

        // Cumulative qty across two variants (2 + 2 = 4 > stock 3) must fail in checkoutPreview
        $this->post(route('frontpage.ithings.checkout.preview'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Pembeli Uji',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'uji@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'items' => [
                ['product_id' => $product->id, 'variant' => 'M', 'quantity' => 2],
                ['product_id' => $product->id, 'variant' => 'L', 'quantity' => 2],
            ],
        ])->assertSessionHasErrors('items');

        // Valid preview creates pending checkout session, then admin closes store
        $this->post(route('frontpage.ithings.checkout.preview'), [
            'buyer_type' => 'ti',
            'buyer_name' => 'Pembeli Uji',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'uji@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'items' => [
                ['product_id' => $product->id, 'variant' => 'M', 'quantity' => 1],
            ],
        ])->assertRedirect(route('frontpage.ithings.payment'));

        app(IthingsSettingsService::class)->update([
            'is_open' => false,
            'whatsapp_number' => '6289503739107',
            'cp_name' => 'Admin iThings',
        ]);

        $this->post(route('frontpage.ithings.payment.place'))
            ->assertRedirect(route('frontpage.ithings.checkout'))
            ->assertSessionHasErrors('store');

        $this->assertEquals(0, IthingsOrder::query()->count());
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_ithings_track_page_renders_deferred_payment_proof_upload_form(): void
    {
        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-TRACK-9001',
            'buyer_name' => 'Pembeli Track',
            'buyer_whatsapp' => '6281234567890',
            'delivery_method' => 'pickup',
            'payment_method' => 'qris',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        $this->post(route('frontpage.ithings.track.lookup'), [
            'order_code' => $order->order_code,
            'wa_last4' => '7890',
        ])
            ->assertOk()
            ->assertSee(route('frontpage.ithings.track.payment-proof', $order->order_code))
            ->assertSee('Unggah Bukti');
    }

    public function test_public_forms_allow_same_idempotency_key_across_different_forms(): void
    {
        $formA = CustomForm::query()->create([
            'title' => 'Form Audit A',
            'slug' => 'form-audit-a',
            'is_active' => true,
        ]);
        $formA->fields()->create([
            'label' => 'Nama',
            'type' => 'short_text',
            'is_required' => true,
            'order' => 1,
        ]);

        $formB = CustomForm::query()->create([
            'title' => 'Form Audit B',
            'slug' => 'form-audit-b',
            'is_active' => true,
        ]);
        $formB->fields()->create([
            'label' => 'Nama',
            'type' => 'short_text',
            'is_required' => true,
            'order' => 1,
        ]);

        $sharedKey = 'shared-idem-key-123456';

        $this->post(route('frontpage.forms.submit', $formA->slug), [
            'idempotency_key' => $sharedKey,
            'field_'.$formA->fields()->first()->id => 'Budi',
        ])->assertRedirect(route('frontpage.forms.show', $formA->slug));

        $this->post(route('frontpage.forms.submit', $formB->slug), [
            'idempotency_key' => $sharedKey,
            'field_'.$formB->fields()->first()->id => 'Siti',
        ])->assertRedirect(route('frontpage.forms.show', $formB->slug));

        $this->assertEquals(1, $formA->submissions()->count());
        $this->assertEquals(1, $formB->submissions()->count());
    }

    public function test_short_url_blocks_forgot_password_reset_password_and_vendors_prefixes(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin ShortUrl',
            'email' => 'admin.short@example.com',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        foreach (['forgot-password', 'reset-password/abc', 'vendors/lib'] as $reservedCode) {
            $this->actingAs($admin)
                ->post(route('dashboard.admin.short-urls.store'), [
                    'code' => $reservedCode,
                    'original_url' => 'https://example.com/target',
                ])
                ->assertSessionHasErrors('code');
        }
    }

    public function test_admin_can_update_and_remove_user_from_specific_period_without_deleting_account(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Periode',
            'email' => 'admin.period@example.com',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $period25 = Period::query()->create([
            'name' => 'HIMATIF Periode 2025 / 2026',
            'slug' => '2025-2026',
            'is_active' => false,
        ]);
        $period26 = Period::query()->create([
            'name' => 'HIMATIF Periode 2026 / 2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $bph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'bph', 'is_bph' => true]);
        $kominfo = Division::query()->create(['name' => 'Kominfo', 'slug' => 'kominfo']);
        $medfo = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'medfo', 'parent_id' => $kominfo->id]);

        $pengurus = User::query()->create([
            'name' => 'Aulia Uji',
            'nim' => '242410102077',
            'email' => '242410102077@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        $pa25 = PeriodUser::query()->create([
            'period_id' => $period25->id,
            'user_id' => $pengurus->id,
            'division_id' => $bph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);
        $pa26 = PeriodUser::query()->create([
            'period_id' => $period26->id,
            'user_id' => $pengurus->id,
            'division_id' => $medfo->id,
            'position' => DivisionPosition::Anggota,
        ]);

        // Index filtered by period shows tree-indented subdivision & quick "Keluarkan" button
        $this->actingAs($admin)
            ->get(route('dashboard.admin.users.index', ['period_id' => $period25->id]))
            ->assertOk()
            ->assertSee('data-subdivision="1"', false)
            ->assertSee('↳ Media Informasi')
            ->assertSee('Keluarkan');

        // Edit page lists historical period assignments and allows updating position for a past period
        $this->actingAs($admin)
            ->post(route('dashboard.admin.users.period-assignments.store', $pengurus), [
                'period_id' => $period25->id,
                'division_id' => $bph->id,
                'position' => DivisionPosition::Sekretaris->value,
            ])
            ->assertRedirect(route('dashboard.admin.users.edit', $pengurus));

        $this->assertEquals(DivisionPosition::Sekretaris, $pa25->fresh()->position);

        // Removing user from period 2025/2026 preserves user account and 2026/2027 assignment
        $this->actingAs($admin)
            ->delete(route('dashboard.admin.users.period-assignments.destroy', [$pengurus, $pa25]))
            ->assertRedirect();

        $this->assertDatabaseMissing('period_user', ['id' => $pa25->id]);
        $this->assertDatabaseHas('period_user', ['id' => $pa26->id]);
        $this->assertDatabaseHas('users', ['id' => $pengurus->id]);
    }
}
