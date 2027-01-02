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
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProkerTimelineTest extends TestCase
{
    use RefreshDatabase;

    private function env(): array
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF Timeline Uji',
            'slug' => (string) now()->year,
            'is_active' => true,
        ]);

        $bph = Division::query()->create([
            'name' => 'Badan Pengurus Harian', 'slug' => 'badan-pengurus-harian', 'short_name' => 'BPH', 'sort_order' => 1,
        ]);
        $ownerDiv = Division::query()->create([
            'name' => 'Penelitian dan Pengembangan', 'slug' => 'litbang', 'short_name' => 'LITBANG', 'sort_order' => 2,
        ]);
        $otherDiv = Division::query()->create([
            'name' => 'Hubungan Mahasiswa', 'slug' => 'humas', 'short_name' => 'HUMAS', 'sort_order' => 3,
        ]);

        $sieBph = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 1]
        );
        $sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'SIE Acara', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );

        $proker = Proker::query()->create([
            'period_id' => $period->id,
            'division_id' => $ownerDiv->id,
            'name' => 'Seminar Uji',
            'slug' => 'seminar-uji',
            'description' => 'Deskripsi asli',
            'status' => true,
            'is_registration_open' => false,
            'link_registration' => 'https://example.test/asli',
            'is_timeline_open' => false,
            'timeline' => [],
        ]);
        $otherProker = Proker::query()->create([
            'period_id' => $period->id,
            'division_id' => $otherDiv->id,
            'name' => 'Proker Lain',
            'slug' => 'proker-lain',
            'status' => true,
        ]);

        $mkUser = function (string $nim, UserRole $role = UserRole::Pengurus) {
            return User::query()->create([
                'role' => $role,
                'name' => 'User Uji',
                'nim' => $nim,
                'email' => "{$nim}@mail.unej.ac.id",
                'password' => 'Password123',
                'is_active' => true,
                'must_change_password' => false,
                'password_set_at' => now(),
                'onboarded_at' => now(),
                'year_entry' => (int) now()->year,
            ]);
        };

        $bphUmum = $mkUser('990200000001');
        $bphUmum->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $bph->id, 'position' => DivisionPosition::KetuaUmum]);

        $ownerMember = $mkUser('990200000002');
        $ownerMember->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $ownerDiv->id, 'position' => DivisionPosition::Anggota]);

        $bphProker = $mkUser('990200000003');
        $bphProker->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $otherDiv->id, 'position' => DivisionPosition::Anggota]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id, 'proker_division_id' => $sieBph->id, 'user_id' => $bphProker->id,
            'name' => $bphProker->name, 'nim' => $bphProker->nim, 'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan, 'assigned_by' => 'bph',
        ]);

        $coProker = $mkUser('990200000004');
        $coProker->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $otherDiv->id, 'position' => DivisionPosition::Anggota]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id, 'proker_division_id' => $sieAcara->id, 'user_id' => $coProker->id,
            'name' => $coProker->name, 'nim' => $coProker->nim, 'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan, 'assigned_by' => 'bph',
        ]);

        $coOtherProker = $mkUser('990200000005');
        $coOtherProker->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $otherDiv->id, 'position' => DivisionPosition::Anggota]);
        ProkerUser::query()->create([
            'proker_id' => $otherProker->id, 'proker_division_id' => $sieAcara->id, 'user_id' => $coOtherProker->id,
            'name' => $coOtherProker->name, 'nim' => $coOtherProker->nim, 'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan, 'assigned_by' => 'bph',
        ]);

        $regularMember = $mkUser('990200000006');
        $regularMember->periodAssignments()->create(['period_id' => $period->id, 'division_id' => $otherDiv->id, 'position' => DivisionPosition::Anggota]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id, 'proker_division_id' => $sieAcara->id, 'user_id' => $regularMember->id,
            'name' => $regularMember->name, 'nim' => $regularMember->nim, 'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan, 'assigned_by' => 'bph',
        ]);

        $external = $mkUser('990200000007', UserRole::External);
        ProkerUser::query()->create([
            'proker_id' => $proker->id, 'proker_division_id' => $sieAcara->id, 'user_id' => $external->id,
            'name' => $external->name, 'nim' => $external->nim, 'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan, 'assigned_by' => 'external',
        ]);

        return compact('period', 'proker', 'otherProker', 'bphUmum', 'ownerMember', 'bphProker', 'coProker', 'coOtherProker', 'regularMember', 'external');
    }

    private function as(User $user): static
    {
        Auth::forgetGuards();
        $this->flushSession();

        return $this->actingAs($user);
    }

    public function test_co_can_only_update_timeline_and_extra_fields_are_ignored(): void
    {
        $env = $this->env();
        $proker = $env['proker'];

        // CO dapat membuka tab info dengan mode hanya lihat untuk info proker & form timeline terpisah
        $this->as($env['coProker'])
            ->get(route('dashboard.pengurus.prokers.edit', ['proker' => $proker, 'tab' => 'info']))
            ->assertOk()
            ->assertSee('Simpan Timeline')
            ->assertDontSee('Simpan Info Proker');

        // CO DITOLAK mengubah info umum proker
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.update', $proker), [
                'description' => 'Diubah CO',
                'is_registration_open' => 1,
                'link_registration' => 'https://evil.example/daftar',
            ])
            ->assertForbidden();
        $this->assertSame('Deskripsi asli', $proker->fresh()->description);

        // CO BOLEH menyimpan timeline, dan seluruh field lain yang disisipkan DIABAIKAN (anti mass assignment)
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.timeline.update', $proker), [
                'timeline_submitted' => 1,
                'is_timeline_open' => 1,
                'timeline_titles' => ['Pendaftaran', 'Pelaksanaan'],
                'timeline_starts' => ['2027-02-01', '2027-02-15'],
                'timeline_ends' => ['2027-02-10', '2027-02-16'],
                // Inject field terlarang
                'name' => 'DIBAJAK',
                'slug' => 'dibajak',
                'description' => 'DIBAJAK CO',
                'is_registration_open' => 1,
                'link_registration' => 'https://evil.example/daftar',
                'status' => 0,
            ])
            ->assertRedirect(route('dashboard.pengurus.prokers.edit', ['proker' => $proker, 'tab' => 'info']));

        $fresh = $proker->fresh();
        $this->assertTrue($fresh->is_timeline_open);
        $this->assertSame([
            ['Pendaftaran', '2027-02-01', '2027-02-10'],
            ['Pelaksanaan', '2027-02-15', '2027-02-16'],
        ], $fresh->timeline);
        $this->assertSame('Seminar Uji', $fresh->name);
        $this->assertSame('seminar-uji', $fresh->slug);
        $this->assertSame('Deskripsi asli', $fresh->description);
        $this->assertFalse($fresh->is_registration_open);
        $this->assertSame('https://example.test/asli', $fresh->link_registration);
        $this->assertTrue($fresh->status);
    }

    public function test_role_access_matrix_for_proker_info_and_timeline(): void
    {
        $env = $this->env();
        $proker = $env['proker'];
        $timelinePayload = [
            'timeline_submitted' => 1,
            'is_timeline_open' => 1,
            'timeline_titles' => ['Tahap 1'],
            'timeline_starts' => ['2027-03-01'],
            'timeline_ends' => ['2027-03-05'],
        ];

        // BPH Proker dan BPH Umum: boleh keduanya
        foreach (['bphProker', 'bphUmum'] as $key) {
            $this->as($env[$key])->put(route('dashboard.pengurus.prokers.timeline.update', $proker), $timelinePayload)->assertRedirect();
            $this->as($env[$key])->put(route('dashboard.pengurus.prokers.update', $proker), ['description' => "OK {$key}"])->assertRedirect();
        }

        // Anggota biasa divisi pemilik (non-BPH), anggota biasa, CO proker lain, dan External: DITOLAK 403 di keduanya
        foreach (['ownerMember', 'regularMember', 'coOtherProker', 'external'] as $key) {
            $this->as($env[$key])->put(route('dashboard.pengurus.prokers.timeline.update', $proker), $timelinePayload)->assertForbidden();
            $this->as($env[$key])->put(route('dashboard.pengurus.prokers.update', $proker), ['description' => 'Ditolak'])->assertForbidden();
        }
    }

    public function test_timeline_validation_rejects_invalid_dates_missing_title_too_many_rows_and_long_title(): void
    {
        $env = $this->env();
        $proker = $env['proker'];

        // Tanggal selesai sebelum tanggal mulai -> ditolak & old input disimpan
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.timeline.update', $proker), [
                'timeline_submitted' => 1,
                'is_timeline_open' => 1,
                'timeline_titles' => ['Tahap Terbalik'],
                'timeline_starts' => ['2027-05-10'],
                'timeline_ends' => ['2027-05-05'],
            ])
            ->assertSessionHasErrors('timeline_ends.0')
            ->assertSessionHasInput('timeline_titles.0', 'Tahap Terbalik')
            ->assertSessionHasInput('timeline_starts.0', '2027-05-10')
            ->assertSessionHasInput('timeline_ends.0', '2027-05-05');

        // Tanggal diisi tapi nama tahap kosong
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.timeline.update', $proker), [
                'timeline_submitted' => 1,
                'timeline_titles' => [''],
                'timeline_starts' => ['2027-05-01'],
                'timeline_ends' => ['2027-05-02'],
            ])
            ->assertSessionHasErrors('timeline_titles.0');

        // Lebih dari 20 baris -> ditolak
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.timeline.update', $proker), [
                'timeline_submitted' => 1,
                'timeline_titles' => array_fill(0, 21, 'Tahap'),
                'timeline_starts' => array_fill(0, 21, '2027-05-01'),
                'timeline_ends' => array_fill(0, 21, '2027-05-02'),
            ])
            ->assertSessionHasErrors('timeline_titles');

        // Nama tahap lebih dari 120 karakter -> ditolak
        $this->as($env['coProker'])
            ->put(route('dashboard.pengurus.prokers.timeline.update', $proker), [
                'timeline_submitted' => 1,
                'timeline_titles' => [str_repeat('A', 121)],
                'timeline_starts' => ['2027-05-01'],
                'timeline_ends' => ['2027-05-02'],
            ])
            ->assertSessionHasErrors('timeline_titles.0');

        $this->assertSame([], $proker->fresh()->timeline);
    }
}
