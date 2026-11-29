<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Fase4PemiluTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_check_voting_period_redirects_based_on_phase(): void
    {
        $election = Election::query()->active()->firstOrFail();

        // 1. Not started
        $election->update([
            'campaign_start_at' => now()->addDay(),
            'voting_start_at' => now()->addDays(2),
            'voting_end_at' => now()->addDays(3),
        ]);
        $this->get('/pemilu')->assertRedirect('/pemilu/info?status=notstarted');
        $this->get('/pemilu/vote')->assertRedirect('/pemilu/info?status=notstarted');

        // 2. Campaign
        $election->update([
            'campaign_start_at' => now()->subHour(),
            'voting_start_at' => now()->addHour(),
            'voting_end_at' => now()->addDays(2),
        ]);
        $this->get('/pemilu')->assertOk()->assertSee($election->theme);
        $this->get('/pemilu/vote')->assertRedirect('/pemilu/info?status=campaign');

        // 3. Ended
        $election->update([
            'campaign_start_at' => now()->subDays(3),
            'voting_start_at' => now()->subDays(2),
            'voting_end_at' => now()->subMinute(),
        ]);
        $this->get('/pemilu')->assertRedirect('/pemilu/info?status=ended');
        $this->get('/pemilu/vote')->assertRedirect('/pemilu/info?status=ended');
    }

    public function test_voting_flow_and_secret_ballot_anonymity(): void
    {
        $election = Election::query()->active()->firstOrFail();
        $election->update([
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHour(),
        ]);

        $candidate = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Paslon Satu',
            'nim' => '232410101001',
            'visi' => 'Visi Satu',
            'misi' => ['Misi 1', 'Misi 2'],
        ]);

        $voter = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '232410102099',
            'token' => 'ABCD1234',
            'has_voted' => false,
        ]);

        // Ensure election_ballots has no voter/nim column (secret ballot)
        $this->assertFalse(Schema::hasColumn('election_ballots', 'nim'));
        $this->assertFalse(Schema::hasColumn('election_ballots', 'voter_id'));

        $this->get('/pemilu/vote')->assertOk()->assertSee('Paslon Satu');

        // Wrong token fails
        $this->from('/pemilu/vote')->post('/pemilu/vote/submit', [
            'nim' => '232410102099',
            'token' => 'WRONGTKN',
            'candidate_id' => $candidate->id,
        ])->assertRedirect('/pemilu/vote')->assertSessionHas('type', 'error');

        $this->assertSame(0, ElectionBallot::query()->count());

        // Valid vote succeeds
        $this->post('/pemilu/vote/submit', [
            'nim' => '232410102099',
            'token' => 'ABCD1234',
            'candidate_id' => $candidate->id,
        ])->assertRedirect('/pemilu/info?status=success');

        $voter->refresh();
        $this->assertTrue($voter->has_voted);
        $this->assertNotNull($voter->voted_at);
        $this->assertSame(1, ElectionBallot::query()->where('candidate_id', $candidate->id)->count());

        // Double voting is rejected
        $this->from('/pemilu/vote')->post('/pemilu/vote/submit', [
            'nim' => '232410102099',
            'token' => 'ABCD1234',
            'candidate_id' => $candidate->id,
        ])->assertRedirect('/pemilu/vote')->assertSessionHas('type', 'error');

        $this->assertSame(1, ElectionBallot::query()->count());
    }
}
