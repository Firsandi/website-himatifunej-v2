<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use App\Models\Period;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerUser;
use App\Models\User;
use App\Services\ElectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuditM4SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Election $election;

    private ElectionCandidate $cand1;

    private User $coPemilu;

    private User $bphPemilu;

    protected function setUp(): void
    {
        parent::setUp();

        $period = Period::query()->create(['name' => 'HIMATIF PERIODE 2026 / 2027', 'slug' => '2026', 'is_active' => true]);
        $prokerPemilu = Proker::query()->create(['period_id' => $period->id, 'name' => 'Pemilu Raya 2026', 'slug' => 'pemilu-raya-2026', 'status' => true]);
        $pdKetua = ProkerDivision::query()->updateOrCreate(['slug' => 'ketua-panitia'], ['name' => 'Ketua Panitia', 'is_bph_proker' => true]);
        $pdSie = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-acara'], ['name' => 'SIE Acara', 'is_bph_proker' => false]);

        $this->coPemilu = User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'CO M4',
            'nim' => '242410102002',
            'email' => '242410102002@mail.unej.ac.id',
            'password' => 'Password123',
            'is_active' => true,
            'onboarded_at' => now(),
            'password_set_at' => now(),
        ]);
        ProkerUser::query()->create([
            'proker_id' => $prokerPemilu->id,
            'proker_division_id' => $pdSie->id,
            'user_id' => $this->coPemilu->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'admin',
            'name' => $this->coPemilu->name,
            'nim' => $this->coPemilu->nim,
        ]);

        $this->bphPemilu = User::query()->create([
            'role' => UserRole::Pengurus,
            'name' => 'BPH M4',
            'nim' => '242410102003',
            'email' => '242410102003@mail.unej.ac.id',
            'password' => 'Password123',
            'is_active' => true,
            'onboarded_at' => now(),
            'password_set_at' => now(),
        ]);
        ProkerUser::query()->create([
            'proker_id' => $prokerPemilu->id,
            'proker_division_id' => $pdKetua->id,
            'user_id' => $this->bphPemilu->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'admin',
            'name' => $this->bphPemilu->name,
            'nim' => $this->bphPemilu->nim,
        ]);

        $this->election = Election::query()->create([
            'year' => '2026',
            'theme' => 'Pemilu Regresi',
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => now()->subHour(),
            'voting_end_at' => now()->addHours(4),
            'is_active' => true,
            'show_results_publicly' => false,
            'auto_send_online_tokens' => true,
            'kiosk_pin' => '123456',
        ]);

        $this->cand1 = $this->election->candidates()->create([
            'nomor_urut' => 1,
            'nama' => 'Paslon Satu',
            'nim' => '232410102011',
            'visi' => 'Visi',
            'misi' => ['Misi'],
        ]);
    }

    private function asActor(User $user): static
    {
        Auth::forgetGuards();
        $this->flushSession();

        return $this->actingAs($user);
    }

    private function makeVoter(string $nim, VotingMode $mode = VotingMode::Online, string $token = 'ABCD1234'): ElectionVoter
    {
        NimRecord::query()->updateOrCreate(
            ['nim' => $nim],
            ['name' => "Mhs {$nim}", 'angkatan' => '2024', 'status' => StudentStatus::Aktif]
        );

        return $this->election->voters()->create([
            'nim' => $nim,
            'token' => $token,
            'voting_mode' => $mode,
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);
    }

    public function test_m4_01_m4_02_m4_03_integrity_and_anonymity_rounding(): void
    {
        $voter = $this->makeVoter('242410102050', VotingMode::Online, 'VALID999');

        $this->post(route('frontpage.pemilu.submitVote'), [
            'nim' => $voter->nim,
            'token' => 'VALID999',
            'candidate_id' => $this->cand1->id,
        ])->assertRedirect(route('frontpage.pemilu.info', ['status' => 'success']));

        // M4-03: timestamps are coarsened to start of hour (zero minute/second precision)
        $voter->refresh();
        $ballot = ElectionBallot::query()->firstOrFail();
        $this->assertSame(0, (int) $voter->voted_at?->minute);
        $this->assertSame(0, (int) $voter->voted_at?->second);
        $this->assertSame(0, (int) $ballot->created_at?->minute);
        $this->assertSame(0, (int) $ballot->created_at?->second);

        // M4-01: deleting already-voted voter is rejected
        $this->asActor($this->bphPemilu)
            ->delete(route('dashboard.admin.elections.voters.destroy', [$this->election, $voter]))
            ->assertRedirect();
        $this->assertDatabaseHas('election_voters', ['id' => $voter->id]);

        // M4-02: CO & BPH cannot delete candidate that has ballots
        $this->asActor($this->coPemilu)
            ->delete(route('dashboard.admin.elections.candidates.destroy', [$this->election, $this->cand1]))
            ->assertForbidden();
        $this->asActor($this->bphPemilu)
            ->delete(route('dashboard.admin.elections.candidates.destroy', [$this->election, $this->cand1]))
            ->assertRedirect();
        $this->assertDatabaseHas('election_candidates', ['id' => $this->cand1->id]);
        $this->assertSame(1, ElectionBallot::query()->count());

        // M4-01: resetAll deletes ballots atomically alongside voters
        $this->asActor($this->bphPemilu)
            ->post(route('dashboard.admin.elections.voters.reset-all', $this->election), ['confirm_text' => 'RESET'])
            ->assertRedirect();
        $this->assertSame(0, ElectionVoter::query()->count());
        $this->assertSame(0, ElectionBallot::query()->count());
    }

    public function test_m4_04_m4_05_m4_10_co_restrictions(): void
    {
        $voter = $this->makeVoter('242410102051', VotingMode::Online, 'SECR8888');
        $oldTheme = $this->election->theme;
        $oldEnd = $this->election->voting_end_at->toIso8601String();

        // M4-04: CO cannot change schedule, theme, or kiosk_pin
        $this->asActor($this->coPemilu)
            ->put(route('dashboard.admin.elections.settings.update', $this->election), [
                'year' => '2026',
                'theme' => 'Hack Theme',
                'campaign_start_at' => $this->election->campaign_start_at->format('Y-m-d\TH:i'),
                'voting_start_at' => $this->election->voting_start_at->format('Y-m-d\TH:i'),
                'voting_end_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'kiosk_pin' => '999999',
            ])
            ->assertRedirect();
        $this->election->refresh();
        $this->assertSame($oldTheme, $this->election->theme);
        $this->assertSame($oldEnd, $this->election->voting_end_at->toIso8601String());
        $this->assertSame('123456', $this->election->kiosk_pin);

        // M4-05: CO cannot export DPT and tps.lookup hides token/fast_lane_url from CO
        $this->asActor($this->coPemilu)
            ->get(route('dashboard.admin.elections.voters.export', $this->election))
            ->assertForbidden();
        $this->asActor($this->coPemilu)
            ->getJson(route('dashboard.admin.elections.tps.lookup', [$this->election, 'nim' => $voter->nim]))
            ->assertOk()
            ->assertJsonPath('voter.token', null)
            ->assertJsonPath('voter.fast_lane_url', null);

        // BPH Pemilu CAN export DPT (with masked token column) and see token in tps.lookup
        $this->asActor($this->bphPemilu)
            ->get(route('dashboard.admin.elections.voters.export', $this->election))
            ->assertOk();
        $this->asActor($this->bphPemilu)
            ->getJson(route('dashboard.admin.elections.tps.lookup', [$this->election, 'nim' => $voter->nim]))
            ->assertOk()
            ->assertJsonPath('voter.token', 'SECR8888');

        // M4-10: CO index view does not leak ballots_count attribute
        $this->asActor($this->coPemilu)
            ->get(route('dashboard.admin.elections.index'))
            ->assertOk()
            ->assertViewHas('elections', function ($elections): bool {
                $first = $elections->first();

                return $first !== null && ! array_key_exists('ballots_count', $first->getAttributes());
            });
    }

    public function test_m4_06_m4_07_m4_08_m4_09_channel_throttle_token_pin_and_phase(): void
    {
        // M4-06: Offline voter blocked from online submitVote
        $offline = $this->makeVoter('242410102071', VotingMode::Offline, 'OFFL9999');
        $this->post(route('frontpage.pemilu.submitVote'), [
            'nim' => $offline->nim,
            'token' => 'OFFL9999',
            'candidate_id' => $this->cand1->id,
        ])->assertRedirect();
        $this->assertFalse($offline->fresh()->has_voted);

        // M4-07 (trade-off sesuai BatchOneHardeningAndIthingsPruningTest): per-NIM rate limiter menahan brute-force terdistribusi
        $victim = $this->makeVoter('242410102072', VotingMode::Online, 'REAL8888');
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.1{$i}"])
                ->post(route('frontpage.pemilu.submitVote'), [
                    'nim' => $victim->nim,
                    'token' => 'BADT0K'.$i.'X',
                    'candidate_id' => $this->cand1->id,
                ]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->post(route('frontpage.pemilu.submitVote'), [
                'nim' => $victim->nim,
                'token' => 'REAL8888',
                'candidate_id' => $this->cand1->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('type', 'error');
        $this->assertFalse($victim->fresh()->has_voted);

        // M4-08: 6-char custom token & 4-digit kiosk_pin rejected
        NimRecord::query()->create(['nim' => '242410102073', 'name' => 'Token Test', 'angkatan' => '2024', 'status' => StudentStatus::Aktif]);
        $this->asActor($this->bphPemilu)
            ->post(route('dashboard.admin.elections.voters.store', $this->election), [
                'nim' => '242410102073',
                'token' => '123456',
                'voting_mode' => 'online',
            ])
            ->assertSessionHasErrors('token');

        $this->asActor($this->bphPemilu)
            ->put(route('dashboard.admin.elections.settings.update', $this->election), [
                'year' => '2026',
                'theme' => 'Test',
                'campaign_start_at' => $this->election->campaign_start_at->format('Y-m-d\TH:i'),
                'voting_start_at' => $this->election->voting_start_at->format('Y-m-d\TH:i'),
                'voting_end_at' => $this->election->voting_end_at->format('Y-m-d\TH:i'),
                'kiosk_pin' => '1234',
            ])
            ->assertSessionHasErrors('kiosk_pin');

        // M4-09: direct ElectionService::submitVote rejected outside voting phase
        $vPhase = $this->makeVoter('242410102074', VotingMode::Online, 'PHAS9999');
        $this->election->update(['voting_end_at' => now()->subMinute()]);
        $err = app(ElectionService::class)->submitVote($this->election->fresh(), $vPhase->nim, 'PHAS9999', $this->cand1->id);
        $this->assertNotNull($err);
        $this->assertFalse($vPhase->fresh()->has_voted);
    }
}
