<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\PlottingWindow;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionQuota;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlottingPriorityFlowTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Division $divBph;

    private Division $divPsdm;

    private PlottingWindow $window;

    private Proker $prokerA;

    private Proker $prokerB;

    private Proker $prokerC;

    private ProkerDivision $sieAcara;

    private ProkerDivision $siePdd;

    private User $voter;

    private User $unfilledVoter;

    private User $bphInti;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = Period::query()->create([
            'name' => '2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $this->divBph = Division::query()->create(['name' => 'BPH', 'slug' => 'bph', 'short_name' => 'BPH']);
        $this->divPsdm = Division::query()->create(['name' => 'PSDM', 'slug' => 'psdm', 'short_name' => 'PSDM']);

        $this->window = PlottingWindow::query()->create([
            'period_id' => $this->period->id,
            'is_open' => true,
            'is_finalized' => false,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(2),
            'min_prokers' => 2,
            'max_prokers' => 2,
            'max_same_division' => 1,
            'count_bph_proker_toward_limit' => true,
        ]);

        $this->sieAcara = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-acara'],
            ['name' => 'SIE Acara', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 1]
        );
        $this->siePdd = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'sie-pdd'],
            ['name' => 'SIE PDD', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );

        $this->prokerA = Proker::query()->create(['period_id' => $this->period->id, 'division_id' => $this->divPsdm->id, 'name' => 'Proker Alpha', 'slug' => 'proker-alpha', 'status' => true, 'is_self_plotting_open' => true]);
        $this->prokerB = Proker::query()->create(['period_id' => $this->period->id, 'division_id' => $this->divPsdm->id, 'name' => 'Proker Beta', 'slug' => 'proker-beta', 'status' => true, 'is_self_plotting_open' => true]);
        $this->prokerC = Proker::query()->create(['period_id' => $this->period->id, 'division_id' => $this->divPsdm->id, 'name' => 'Proker Gamma', 'slug' => 'proker-gamma', 'status' => true, 'is_self_plotting_open' => true]);

        foreach ([$this->prokerA, $this->prokerB, $this->prokerC] as $proker) {
            ProkerDivisionQuota::query()->create(['proker_id' => $proker->id, 'proker_division_id' => $this->sieAcara->id, 'quota' => 5]);
            ProkerDivisionQuota::query()->create(['proker_id' => $proker->id, 'proker_division_id' => $this->siePdd->id, 'quota' => 5]);
        }

        $this->voter = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Pemilih Satu', 'nim' => '262410102001', 'year_entry' => 2026, 'is_active' => true]);
        $this->unfilledVoter = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Pengurus Belum Isi', 'nim' => '262410102002', 'year_entry' => 2026, 'is_active' => true]);
        $this->bphInti = User::factory()->create(['role' => UserRole::Pengurus, 'name' => 'Ketum BPH', 'nim' => '242410102003', 'year_entry' => 2024, 'is_active' => true]);

        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $this->voter->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $this->unfilledVoter->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $this->bphInti->id, 'division_id' => $this->divBph->id, 'position' => DivisionPosition::KetuaUmum]);
    }

    public function test_voter_can_save_draft_submit_reorder_and_bph_sees_priority_co_draft_and_unfilled(): void
    {
        // 1. Save partial draft (1 proker < min_prokers=2 is allowed for draft)
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.draft'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id, 'wants_co' => true],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'draft');

        $draftRow = ProkerUser::query()->where('user_id', $this->voter->id)->firstOrFail();
        $this->assertTrue($draftRow->isDraft());
        $this->assertSame(1, $draftRow->priority);
        $this->assertTrue($draftRow->wants_co);

        // BPH sees Draft label, Minat CO, priority #1, and collapsed Belum Mengisi Plotting (1)
        $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Draft (Dianggap belum mengisi)')
            ->assertSee('Minat CO')
            ->assertSee('#1')
            ->assertSee('Belum Mengisi Plotting (1)')
            ->assertSee('Pengurus Belum Isi');

        // During Stage 1 (Pemilihan), BPH is view-only on self-plotting prokers -> rejected (422)
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $draftRow), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertStatus(422);

        // 2. Submit below min_prokers (1 < 2) fails validation
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id, 'wants_co' => true],
                ],
            ])
            ->assertStatus(422);

        // 3. Submit valid 2 prokers with priorities 1 & 2 and different SIEs
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id, 'wants_co' => true],
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id, 'wants_co' => false],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'submitted');

        $submittedRows = ProkerUser::query()
            ->where('user_id', $this->voter->id)
            ->orderBy('priority')
            ->get();

        $this->assertCount(2, $submittedRows);
        $this->assertSame($this->prokerB->id, $submittedRows[0]->proker_id);
        $this->assertSame(1, $submittedRows[0]->priority);
        $this->assertTrue($submittedRows[0]->wants_co);
        $this->assertNotNull($submittedRows[0]->submitted_at);
        $this->assertSame($this->prokerA->id, $submittedRows[1]->proker_id);
        $this->assertSame(2, $submittedRows[1]->priority);
        $this->assertFalse($submittedRows[1]->wants_co);

        // 4. Move to Stage 2 (Penetapan), enable CO period 1 on Proker Beta, BPH assigns voter as CO
        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);
        $this->prokerB->update(['allow_first_period_co' => true]);
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $submittedRows[0]), [
                'proker_id' => $this->prokerB->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Co->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertOk();

        // Before Stage 3 (Pengumuman), voter must NOT see the SIE assignment result!
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertDontSee('Hasil Resmi Penetapan Plotting Anda')
            ->assertDontSee('Posisi: CO');

        // 5. Announce results (Stage 3: Pengumuman) -> voter now sees Proker, SIE, and Posisi: CO
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertRedirect();

        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Hasil Resmi Penetapan Plotting Anda')
            ->assertSee('Proker Beta')
            ->assertSee($this->siePdd->name)
            ->assertSee('Posisi: CO');
    }

    public function test_server_validation_enforces_unique_proker_max_prokers_and_max_same_division(): void
    {
        // Duplicate proker rejected
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertStatus(422);

        // Exceeding max_same_division (1) rejected
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->sieAcara->id],
                ],
            ])
            ->assertStatus(422);

        // Exceeding max_prokers (2) rejected
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id],
                    ['proker_id' => $this->prokerC->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_closed_schedule_is_read_only_hides_plotting_terbuka_and_blocks_submit(): void
    {
        $this->window->update(['is_open' => false, 'opened_at' => now()->subHour()]);

        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Mode hanya baca:')
            ->assertSee('Tahap 2: Penetapan')
            ->assertDontSee('Plotting Terbuka');

        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_first_period_co_rule_and_existing_co_data_preservation(): void
    {
        // Enter Stage 2 (Penetapan)
        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);

        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 0]
        );

        // Create a period-1 voter (tenure = 1)
        $this->assertSame(1, $this->voter->tenureInPeriod($this->period));

        $submission = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'wants_co' => true,
            'submitted_at' => now(),
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Default allow_first_period_co = false -> promoting period-1 user to CO is rejected (422)
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $submission), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Co->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertStatus(422);

        // Enable allow_first_period_co on prokerA -> promotion succeeds
        $this->prokerA->update(['allow_first_period_co' => true]);

        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $submission), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Co->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertOk();

        $this->assertSame(ProkerMemberLevel::Co, $submission->fresh()->level);

        // Turning allow_first_period_co back OFF via saveProkerPlotting does NOT fail or overwrite existing CO
        $this->actingAs($this->bphInti)
            ->putJson(route('dashboard.plotting.prokers.save-all', $this->prokerA), [
                'is_self_plotting_open' => true,
                'counts_toward_plotting_limit' => true,
                'allow_first_period_co' => false,
                'quotas' => [$this->sieAcara->id => 5],
            ])
            ->assertOk();

        $this->assertFalse((bool) $this->prokerA->fresh()->allow_first_period_co);
        $this->assertSame(ProkerMemberLevel::Co, $submission->fresh()->level);
    }

    public function test_transfer_validation_priority_override_reason_and_reset_confirmation(): void
    {
        // Enter Stage 2 (Penetapan)
        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);

        // Two candidates on Proker A / SIE Acara: unfilledVoter (#1) and voter (#2)
        $cand1 = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->unfilledVoter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => now(),
            'name' => $this->unfilledVoter->name,
            'nim' => $this->unfilledVoter->nim,
        ]);

        $cand2 = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 2,
            'submitted_at' => now(),
            'note' => 'Catatan umum lama',
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Approving #2 while #1 is waiting without override reason returns 422 with requires_override_reason
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $cand2), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertStatus(422)
            ->assertJsonPath('requires_override_reason', true);

        // With override reason -> succeeds, stores in priority_override_reason, preserves note!
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $cand2), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'priority_override_reason' => 'Pemerataan beban panitia',
            ])
            ->assertOk();

        $cand2->refresh();
        $this->assertSame('Pemerataan beban panitia', $cand2->priority_override_reason);
        $this->assertSame('Catatan umum lama', $cand2->note);

        // Transfer validation: duplicate proker rejected, full quota rejected, valid open SIE succeeds
        ProkerDivisionQuota::query()
            ->where('proker_id', $this->prokerB->id)
            ->where('proker_division_id', $this->siePdd->id)
            ->update(['quota' => 0]);

        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $cand1), [
                'proker_id' => $this->prokerB->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'is_transfer' => true,
            ])
            ->assertStatus(422);

        // Valid transfer to Proker B / SIE Acara (quota = 5) succeeds
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $cand1), [
                'proker_id' => $this->prokerB->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'is_transfer' => true,
            ])
            ->assertOk();

        $this->assertSame($this->prokerB->id, $cand1->fresh()->proker_id);

        // Reset plotting requires exact confirm_text = RESET
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.reset'), [
                'period_id' => $this->period->id,
                'confirm_text' => 'reset',
            ])
            ->assertSessionHasErrors('confirm_text');

        $this->assertGreaterThan(0, ProkerUser::query()->count());

        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.reset'), [
                'period_id' => $this->period->id,
                'confirm_text' => 'RESET',
            ])
            ->assertRedirect();

        $this->assertSame(0, ProkerUser::query()->count());
    }

    public function test_daftar_and_matriks_counts_stay_consistent_with_bph_proker_and_role_permissions(): void
    {
        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 0]
        );

        // Assign voter as BPH Proker on Proker A (counts_toward_plotting_limit = true)
        ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $bphDiv->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // With count_bph_proker_toward_limit = true -> total_count = 1
        $resTrue = $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk();
        $voterRecapTrue = collect($resTrue->viewData('activityRecap'))->firstWhere('user.id', $this->voter->id);
        $this->assertSame(1, $voterRecapTrue['total_count']);
        $this->assertSame(0, $voterRecapTrue['non_limit_count']);

        // With count_bph_proker_toward_limit = false -> total_count = 0, non_limit_count = 1 (explicitly marked in both Daftar & Matriks)
        $this->window->update(['count_bph_proker_toward_limit' => false]);
        $resFalse = $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('+1 non-batas');
        $voterRecapFalse = collect($resFalse->viewData('activityRecap'))->firstWhere('user.id', $this->voter->id);
        $this->assertSame(0, $voterRecapFalse['total_count']);
        $this->assertSame(1, $voterRecapFalse['non_limit_count']);

        // BPH Umum (Kadiv, non-Inti) can view (200) in Mode Pantau, but is forbidden (403) on reset/window actions
        $kadiv = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create(['period_id' => $this->period->id, 'user_id' => $kadiv->id, 'division_id' => $this->divPsdm->id, 'position' => DivisionPosition::KepalaDivisi]);

        $this->actingAs($kadiv)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Mode Pantau');

        $this->actingAs($kadiv)
            ->post(route('dashboard.plotting.reset'), [
                'period_id' => $this->period->id,
                'confirm_text' => 'RESET',
            ])
            ->assertForbidden();
    }

    public function test_not_started_state_is_never_misread_as_penetapan_and_allows_direct_appointment_only(): void
    {
        // Case A: Never opened yet (is_open = false, opened_at = null)
        $this->window->update([
            'is_open' => false,
            'opened_at' => null,
            'starts_at' => null,
            'ends_at' => now()->addDays(3),
            'is_finalized' => false,
        ]);

        $this->assertSame(PlottingWindow::STAGE_NOT_STARTED, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Belum Dibuka')
            ->assertSee('Tersedia di Tahap 2: Penetapan');

        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Belum Dibuka
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Belum Dibuka');

        // Case B: starts_at in the future (even if is_open = true) -> still Belum Dibuka, NOT Penetapan
        $this->window->update([
            'is_open' => true,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addDays(3),
        ]);
        $this->assertSame(PlottingWindow::STAGE_NOT_STARTED, $this->window->fresh()->stage());

        // Voter cannot submit before starts_at
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertStatus(422);

        // BPH CANNOT manually assign on a self-plotting proker before Penetapan
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.manual-assign'), [
                'user_id' => $this->voter->id,
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertStatus(422);

        // BPH CAN assign on a direct-appointment proker (is_self_plotting_open = false) even during Belum Dibuka / Pemilihan
        $this->prokerC->update(['is_self_plotting_open' => false]);
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.manual-assign'), [
                'user_id' => $this->voter->id,
                'proker_id' => $this->prokerC->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertOk();
    }

    public function test_zero_pre_announcement_leakage_across_all_surfaces_and_draft_manual_assign(): void
    {
        // Place Proker A, B, C under another division so voter has no home-division access before announcement
        $otherDiv = Division::query()->create(['name' => 'Humas Eksternal', 'slug' => 'humas-eksternal', 'short_name' => 'HUMAS']);
        $this->prokerA->update(['division_id' => $otherDiv->id]);
        $this->prokerB->update(['division_id' => $otherDiv->id]);
        $this->prokerC->update(['division_id' => $otherDiv->id]);

        // Voter submits Proker A & Proker B; unfilledVoter only saves a Draft on Proker A
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertOk();

        $this->actingAs($this->unfilledVoter)
            ->postJson(route('dashboard.pengurus.plotting.draft'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                ],
            ])
            ->assertOk();

        $voterSub = ProkerUser::query()->where('user_id', $this->voter->id)->where('proker_id', $this->prokerA->id)->firstOrFail();
        $draftSub = ProkerUser::query()->where('user_id', $this->unfilledVoter->id)->where('proker_id', $this->prokerA->id)->firstOrFail();

        // Transition automatically to Stage 2 (Penetapan) after ends_at passes
        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);
        $this->assertSame(PlottingWindow::STAGE_PENETAPAN, $this->window->fresh()->stage());

        // Draft cannot be directly approved as a submitted choice in Stage 2 (treated as belum mengisi)
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $draftSub), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertStatus(422);

        // BPH places draft-only user via Tempatkan Manual in Stage 2
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.manual-assign'), [
                'user_id' => $this->unfilledVoter->id,
                'proker_id' => $this->prokerB->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertOk();

        // BPH approves voter's Proker A choice in Stage 2
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $voterSub), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertOk();

        // ZERO LEAK CHECKS before Stage 3 (Pengumuman):
        // 1. Notifications held (none sent yet!)
        $this->assertDatabaseCount('portal_notifications', 0);

        // 2. Plotting page hides SIE assignment result & boarding pass
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Tahap 2: Penetapan')
            ->assertDontSee('Hasil Resmi Penetapan Plotting Anda')
            ->assertDontSee('Boarding Pass');

        // 3. Proker Saya hides unannounced SIE proker
        $prokerIndexRes = $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.prokers.index'))
            ->assertOk();
        $this->assertCount(0, $prokerIndexRes->viewData('prokers'));

        // 4. Ruang Kerja Proker rejects access (403) before announcement
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.prokers.edit', $this->prokerA))
            ->assertForbidden();

        // 5. Dashboard overview hides unannounced SIE proker count & ongoing proker
        $dashRes = $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk();
        $this->assertSame(0, $dashRes->viewData('myProkerCount'));
        $this->assertCount(0, $dashRes->viewData('ongoingProkers'));

        // 6. Account profile hides unannounced SIE assignment
        $accountRes = $this->actingAs($this->voter)
            ->get(route('dashboard.account.show'))
            ->assertOk();
        $this->assertCount(0, $accountRes->viewData('prokerAssignments'));

        // 7. Public frontpage does not leak unannounced SIE prokerUsers
        $frontRes = $this->get(route('frontpage.proker.show', $this->prokerA->slug))->assertOk();
        $this->assertCount(0, $frontRes->viewData('proker')->prokerUsers);
    }

    public function test_extend_deadline_before_announcement_returns_to_pemilihan_and_protects_existing_assignments(): void
    {
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->sieAcara->id],
                    ['proker_id' => $this->prokerB->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertOk();

        // Enter Stage 2 and approve Proker A
        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);
        $subA = ProkerUser::query()->where('user_id', $this->voter->id)->where('proker_id', $this->prokerA->id)->firstOrFail();
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $subA), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertOk();

        // BPH Inti extends deadline before announcement via updateWindow (including informational announcement_target_at)
        $this->actingAs($this->bphInti)
            ->putJson(route('dashboard.plotting.window.update'), [
                'period_id' => $this->period->id,
                'starts_at' => now()->subHour()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'announcement_target_at' => now()->addDays(4)->format('Y-m-d H:i:s'),
                'is_open' => 1,
                'min_prokers' => 2,
                'max_prokers' => 2,
                'max_same_division' => 1,
                'count_bph_proker_toward_limit' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('stage', PlottingWindow::STAGE_PEMILIHAN);

        // Voter tries to overwrite Proker A with a different SIE (siePdd) and switch Proker B -> Proker C
        $this->actingAs($this->voter)
            ->postJson(route('dashboard.pengurus.plotting.submit'), [
                'selections' => [
                    ['proker_id' => $this->prokerA->id, 'proker_division_id' => $this->siePdd->id],
                    ['proker_id' => $this->prokerC->id, 'proker_division_id' => $this->siePdd->id],
                ],
            ])
            ->assertOk();

        // Existing Ditetapkan on Proker A (sieAcara) MUST remain untouched!
        $subA->refresh();
        $this->assertSame(ProkerAssignmentStatus::Ditetapkan, $subA->status);
        $this->assertSame($this->sieAcara->id, $subA->proker_division_id);
    }

    public function test_announcement_sends_single_notification_locks_reopen_reset_and_audits_post_announcement_correction(): void
    {
        $otherDiv = Division::query()->create(['name' => 'Medfo', 'slug' => 'medfo-test', 'short_name' => 'MEDFO']);
        $this->prokerA->update(['division_id' => $otherDiv->id]);
        $this->prokerB->update(['division_id' => $otherDiv->id]);

        // Create 1 draft-originated Ditetapkan row (to verify point 6: preserved & flagged for BPH review)
        $draftOriginated = ProkerUser::query()->create([
            'proker_id' => $this->prokerB->id,
            'proker_division_id' => $this->siePdd->id,
            'user_id' => $this->unfilledVoter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'self',
            'submitted_at' => null,
            'name' => $this->unfilledVoter->name,
            'nim' => $this->unfilledVoter->nim,
        ]);

        // Voter assigned on Proker A in Stage 2
        $voterAssigned = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'submitted_at' => now(),
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Finalize (Umumkan hasil) MUST be rejected on server (422) during Tahap 1 (Pemilihan)
        $this->assertSame(PlottingWindow::STAGE_PEMILIHAN, $this->window->fresh()->stage());
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        $this->window->update(['ends_at' => now()->subMinute()]);

        // BPH Panel flags the draft-originated assignment for review without altering it
        $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Berasal dari Draft - Perlu Tinjau');
        $this->assertTrue($draftOriginated->fresh()->isDraftOriginatedOfficial());

        // Announce results ("Umumkan hasil")
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertRedirect();

        $this->assertSame(PlottingWindow::STAGE_PENGUMUMAN, $this->window->fresh()->stage());

        // Exactly ONE announcement notification sent per affected user
        $this->assertSame(1, PortalNotification::query()->where('user_id', $this->voter->id)->where('type', 'plotting_announced')->count());
        $this->assertSame(1, PortalNotification::query()->where('user_id', $this->unfilledVoter->id)->where('type', 'plotting_announced')->count());

        // Calling finalize again in Tahap 3 (Pengumuman) MUST be rejected (422) and NOT duplicate notifications
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertStatus(422);
        $this->assertSame(1, PortalNotification::query()->where('user_id', $this->voter->id)->where('type', 'plotting_announced')->count());

        // After announcement, voter CAN now access Proker Saya & Ruang Kerja Proker
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.prokers.edit', $this->prokerA))
            ->assertOk();

        // After announcement, reopen & reset routes MUST be rejected on server (422)
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.reopen'), ['period_id' => $this->period->id])
            ->assertStatus(422);
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.reset'), [
                'period_id' => $this->period->id,
                'confirm_text' => 'RESET',
            ])
            ->assertStatus(422);

        // Post-announcement correction without reason is rejected (422)
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $voterAssigned), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'is_transfer' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('requires_correction_reason', true);

        // Post-announcement correction WITH reason succeeds, logs ActivityLog, and notifies affected user
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $voterAssigned), [
                'proker_id' => $this->prokerA->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'is_transfer' => true,
                'correction_reason' => 'Penyesuaian kebutuhan personel SIE PDD',
            ])
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->bphInti->id,
            'action' => 'plotting.post_announcement_correction',
            'subject_id' => $voterAssigned->id,
        ]);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->voter->id,
            'type' => 'plotting_correction',
        ]);
    }

    public function test_simpan_pengaturan_button_visibility_across_all_stages_and_roles(): void
    {
        $kadiv = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $this->period->id,
            'user_id' => $kadiv->id,
            'division_id' => $this->divPsdm->id,
            'position' => DivisionPosition::KepalaDivisi,
        ]);

        // 1. Belum Dibuka -> visible for BPH Inti, hidden for Mode Pantau
        $this->window->update(['is_open' => false, 'opened_at' => null, 'starts_at' => now()->addHour(), 'is_finalized' => false]);
        $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk()->assertSee('Simpan pengaturan');
        $this->actingAs($kadiv)->get(route('dashboard.plotting.index'))->assertOk()->assertDontSee('Simpan pengaturan');

        // 2. Tahap 1: Pemilihan -> visible for BPH Inti, hidden for Mode Pantau
        $this->window->update(['is_open' => true, 'opened_at' => now()->subHour(), 'starts_at' => now()->subHour(), 'ends_at' => now()->addDay()]);
        $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk()->assertSee('Simpan pengaturan');
        $this->actingAs($kadiv)->get(route('dashboard.plotting.index'))->assertOk()->assertDontSee('Simpan pengaturan');

        // 3. Tahap 2: Penetapan -> visible for BPH Inti, hidden for Mode Pantau
        $this->window->update(['ends_at' => now()->subMinute()]);
        $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk()->assertSee('Simpan pengaturan');
        $this->actingAs($kadiv)->get(route('dashboard.plotting.index'))->assertOk()->assertDontSee('Simpan pengaturan');

        // 4. Tahap 3: Pengumuman -> hidden for both BPH Inti and Mode Pantau
        $this->window->update(['is_open' => false, 'is_finalized' => true, 'finalized_at' => now()]);
        $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk()->assertDontSee('Simpan pengaturan');
        $this->actingAs($kadiv)->get(route('dashboard.plotting.index'))->assertOk()->assertDontSee('Simpan pengaturan');
    }

    public function test_max_ditetapkan_enforced_across_all_paths_and_active_diajukan_only_warns(): void
    {
        // Window allows max_prokers = 2, max_same_division = 2
        $this->window->update([
            'max_prokers' => 2,
            'max_same_division' => 2,
            'ends_at' => now()->subMinute(),
        ]);

        $prokerD = Proker::query()->create(['period_id' => $this->period->id, 'division_id' => $this->divPsdm->id, 'name' => 'Proker Delta', 'slug' => 'proker-delta', 'status' => true, 'is_self_plotting_open' => true]);
        ProkerDivisionQuota::query()->create(['proker_id' => $prokerD->id, 'proker_division_id' => $this->sieAcara->id, 'quota' => 5]);
        ProkerDivisionQuota::query()->create(['proker_id' => $prokerD->id, 'proker_division_id' => $this->siePdd->id, 'quota' => 5]);

        // Voter has 1 Ditetapkan (Proker A) + 1 Diajukan (Proker B)
        ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);
        $pendingB = ProkerUser::query()->create([
            'proker_id' => $this->prokerB->id,
            'proker_division_id' => $this->siePdd->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => now(),
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Manual assign to Proker C (total Ditetapkan becomes 2 <= 2, total active becomes 3 > 2): ALLOWED with warning!
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.manual-assign'), [
                'user_id' => $this->voter->id,
                'proker_id' => $this->prokerC->id,
                'proker_division_id' => $this->sieAcara->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertOk()
            ->assertJsonPath('warning', fn ($w): bool => is_string($w) && str_contains($w, 'baris aktif'));

        // Now voter already has 2 Ditetapkan (A, C). All 3 paths MUST reject a 3rd Ditetapkan (422):
        // 1. Tetapkan (pendingB) -> 422
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $pendingB), [
                'proker_id' => $this->prokerB->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
            ])
            ->assertStatus(422);

        // 2. Alihkan (pendingB -> prokerD) -> 422
        $this->actingAs($this->bphInti)
            ->patchJson(route('dashboard.plotting.assignments.update', $pendingB), [
                'proker_id' => $prokerD->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
                'status' => ProkerAssignmentStatus::Ditetapkan->value,
                'is_transfer' => true,
            ])
            ->assertStatus(422);

        // 3. Tempatkan Manual (prokerD) -> 422
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.manual-assign'), [
                'user_id' => $this->voter->id,
                'proker_id' => $prokerD->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertStatus(422);

        // Verify Stage 2 copy uses "BPH Inti" and never "SIE SIE."
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('BPH Inti')
            ->assertDontSee('SIE SIE.');
    }

    public function test_unselected_submitted_choices_show_tidak_terpilih_and_zero_proker_submitter_gets_one_notification(): void
    {
        // Voter submits Proker A & receives 0 Ditetapkan
        $unselectedRow = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => now(),
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Unfilled voter only saves a draft (submitted_at = null)
        $draftRow = ProkerUser::query()->create([
            'proker_id' => $this->prokerB->id,
            'proker_division_id' => $this->siePdd->id,
            'user_id' => $this->unfilledVoter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => null,
            'name' => $this->unfilledVoter->name,
            'nim' => $this->unfilledVoter->nim,
        ]);

        // Move to Stage 2 -> Announce
        $this->window->update(['ends_at' => now()->subMinute()]);
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertRedirect();

        // DB status stays 'diajukan' (never modified)
        $this->assertSame(ProkerAssignmentStatus::Diajukan, $unselectedRow->fresh()->status);
        $this->assertSame(ProkerAssignmentStatus::Diajukan, $draftRow->fresh()->status);

        // Voter (submitted, 0 assigned) sees "Tidak terpilih" AND receives exactly 1 announcement notification
        $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Pilihan Tidak Terpilih')
            ->assertSee('Tidak terpilih')
            ->assertSee('Proker Alpha');

        $this->assertSame(
            1,
            PortalNotification::query()
                ->where('user_id', $this->voter->id)
                ->where('type', 'plotting_announced')
                ->count()
        );
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $this->voter->id,
            'type' => 'plotting_announced',
            'body' => 'Hasil plotting periode ini telah diumumkan. Anda belum mendapatkan penempatan proker pada hasil pengumuman ini. Buka halaman Plotting Proker untuk melihat status pilihan Anda.',
        ]);

        // Draft-only user does NOT see "Tidak terpilih" and does NOT receive announcement notification
        $this->actingAs($this->unfilledVoter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertDontSee('Pilihan Tidak Terpilih')
            ->assertDontSee('Tidak terpilih');

        $this->assertSame(
            0,
            PortalNotification::query()
                ->where('user_id', $this->unfilledVoter->id)
                ->where('type', 'plotting_announced')
                ->count()
        );

        // After announcement, plottingTakenCount on dashboard excludes leftover 'diajukan' rows
        $dashRes = $this->actingAs($this->voter)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk();
        $this->assertSame(0, $dashRes->viewData('plottingTakenCount'));
    }

    public function test_proker_committee_endpoints_cannot_bypass_plotting_rules_for_self_plotting_prokers(): void
    {
        $pendingRow = ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => now(),
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Even BPH Inti cannot bypass Panel Plotting via updateCommittee/destroyCommittee on self-plotting proker
        foreach (['pemilihan', 'penetapan', 'pengumuman'] as $mode) {
            if ($mode === 'pemilihan') {
                $this->window->update(['is_open' => true, 'opened_at' => now()->subHour(), 'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'is_finalized' => false]);
            } elseif ($mode === 'penetapan') {
                $this->window->update(['ends_at' => now()->subMinute(), 'is_finalized' => false]);
            } else {
                $this->window->update(['is_open' => false, 'is_finalized' => true, 'finalized_at' => now()]);
            }

            $this->actingAs($this->bphInti)
                ->patch(route('dashboard.pengurus.prokers.committee.update', [$this->prokerA, $pendingRow]), [
                    'proker_division_id' => $this->sieAcara->id,
                    'level' => ProkerMemberLevel::Co->value,
                    'status' => ProkerAssignmentStatus::Ditetapkan->value,
                ])
                ->assertRedirect()
                ->assertSessionHasErrors('committee');

            $this->assertSame(ProkerAssignmentStatus::Diajukan, $pendingRow->fresh()->status);

            $this->actingAs($this->bphInti)
                ->delete(route('dashboard.pengurus.prokers.committee.destroy', [$this->prokerA, $pendingRow]))
                ->assertRedirect()
                ->assertSessionHasErrors('committee');

            $this->assertDatabaseHas('proker_users', ['id' => $pendingRow->id]);
        }

        // storeCommittee() also blocks adding internal member on self-plotting proker
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.pengurus.prokers.committee.store', $this->prokerA), [
                'user_id' => $this->unfilledVoter->id,
                'proker_division_id' => $this->siePdd->id,
                'level' => ProkerMemberLevel::Anggota->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('committee');

        $this->assertDatabaseMissing('proker_users', [
            'proker_id' => $this->prokerA->id,
            'user_id' => $this->unfilledVoter->id,
        ]);

        // Modal "Umumkan hasil" summary includes pending_submitted_count warning during Stage 2
        $this->window->update(['is_open' => true, 'ends_at' => now()->subMinute(), 'is_finalized' => false]);
        $panelRes = $this->actingAs($this->bphInti)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Pilihan Belum Diproses');
        $this->assertSame(1, $panelRes->viewData('announcementSummary')['pending_submitted_count']);
    }

    public function test_auto_fill_unfilled_and_draft_users_preview_commit_rules_and_notes(): void
    {
        // Window allows min=2, max=2, max_same_division=1
        $this->window->update([
            'is_open' => true,
            'opened_at' => now()->subHour(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'is_finalized' => false,
        ]);

        // Outside Stage 2 (Pemilihan) -> preview & commit MUST be rejected (422)
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.auto-fill.preview'), ['period_id' => $this->period->id])
            ->assertStatus(422);

        // Give voter a Draft on Proker A; unfilledVoter has 0 rows
        ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => null,
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Enter Stage 2 (Penetapan)
        $this->window->update(['ends_at' => now()->subMinute()]);

        // Preview returns proposals without writing to DB
        $previewRes = $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.auto-fill.preview'), ['period_id' => $this->period->id])
            ->assertOk();

        $placements = $previewRes->json('placements');
        $this->assertCount(4, $placements); // 2 users * min 2 prokers
        $this->assertSame(0, ProkerUser::query()->where('status', ProkerAssignmentStatus::Ditetapkan)->count());

        // Commit applies placements as Anggota with automatic notes and logs to ActivityLog
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.auto-fill.commit'), [
                'period_id' => $this->period->id,
                'placements' => $placements,
            ])
            ->assertOk()
            ->assertJsonPath('applied', 4);

        $this->assertSame(2, ProkerUser::query()->where('user_id', $this->voter->id)->where('status', ProkerAssignmentStatus::Ditetapkan)->count());
        $this->assertSame(2, ProkerUser::query()->where('user_id', $this->unfilledVoter->id)->where('status', ProkerAssignmentStatus::Ditetapkan)->count());
        $this->assertDatabaseHas('proker_users', [
            'user_id' => $this->unfilledVoter->id,
            'level' => ProkerMemberLevel::Anggota->value,
            'note' => 'Ditempatkan otomatis oleh sistem (tidak mengirim pilihan)',
        ]);
        $this->assertDatabaseHas('proker_users', [
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota->value,
            'note' => 'Ditempatkan otomatis oleh sistem (pilihan hanya draft)',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'plotting.auto_fill_unfilled',
        ]);

        // Zero notifications sent during Stage 2 (held until announcement)
        $this->assertSame(0, PortalNotification::query()->count());

        // Announce results -> participant sees the polite automatic-placement note
        $this->actingAs($this->bphInti)
            ->post(route('dashboard.plotting.finalize'), ['period_id' => $this->period->id])
            ->assertRedirect();

        $this->actingAs($this->unfilledVoter)
            ->get(route('dashboard.pengurus.plotting.index'))
            ->assertOk()
            ->assertSee('Ditempatkan otomatis oleh sistem (tidak mengirim pilihan)');

        // Outside Stage 2 (Pengumuman) -> auto-fill preview rejected (422)
        $this->actingAs($this->bphInti)
            ->postJson(route('dashboard.plotting.auto-fill.preview'), ['period_id' => $this->period->id])
            ->assertStatus(422);
    }

    public function test_pemerataan_excludes_draft_and_post_announcement_leftover_diajukan(): void
    {
        // Voter has 1 Ditetapkan + 1 Draft + 1 Submitted Diajukan
        ProkerUser::query()->create([
            'proker_id' => $this->prokerA->id,
            'proker_division_id' => $this->sieAcara->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $this->prokerB->id,
            'proker_division_id' => $this->siePdd->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 1,
            'submitted_at' => null, // Draft -> MUST NOT be counted!
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $this->prokerC->id,
            'proker_division_id' => $this->siePdd->id,
            'user_id' => $this->voter->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Diajukan,
            'assigned_by' => 'self',
            'priority' => 2,
            'submitted_at' => now(), // Submitted -> counted in Stage 2, excluded after Stage 3!
            'name' => $this->voter->name,
            'nim' => $this->voter->nim,
        ]);

        // Stage 2 (Penetapan): total_count = 2 (1 Ditetapkan + 1 Submitted; Draft excluded!)
        $this->window->update(['ends_at' => now()->subMinute(), 'is_finalized' => false]);
        $s2Res = $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk();
        $s2Recap = collect($s2Res->viewData('activityRecap'))->firstWhere('user.id', $this->voter->id);
        $this->assertSame(2, $s2Recap['total_count']);

        // Stage 3 (Pengumuman): total_count = 1 (ONLY Ditetapkan!)
        $this->window->update(['is_open' => false, 'is_finalized' => true, 'finalized_at' => now()]);
        $s3Res = $this->actingAs($this->bphInti)->get(route('dashboard.plotting.index'))->assertOk();
        $s3Recap = collect($s3Res->viewData('activityRecap'))->firstWhere('user.id', $this->voter->id);
        $this->assertSame(1, $s3Recap['total_count']);
    }
}
