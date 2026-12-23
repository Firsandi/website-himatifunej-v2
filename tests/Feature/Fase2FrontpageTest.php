<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Post;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Fase2FrontpageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_homepage_renders_and_hides_draft_posts_in_footer(): void
    {
        Post::query()->create([
            'title' => 'Berita Terbit Resmi',
            'slug' => 'berita-terbit-resmi',
            'body' => '<p>Konten berita resmi.</p>',
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        Post::query()->create([
            'title' => 'Draft Rahasia Tidak Boleh Bocor',
            'slug' => 'draft-rahasia',
            'body' => '<p>Draft.</p>',
            'status' => PostStatus::Draft,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('HIMPUNAN MAHASISWA');
        $response->assertSee('TEKNOLOGI INFORMASI');
        $response->assertSee('Berita Terbit Resmi');
        $response->assertDontSee('Draft Rahasia Tidak Boleh Bocor');
    }

    public function test_about_page_renders(): void
    {
        $response = $this->get('/tentang');

        $response->assertOk();
        $response->assertSee('FILOSOFI LOGO');
        $response->assertSee('STRUKTUR KEPENGURUSAN');
    }

    public function test_pengurus_page_and_period_filter_api_work(): void
    {
        $this->get('/pengurus')->assertOk()->assertSee('DIVISI &amp; PENGURUS', false);

        $response = $this->getJson('/pengurus/filter?year=2025');

        $response->assertOk()
            ->assertJsonPath('requested_year', '2025')
            ->assertJsonStructure(['requested_year', 'data']);
    }

    public function test_archived_period_shows_inactive_pengurus_while_active_period_hides_them(): void
    {
        $activePeriod = Period::query()->where('is_active', true)->firstOrFail();
        $archivedPeriod = Period::query()->where('is_active', false)->firstOrFail();
        $division = Division::query()->whereNull('parent_id')->firstOrFail();

        $inactiveActivePeriodUser = User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Nonaktif Periode Berjalan',
            'email' => 'nonaktif.aktif@mail.unej.ac.id',
            'nim' => '242410102091',
            'password' => Hash::make('Password123'),
            'is_active' => false,
        ]);

        $inactiveArchivedPeriodUser = User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Demisioner Periode Arsip',
            'email' => 'demisioner.arsip@mail.unej.ac.id',
            'nim' => '212410102092',
            'password' => Hash::make('Password123'),
            'is_active' => false,
        ]);

        PeriodUser::query()->create([
            'period_id' => $activePeriod->id,
            'user_id' => $inactiveActivePeriodUser->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
            'sort_order' => 10,
        ]);

        PeriodUser::query()->create([
            'period_id' => $archivedPeriod->id,
            'user_id' => $inactiveArchivedPeriodUser->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
            'sort_order' => 10,
        ]);

        $this->getJson('/pengurus/filter?year='.$activePeriod->slug)
            ->assertOk()
            ->assertDontSee('Nonaktif Periode Berjalan');

        $this->getJson('/pengurus/filter?year='.$archivedPeriod->slug)
            ->assertOk()
            ->assertSee('Demisioner Periode Arsip');
    }

    public function test_proker_list_and_detail_pages_render(): void
    {
        $proker = Proker::query()->create([
            'name' => 'ITEC 2026',
            'slug' => 'itec-2026',
            'description' => '<p>Kompetisi IT tahunan HIMATIF.</p>',
            'status' => true,
            'is_registration_open' => true,
        ]);

        $this->get('/proker')->assertOk()->assertSee('ITEC 2026');
        $this->get('/proker/'.$proker->slug)->assertOk()->assertSee('ITEC 2026');
        $this->get('/proker/'.$proker->id)->assertOk()->assertSee('ITEC 2026');
    }
}
