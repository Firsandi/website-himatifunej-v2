<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Support\FeatureHelpCatalog;
use App\Support\GuideCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideSystemTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Division $divPsdm;

    private Division $divPemtek;

    private Division $divBph;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $this->divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm', 'short_name' => 'PSDM']);
        $this->divPemtek = Division::query()->create(['name' => 'Pengembangan Teknologi', 'slug' => 'pengembangan-teknologi', 'short_name' => 'PEMTEK']);
        $this->divBph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'bph', 'short_name' => 'BPH']);
    }

    public function test_guide_center_renders_clean_structure_without_popular_hero_or_wa_sop_box(): void
    {
        $anggota = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '262410102051',
            'email' => '262410102051@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggota->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $response = $this->actingAs($anggota)
            ->get(route('dashboard.guide.index'))
            ->assertOk()
            ->assertSee('Untuk peran Anda')
            ->assertSee('Tur Halaman Ini')
            ->assertSee('Ulangi tur sambutan beranda')
            ->assertSee('Tersedia tur interaktif')
            ->assertDontSee('Buku Saku Pengurus HIMATIF')
            ->assertDontSee('Semua Dokumentasi')
            ->assertDontSee('Panduan Populer')
            ->assertDontSee('Salin Ringkasan SOP ke WA')
            ->assertDontSee('Sistem &amp; PEMTEK', false);

        // Role shortcuts capped at maximum 3 items
        $roleProfile = $response->viewData('roleProfile');
        $this->assertLessThanOrEqual(3, count($roleProfile['quickTasks']));
    }

    public function test_guide_detail_renders_full_documentation_toc_faq_related_and_contextual_wa_sop(): void
    {
        $anggota = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '262410102052',
            'email' => '262410102052@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggota->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $this->actingAs($anggota)
            ->get(route('dashboard.guide.show', 'sop-publikasi-7-tahap'))
            ->assertOk()
            ->assertSee('SOP 7 Tahap Approval Publikasi')
            ->assertSee('Pengenalan Fitur')
            ->assertSee('Persyaratan &amp; Hak Akses', false)
            ->assertSee('Tutorial Langkah demi Langkah')
            ->assertSee('Catatan Penting')
            ->assertSee('FAQ &amp; Troubleshooting', false)
            ->assertSee('Di Halaman Ini')
            ->assertSee('Artikel Terkait')
            ->assertSee('Salin Ringkasan SOP ke WA');

        // Non-publication article does NOT show WA SOP copy box
        $this->actingAs($anggota)
            ->get(route('dashboard.guide.show', 'akun-pwa-notifikasi'))
            ->assertOk()
            ->assertDontSee('Salin Ringkasan SOP ke WA');
    }

    public function test_guide_detail_hides_feature_cta_when_user_lacks_permission_to_prevent_403(): void
    {
        $anggota = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $anggota->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $bph->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);

        // Regular anggota can read panel-plotting-bph article, but does NOT get the 403-prone action link or walkthrough link
        $this->actingAs($anggota)
            ->get(route('dashboard.guide.show', 'panel-plotting-bph'))
            ->assertOk()
            ->assertDontSee(route('dashboard.plotting.index'))
            ->assertDontSee('Mulai Tur Interaktif');

        // BPH Umum sees both the feature button and interactive tour link
        $this->actingAs($bph)
            ->get(route('dashboard.guide.show', 'panel-plotting-bph'))
            ->assertOk()
            ->assertSee(route('dashboard.plotting.index'))
            ->assertSee('Mulai Tur Interaktif');
    }

    public function test_restricted_system_guide_blocks_regular_anggota_and_allows_pemtek_and_bph(): void
    {
        $anggota = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $pemtek = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $anggota->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $pemtek->id, 'division_id' => $this->divPemtek->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $bph->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);

        $this->actingAs($anggota)
            ->get(route('dashboard.guide.show', 'administrasi-sistem-pemtek'))
            ->assertForbidden();

        $this->actingAs($pemtek)
            ->get(route('dashboard.guide.show', 'administrasi-sistem-pemtek'))
            ->assertOk()
            ->assertSee('Administrasi Sistem, PEMTEK &amp; Pantauan Adopsi', false);

        $this->actingAs($bph)
            ->get(route('dashboard.guide.show', 'administrasi-sistem-pemtek'))
            ->assertOk()
            ->assertSee('Administrasi Sistem, PEMTEK &amp; Pantauan Adopsi', false);
    }

    public function test_unknown_guide_slug_returns_404_and_all_catalog_articles_return_200_for_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard.guide.show', 'tidak-ada-slug-ini'))
            ->assertNotFound();

        foreach (GuideCatalog::articles(true) as $article) {
            $this->actingAs($admin)
                ->get(route('dashboard.guide.show', $article['slug']))
                ->assertOk()
                ->assertSee($article['title']);
        }
    }

    public function test_external_committee_cannot_access_internal_pengurus_guide_routes(): void
    {
        $external = User::factory()->create(['role' => UserRole::External, 'is_active' => true]);
        $proker = Proker::query()->create([
            'period_id' => $this->period->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Proker Eksternal Guide',
            'slug' => 'proker-eksternal-guide',
            'status' => true,
        ]);
        $sieDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara'],
            ['name' => 'SIE Acara', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 1]
        );
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $sieDiv->id,
            'user_id' => $external->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $external->name,
            'nim' => '262410109999',
        ]);

        $this->actingAs($external)
            ->get(route('dashboard.guide.index'))
            ->assertForbidden();

        $this->actingAs($external)
            ->get(route('dashboard.guide.show', 'akun-pwa-notifikasi'))
            ->assertForbidden();
    }

    public function test_forms_page_renders_unified_help_drawer_from_central_catalog(): void
    {
        $anggota = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '262410102059',
            'email' => '262410102059@mail.unej.ac.id',
            'is_active' => true,
        ]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $anggota->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $this->actingAs($anggota)
            ->get(route('dashboard.admin.forms.index'))
            ->assertOk()
            ->assertSee('Cara pakai Formulir')
            ->assertSee('ACC PEMTEK')
            ->assertSee('Panduan lengkap')
            ->assertSee('Mulai tur')
            ->assertSee(route('dashboard.guide.show', 'himatif-forms'))
            ->assertSee('Belum ada formulir. Pilih Form Kosong atau salah satu template di atas untuk membuat formulir pertama Anda.');
    }

    public function test_publications_and_plotting_help_panels_and_catalog_rules(): void
    {
        $bph = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $bph->id,
            'division_id' => $this->divBph->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        // Publications help panel shows original stage numbers 1-2, 3-4, 5, 6, 7 and stage 7 Tayang without arrow roles or jargon
        $this->actingAs($bph)
            ->get(route('dashboard.publications.index'))
            ->assertOk()
            ->assertSee('Cara pakai Publikasi')
            ->assertSee('1-2')
            ->assertSee('3-4')
            ->assertSee('Tayang')
            ->assertSee('22.00 sampai 07.00 WIB')
            ->assertDontSee('CO Humas -> Medsos');

        $pubHelpJson = json_encode(FeatureHelpCatalog::get('publications')) ?: '';
        $this->assertStringNotContainsString('rollback', strtolower($pubHelpJson));
        $this->assertStringNotContainsString('react', strtolower($pubHelpJson));

        // Plotting panel shows helper text for Maks SIE sama and typed RESET confirmation modal
        $this->actingAs($bph)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Cara pakai Panel Plotting')
            ->assertSee('Batas maksimal pengurus memilih SIE yang sama di beberapa proker.')
            ->assertSee('confirm_text', false)
            ->assertSee('Reset Plotting Periode');

        // Every entry in FeatureHelpCatalog adheres to max 2 notes and no arrow role labels
        foreach (FeatureHelpCatalog::all() as $key => $entry) {
            $this->assertLessThanOrEqual(2, count($entry['notes'] ?? []), "Catalog entry {$key} has more than 2 notes.");
            foreach ($entry['steps'] ?? [] as $step) {
                $this->assertNotEmpty($step['title'] ?? '', "Catalog entry {$key} step missing short title.");
                $this->assertNotEmpty($step['text'] ?? '', "Catalog entry {$key} step missing sentence.");
                $this->assertStringNotContainsString('->', (string) ($step['role'] ?? ''), "Catalog entry {$key} has arrow in role badge.");
            }
        }
    }
}
