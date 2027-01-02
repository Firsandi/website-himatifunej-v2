<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeBphPhotosSettingTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTransparentPng(string $name): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $pngBytes ?: '');
    }

    public function test_homepage_uses_default_bph_photos_and_switches_when_updated_via_site_settings(): void
    {
        Storage::fake('public');

        // 1. Default homepage uses fallback assets
        $this->get('/')
            ->assertOk()
            ->assertSee('img/bagian/hanif.png', false)
            ->assertSee('img/bagian/karin.png', false)
            ->assertSee('img/bagian/arifa.png', false);

        // 2. Admin can upload custom transparent PNGs via JSON (no page refresh)
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.site-settings.index'))
            ->assertOk()
            ->assertSee('Foto BPH Halaman Beranda');

        $response = $this->actingAs($admin)
            ->postJson(route('dashboard.admin.site-settings.home-bph-photos'), [
                'hero_photo' => $this->fakeTransparentPng('ketum-2026.png'),
                'hero_alt' => 'Ketua Umum HIMATIF 2026/2027',
                'activities_photo' => $this->fakeTransparentPng('sekre-2026.png'),
                'vision_mission_photo' => $this->fakeTransparentPng('bendahara-2026.png'),
            ]);

        $response->assertOk()->assertJsonPath('ok', true);

        $photos = SiteSetting::homeBphPhotos();
        $this->assertTrue($photos['hero']['is_custom']);
        $this->assertTrue($photos['activities']['is_custom']);
        $this->assertTrue($photos['vision_mission']['is_custom']);
        Storage::disk('public')->assertExists($photos['hero']['path']);

        // 3. Homepage & Tentang page now render uploaded storage paths
        $this->get('/')
            ->assertOk()
            ->assertSee($photos['hero']['path'], false)
            ->assertSee('Ketua Umum HIMATIF 2026/2027', false)
            ->assertDontSee('img/bagian/hanif.png', false);

        $this->get('/tentang')
            ->assertOk()
            ->assertSee($photos['hero']['path'], false)
            ->assertDontSee('img/hanif.png', false);

        // 4. Resetting a slot deletes the uploaded file and restores default fallback
        $oldHeroPath = $photos['hero']['path'];

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.site-settings.home-bph-photos'), [
                'reset_hero' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('photos.hero.is_custom', false);

        Storage::disk('public')->assertMissing($oldHeroPath);

        $this->get('/')
            ->assertOk()
            ->assertSee('img/bagian/hanif.png', false);
    }

    public function test_regular_pengurus_cannot_update_home_bph_photos(): void
    {
        Storage::fake('public');

        $pengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);

        $this->actingAs($pengurus)
            ->postJson(route('dashboard.admin.site-settings.home-bph-photos'), [
                'hero_photo' => $this->fakeTransparentPng('ketum.png'),
            ])
            ->assertForbidden();
    }
}
