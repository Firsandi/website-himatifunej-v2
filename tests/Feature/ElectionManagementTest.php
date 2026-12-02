<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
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
}
