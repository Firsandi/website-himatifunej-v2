<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FixedPeriodManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin Periode',
            'email' => 'admin.periode@example.com',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_visiting_periods_index_does_not_auto_recreate_next_year_when_active_period_exists(): void
    {
        $admin = $this->makeAdmin();

        Carbon::setTestNow(Carbon::create(2026, 12, 9));

        $this->actingAs($admin)
            ->get(route('dashboard.admin.periods.index'))
            ->assertOk()
            ->assertSee('HIMATIF PERIODE 2026 / 2027')
            ->assertSee('Siapkan Periode 2027 / 2028');

        $period2026 = Period::query()->where('slug', '2026')->firstOrFail();
        $this->assertSame('HIMATIF PERIODE 2026 / 2027', $period2026->name);
        $this->assertTrue($period2026->is_active);

        // Entering calendar year 2027 while 2026/2027 is still active must NOT auto-create 2027/2028
        Carbon::setTestNow(Carbon::create(2027, 1, 2));

        $this->actingAs($admin)
            ->get(route('dashboard.admin.periods.index'))
            ->assertOk()
            ->assertSee('HIMATIF PERIODE 2026 / 2027')
            ->assertDontSee('HIMATIF PERIODE 2027 / 2028')
            ->assertSee('Siapkan Periode 2027 / 2028');

        $this->assertDatabaseMissing('periods', ['slug' => '2027']);

        // Preparing 2027/2028 manually works, and deleting it keeps it deleted even in year 2027
        $this->actingAs($admin)
            ->post(route('dashboard.admin.periods.store'))
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $period2027 = Period::query()->where('slug', '2027')->firstOrFail();
        $this->assertFalse($period2027->is_active);

        $this->actingAs($admin)
            ->delete(route('dashboard.admin.periods.destroy', $period2027))
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $this->actingAs($admin)
            ->get(route('dashboard.admin.periods.index'))
            ->assertOk()
            ->assertDontSee('HIMATIF PERIODE 2027 / 2028');

        $this->assertDatabaseMissing('periods', ['slug' => '2027']);
        $this->assertTrue($period2026->fresh()->is_active);

        Carbon::setTestNow();
    }

    public function test_one_click_prepare_next_year_ignores_manual_input_and_prevents_duplicates(): void
    {
        $admin = $this->makeAdmin();
        Carbon::setTestNow(Carbon::create(2026, 12, 9));

        $this->actingAs($admin)
            ->post(route('dashboard.admin.periods.store'), [
                'name' => 'HIMATIF PERIODE 2025 / 2026',
                'slug' => '2025',
                'is_active' => 1,
            ])
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $this->assertDatabaseMissing('periods', ['slug' => '2025']);
        $this->assertDatabaseHas('periods', [
            'slug' => '2027',
            'name' => 'HIMATIF PERIODE 2027 / 2028',
            'is_active' => false,
        ]);

        // Second click should not create 2028 or duplicate 2027
        $this->actingAs($admin)
            ->post(route('dashboard.admin.periods.store'))
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $this->assertDatabaseMissing('periods', ['slug' => '2028']);
        $this->assertSame(1, Period::query()->where('slug', '2027')->count());

        Carbon::setTestNow();
    }

    public function test_update_only_changes_cabinet_name_and_locks_name_and_slug(): void
    {
        $admin = $this->makeAdmin();
        Carbon::setTestNow(Carbon::create(2026, 12, 9));

        $period = Period::ensureForYear(2026);

        $this->actingAs($admin)
            ->put(route('dashboard.admin.periods.update', $period), [
                'name' => 'HIMATIF PERIODE 2020 / 2021',
                'slug' => '2020',
                'cabinet_name' => 'Kabinet Sinergi',
                'is_active' => 0,
            ])
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $period->refresh();
        $this->assertSame('HIMATIF PERIODE 2026 / 2027', $period->name);
        $this->assertSame('2026', $period->slug);
        $this->assertSame('Kabinet Sinergi', $period->cabinet_name);
        $this->assertTrue($period->is_active);

        Carbon::setTestNow();
    }

    public function test_super_admin_and_pemtek_can_delete_any_period_while_non_pemtek_is_protected(): void
    {
        $admin = $this->makeAdmin();
        Carbon::setTestNow(Carbon::create(2026, 12, 9));

        $current = Period::ensureForYear(2026);
        $manualDuplicate = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2026 / 2027 (Salah)',
            'slug' => '2026-2027',
            'cabinet_name' => 'Salah Ketik',
            'is_active' => false,
        ]);
        $oldUsed = Period::ensureForYear(2025, activateIfNone: false);

        $division = Division::query()->create(['name' => 'BPH', 'slug' => 'bph']);
        $regularPengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $oldUsed->id,
            'user_id' => $regularPengurus->id,
            'division_id' => $division->id,
        ]);

        // Non-PEMTEK cannot delete active/current/used period
        $this->assertFalse($current->canBeDeleted($regularPengurus));
        $this->assertFalse($oldUsed->canBeDeleted($regularPengurus));

        // Even Super Admin / PEMTEK cannot delete active/current/populated periods (prevents cascade wipe)
        $this->assertFalse($current->canBeDeleted($admin));
        $this->assertFalse($oldUsed->canBeDeleted($admin));
        $this->assertTrue($manualDuplicate->canBeDeleted($admin));

        $this->actingAs($admin)
            ->delete(route('dashboard.admin.periods.destroy', $manualDuplicate))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertDatabaseMissing('periods', ['id' => $manualDuplicate->id]);

        // Deleting active or populated period is rejected and data remains intact
        $this->actingAs($admin)
            ->delete(route('dashboard.admin.periods.destroy', $current))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertDatabaseHas('periods', ['id' => $current->id, 'is_active' => true]);

        $this->actingAs($admin)
            ->delete(route('dashboard.admin.periods.destroy', $oldUsed))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertDatabaseHas('periods', ['id' => $oldUsed->id]);
        $this->assertDatabaseHas('period_user', ['period_id' => $oldUsed->id, 'user_id' => $regularPengurus->id]);

        Carbon::setTestNow();
    }

    public function test_pengurus_auto_deactivates_after_exceeding_three_periods(): void
    {
        $admin = $this->makeAdmin();
        Carbon::setTestNow(Carbon::create(2026, 12, 9));

        $period2026 = Period::ensureForYear(2026);
        $period2027 = Period::ensureForYear(2027, activateIfNone: false);

        $angkatan22 = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '222410101001',
            'is_active' => true,
        ]);
        $angkatan24 = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410101002',
            'is_active' => true,
        ]);
        $angkatan25 = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '252410101003',
            'is_active' => true,
        ]);

        // In active period 2026 (26/27): angkatan 22 (22,23,24 = 3 periods done) auto-deactivates; 24 (24,25,26) & 25 stay active
        $deactivated2026 = User::deactivateExpiredPengurus($period2026);
        $this->assertSame(1, $deactivated2026);
        $this->assertFalse($angkatan22->fresh()->is_active);
        $this->assertTrue($angkatan24->fresh()->is_active);
        $this->assertTrue($angkatan25->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);

        // Activating period 2027 (27/28): angkatan 24 (24,25,26 = 3 periods done) auto-deactivates; 25 stays active
        $this->actingAs($admin)
            ->post(route('dashboard.admin.periods.activate', $period2027))
            ->assertRedirect(route('dashboard.admin.periods.index'));

        $this->assertFalse($angkatan24->fresh()->is_active);
        $this->assertTrue($angkatan25->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);

        Carbon::setTestNow();
    }

    public function test_sync_current_artisan_command_creates_current_year_period(): void
    {
        Carbon::setTestNow(Carbon::create(2028, 1, 1));

        $this->artisan('periods:sync-current')->assertSuccessful();

        $this->assertDatabaseHas('periods', [
            'slug' => '2028',
            'name' => 'HIMATIF PERIODE 2028 / 2029',
            'is_active' => true,
        ]);

        Carbon::setTestNow();
    }

    public function test_admin_can_bulk_transfer_pengurus_across_periods_and_auto_skips_expired(): void
    {
        $admin = $this->makeAdmin();
        $period2025 = Period::ensureForYear(2025, activateIfNone: false);
        $period2026 = Period::ensureForYear(2026);
        $pemtek = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);
        $bph = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);

        $expired23 = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '232410101001', 'is_active' => true, 'name' => 'Senior 23']);
        $lanjut24 = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '242410101002', 'is_active' => true, 'name' => 'Lanjut 24']);
        $tidakLanjut25 = User::factory()->create(['role' => UserRole::Pengurus, 'nim' => '252410101003', 'is_active' => true, 'name' => 'Tidak Lanjut 25']);

        foreach ([$expired23, $lanjut24, $tidakLanjut25] as $u) {
            PeriodUser::query()->create([
                'period_id' => $period2025->id,
                'user_id' => $u->id,
                'division_id' => $pemtek->id,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard.admin.users.transfer', [
                'source_period_id' => $period2025->id,
                'target_period_id' => $period2026->id,
            ]))
            ->assertOk()
            ->assertSee('Lanjut 24')
            ->assertSee('Melewati 3 Periode');

        // Transfer lanjut24 (promoting to BPH) and attempt expired23; exclude tidakLanjut25
        $this->actingAs($admin)
            ->post(route('dashboard.admin.users.transfer.store'), [
                'source_period_id' => $period2025->id,
                'target_period_id' => $period2026->id,
                'user_ids' => [$lanjut24->id, $expired23->id],
                'divisions' => [$lanjut24->id => $bph->id],
                'positions' => [$lanjut24->id => DivisionPosition::KetuaUmum->value],
            ])
            ->assertRedirect(route('dashboard.admin.users.index', ['period_id' => $period2026->id]));

        $this->assertDatabaseHas('period_user', [
            'period_id' => $period2026->id,
            'user_id' => $lanjut24->id,
            'division_id' => $bph->id,
            'position' => DivisionPosition::KetuaUmum->value,
        ]);
        $this->assertTrue($lanjut24->fresh()->is_active);
        $this->assertDatabaseMissing('period_user', [
            'period_id' => $period2026->id,
            'user_id' => $expired23->id,
        ]);
        $this->assertFalse($expired23->fresh()->is_active);
        $this->assertDatabaseMissing('period_user', [
            'period_id' => $period2026->id,
            'user_id' => $tidakLanjut25->id,
        ]);
        // Unchecked pengurus who do not continue are automatically deactivated
        $this->assertFalse($tidakLanjut25->fresh()->is_active);
    }
}
