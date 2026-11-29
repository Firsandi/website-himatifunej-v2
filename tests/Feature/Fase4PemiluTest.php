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

        // Valid vote succeeds (also normalizes lowercase + surrounding whitespace on token)
        $this->post('/pemilu/vote/submit', [
            'nim' => ' 232410102099 ',
            'token' => ' abcd1234 ',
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

    public function test_winner_announcement_lifecycle_and_vote_secrecy(): void
    {
        $election = Election::query()->active()->firstOrFail();

        $winner = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Paslon Pemenang',
            'nim' => '242410102001',
            'visi' => 'Visi Menang',
            'misi' => ['Misi 1'],
        ]);

        $runnerUp = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 2,
            'nama' => 'Paslon Kedua',
            'nim' => '242410102002',
            'visi' => 'Visi Dua',
            'misi' => ['Misi 2'],
        ]);

        ElectionBallot::query()->create(['election_id' => $election->id, 'candidate_id' => $winner->id]);
        ElectionBallot::query()->create(['election_id' => $election->id, 'candidate_id' => $winner->id]);
        ElectionBallot::query()->create(['election_id' => $election->id, 'candidate_id' => $runnerUp->id]);

        // 1. 30 minutes after voting ended -> waiting countdown, winner not yet revealed
        $election->update([
            'campaign_start_at' => now()->subDays(3),
            'voting_start_at' => now()->subHours(5),
            'voting_end_at' => now()->subMinutes(30),
            'announcement_at' => null,
            'announcement_end_at' => null,
            'show_results_publicly' => false,
        ]);

        $this->get('/pemilu/info?status=ended')
            ->assertOk()
            ->assertSee('Pengumuman Pemenang Dalam')
            ->assertDontSee('Paslon Pemenang');

        // 2. 2 hours after voting ended -> winner revealed, vote counts still secret by default
        $election->update([
            'voting_end_at' => now()->subHours(2),
        ]);

        $this->get('/pemilu/info?status=ended')
            ->assertOk()
            ->assertSee('Paslon Pemenang')
            ->assertDontSee('Rekapitulasi Perolehan Suara');

        // 3. When admin enables show_results_publicly -> vote breakdown is shown
        $election->update(['show_results_publicly' => true]);

        $this->get('/pemilu/info?status=ended')
            ->assertOk()
            ->assertSee('Paslon Pemenang')
            ->assertSee('Rekapitulasi Perolehan Suara')
            ->assertSee('2 suara');

        // 4. 8 days after voting ended -> expired, back to archive message
        $election->update([
            'campaign_start_at' => now()->subDays(12),
            'voting_start_at' => now()->subDays(9),
            'voting_end_at' => now()->subDays(8),
        ]);

        $this->get('/pemilu/info?status=ended')
            ->assertOk()
            ->assertSee('Periode Pemilu Telah Berakhir')
            ->assertDontSee('Paslon Pemenang');
    }

    public function test_pemilu_token_mail_renders_v1_html_and_plain_text(): void
    {
        $election = Election::query()->active()->firstOrFail();
        $voter = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102056',
            'token' => 'HIMATIF9',
            'has_voted' => false,
        ]);

        $mailable = new \App\Mail\PemiluTokenMail($election, $voter);
        $mailable->assertSeeInHtml('Suaramu Menentukan Arah HIMATIF');
        $mailable->assertSeeInHtml('HIMATIF9');
        $mailable->assertSeeInHtml('242410102056');
        $mailable->assertSeeInHtml('nim=242410102056');
        $mailable->assertSeeInHtml('token=HIMATIF9');
        $mailable->assertSeeInHtml('HIMATIF, Muda Tidak Menyerah!');
        $mailable->assertSeeInText('TOKEN VOTING: HIMATIF9');

        // Opening vote form from email link pre-fills NIM and token
        $election->update([
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHour(),
        ]);

        $this->get('/pemilu/vote?nim=242410102056&token=himatif9')
            ->assertOk()
            ->assertSee('value="242410102056"', false)
            ->assertSee('value="HIMATIF9"', false)
            ->assertSee('sudah terisi otomatis dari email');
    }
}
