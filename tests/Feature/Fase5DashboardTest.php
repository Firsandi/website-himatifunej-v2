<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Division;
use App\Models\Period;
use App\Models\Post;
use App\Models\Proker;
use App\Models\User;
use App\Services\PostContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase5DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_login_redirects_by_role_and_blocks_inactive_or_unauthorized_users(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Himatif',
            'email' => 'admin@himatif.test',
            'nim' => '232410102001',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $pengurus = User::query()->create([
            'name' => 'Pengurus Himatif',
            'email' => 'pengurus@himatif.test',
            'nim' => '232410102002',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        $inactive = User::query()->create([
            'name' => 'Alumni Nonaktif',
            'email' => 'inactive@himatif.test',
            'nim' => '232410102003',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Pengurus,
            'is_active' => false,
        ]);

        $this->get('/login')->assertOk();

        // Inactive user cannot log in
        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin logs in and redirects to /dashboard/admin
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard.admin.index'));
        $this->actingAs($admin)->get('/dashboard/admin')->assertOk();

        // Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Pengurus logs in and redirects to /dashboard/pengurus, blocked from /dashboard/admin
        $this->post('/login', [
            'email' => $pengurus->email,
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard.pengurus.index'));

        $this->actingAs($pengurus)->get('/dashboard/pengurus')->assertOk();
        $this->actingAs($pengurus)->get('/dashboard/admin')->assertForbidden();
    }

    public function test_admin_can_manage_periods_divisions_users_prokers_categories_and_posts(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Himatif',
            'email' => 'admin@himatif.test',
            'nim' => '232410102010',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // Periods: create & activate
        $this->post(route('dashboard.admin.periods.store'), [
            'name' => 'Periode 2025/2026',
            'slug' => '2025-2026',
            'cabinet_name' => 'Kabinet Sinergi',
            'is_active' => 1,
        ])->assertRedirect(route('dashboard.admin.periods.index'));

        $period1 = Period::query()->where('slug', '2025-2026')->firstOrFail();
        $this->assertTrue($period1->is_active);

        $period2 = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'cabinet_name' => 'Kabinet Harmoni',
            'is_active' => false,
        ]);

        $this->post(route('dashboard.admin.periods.activate', $period2))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertFalse($period1->fresh()->is_active);
        $this->assertTrue($period2->fresh()->is_active);

        // Divisions
        $this->post(route('dashboard.admin.divisions.store'), [
            'name' => 'MEDIKRAF',
            'full_name' => 'Media Informasi dan Kreatif',
            'description' => 'Divisi media dan publikasi.',
        ])->assertRedirect(route('dashboard.admin.divisions.index'));

        $division = Division::query()->where('name', 'MEDIKRAF')->firstOrFail();

        // Users
        $this->post(route('dashboard.admin.users.store'), [
            'name' => 'Fajar Pratama',
            'email' => 'fajar@himatif.test',
            'nim' => '232410102099',
            'password' => 'password123',
            'role' => UserRole::Pengurus->value,
            'is_active' => 1,
            'period_id' => $period2->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota->value,
        ])->assertRedirect(route('dashboard.admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'fajar@himatif.test']);

        // Prokers
        $this->post(route('dashboard.admin.prokers.store'), [
            'name' => 'IT Expo 2026',
            'division_id' => $division->id,
            'period_id' => $period2->id,
            'description' => 'Pameran teknologi informasi tahunan.',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-03',
            'is_registration_open' => 1,
            'link_registration' => 'https://himatif.test/daftar',
        ])->assertRedirect();

        $proker = Proker::query()->where('name', 'IT Expo 2026')->firstOrFail();
        $this->assertDatabaseHas('prokers', ['id' => $proker->id, 'name' => 'IT Expo 2026']);

        // Categories
        $this->post(route('dashboard.admin.categories.store'), [
            'name' => 'Kegiatan',
        ])->assertRedirect(route('dashboard.admin.categories.index'));

        $category = Category::query()->where('name', 'Kegiatan')->firstOrFail();

        // Posts
        $this->post(route('dashboard.admin.posts.store'), [
            'title' => 'Pelantikan Pengurus Baru',
            'category_id' => $category->id,
            'status' => PostStatus::Published->value,
            'body' => '<p>Pelantikan berjalan lancar.</p>',
            'is_featured' => 1,
        ])->assertRedirect(route('dashboard.admin.posts.index'));

        $post = Post::query()->where('title', 'Pelantikan Pengurus Baru')->firstOrFail();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertStringContainsString('ck-content', $post->body);
    }

    public function test_google_docs_import_and_post_content_normalization(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Himatif',
            'email' => 'admin-docs@himatif.test',
            'nim' => '232410102011',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $fakeDocx = "PK\x03\x04fake-docx-binary-content";

        Http::fake([
            'https://docs.google.com/document/d/abc123XYZ/export?format=docx' => Http::response($fakeDocx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]),
            'https://docs.google.com/document/d/private999/export?format=docx' => Http::response('<html>Login</html>', 403),
        ]);

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.posts.import-gdocs'), [
                'url' => 'https://docs.google.com/document/d/abc123XYZ/edit',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'filename' => 'gdocs-abc123XYZ.docx',
                'docx_base64' => base64_encode($fakeDocx),
            ]);

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.posts.import-gdocs'), [
                'url' => 'https://docs.google.com/document/d/private999/edit',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.posts.import-gdocs'), [
                'url' => 'https://example.com/not-gdocs',
            ])
            ->assertStatus(422);

        // Base64 image extraction without GD
        Storage::fake('public');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $dataUri = 'data:image/png;base64,'.base64_encode($pngBytes);

        $service = app(PostContentService::class);
        $normalized = $service->normalizeBody('<p style="color:red">Halo</p><img src="'.$dataUri.'" alt="dot">');

        $this->assertStringStartsWith('<div class="ck-content">', $normalized);
        $this->assertStringNotContainsString('data:image/png;base64', $normalized);
        $this->assertStringContainsString('/storage/uploads/', $normalized);

        $files = Storage::disk('public')->allFiles('uploads');
        $this->assertCount(1, $files);
    }

    public function test_pengurus_proker_policy_isolates_assigned_and_unassigned_prokers(): void
    {
        $period = Period::query()->create([
            'name' => 'Periode 2026',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $divA = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm']);
        $divB = Division::query()->create(['name' => 'HUMAS', 'slug' => 'humas']);

        $pengurus = User::query()->create([
            'name' => 'Pengurus PSDM',
            'email' => 'psdm@himatif.test',
            'nim' => '232410102050',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        $pengurus->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $divA->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $prokerAllowed = Proker::query()->create([
            'name' => 'LKMM PSDM',
            'slug' => 'lkmm-psdm',
            'division_id' => $divA->id,
            'period_id' => $period->id,
            'description' => 'Initial desc',
        ]);

        $prokerForbidden = Proker::query()->create([
            'name' => 'Company Visit HUMAS',
            'slug' => 'company-visit-humas',
            'division_id' => $divB->id,
            'period_id' => $period->id,
            'description' => 'Other div desc',
        ]);

        $this->actingAs($pengurus);

        $this->get(route('dashboard.pengurus.prokers.index'))
            ->assertOk()
            ->assertSee('LKMM PSDM')
            ->assertDontSee('Company Visit HUMAS');

        $this->get(route('dashboard.pengurus.prokers.edit', $prokerAllowed))->assertOk();
        $this->put(route('dashboard.pengurus.prokers.update', $prokerAllowed), [
            'description' => 'Updated by PSDM',
            'is_registration_open' => 1,
            'link_registration' => 'https://himatif.test/lkmm',
        ])->assertRedirect();

        $this->assertSame('Updated by PSDM', $prokerAllowed->fresh()->description);

        $this->get(route('dashboard.pengurus.prokers.edit', $prokerForbidden))->assertForbidden();
        $this->put(route('dashboard.pengurus.prokers.update', $prokerForbidden), [
            'description' => 'Hacked',
        ])->assertForbidden();
    }
}
