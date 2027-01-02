<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardViewsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_fixed_admin_dashboard_views_render_non_empty_html(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Audit',
            'email' => 'admin.audit@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.users.index'))
            ->assertOk()
            ->assertSee('Keanggotaan')
            ->assertSee('Ekspor Data (Pengurus)');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.prokers.index'))
            ->assertOk()
            ->assertSee('Program Kerja');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.divisions.create'))
            ->assertOk()
            ->assertSee('Tambah Divisi')
            ->assertSee('Simpan Divisi');

        $currentPeriod = Period::ensureCurrentYearExists();
        $nextYear = ($currentPeriod->startYear() ?? (int) now()->year) + 1;

        $this->actingAs($admin)
            ->get(route('dashboard.admin.periods.index'))
            ->assertOk()
            ->assertSee("Siapkan Periode {$nextYear} / ".($nextYear + 1));

        $this->actingAs($admin)
            ->get(route('dashboard.admin.periods.edit', $currentPeriod))
            ->assertOk()
            ->assertSee('Edit Kabinet Periode')
            ->assertSee('Nama Periode (Otomatis)');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.posts.create'))
            ->assertOk()
            ->assertSee('post-import-panel')
            ->assertSee('btn-import-gdocs')
            ->assertSee('docx-dropzone');
    }

    public function test_pengurus_dashboard_renders_non_empty_html(): void
    {
        $pengurus = User::query()->create([
            'name' => 'Pengurus Audit',
            'email' => 'pengurus.audit@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Pengurus,
            'is_active' => true,
        ]);

        $this->actingAs($pengurus)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Dashboard Pengurus')
            ->assertSee('Pengurus Audit')
            ->assertSee('Rapat Terdekat')
            ->assertSee('Jobdesk Aktif Saya');
    }
}
