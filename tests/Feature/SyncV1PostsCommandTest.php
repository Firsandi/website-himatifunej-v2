<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncV1PostsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function setUpV1SqliteConnection(): void
    {
        Config::set('database.connections.v1_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        DB::purge('v1_test');

        Schema::connection('v1_test')->create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        Schema::connection('v1_test')->create('posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->string('photo')->nullable();
            $table->longText('body')->nullable();
            $table->string('status')->default('1');
            $table->string('is_featured')->default('0');
            $table->timestamps();
        });
    }

    public function test_dry_run_and_sync_only_imports_missing_v1_categories_and_posts_without_overwriting_v2(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('photo/existing.jpg', 'img');

        $this->setUpV1SqliteConnection();

        $author = User::factory()->create();

        $existingCategory = Category::query()->create([
            'name' => 'Teknologi',
            'slug' => 'teknologi',
        ]);

        $existingPost = Post::query()->create([
            'user_id' => $author->id,
            'category_id' => $existingCategory->id,
            'title' => 'Judul Versi V2 Yang Sudah Diedit',
            'slug' => 'berita-lama',
            'photo' => 'photo/existing.jpg',
            'body' => '<p>Konten V2</p>',
            'status' => PostStatus::Published,
            'is_featured' => false,
            'published_at' => '2026-11-22 09:45:45',
        ]);

        DB::connection('v1_test')->table('categories')->insert([
            ['id' => $existingCategory->id, 'name' => 'Teknologi', 'slug' => 'teknologi'],
            ['id' => 99, 'name' => 'Prestasi Baru', 'slug' => 'prestasi-baru'],
        ]);

        DB::connection('v1_test')->table('posts')->insert([
            [
                'id' => $existingPost->id,
                'user_id' => $author->id,
                'category_id' => $existingCategory->id,
                'title' => 'Judul Lama V1',
                'slug' => 'berita-lama',
                'photo' => 'photo/existing.jpg',
                'body' => '<p>Konten V1</p>',
                'status' => '1',
                'is_featured' => '0',
                'created_at' => '2026-11-22 09:45:45',
                'updated_at' => '2026-12-31 10:00:00',
            ],
            [
                'id' => 323,
                'user_id' => $author->id,
                'category_id' => 99,
                'title' => 'Berita Baru Desember 2026',
                'slug' => 'berita-baru-desember-2026',
                'photo' => 'photo/berita-baru-323.jpg',
                'body' => '<p>Isi berita baru</p>',
                'status' => '1',
                'is_featured' => '1',
                'created_at' => '2026-12-20 12:00:00',
                'updated_at' => '2026-12-20 12:00:00',
            ],
            [
                'id' => 324,
                'user_id' => 999999,
                'category_id' => $existingCategory->id,
                'title' => 'Draft Berita V1',
                'slug' => 'draft-berita-v1',
                'photo' => null,
                'body' => '<p>Draft</p>',
                'status' => '0',
                'is_featured' => '0',
                'created_at' => '2026-12-25 08:00:00',
                'updated_at' => '2026-12-25 08:00:00',
            ],
        ]);

        // 1. Dry-run: must not write anything to V2
        $this->artisan('himatif:sync-v1-posts', [
            '--connection' => 'v1_test',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('Kategori baru=1 | Berita baru=2 | Berita diperbarui=0 | Dilewati (sudah ada)=1')
            ->expectsOutputToContain('photo/berita-baru-323.jpg')
            ->assertExitCode(0);

        $this->assertSame(1, Post::query()->count());
        $this->assertSame(1, Category::query()->count());

        // 2. Real run: imports missing categories & posts, skips existing V2 post
        $this->artisan('himatif:sync-v1-posts', [
            '--connection' => 'v1_test',
        ])
            ->expectsOutputToContain('Kategori baru=1 | Berita baru=2 | Berita diperbarui=0 | Dilewati (sudah ada)=1')
            ->assertExitCode(0);

        $this->assertSame(2, Category::query()->count());
        $this->assertSame(3, Post::query()->count());

        $existingPost->refresh();
        $this->assertSame('Judul Versi V2 Yang Sudah Diedit', $existingPost->title);

        $newPublished = Post::query()->findOrFail(323);
        $this->assertSame('Berita Baru Desember 2026', $newPublished->title);
        $this->assertSame(PostStatus::Published, $newPublished->status);
        $this->assertTrue($newPublished->is_featured);
        $this->assertSame(99, $newPublished->category_id);
        $this->assertSame($author->id, $newPublished->user_id);

        $newDraft = Post::query()->findOrFail(324);
        $this->assertSame(PostStatus::Draft, $newDraft->status);
        $this->assertNull($newDraft->user_id);
        $this->assertNull($newDraft->published_at);

        // 3. Re-running is idempotent
        $this->artisan('himatif:sync-v1-posts', [
            '--connection' => 'v1_test',
        ])
            ->expectsOutputToContain('Kategori baru=0 | Berita baru=0 | Berita diperbarui=0 | Dilewati (sudah ada)=3')
            ->assertExitCode(0);
    }

    public function test_update_existing_flag_updates_only_when_v1_is_newer(): void
    {
        Storage::fake('public');
        $this->setUpV1SqliteConnection();

        $cat = Category::query()->create(['name' => 'Umum', 'slug' => 'umum']);

        $post = Post::query()->create([
            'category_id' => $cat->id,
            'title' => 'Judul Lama',
            'slug' => 'post-update-test',
            'body' => '<p>Lama</p>',
            'status' => PostStatus::Published,
            'is_featured' => false,
            'published_at' => '2026-11-01 08:00:00',
        ]);
        $post->timestamps = false;
        $post->updated_at = '2026-11-10 08:00:00';
        $post->save();

        DB::connection('v1_test')->table('categories')->insert([
            ['id' => $cat->id, 'name' => 'Umum', 'slug' => 'umum'],
        ]);

        DB::connection('v1_test')->table('posts')->insert([
            [
                'id' => $post->id,
                'user_id' => null,
                'category_id' => $cat->id,
                'title' => 'Judul Terbaru Dari V1',
                'slug' => 'post-update-test',
                'photo' => null,
                'body' => '<p>Baru</p>',
                'status' => '1',
                'is_featured' => '1',
                'created_at' => '2026-11-01 08:00:00',
                'updated_at' => '2026-12-28 08:00:00',
            ],
        ]);

        $this->artisan('himatif:sync-v1-posts', [
            '--connection' => 'v1_test',
            '--update-existing' => true,
        ])
            ->expectsOutputToContain('Berita baru=0 | Berita diperbarui=1 | Dilewati (sudah ada)=0')
            ->assertExitCode(0);

        $post->refresh();
        $this->assertSame('Judul Terbaru Dari V1', $post->title);
        $this->assertTrue($post->is_featured);
    }
}
