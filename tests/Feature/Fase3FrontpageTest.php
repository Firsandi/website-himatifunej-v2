<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\StudentStatus;
use App\Models\Category;
use App\Models\Division;
use App\Models\IthingsCategory;
use App\Models\IthingsProduct;
use App\Models\NimRecord;
use App\Models\Post;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Fase3FrontpageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_berita_index_and_detail_only_show_published_posts(): void
    {
        $category = Category::query()->first();

        $published = Post::query()->create([
            'category_id' => $category?->id,
            'title' => 'Pelantikan Pengurus Baru',
            'slug' => 'pelantikan-pengurus-baru',
            'body' => '<p>Selamat kepada pengurus baru HIMATIF.</p>',
            'status' => PostStatus::Published,
            'published_at' => now(),
        ]);

        $draft = Post::query()->create([
            'category_id' => $category?->id,
            'title' => 'Berita Internal Draft',
            'slug' => 'berita-internal-draft',
            'body' => '<p>Belum terbit.</p>',
            'status' => PostStatus::Draft,
        ]);

        $this->get('/berita')
            ->assertOk()
            ->assertSee('Pelantikan Pengurus Baru')
            ->assertDontSee('Berita Internal Draft');

        $this->get('/berita?q=Pelantikan')
            ->assertOk()
            ->assertSee('Pelantikan Pengurus Baru');

        $this->get('/berita/'.$published->slug)
            ->assertOk()
            ->assertSee('Pelantikan Pengurus Baru');

        $this->get('/berita/'.$draft->slug)->assertNotFound();
    }

    public function test_ithings_catalog_and_detail_work(): void
    {
        $category = IthingsCategory::query()->first();

        $product = IthingsProduct::query()->create([
            'category_id' => $category->id,
            'name' => 'Jaket HIMATIF 2026',
            'slug' => 'jaket-himatif-2026',
            'price' => 175000,
            'size' => 'M, L, XL',
            'description' => 'Jaket resmi HIMATIF.',
            'status' => true,
        ]);

        $this->get('/ithings')
            ->assertOk()
            ->assertSee('Jaket HIMATIF 2026')
            ->assertSee('Rp 175.000');

        $this->get('/ithings/'.$product->slug)
            ->assertOk()
            ->assertSee('Jaket HIMATIF 2026')
            ->assertSee('M, L, XL');
    }

    public function test_nim_checker_searches_by_nim_and_name(): void
    {
        NimRecord::query()->create([
            'nim' => '232410102001',
            'name' => 'Budi Santoso',
            'angkatan' => '2023',
            'status' => StudentStatus::Aktif,
        ]);

        $this->get('/nim-checker')->assertOk()->assertDontSee('Budi Santoso');

        $this->get('/nim-checker?q=232410102001')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('232410102001');

        $this->get('/nim-checker?q=Santoso')
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_proker_card_shows_owning_division_instead_of_first_committee_sie(): void
    {
        $division = Division::query()->firstOrCreate(
            ['slug' => 'penelitian-dan-pengembangan'],
            ['name' => 'Penelitian dan Pengembangan', 'short_name' => 'LITBANG', 'is_active' => true]
        );
        $sie = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sekretaris-test-proker-badge'],
            ['name' => 'Sekretaris', 'is_active' => true]
        );
        $proker = Proker::query()->create([
            'name' => 'DIESGREET TEST',
            'slug' => 'diesgreet-test',
            'division_id' => $division->id,
            'status' => true,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $sie->id,
            'name' => 'Panitia Sekretaris',
            'nim' => '242410102099',
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $this->get('/proker')
            ->assertOk()
            ->assertSee('DIESGREET TEST')
            ->assertSee('LITBANG')
            ->assertDontSee('>Sekretaris<', false);
    }
}
