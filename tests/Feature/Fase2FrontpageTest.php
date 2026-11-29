<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Proker;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
