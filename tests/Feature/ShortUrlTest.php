<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShortUrlTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin ShortUrl',
            'email' => 'admin.shorturl@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_and_redirect_short_url_with_click_tracking(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('dashboard.admin.short-urls.store'), [
                'title' => 'Oprek HIMATIF 2026',
                'code' => 'oprek2026',
                'original_url' => 'https://example.com/oprek-2026',
                'is_active' => '1',
            ])
            ->assertRedirect(route('dashboard.admin.short-urls.index'));

        $shortUrl = ShortUrl::query()->where('code', 'oprek2026')->firstOrFail();
        $this->assertSame(0, $shortUrl->clicks);

        $this->get('/s/oprek2026')
            ->assertRedirect('https://example.com/oprek-2026');

        $this->assertSame(1, $shortUrl->fresh()->clicks);
    }

    public function test_admin_can_create_short_url_with_auto_generated_code(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('dashboard.admin.short-urls.store'), [
                'original_url' => 'https://example.com/auto',
                'is_active' => '1',
            ])
            ->assertRedirect(route('dashboard.admin.short-urls.index'));

        $shortUrl = ShortUrl::query()->firstOrFail();
        $this->assertSame(6, strlen($shortUrl->code));

        $this->get('/s/'.$shortUrl->code)
            ->assertRedirect('https://example.com/auto');
    }

    public function test_inactive_or_expired_short_url_returns_404(): void
    {
        $inactive = ShortUrl::query()->create([
            'code' => 'nonaktif',
            'original_url' => 'https://example.com/nonaktif',
            'is_active' => false,
        ]);

        $expired = ShortUrl::query()->create([
            'code' => 'kadaluarsa',
            'original_url' => 'https://example.com/expired',
            'is_active' => true,
            'expires_at' => now()->subMinute(),
        ]);

        $this->get('/s/'.$inactive->code)->assertNotFound();
        $this->get('/s/'.$expired->code)->assertNotFound();
    }

    public function test_admin_can_toggle_and_delete_short_url(): void
    {
        $admin = $this->createAdmin();
        $shortUrl = ShortUrl::query()->create([
            'code' => 'hapusme',
            'original_url' => 'https://example.com/delete',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.admin.short-urls.toggle-status', $shortUrl))
            ->assertRedirect(route('dashboard.admin.short-urls.index'));

        $this->assertFalse($shortUrl->fresh()->is_active);

        $this->actingAs($admin)
            ->delete(route('dashboard.admin.short-urls.destroy', $shortUrl))
            ->assertRedirect(route('dashboard.admin.short-urls.index'));

        $this->assertDatabaseMissing('short_urls', ['id' => $shortUrl->id]);
    }

    public function test_short_url_index_renders_qr_code_generator_controls(): void
    {
        $admin = $this->createAdmin();
        ShortUrl::query()->create([
            'title' => 'Poster Seminar',
            'code' => 'seminar/2026',
            'original_url' => 'https://example.com/seminar',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.short-urls.index'))
            ->assertOk()
            ->assertSee('QR Code Short URL')
            ->assertSee('Unduh PNG')
            ->assertSee('Unduh SVG')
            ->assertSee('Logo Tengah QR')
            ->assertSee('shortUrlManager()', false);
    }

    public function test_admin_can_link_short_url_to_proker_for_qr_logo(): void
    {
        $admin = $this->createAdmin();
        $period = Period::query()->create([
            'name' => 'Periode 2026',
            'slug' => 'periode-2026',
            'is_active' => true,
        ]);
        $division = Division::query()->create([
            'name' => 'PEMTEK',
            'slug' => 'pemtek',
        ]);
        $proker = Proker::query()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'name' => 'IT Convert 2026',
            'slug' => 'it-convert-2026',
            'logo' => 'prokers/it-convert.png',
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.admin.short-urls.store'), [
                'title' => 'Pendaftaran IT Convert',
                'code' => 'itc2026',
                'original_url' => 'https://example.com/itc',
                'proker_id' => $proker->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('dashboard.admin.short-urls.index'));

        $shortUrl = ShortUrl::query()->where('code', 'itc2026')->firstOrFail();
        $this->assertSame($proker->id, $shortUrl->proker_id);
        $this->assertStringContainsString('storage/prokers/it-convert.png', (string) $shortUrl->prokerLogoUrl());

        $this->actingAs($admin)
            ->get(route('dashboard.admin.short-urls.index'))
            ->assertOk()
            ->assertSee('IT Convert 2026')
            ->assertSee('storage/prokers/it-convert.png');
    }
}
