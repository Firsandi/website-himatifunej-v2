<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Enums\VotingMode;
use App\Mail\PemiluTokenMail;
use App\Models\CustomForm;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionCandidate;
use App\Models\ElectionKiosk;
use App\Models\ElectionVoter;
use App\Models\NimRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PemiluTpsKioskIntegrationTest extends TestCase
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

    private function createActiveElection(array $overrides = []): Election
    {
        return Election::query()->create(array_merge([
            'year' => 2026,
            'theme' => 'Pemilu Digital HIMATIF',
            'campaign_start_at' => now()->subDays(2),
            'voting_start_at' => now()->subMinutes(10),
            'voting_end_at' => now()->addHours(5),
            'is_active' => true,
            'show_results_publicly' => false,
            'auto_send_online_tokens' => true,
            'kiosk_pin' => '4321',
        ], $overrides));
    }

    public function test_integrated_public_form_registers_online_and_offline_voters(): void
    {
        $election = $this->createActiveElection();

        NimRecord::query()->create([
            'nim' => '242410102001',
            'name' => 'Budi Online',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);
        NimRecord::query()->create([
            'nim' => '242410102002',
            'name' => 'Siti Offline',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        $form = CustomForm::query()->create([
            'election_id' => $election->id,
            'title' => 'Konfirmasi Mode Pemilu',
            'slug' => 'mode-pemilu-2026',
            'is_active' => true,
        ]);

        $nimField = $form->fields()->create([
            'label' => 'NIM',
            'type' => 'short_text',
            'election_role' => 'nim',
            'is_required' => true,
            'sort_order' => 0,
        ]);
        $modeField = $form->fields()->create([
            'label' => 'Metode Voting',
            'type' => 'radio',
            'election_role' => 'voting_mode',
            'options' => ['Online (Email)', 'Offline (Datang ke TPS)'],
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102001',
            'field_'.$modeField->id => 'Online (Email)',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug));

        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102002',
            'field_'.$modeField->id => 'Offline (Datang ke TPS)',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug));

        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'nim' => '242410102001',
            'voting_mode' => VotingMode::Online->value,
        ]);
        $this->assertDatabaseHas('election_voters', [
            'election_id' => $election->id,
            'nim' => '242410102002',
            'voting_mode' => VotingMode::Offline->value,
        ]);

        // Non-TI or unlisted NIM must be rejected
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410109999',
            'field_'.$modeField->id => 'Online (Email)',
        ])->assertSessionHasErrors('field_'.$nimField->id);
    }

    public function test_auto_dispatch_sends_only_to_online_voters_one_hour_before_voting(): void
    {
        Mail::fake();

        NimRecord::query()->create([
            'nim' => '242410102010',
            'name' => 'Voter Online',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);
        NimRecord::query()->create([
            'nim' => '242410102011',
            'name' => 'Voter Offline',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        $election = $this->createActiveElection([
            'voting_start_at' => now()->addHours(2),
            'voting_end_at' => now()->addHours(8),
        ]);

        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102010',
            'token' => 'ONLINE01',
            'voting_mode' => VotingMode::Online,
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);
        ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102011',
            'token' => 'OFFLN001',
            'voting_mode' => VotingMode::Offline,
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);

        // > 1 hour before voting_start_at: should not dispatch yet
        $this->artisan('elections:dispatch-online-tokens')->assertSuccessful();
        Mail::assertNothingSent();

        // Move voting_start_at to 45 minutes from now (within 1 hour window)
        $election->update([
            'voting_start_at' => now()->addMinutes(45),
        ]);

        $this->artisan('elections:dispatch-online-tokens')->assertSuccessful();

        Mail::assertSent(PemiluTokenMail::class, 1);
        Mail::assertSent(PemiluTokenMail::class, fn (PemiluTokenMail $mail) => $mail->voter->nim === '242410102010');

        $this->assertDatabaseHas('election_voters', [
            'nim' => '242410102010',
            'email_status' => EmailStatus::Sent->value,
        ]);
        $this->assertDatabaseHas('election_voters', [
            'nim' => '242410102011',
            'email_status' => EmailStatus::Pending->value,
        ]);

        // Second run must not re-send
        $this->artisan('elections:dispatch-online-tokens')->assertSuccessful();
        Mail::assertSent(PemiluTokenMail::class, 1);
    }

    public function test_tps_operator_unlock_and_desktop_kiosk_vote_flow_prevents_double_vote(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createActiveElection();

        $candidate = ElectionCandidate::query()->create([
            'election_id' => $election->id,
            'nomor_urut' => 1,
            'nama' => 'Paslon Satu',
            'nim' => '232410102001',
            'visi' => 'Visi Satu',
            'misi' => ['Misi 1'],
        ]);

        NimRecord::query()->create([
            'nim' => '242410102020',
            'name' => 'Pemilih TPS',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        $voter = ElectionVoter::query()->create([
            'election_id' => $election->id,
            'nim' => '242410102020',
            'token' => 'TPS00001',
            'voting_mode' => VotingMode::Offline,
            'has_voted' => false,
            'email_status' => EmailStatus::Pending,
        ]);

        $kiosk = ElectionKiosk::query()->create([
            'election_id' => $election->id,
            'name' => 'Bilik 1',
            'code' => 'BILIK-1',
            'pairing_pin' => '9988',
            'is_enabled' => true,
        ]);

        $this->actingAs($admin);

        // Heartbeat starts in standby
        $this->postJson(route('dashboard.admin.elections.kiosk.heartbeat', $kiosk))
            ->assertOk()
            ->assertJsonPath('state', 'standby');

        // Operator looks up voter
        $this->getJson(route('dashboard.admin.elections.tps.lookup', $election).'?nim=242410102020')
            ->assertOk()
            ->assertJsonPath('voter.has_voted', false);

        // Operator unlocks booth
        $this->postJson(route('dashboard.admin.elections.tps.unlock', $election), [
            'kiosk_id' => $kiosk->id,
            'nim' => '242410102020',
        ])->assertOk()->assertJsonPath('ok', true);

        // Kiosk heartbeat now sees unlocked state
        $this->postJson(route('dashboard.admin.elections.kiosk.heartbeat', $kiosk))
            ->assertOk()
            ->assertJsonPath('state', 'unlocked')
            ->assertJsonPath('voter_nim', '242410102020');

        // Kiosk submits vote
        $this->postJson(route('dashboard.admin.elections.kiosk.vote', $kiosk), [
            'candidate_id' => $candidate->id,
        ])->assertOk()->assertJsonPath('ok', true);

        $voter->refresh();
        $this->assertTrue($voter->has_voted);
        $this->assertSame('kiosk', $voter->vote_channel);
        $this->assertSame(1, ElectionBallot::query()->where('election_id', $election->id)->count());

        // Kiosk automatically returns to standby
        $this->postJson(route('dashboard.admin.elections.kiosk.heartbeat', $kiosk))
            ->assertOk()
            ->assertJsonPath('state', 'standby');

        // Cannot unlock same voter again at TPS
        $this->postJson(route('dashboard.admin.elections.tps.unlock', $election), [
            'kiosk_id' => $kiosk->id,
            'nim' => '242410102020',
        ])->assertStatus(422);

        // Exit PIN verification
        $this->postJson(route('dashboard.admin.elections.kiosk.verify-pin', $kiosk), ['pin' => '0000'])
            ->assertStatus(422);
        $this->postJson(route('dashboard.admin.elections.kiosk.verify-pin', $kiosk), ['pin' => '4321'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_non_admin_cannot_access_tps_or_kiosk(): void
    {
        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'nim' => '000000000002',
            'is_active' => true,
        ]);

        $election = $this->createActiveElection();

        $this->actingAs($pengurus)
            ->get(route('dashboard.admin.elections.tps.index', $election))
            ->assertForbidden();

        $this->actingAs($pengurus)
            ->get(route('dashboard.admin.elections.kiosk.index'))
            ->assertForbidden();
    }

    public function test_tps_lookup_unlock_and_kiosk_are_locked_when_voting_has_ended(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createActiveElection([
            'voting_start_at' => now()->subHours(5),
            'voting_end_at' => now()->subHour(),
        ]);

        NimRecord::query()->create([
            'nim' => '242410102099',
            'name' => 'Pemilih Telat',
            'angkatan' => '2024',
            'status' => StudentStatus::Aktif,
        ]);

        $kiosk = $election->kiosks()->create([
            'name' => 'Bilik 1',
            'code' => 'BILIK-1',
            'pairing_pin' => '9999',
            'is_enabled' => true,
        ]);

        $this->actingAs($admin);

        // Lookup must be blocked when voting ended
        $this->getJson(route('dashboard.admin.elections.tps.lookup', ['election' => $election, 'nim' => '242410102099']))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Unlock must be blocked when voting ended
        $this->postJson(route('dashboard.admin.elections.tps.unlock', $election), [
            'kiosk_id' => $kiosk->id,
            'nim' => '242410102099',
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Kiosk page must render closed state with frontpage theme
        $this->get(route('dashboard.admin.elections.kiosk.index', ['election_id' => $election->id]))
            ->assertOk()
            ->assertSee('Masa Pemungutan Suara Telah Berakhir');
    }

    public function test_standalone_token_kiosk_works_without_dashboard_auth_and_reports_tamper_alerts(): void
    {
        $admin = $this->createAdmin();
        $election = $this->createActiveElection(['kiosk_pin' => '654321']);
        $kiosk = $election->kiosks()->create([
            'name' => 'Bilik Isolasi',
            'code' => 'BILIK-ISO',
            'pairing_pin' => '7777',
            'is_enabled' => true,
        ]);

        $token = $kiosk->access_token;
        $this->assertNotEmpty($token);

        // Guest (no login) can open isolated booth URL and send heartbeat, but cannot access dashboard
        $this->get(route('frontpage.pemilu.bilik.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Bilik Isolasi');

        $this->get(route('dashboard.admin.elections.tps.index', $election))->assertRedirect(route('login'));

        $this->postJson(route('frontpage.pemilu.bilik.heartbeat', ['token' => $token]))
            ->assertOk()
            ->assertJsonPath('state', 'standby');

        // Tamper report triggers alert visible in TPS Operator status
        $this->postJson(route('frontpage.pemilu.bilik.tamper', ['token' => $token]), [
            'reason' => 'Keluar dari layar penuh (ESC)',
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('tamper_count', 1);

        $this->actingAs($admin)
            ->getJson(route('dashboard.admin.elections.tps.status', $election))
            ->assertOk()
            ->assertJsonPath('kiosks.0.has_tamper_alert', true)
            ->assertJsonPath('kiosks.0.tamper_reason', 'Keluar dari layar penuh (ESC)');

        // Verifying PIN clears the tamper alert
        $this->postJson(route('frontpage.pemilu.bilik.verify-pin', ['token' => $token]), ['pin' => '654321'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertNull($kiosk->fresh()->tamper_alert_at);

        // Rotating token invalidates the old URL immediately
        $this->actingAs($admin)
            ->postJson(route('dashboard.admin.elections.tps.kiosks.rotate-token', [$election, $kiosk]))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->get(route('frontpage.pemilu.bilik.show', ['token' => $token]))
            ->assertNotFound();
    }
}
