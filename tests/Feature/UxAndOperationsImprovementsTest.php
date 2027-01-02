<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\CustomFormField;
use App\Models\CustomFormSubmission;
use App\Models\Division;
use App\Models\Election;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\PortalNotification;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UxAndOperationsImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function seedWorkspace(): array
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $prevPeriod = Period::query()->create([
            'name' => 'HIMATIF 2025/2026',
            'slug' => '2025',
            'is_active' => false,
        ]);

        $division = Division::query()->create([
            'name' => 'Litbang',
            'slug' => 'litbang',
            'short_name' => 'LITBANG',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $bphUmum = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Ketua Umum',
            'nim' => '242410101001',
            'email' => '242410101001@mail.unej.ac.id',
            'year_entry' => 2024,
            'is_active' => true,
        ]);
        $bphUmum->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::KetuaUmum,
        ]);

        $ketupel = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Ketupel TIC',
            'nim' => '252410101002',
            'email' => '252410101002@mail.unej.ac.id',
            'year_entry' => 2025,
            'is_active' => true,
        ]);
        $ketupel->periodAssignments()->create([
            'period_id' => $prevPeriod->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
        ]);
        $ketupel->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $coPdd = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'CO PDD',
            'nim' => '252410101003',
            'email' => '252410101003@mail.unej.ac.id',
            'year_entry' => 2025,
            'is_active' => true,
        ]);
        $coPdd->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $regularMember = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Anggota Acara',
            'nim' => '262410101004',
            'email' => '262410101004@mail.unej.ac.id',
            'year_entry' => 2026,
            'is_active' => true,
        ]);
        $regularMember->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'is_active' => true, 'sort_order' => 1]
        );
        $pddDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'pdd'],
            ['name' => 'SIE PDD', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );
        $acaraDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'SIE Acara', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 3]
        );

        PlottingWindow::query()->create([
            'period_id' => $period->id,
            'is_open' => true,
            'is_finalized' => false,
            'max_same_division' => 2,
            'min_prokers' => 1,
            'max_prokers' => 3,
            'count_bph_proker_toward_limit' => true,
        ]);

        $proker = Proker::query()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'name' => 'TIC 2026',
            'slug' => 'tic-2026-ux',
            'status' => true,
            'is_self_plotting_open' => false,
            'allows_external_committee' => true,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $bphDiv->id,
            'user_id' => $ketupel->id,
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $ketupel->name,
            'nim' => $ketupel->nim,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $coPdd->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $coPdd->name,
            'nim' => $coPdd->nim,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $acaraDiv->id,
            'user_id' => $regularMember->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $regularMember->name,
            'nim' => $regularMember->nim,
        ]);

        return compact('period', 'division', 'bphUmum', 'ketupel', 'coPdd', 'regularMember', 'bphDiv', 'pddDiv', 'acaraDiv', 'proker');
    }

    public function test_login_page_copywriting_and_sidebar_publication_visibility(): void
    {
        $env = $this->seedWorkspace();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Portal Pengurus')
            ->assertDontSee('&middot;');

        // CO PDD & BPH Umum can access publication sidebar menu; regular SIE Acara member cannot
        $this->assertTrue($env['bphUmum']->canAccessPublicationTickets());
        $this->assertTrue($env['coPdd']->canAccessPublicationTickets());
        $this->assertTrue($env['ketupel']->canAccessPublicationTickets());
        $this->assertFalse($env['regularMember']->canAccessPublicationTickets());

        $this->actingAs($env['regularMember'])
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertDontSee('Approval Publikasi');

        $this->actingAs($env['coPdd'])
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Approval Publikasi');
    }

    public function test_pengurus_jobdesk_file_upload_notifies_co_and_co_can_approve_or_revise(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $env = $this->seedWorkspace();
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];
        $coPdd = $env['coPdd'];

        $externalMember = User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Panitia PDD Eksternal',
            'nim' => '252410109901',
            'email' => '252410109901@mail.unej.ac.id',
            'is_active' => true,
        ]);
        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $externalMember->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $externalMember->name,
            'nim' => $externalMember->nim,
        ]);

        $jobdesk = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'section' => 'Pra-Acara',
            'title' => 'Poster Utama TIC',
            'status' => JobdeskStatus::Pending,
        ]);

        // External submits via portal -> CO PDD receives notification
        $this->actingAs($externalMember)->post(route('dashboard.external.prokers.jobdesks.submit', [$proker, $jobdesk]), [
            'submission_url' => 'https://canva.com/design/abc/edit',
            'submission_file' => UploadedFile::fake()->create('poster.png', 50, 'image/png'),
        ])->assertRedirect();

        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $coPdd->id,
            'type' => 'jobdesk_submitted',
            'related_id' => $jobdesk->id,
        ]);

        // CO PDD requests revision -> external submitter receives revision notification
        $this->actingAs($coPdd)->post(route('dashboard.pengurus.prokers.jobdesks.review', [$proker, $jobdesk]), [
            'decision' => 'revise',
            'review_note' => 'Perbesar logo HIMATIF di kanan atas',
        ])->assertRedirect();

        $jobdesk->refresh();
        $this->assertSame(JobdeskStatus::InProgress, $jobdesk->status);
        $this->assertStringContainsString('[Revisi CO]: Perbesar logo HIMATIF di kanan atas', (string) $jobdesk->submission_note);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $externalMember->id,
            'type' => 'jobdesk_revision',
            'action_url' => route('dashboard.external.prokers.show', $proker->id),
        ]);

        // CO PDD approves -> Done + approval notification
        $this->actingAs($coPdd)->post(route('dashboard.pengurus.prokers.jobdesks.review', [$proker, $jobdesk]), [
            'decision' => 'approve',
        ])->assertRedirect();

        $jobdesk->refresh();
        $this->assertSame(JobdeskStatus::Done, $jobdesk->status);
        $this->assertDatabaseHas('portal_notifications', [
            'user_id' => $externalMember->id,
            'type' => 'jobdesk_approved',
        ]);

        // Pengurus direct file upload on jobdesk submit
        $acaraJob = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $env['acaraDiv']->id,
            'section' => 'Hari-H',
            'title' => 'Rundown Final',
            'status' => JobdeskStatus::Pending,
        ]);

        $this->actingAs($env['regularMember'])->post(route('dashboard.pengurus.prokers.jobdesks.submit', [$proker, $acaraJob]), [
            'submission_file' => UploadedFile::fake()->create('rundown.pdf', 80, 'application/pdf'),
            'submission_note' => 'Sudah final',
        ])->assertRedirect();

        $acaraJob->refresh();
        $this->assertNotNull($acaraJob->submission_file_path);
        $this->assertSame('rundown.pdf', $acaraJob->submission_file_name);
        $this->assertSame(JobdeskStatus::InProgress, $acaraJob->status);
        $this->assertTrue(PortalNotification::query()->where('user_id', $env['ketupel']->id)->where('type', 'jobdesk_submitted')->exists());
    }

    public function test_bulk_external_import_via_text_and_custom_form_respects_quota(): void
    {
        $env = $this->seedWorkspace();
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];
        $ketupel = $env['ketupel'];

        $proker->quotas()->create([
            'proker_division_id' => $pddDiv->id,
            'quota' => 2,
            'external_quota' => 2,
        ]);

        // Bulk paste text: 1 internal (skipped), 1 valid UNEJ, 1 student NIM with personal email bound to campus email, 1 over quota (skipped)
        $bulkText = implode("\n", [
            'Nama, NIM, Email',
            "{$env['regularMember']->name}, {$env['regularMember']->nim}",
            'Budi Utomo, 242410105501',
            'Siti Rahma, 242410105502, siti.rahma@gmail.com',
            'Over Quota, 242410105503',
        ]);

        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.bulk-external', $proker), [
            'proker_division_id' => $pddDiv->id,
            'source' => 'text',
            'bulk_rows' => $bulkText,
        ])->assertRedirect()->assertSessionHas('bulk_external_summary');

        $this->assertDatabaseHas('users', ['email' => '242410105501@mail.unej.ac.id', 'role' => UserRole::External->value]);
        $this->assertDatabaseHas('users', ['email' => '242410105502@mail.unej.ac.id', 'role' => UserRole::External->value]);
        $this->assertDatabaseMissing('users', ['email' => 'siti.rahma@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => '242410105503@mail.unej.ac.id']);

        // Form import on SIE Acara (no external_quota limit = flexible)
        $form = CustomForm::query()->create([
            'proker_id' => $proker->id,
            'title' => 'Oprek Panitia TIC',
            'slug' => 'oprek-tic-2026',
            'is_active' => true,
        ]);
        $fNama = CustomFormField::query()->create(['custom_form_id' => $form->id, 'label' => 'Nama Lengkap', 'type' => 'text', 'sort_order' => 1]);
        $fNim = CustomFormField::query()->create(['custom_form_id' => $form->id, 'label' => 'NIM', 'type' => 'text', 'sort_order' => 2]);

        $sub = CustomFormSubmission::query()->create(['custom_form_id' => $form->id, 'submitted_at' => now()]);
        $sub->answers()->create(['field_id' => $fNama->id, 'value' => 'Andi Pendaftar']);
        $sub->answers()->create(['field_id' => $fNim->id, 'value' => '252410107777']);

        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.bulk-external', $proker), [
            'proker_division_id' => $env['acaraDiv']->id,
            'source' => 'form',
            'custom_form_id' => $form->id,
        ])->assertRedirect()->assertSessionHas('bulk_external_summary');

        $this->assertDatabaseHas('users', ['email' => '252410107777@mail.unej.ac.id', 'role' => UserRole::External->value]);
    }

    public function test_plotting_panel_displays_quota_balance_summary(): void
    {
        $env = $this->seedWorkspace();
        $env['proker']->quotas()->create([
            'proker_division_id' => $env['pddDiv']->id,
            'quota' => 2,
            'external_quota' => 3,
        ]);

        $response = $this->actingAs($env['bphUmum'])
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Kuota per proker');

        $quotaBalance = $response->viewData('quotaBalance');
        $this->assertSame(2, $quotaBalance['total_internal_slots']);
        $this->assertSame(3, $quotaBalance['total_external_slots']);
    }

    public function test_form_builder_syncs_full_proker_timeline_when_enabled_and_preserves_when_disabled(): void
    {
        $env = $this->seedWorkspace();
        $proker = $env['proker'];
        $proker->update([
            'timeline' => [['Sosialisasi', '2026-09-01', '2026-09-05']],
            'is_timeline_open' => false,
        ]);

        // 1. Saving with sync_proker_timeline=0 must NOT touch existing proker timeline
        $this->actingAs($env['bphUmum'])
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'Form Presensi IT Dev',
                'proker_id' => $proker->id,
                'is_active' => 1,
                'sync_proker_timeline' => 0,
                'fields_json' => json_encode([
                    ['label' => 'Nama', 'type' => 'short_text', 'is_required' => true],
                ]),
            ])
            ->assertRedirect();

        $proker->refresh();
        $this->assertSame([['Sosialisasi', '2026-09-01', '2026-09-05']], $proker->timeline);
        $this->assertFalse($proker->is_timeline_open);

        // 2. Saving with sync_proker_timeline=1 by non-PEMTEK queues timeline until PEMTEK/Admin approves
        $this->actingAs($env['bphUmum'])
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'Pendaftaran IT Dev 2026',
                'proker_id' => $proker->id,
                'is_active' => 1,
                'sync_proker_timeline' => 1,
                'proker_is_timeline_open' => 1,
                'proker_timeline_titles' => ['Sosialisasi', 'Pendaftaran', 'Pelaksanaan'],
                'proker_timeline_starts' => ['2026-09-01', '2026-09-10', '2026-09-25'],
                'proker_timeline_ends' => ['2026-09-05', '2026-09-20', '2026-09-26'],
                'fields_json' => json_encode([
                    ['label' => 'Nama Lengkap', 'type' => 'short_text', 'is_required' => true],
                ]),
            ])
            ->assertRedirect();

        $pendingForm = CustomForm::query()->where('title', 'Pendaftaran IT Dev 2026')->firstOrFail();
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $this->actingAs($admin)
            ->post(route('dashboard.admin.forms.approve-proker-link', $pendingForm))
            ->assertRedirect();

        $proker->refresh();
        $this->assertTrue($proker->is_timeline_open);
        $this->assertSame([
            ['Sosialisasi', '2026-09-01', '2026-09-05'],
            ['Pendaftaran', '2026-09-10', '2026-09-20'],
            ['Pelaksanaan', '2026-09-25', '2026-09-26'],
        ], $proker->timeline);
    }

    public function test_form_linked_to_pemilu_proker_auto_connects_active_election(): void
    {
        $env = $this->seedWorkspace();
        $pemiluProker = Proker::query()->create([
            'period_id' => $env['period']->id,
            'name' => 'PEMILU HIMATIF 2026',
            'slug' => 'pemilu-himatif-2026',
            'status' => true,
        ]);
        $election = Election::query()->create([
            'year' => 2026,
            'theme' => 'Pemilu Raya HIMATIF 2026',
            'is_active' => true,
            'campaign_start_at' => now()->subDays(5),
            'campaign_end_at' => now()->subDays(2),
            'voting_start_at' => now()->addDay(),
            'voting_end_at' => now()->addDays(2),
        ]);

        // Linking to Proker Pemilu with nim + voting_mode fields auto-assigns active election_id
        $this->actingAs($env['bphUmum'])
            ->post(route('dashboard.admin.forms.store'), [
                'title' => 'Konfirmasi Mode Voting Pemilu 2026',
                'proker_id' => $pemiluProker->id,
                'is_active' => 1,
                'fields_json' => json_encode([
                    ['label' => 'NIM', 'type' => 'short_text', 'election_role' => 'nim', 'is_required' => true],
                    ['label' => 'Mode Voting', 'type' => 'radio', 'election_role' => 'voting_mode', 'options' => ['Online', 'Offline'], 'is_required' => true],
                ]),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('custom_forms', [
            'proker_id' => $pemiluProker->id,
            'election_id' => $election->id,
        ]);
    }
}
