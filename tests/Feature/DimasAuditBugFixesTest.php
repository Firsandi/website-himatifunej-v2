<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\Division;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\DocxToHtmlService;
use App\Services\HtmlSanitizer;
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

    public function test_site_settings_visual_editor_updates_content_preserves_metadata_and_sanitizes_html(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin SiteSetting',
            'email' => 'admin.site@example.com',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $setting = SiteSetting::query()->create([
            'key' => 'header-homepage-audit',
            'group' => 'frontpage',
            'label' => 'Konten Header Beranda',
            'data' => [
                '1-text' => [
                    'name' => 'Judul Header',
                    'type' => 'string',
                    'content' => 'HIMATIF UNEJ',
                ],
                '2-text' => [
                    'name' => 'Deskripsi Header',
                    'type' => 'text',
                    'content' => 'Deskripsi lama.',
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.site-settings.index'))
            ->assertOk()
            ->assertSee('Judul Header')
            ->assertSee('Deskripsi Header')
            ->assertSee('Mode JSON');

        $this->actingAs($admin)
            ->put(route('dashboard.admin.site-settings.update', $setting), [
                'label' => 'Konten Header Beranda',
                'editor_mode' => 'visual',
                'fields' => [
                    '1-text' => 'HIMATIF UNEJ 2026',
                    '2-text' => '<p>Baru</p><script>alert(1)</script>',
                ],
            ])
            ->assertRedirect(route('dashboard.admin.site-settings.index'));

        $fresh = $setting->fresh();
        $this->assertSame('Judul Header', $fresh->data['1-text']['name']);
        $this->assertSame('string', $fresh->data['1-text']['type']);
        $this->assertSame('HIMATIF UNEJ 2026', $fresh->data['1-text']['content']);
        $this->assertStringContainsString('<p>Baru</p>', $fresh->data['2-text']['content']);
        $this->assertStringNotContainsString('<script>', $fresh->data['2-text']['content']);
    }

    public function test_plotting_actions_are_restricted_to_bph_inti_while_bph_umum_is_read_only(): void
    {
        $period = Period::ensureCurrentYearExists();
        $bphDiv = Division::query()->firstOrCreate(['slug' => 'bph-plotting-audit'], ['name' => 'BPH', 'is_bph' => true]);
        $psdmDiv = Division::query()->firstOrCreate(['slug' => 'psdm-plotting-audit'], ['name' => 'PSDM']);

        $ketum = User::query()->create([
            'name' => 'Ketum Audit',
            'nim' => '232410102001',
            'email' => '232410102001@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $ketum->id,
            'division_id' => $bphDiv->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        $kadiv = User::query()->create([
            'name' => 'Kadiv Audit',
            'nim' => '232410102002',
            'email' => '232410102002@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $kadiv->id,
            'division_id' => $psdmDiv->id,
            'position' => DivisionPosition::KepalaDivisi,
        ]);

        // Kadiv (BPH Umum non-Inti): can view plotting in read-only mode, cannot mutate
        $this->actingAs($kadiv)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Mode Pantau')
            ->assertDontSee(route('dashboard.plotting.finalize'))
            ->assertDontSee('Simpan Pengaturan');

        $this->actingAs($kadiv)
            ->put(route('dashboard.plotting.window.update'), [
                'period_id' => $period->id,
                'is_open' => 1,
                'max_same_division' => 2,
                'min_prokers' => 1,
                'max_prokers' => 3,
            ])
            ->assertForbidden();

        $this->actingAs($kadiv)
            ->post(route('dashboard.plotting.finalize'), ['period_id' => $period->id])
            ->assertForbidden();

        // Ketum (BPH Inti): can view full controls and perform plotting actions
        $this->actingAs($ketum)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertDontSee('Mode Pantau')
            ->assertSee('Finalisasi Plotting');

        $this->actingAs($ketum)
            ->put(route('dashboard.plotting.window.update'), [
                'period_id' => $period->id,
                'is_open' => 1,
                'max_same_division' => 2,
                'min_prokers' => 1,
                'max_prokers' => 3,
            ])
            ->assertRedirect();
    }

    public function test_critical_system_actions_are_restricted_to_kasubdiv_pemtek_kadiv_mediatek_and_admin(): void
    {
        $period = Period::ensureCurrentYearExists();
        $mediatek = Division::query()->firstOrCreate(
            ['slug' => 'media-teknologi'],
            ['name' => 'Media & Teknologi', 'short_name' => 'MEDIATEK']
        );
        $pemtekDiv = Division::query()->firstOrCreate(
            ['slug' => 'pengembangan-teknologi'],
            ['name' => 'Pengembangan Teknologi', 'short_name' => 'PEMTEK', 'parent_id' => $mediatek->id]
        );

        $anggotaPemtek = User::query()->create([
            'name' => 'Farah Anggota Pemtek',
            'nim' => '252410102050',
            'email' => '252410102050@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $anggotaPemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $kasubdivPemtek = User::query()->create([
            'name' => 'Kasubdiv Pemtek',
            'nim' => '242410102051',
            'email' => '242410102051@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $kasubdivPemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        $kadivMediatek = User::query()->create([
            'name' => 'Kadiv Mediatek',
            'nim' => '232410102052',
            'email' => '232410102052@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $kadivMediatek->id,
            'division_id' => $mediatek->id,
            'position' => DivisionPosition::KepalaDivisi,
        ]);

        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-CRIT-0001',
            'buyer_name' => 'Pembeli Uji',
            'buyer_whatsapp' => '6281234567890',
            'delivery_method' => 'pickup',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        // Anggota PEMTEK: daily access OK, critical/destructive actions 403
        $this->assertTrue($anggotaPemtek->canManageSystem());
        $this->assertFalse($anggotaPemtek->canManageCriticalSystem());

        $this->actingAs($anggotaPemtek)->get(route('dashboard.admin.periods.index'))->assertOk();
        $this->actingAs($anggotaPemtek)->get(route('dashboard.admin.divisions.index'))->assertOk();
        $this->actingAs($anggotaPemtek)->get(route('dashboard.admin.users.index'))->assertOk();

        $this->actingAs($anggotaPemtek)->post(route('dashboard.admin.periods.store'))->assertForbidden();
        $this->actingAs($anggotaPemtek)->delete(route('dashboard.admin.periods.destroy', $period))->assertForbidden();
        $this->actingAs($anggotaPemtek)->get(route('dashboard.admin.divisions.create'))->assertForbidden();
        $this->actingAs($anggotaPemtek)->get(route('dashboard.admin.users.transfer'))->assertForbidden();
        $this->actingAs($anggotaPemtek)->post(route('dashboard.admin.users.toggle-status', $kasubdivPemtek))->assertForbidden();
        $this->actingAs($anggotaPemtek)->delete(route('dashboard.admin.ithings-orders.destroy', $order))->assertForbidden();

        // Kasubdiv PEMTEK & Kadiv MEDIATEK: allowed on critical actions
        $this->assertTrue($kasubdivPemtek->canManageCriticalSystem());
        $this->assertTrue($kadivMediatek->canManageCriticalSystem());

        $this->actingAs($kasubdivPemtek)->get(route('dashboard.admin.divisions.create'))->assertOk();
        $this->actingAs($kasubdivPemtek)->get(route('dashboard.admin.users.transfer'))->assertOk();
        $this->actingAs($kadivMediatek)->get(route('dashboard.admin.divisions.create'))->assertOk();
        $this->actingAs($kadivMediatek)->delete(route('dashboard.admin.ithings-orders.destroy', $order))->assertRedirect();
    }

    public function test_all_pengurus_can_create_forms_with_privacy_isolation_and_pemtek_acc_for_proker_links(): void
    {
        $period = Period::ensureCurrentYearExists();
        $kominfo = Division::query()->firstOrCreate(['slug' => 'kominfo-form-audit'], ['name' => 'Kominfo']);
        $pemtekDiv = Division::query()->firstOrCreate(
            ['slug' => 'pengembangan-teknologi'],
            ['name' => 'Pengembangan Teknologi', 'parent_id' => $kominfo->id]
        );
        $psdm = Division::query()->firstOrCreate(['slug' => 'psdm-form-audit'], ['name' => 'PSDM']);

        $anggotaPemtek = User::query()->create([
            'name' => 'Anggota Pemtek Biasa',
            'nim' => '232410102009',
            'email' => '232410102009@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $anggotaPemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $pemtekLeader = User::query()->create([
            'name' => 'Kasubdiv Pemtek Reviewer',
            'nim' => '232410102010',
            'email' => '232410102010@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $pemtekLeader->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        $anggotaA = User::query()->create([
            'name' => 'Anggota Biasa A',
            'nim' => '252410102011',
            'email' => '252410102011@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $anggotaA->id,
            'division_id' => $psdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $anggotaB = User::query()->create([
            'name' => 'Anggota Biasa B',
            'nim' => '252410102012',
            'email' => '252410102012@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $anggotaB->id,
            'division_id' => $psdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $proker = Proker::query()->create([
            'name' => 'Seminar TI 2026',
            'slug' => 'seminar-ti-2026',
            'period_id' => $period->id,
            'division_id' => $psdm->id,
            'status' => true,
            'is_timeline_open' => false,
            'timeline' => [],
        ]);
        $sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara-form-audit'],
            ['name' => 'SIE. Acara', 'is_bph_proker' => false]
        );
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $anggotaA->id,
            'proker_division_id' => $sieAcara->id,
            'name' => $anggotaA->name,
            'nim' => $anggotaA->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // 1. Regular pengurus A creates a standalone form (live immediately, no PEMTEK ACC needed)
        $this->actingAs($anggotaA)
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'Form Perizinan Rapat',
                'slug' => 'form-perizinan-rapat',
                'is_active' => 1,
                'fields_json' => json_encode([
                    ['label' => 'Nama', 'type' => 'short_text', 'is_required' => true],
                ]),
            ])
            ->assertRedirect();

        $standalone = CustomForm::query()->where('slug', 'form-perizinan-rapat')->firstOrFail();
        $this->assertNull($standalone->proker_link_status);

        // Privacy isolation: Anggota B cannot view/edit/delete Anggota A's form
        $this->actingAs($anggotaB)
            ->get(route('dashboard.admin.forms.edit', $standalone))
            ->assertForbidden();

        // 2. Anggota A submits a Proker-linked form with proposed timeline -> pending Kasubdiv PEMTEK ACC
        $this->actingAs($anggotaA)
            ->post(route('dashboard.admin.forms.store'), [
                'proker_id' => $proker->id,
                'title' => 'Pendaftaran Seminar TI 2026',
                'slug' => 'daftar-seminar-ti-2026',
                'is_active' => 1,
                'sync_proker_timeline' => 1,
                'proker_is_timeline_open' => 1,
                'proker_timeline_titles' => ['Pendaftaran Dibuka'],
                'proker_timeline_starts' => ['2026-12-26'],
                'proker_timeline_ends' => ['2026-12-30'],
                'fields_json' => json_encode([
                    ['label' => 'Nama Peserta', 'type' => 'short_text', 'is_required' => true],
                ]),
            ])
            ->assertRedirect();

        $prokerForm = CustomForm::query()->where('slug', 'daftar-seminar-ti-2026')->firstOrFail();
        $this->assertSame('pending', $prokerForm->proker_link_status);
        $this->assertNull($proker->fresh()->activeRegistrationForm());
        $this->assertFalse((bool) $proker->fresh()->is_timeline_open);
        $this->assertTrue(
            PortalNotification::query()
                ->where('user_id', $pemtekLeader->id)
                ->where('type', 'form_proker_link_submitted')
                ->exists()
        );
        $this->assertFalse(
            PortalNotification::query()
                ->where('user_id', $anggotaPemtek->id)
                ->where('type', 'form_proker_link_submitted')
                ->exists()
        );

        // Non-PEMTEK & regular Anggota PEMTEK cannot approve
        $this->actingAs($anggotaA)
            ->post(route('dashboard.admin.forms.approve-proker-link', $prokerForm))
            ->assertForbidden();
        $this->actingAs($anggotaPemtek)
            ->post(route('dashboard.admin.forms.approve-proker-link', $prokerForm))
            ->assertForbidden();

        // 3. Kasubdiv PEMTEK approves -> live on public proker page, timeline applied, creator notified & sees copy button
        $this->actingAs($pemtekLeader)
            ->post(route('dashboard.admin.forms.approve-proker-link', $prokerForm))
            ->assertRedirect();

        $this->assertSame('approved', $prokerForm->fresh()->proker_link_status);
        $this->assertSame($prokerForm->id, $proker->fresh()->activeRegistrationForm()?->id);
        $this->assertTrue((bool) $proker->fresh()->is_timeline_open);
        $this->assertCount(1, $proker->fresh()->timeline ?? []);
        $this->assertTrue(
            PortalNotification::query()
                ->where('user_id', $anggotaA->id)
                ->where('type', 'form_proker_link_approved')
                ->exists()
        );

        $this->actingAs($anggotaA)
            ->get(route('dashboard.admin.forms.index'))
            ->assertOk()
            ->assertSee('Tayang di Proker')
            ->assertSee('Salin Link Proker');
    }

    public function test_security_audit_hardening_sanitizer_rbac_bypasses_and_docx_parser(): void
    {
        // 1. HtmlSanitizer blocks data-sanitizer-root XSS bypass and CSS comments/braces
        $sanitizer = app(HtmlSanitizer::class);
        $xssPayload = '<img data-sanitizer-root="1" src="x" onerror="alert(1)"><a data-sanitizer-root="1" href="javascript:alert(1)" style="color: red /* comment */">x</a>';
        $sanitized = $sanitizer->sanitize($xssPayload);
        $this->assertStringNotContainsString('onerror', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
        $this->assertStringNotContainsString('data-sanitizer-root', $sanitized);
        $this->assertStringNotContainsString('/*', $sanitized);

        // 2. RBAC critical-system bypasses closed
        $period = Period::ensureCurrentYearExists();
        $archivePeriod = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2024 / 2025',
            'slug' => '2024-2025-audit-sec',
            'is_active' => false,
        ]);
        $mediatek = Division::query()->firstOrCreate(
            ['slug' => 'media-teknologi'],
            ['name' => 'Media & Teknologi', 'short_name' => 'MEDIATEK']
        );
        $pemtekDiv = Division::query()->firstOrCreate(
            ['slug' => 'pengembangan-teknologi'],
            ['name' => 'Pengembangan Teknologi', 'short_name' => 'PEMTEK', 'parent_id' => $mediatek->id]
        );

        $anggotaPemtek = User::query()->create([
            'name' => 'Anggota Pemtek Audit',
            'nim' => '252410102070',
            'email' => '252410102070@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $anggotaPemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $kasubdivPemtek = User::query()->create([
            'name' => 'Kasubdiv Pemtek Audit',
            'nim' => '242410102071',
            'email' => '242410102071@mail.unej.ac.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $kasubdivPemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);

        // Anggota PEMTEK cannot escalate self via period-assignments.store or users.update
        $this->actingAs($anggotaPemtek)
            ->post(route('dashboard.admin.users.period-assignments.store', $anggotaPemtek), [
                'period_id' => $period->id,
                'division_id' => $pemtekDiv->id,
                'position' => DivisionPosition::KepalaSubdivisi->value,
            ])
            ->assertForbidden();

        $this->actingAs($anggotaPemtek)
            ->put(route('dashboard.admin.users.update', $anggotaPemtek), [
                'name' => $anggotaPemtek->name,
                'nim' => $anggotaPemtek->nim,
                'email' => $anggotaPemtek->email,
                'period_id' => $period->id,
                'division_id' => $pemtekDiv->id,
                'position' => DivisionPosition::KepalaSubdivisi->value,
                'is_active' => 0,
            ])
            ->assertForbidden();

        // Anggota PEMTEK cannot edit Kasubdiv PEMTEK account
        $this->actingAs($anggotaPemtek)
            ->get(route('dashboard.admin.users.edit', $kasubdivPemtek))
            ->assertForbidden();

        // Anggota PEMTEK cannot activate another period via PeriodController::update()
        $this->actingAs($anggotaPemtek)
            ->put(route('dashboard.admin.periods.update', $archivePeriod), [
                'cabinet_name' => 'Kabinet Uji',
                'is_active' => 1,
            ])
            ->assertRedirect();
        $this->assertFalse((bool) $archivePeriod->fresh()->is_active);
        $this->assertTrue((bool) $period->fresh()->is_active);

        // Anggota PEMTEK cannot delete committee members
        $proker = Proker::query()->create([
            'name' => 'Proker Audit Guard',
            'slug' => 'proker-audit-guard',
            'period_id' => $period->id,
            'division_id' => $pemtekDiv->id,
            'status' => true,
        ]);
        $sie = ProkerDivision::query()->firstOrCreate(['slug' => 'sie-audit-sec'], ['name' => 'SIE Audit']);
        $member = ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $kasubdivPemtek->id,
            'proker_division_id' => $sie->id,
            'name' => $kasubdivPemtek->name,
            'nim' => $kasubdivPemtek->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);
        $this->actingAs($anggotaPemtek)
            ->delete(route('dashboard.admin.prokers.committee.destroy', [$proker, $member]))
            ->assertForbidden();

        // 3. DocxToHtmlService rejects DTD/ENTITY XML payloads
        $tmpDocx = tempnam(sys_get_temp_dir(), 'docx_test_');
        $zip = new \ZipArchive;
        $zip->open($tmpDocx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe "bad">]><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>&xxe;</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $docxHtml = app(DocxToHtmlService::class)->convertFile($tmpDocx);
        @unlink($tmpDocx);
        $this->assertSame('', $docxHtml);
    }
}
