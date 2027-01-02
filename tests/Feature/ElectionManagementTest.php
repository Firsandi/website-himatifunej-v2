<?php

namespace Tests\Feature;

use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElectionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'nim' => '000000000001',
            'is_active' => true,
        ]);
    }

    private function createElection(int $year = 2026, string $phase = 'voting'): Election
    {
        $votingStart = $phase === 'ended' ? now()->subHours(5) : now()->subMinutes(10);
        $votingEnd = $phase === 'ended' ? now()->subMinutes(5) : now()->addHours(5);

        return Election::query()->create([
            'year' => $year,
            'theme' => 'Pemilu HIMATIF '.$year,
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => $votingStart,
            'voting_end_at' => $votingEnd,
            'is_active' => true,
            'kiosk_pin' => '1234',
        ]);
    }

    public function test_admin_can_access_all_five_election_tabs_and_live_votes_are_hidden_during_voting(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createElection(2026, 'voting');

        $candidate = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Paslon Satu',
            'nim' => '242410102001',
            'visi' => 'Visi Satu',
            'misi' => ['Misi A'],
        ]);

        $election->ballots()->create(['candidate_id' => $candidate->id]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.show', $election))
            ->assertOk()
            ->assertSee('Kerahasiaan Suara Dijaga Selama Voting Berlangsung')
            ->assertDontSee('1 suara');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.candidates.index', $election))
            ->assertOk()
            ->assertSee('Paslon Satu');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.settings.edit', $election))
            ->assertOk()
            ->assertSee('Pengaturan Jadwal, Token');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.voters.index', $election))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.tps.index', $election))
            ->assertOk();

        // Once voting ends, breakdown is visible on overview
        $election->update(['voting_end_at' => now()->subMinute()]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.elections.show', $election))
            ->assertOk()
            ->assertSee('1 suara');
    }

    public function test_candidate_nomor_urut_must_be_unique_per_election_period(): void
    {
        $admin = $this->createAdmin();
        $election2026 = $this->createElection(2026);
        $election2027 = $this->createElection(2027);

        $first = ElectionCandidate::query()->create([
            'election_id' => $election2026->id,
            'nomor_urut' => 1,
            'nama' => 'Paslon 1',
            'nim' => '242410102010',
            'visi' => 'Visi 1',
            'misi' => ['Misi 1'],
        ]);

        // Duplicate nomor_urut in same election must fail
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.candidates.store', $election2026), [
                'nomor_urut' => 1,
                'nama' => 'Paslon Duplikat',
                'nim' => '242410102011',
                'visi' => 'Visi 2',
            ])
            ->assertSessionHasErrors('nomor_urut');

        // Same nomor_urut in different election year must succeed
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.candidates.store', $election2027), [
                'nomor_urut' => 1,
                'nama' => 'Paslon 2027',
                'nim' => '242410102012',
                'visi' => 'Visi 2027',
            ])
            ->assertRedirect(route('dashboard.admin.elections.candidates.index', $election2027));

        // Updating another candidate to duplicate nomor_urut must fail
        $second = ElectionCandidate::query()->create([
            'election_id' => $election2026->id,
            'nomor_urut' => 2,
            'nama' => 'Paslon 2',
            'nim' => '242410102013',
            'visi' => 'Visi 2',
            'misi' => ['Misi 2'],
        ]);

        $this->actingAs($admin)
            ->put(route('dashboard.admin.elections.candidates.update', [$election2026, $second]), [
                'nomor_urut' => $first->nomor_urut,
                'nama' => 'Paslon 2',
                'nim' => '242410102013',
                'visi' => 'Visi 2',
            ])
            ->assertSessionHasErrors('nomor_urut');
    }

    public function test_bulk_delete_selected_destroy_unvoted_and_reset_all_voters(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createElection(2026);

        $voted = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102001',
            'token' => 'TOKEN1',
            'voting_mode' => VotingMode::Online,
            'has_voted' => true,
        ]);

        $unvoted1 = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102002',
            'token' => 'TOKEN2',
            'voting_mode' => VotingMode::Online,
            'has_voted' => false,
        ]);

        $unvoted2 = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102003',
            'token' => 'TOKEN3',
            'voting_mode' => VotingMode::Offline,
            'has_voted' => false,
        ]);

        // Bulk delete selected skips already voted
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.voters.bulk-destroy', $election), [
                'voter_ids' => [$voted->id, $unvoted1->id],
            ])
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertDatabaseHas('election_voters', ['id' => $voted->id]);
        $this->assertDatabaseMissing('election_voters', ['id' => $unvoted1->id]);
        $this->assertDatabaseHas('election_voters', ['id' => $unvoted2->id]);

        // Destroy unvoted removes remaining unvoted but keeps voted
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.voters.destroy-unvoted', $election))
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertDatabaseHas('election_voters', ['id' => $voted->id]);
        $this->assertDatabaseMissing('election_voters', ['id' => $unvoted2->id]);

        // Reset all requires RESET confirmation
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.voters.reset-all', $election), [
                'confirm_text' => 'SALAH',
            ])
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertDatabaseHas('election_voters', ['id' => $voted->id]);

        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.voters.reset-all', $election), [
                'confirm_text' => 'RESET',
            ])
            ->assertRedirect(route('dashboard.admin.elections.voters.index', $election));

        $this->assertDatabaseMissing('election_voters', ['id' => $voted->id]);
    }

    public function test_kiosk_booth_name_must_be_unique_and_can_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createElection(2026);

        $first = $election->kiosks()->create([
            'name' => 'Bilik 1',
            'code' => 'BILIK-1',
            'pairing_pin' => '1111',
            'is_enabled' => true,
        ]);

        // Duplicate name (case-insensitive) must fail validation
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.tps.kiosks.store', $election), [
                'name' => 'bilik 1',
            ])
            ->assertSessionHasErrors('name');

        // Different name succeeds
        $this->actingAs($admin)
            ->post(route('dashboard.admin.elections.tps.kiosks.store', $election), [
                'name' => 'Bilik 2',
            ])
            ->assertRedirect(route('dashboard.admin.elections.tps.index', $election));

        $second = $election->kiosks()->where('name', 'Bilik 2')->firstOrFail();

        // Deleting second booth works via DELETE route
        $this->actingAs($admin)
            ->delete(route('dashboard.admin.elections.tps.kiosks.destroy', [$election, $second]))
            ->assertRedirect(route('dashboard.admin.elections.tps.index', $election));

        $this->assertDatabaseHas('election_kiosks', ['id' => $first->id]);
        $this->assertDatabaseMissing('election_kiosks', ['id' => $second->id]);
    }

    public function test_co_pemilu_has_operational_access_only_and_cannot_view_vote_results(): void
    {
        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $pemiluProker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'PEMILU',
            'slug' => 'pemilu-2026',
            'status' => true,
        ]);

        $ketuaDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia']
        );

        $acaraDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara'],
            ['name' => 'SIE. Acara']
        );

        $bphPemilu = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '242410101001',
            'is_active' => true,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'user_id' => $bphPemilu->id,
            'proker_division_id' => $ketuaDiv->id,
            'name' => $bphPemilu->name,
            'nim' => $bphPemilu->nim,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $coPemilu = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '252410101002',
            'is_active' => true,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'user_id' => $coPemilu->id,
            'proker_division_id' => $acaraDiv->id,
            'name' => $coPemilu->name,
            'nim' => $coPemilu->nim,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $election = $this->createElection(2026, 'ended');
        $candidate = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Kandidat Rahasia',
            'nim' => '232410101010',
            'visi' => 'Visi',
            'misi' => ['Misi 1'],
        ]);
        ElectionBallot::query()->create([
            'election_id' => $election->id,
            'candidate_id' => $candidate->id,
        ]);

        // CO can access operational pages
        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.index'))
            ->assertOk()
            ->assertDontSee('Buat Pemilu Baru');

        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.show', $election))
            ->assertOk()
            ->assertSee('Kerahasiaan Hasil Suara')
            ->assertDontSee('Kandidat Rahasia')
            ->assertDontSee('1 suara');

        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.candidates.index', $election))
            ->assertOk();

        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.voters.index', $election))
            ->assertOk()
            ->assertDontSee('Reset Semua DPT...');

        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.tps.index', $election))
            ->assertOk();

        $this->actingAs($coPemilu)
            ->get(route('dashboard.admin.elections.settings.edit', $election))
            ->assertOk();

        // CO cannot access Admin/BPH-only routes
        $this->actingAs($coPemilu)->get(route('dashboard.admin.elections.create'))->assertForbidden();
        $this->actingAs($coPemilu)->get(route('dashboard.admin.elections.edit', $election))->assertForbidden();
        $this->actingAs($coPemilu)->post(route('dashboard.admin.elections.activate', $election))->assertForbidden();
        $this->actingAs($coPemilu)->post(route('dashboard.admin.elections.toggle-results', $election))->assertForbidden();
        $this->actingAs($coPemilu)->delete(route('dashboard.admin.elections.destroy', $election))->assertForbidden();
        $this->actingAs($coPemilu)->post(route('dashboard.admin.elections.voters.reset-all', $election), [
            'confirm_text' => 'RESET',
        ])->assertForbidden();

        // CO updating settings cannot toggle show_results_publicly or is_active
        $this->actingAs($coPemilu)
            ->put(route('dashboard.admin.elections.settings.update', $election), [
                'year' => $election->year,
                'theme' => $election->theme,
                'campaign_start_at' => $election->campaign_start_at->format('Y-m-d\TH:i'),
                'voting_start_at' => $election->voting_start_at->format('Y-m-d\TH:i'),
                'voting_end_at' => $election->voting_end_at->format('Y-m-d\TH:i'),
                'is_active' => 0,
                'show_results_publicly' => 1,
                'auto_send_online_tokens' => 1,
                'kiosk_pin' => '567890',
            ])
            ->assertRedirect(route('dashboard.admin.elections.settings.edit', $election));

        $election->refresh();
        $this->assertTrue($election->is_active);
        $this->assertFalse($election->show_results_publicly);
        $this->assertSame('1234', $election->kiosk_pin);

        // BPH Proker Pemilu CAN view vote results and access full controls
        $this->actingAs($bphPemilu)
            ->get(route('dashboard.admin.elections.show', $election))
            ->assertOk()
            ->assertSee('Kandidat Rahasia')
            ->assertSee('1 suara');

        $this->actingAs($bphPemilu)
            ->get(route('dashboard.admin.elections.create'))
            ->assertOk();
    }
}
