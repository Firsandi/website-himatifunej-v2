<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\NimRecord;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NimCheckerAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $pemtek;

    protected function setUp(): void
    {
        parent::setUp();

        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $pemtekDiv = Division::query()->create([
            'name' => 'Pengembangan Teknologi',
            'short_name' => 'PEMTEK',
            'slug' => 'pengembangan-teknologi',
            'sort_order' => 1,
        ]);

        $this->pemtek = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410102001',
            'email' => '242410102001@mail.unej.ac.id',
            'is_active' => true,
        ]);

        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $this->pemtek->id,
            'division_id' => $pemtekDiv->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);
    }

    public function test_dashboard_pagination_renders_clean_indonesian_controls_without_raw_translation_keys(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            NimRecord::query()->create([
                'nim' => sprintf('2224101020%02d', $i),
                'name' => "Mahasiswa {$i}",
                'angkatan' => '2022',
                'status' => StudentStatus::Aktif,
            ]);
        }

        $response = $this->actingAs($this->pemtek)
            ->get(route('dashboard.admin.nim-records.index'));

        $response->assertOk()
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertDontSee('pagination.previous')
            ->assertDontSee('pagination.next');
    }

    public function test_nim_checker_supports_angkatan_filter_per_page_and_bulk_status_and_delete(): void
    {
        $r1 = NimRecord::query()->create([
            'nim' => '212410102001',
            'name' => 'Andi 2021',
            'angkatan' => '2021',
            'status' => StudentStatus::Aktif,
        ]);
        $r2 = NimRecord::query()->create([
            'nim' => '212410102002',
            'name' => 'Budi 2021',
            'angkatan' => '2021',
            'status' => StudentStatus::Aktif,
        ]);
        $r3 = NimRecord::query()->create([
            'nim' => '242410102003',
            'name' => 'Citra 2024',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        // Filter by angkatan + PDDikti quick link rendered
        $this->actingAs($this->pemtek)
            ->get(route('dashboard.admin.nim-records.index', ['angkatan' => '2021', 'per_page' => 50]))
            ->assertOk()
            ->assertSee('Andi 2021')
            ->assertSee('Budi 2021')
            ->assertSee('https://pddikti.kemdiktisaintek.go.id/search/212410102001')
            ->assertDontSee('Citra 2024');

        // AJAX single status update without page reload
        $this->actingAs($this->pemtek)
            ->patchJson(route('dashboard.admin.nim-records.update-status', $r3), [
                'status' => StudentStatus::Cuti->value,
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $r3->id,
                'status' => StudentStatus::Cuti->value,
            ]);
        $this->assertSame(StudentStatus::Cuti, $r3->fresh()->status);

        // Reset r3 back to Aktif for bulk test assertion below
        $r3->refresh()->update(['status' => StudentStatus::Aktif]);

        // Bulk status update -> Lulus
        $this->actingAs($this->pemtek)
            ->patch(route('dashboard.admin.nim-records.bulk-status'), [
                'ids' => [$r1->id, $r2->id],
                'status' => StudentStatus::Lulus->value,
            ])
            ->assertRedirect();

        $this->assertSame(StudentStatus::Lulus, $r1->fresh()->status);
        $this->assertSame(StudentStatus::Lulus, $r2->fresh()->status);
        $this->assertSame(StudentStatus::Aktif, $r3->fresh()->status);

        // Bulk destroy
        $this->actingAs($this->pemtek)
            ->delete(route('dashboard.admin.nim-records.bulk-destroy'), [
                'ids' => [$r1->id, $r2->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('nim_records', ['id' => $r1->id]);
        $this->assertDatabaseMissing('nim_records', ['id' => $r2->id]);
        $this->assertDatabaseHas('nim_records', ['id' => $r3->id]);
    }
}
