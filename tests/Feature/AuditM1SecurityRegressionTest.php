<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditM1SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $nim, UserRole $role = UserRole::Pengurus, array $extra = []): User
    {
        return User::query()->create(array_merge([
            'role' => $role,
            'name' => 'Pengguna Uji',
            'nim' => $nim,
            'email' => "{$nim}@mail.unej.ac.id",
            'password' => 'Password123',
            'is_active' => true,
            'must_change_password' => false,
            'password_set_at' => now(),
            'onboarded_at' => now(),
            'year_entry' => (int) now()->year,
        ], $extra));
    }

    private function baseEnv(): array
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF Uji',
            'slug' => (string) now()->year,
            'is_active' => true,
        ]);

        $bph = Division::query()->create([
            'name' => 'Badan Pengurus Harian',
            'slug' => 'badan-pengurus-harian',
            'short_name' => 'BPH',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $pemtek = Division::query()->create([
            'name' => 'Pengembangan Teknologi',
            'slug' => 'pengembangan-teknologi',
            'short_name' => 'PEMTEK',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $psdm = Division::query()->create([
            'name' => 'Pengembangan SDM',
            'slug' => 'psdm',
            'short_name' => 'PSDM',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $siePdd = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'pdd'],
            ['name' => 'SIE PDD', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );
        $sieBph = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 1]
        );

        return compact('period', 'bph', 'pemtek', 'psdm', 'siePdd', 'sieBph');
    }

    public function test_m1_01_external_member_of_ithings_and_pemilu_prokers_is_blocked_from_all_admin_gates(): void
    {
        $env = $this->baseEnv();

        $ithingsProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'iThings Uji',
            'slug' => 'ithings-uji',
            'status' => true,
            'allows_external_committee' => true,
        ]);
        $pemiluProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'Pemilu Uji',
            'slug' => 'pemilu-uji',
            'status' => true,
            'allows_external_committee' => true,
        ]);

        $external = $this->makeUser('990100000011', UserRole::External, ['password_set_at' => null, 'onboarded_at' => null]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $external->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);
        // Simulasi baris korup yang mengangkat External menjadi CO/BPH Proker Pemilu
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'proker_division_id' => $env['sieBph']->id,
            'user_id' => $external->id,
            'name' => $external->name,
            'nim' => $external->nim,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
        ]);

        foreach ([
            'manage-ithings',
            'manage-pemilu',
            'manage-pemilu-full',
            'manage-certificates',
            'manage-forms',
            'manage-short-urls',
            'manage-publication',
            'manage-system',
            'manage-system-critical',
            'manage-plotting',
        ] as $gate) {
            $this->assertFalse($external->fresh()->can($gate), "External tidak boleh lolos gate {$gate}");
        }
        $this->assertFalse($external->fresh()->canManageIthingsSettings());
        $this->assertSame([], $external->fresh()->managedBphProkerIds());

        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.export'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-orders.export-recap'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.ithings-products.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.elections.index'))
            ->assertForbidden();
        $this->actingAs($external)
            ->get(route('dashboard.admin.certificates.index'))
            ->assertForbidden();

        // Positif: pengurus internal resmi di proker iThings tetap bisa mengakses backoffice iThings
        $internal = $this->makeUser('990100000012');
        $internal->periodAssignments()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['psdm']->id,
            'position' => DivisionPosition::Anggota,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $ithingsProker->id,
            'proker_division_id' => $env['siePdd']->id,
            'user_id' => $internal->id,
            'name' => $internal->name,
            'nim' => $internal->nim,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph_proker',
        ]);

        $this->assertTrue($internal->fresh()->can('manage-ithings'));
        $this->flushSession();
        $this->actingAs($internal)
            ->get(route('dashboard.admin.ithings-orders.index'))
            ->assertOk();
    }
}
