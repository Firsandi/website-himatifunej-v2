<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\Division;
use App\Models\Meeting;
use App\Models\Period;
use App\Models\PlottingWindow;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExternalCommitteeTest extends TestCase
{
    use RefreshDatabase;

    private function seedBaseEnvironment(): array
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
            'name' => 'Pengembangan Teknologi',
            'slug' => 'pengembangan-teknologi',
            'short_name' => 'PEMTEK',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $bphUmum = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Ketua Umum',
            'nim' => '242410100001',
            'email' => '242410100001@mail.unej.ac.id',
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
            'name' => 'Ketua Panitia TIC',
            'nim' => '252410100002',
            'email' => '252410100002@mail.unej.ac.id',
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

        $internalMember = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Pengurus Internal',
            'nim' => '262410100003',
            'email' => '262410100003@mail.unej.ac.id',
            'year_entry' => 2026,
            'is_active' => true,
        ]);
        $internalMember->periodAssignments()->create([
            'period_id' => $period->id,
            'division_id' => $division->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $bphDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            [
                'name' => 'Ketua Panitia',
                'is_bph_proker' => true,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $pddDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'pdd'],
            [
                'name' => 'SIE PDD',
                'is_bph_proker' => false,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        $acaraDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'acara'],
            [
                'name' => 'SIE Acara',
                'is_bph_proker' => false,
                'is_active' => true,
                'sort_order' => 3,
            ]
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
            'slug' => 'tic-2026',
            'status' => true,
            'is_self_plotting_open' => false,
            'allows_external_committee' => false,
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

        return compact('period', 'division', 'bphUmum', 'ketupel', 'internalMember', 'bphDiv', 'pddDiv', 'acaraDiv', 'proker');
    }

    public function test_plotting_toggle_hides_external_quota_and_blocks_external_registration_when_disabled(): void
    {
        $env = $this->seedBaseEnvironment();
        $bphUmum = $env['bphUmum'];
        $ketupel = $env['ketupel'];
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];

        // Panel plotting hides external input label when allows_external_committee = false
        $this->actingAs($bphUmum)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('Kuota per proker')
            ->assertSee('Buka Panitia Eksternal');

        // Saving quotas while disabled forces external_quota = 0
        $this->actingAs($bphUmum)->put(route('dashboard.plotting.quotas.update', $proker), [
            'quotas' => [$pddDiv->id => 1],
            'external_quotas' => [$pddDiv->id => 5],
        ])->assertRedirect();

        $this->assertDatabaseHas('proker_division_quotas', [
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'quota' => 1,
            'external_quota' => 0,
        ]);

        // BPH Proker cannot add external member when disabled
        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.store', $proker), [
            'is_external' => '1',
            'proker_division_id' => $pddDiv->id,
            'name' => 'Nadia Putri',
            'nim' => '242410102099',
        ])->assertSessionHasErrors('committee');
    }

    public function test_external_member_provisioning_separates_quota_and_provisions_unej_email(): void
    {
        $env = $this->seedBaseEnvironment();
        $bphUmum = $env['bphUmum'];
        $ketupel = $env['ketupel'];
        $internal = $env['internalMember'];
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];

        // Enable external committee & open self plotting? Test quota separation with internal quota = 1, external quota = 1
        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.prokers.settings', $proker), [
            'is_self_plotting_open' => '0',
            'allows_external_committee' => '1',
        ])->assertRedirect();

        $this->actingAs($bphUmum)->put(route('dashboard.plotting.quotas.update', $proker), [
            'quotas' => [$pddDiv->id => 1],
            'external_quotas' => [$pddDiv->id => 1],
        ])->assertRedirect();

        $response = $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.store', $proker), [
            'is_external' => '1',
            'proker_division_id' => $pddDiv->id,
            'name' => 'Nadia Putri',
            'nim' => '242410102099',
        ]);

        $response->assertRedirect()->assertSessionHas('external_credentials');

        $externalUser = User::query()->where('nim', '242410102099')->firstOrFail();
        $this->assertSame(UserRole::External, $externalUser->role);
        $this->assertSame('242410102099@mail.unej.ac.id', $externalUser->email);

        $this->assertDatabaseHas('proker_users', [
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'user_id' => $externalUser->id,
            'assigned_by' => 'external',
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ]);

        // Second external member is blocked by external_quota = 1
        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.store', $proker), [
            'is_external' => '1',
            'proker_division_id' => $pddDiv->id,
            'name' => 'Raka Pratama',
            'nim' => '242410102088',
        ])->assertSessionHasErrors('committee');

        // Cannot disable allows_external_committee while external member exists
        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.prokers.settings', $proker), [
            'allows_external_committee' => '0',
        ])->assertSessionHasErrors('plotting');

        // Open self-plotting: internal member can STILL take the 1 internal slot (external member did not consume it!)
        $proker->update(['is_self_plotting_open' => true]);
        $this->actingAs($internal)->post(route('dashboard.pengurus.plotting.apply', $proker), [
            'proker_division_id' => $pddDiv->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_external_user_portal_access_jobdesk_submission_and_strict_isolation(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $env = $this->seedBaseEnvironment();
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];
        $acaraDiv = $env['acaraDiv'];

        $proker->update(['allows_external_committee' => true]);

        $externalUser = User::query()->create([
            'role' => UserRole::External,
            'name' => 'Nadia Putri',
            'nim' => '242410102099',
            'email' => '242410102099@mail.unej.ac.id',
            'password' => Hash::make('Secret123'),
            'is_active' => true,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $externalUser->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $externalUser->name,
            'nim' => $externalUser->nim,
        ]);

        $pddJob = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'section' => 'Pra-Acara',
            'title' => 'Desain Feed Teaser TIC',
            'status' => JobdeskStatus::Pending,
        ]);

        $acaraJob = ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Pra-Acara',
            'title' => 'Rundown Internal Acara',
            'status' => JobdeskStatus::Pending,
        ]);

        Meeting::query()->create([
            'title' => 'Rapat Koordinasi TIC',
            'scope' => 'proker',
            'proker_id' => $proker->id,
            'created_by' => $env['bphUmum']->id,
            'scheduled_at' => now()->addDays(2),
            'location_type' => 'online',
        ]);

        Meeting::query()->create([
            'title' => 'Rapat Pleno Internal HIMATIF',
            'scope' => 'all_pengurus',
            'created_by' => $env['bphUmum']->id,
            'scheduled_at' => now()->addDays(3),
            'location_type' => 'offline',
        ]);

        // Can access external portal & see own jobdesk + proker meeting only
        $this->actingAs($externalUser)
            ->get(route('dashboard.external.index'))
            ->assertOk()
            ->assertSee('Desain Feed Teaser TIC')
            ->assertSee('Rapat Koordinasi TIC')
            ->assertDontSee('Rapat Pleno Internal HIMATIF');

        $this->actingAs($externalUser)
            ->get(route('dashboard.external.prokers.index'))
            ->assertOk()
            ->assertSee('TIC 2026');

        $this->actingAs($externalUser)
            ->get(route('dashboard.external.prokers.show', $proker))
            ->assertOk()
            ->assertSee('Desain Feed Teaser TIC')
            ->assertDontSee('Rundown Internal Acara');

        // Can submit jobdesk for own division (URL + file upload)
        $this->actingAs($externalUser)->post(route('dashboard.external.prokers.jobdesks.submit', [$proker, $pddJob]), [
            'submission_url' => 'https://canva.com/design/DAGx-tic-teaser/edit',
            'submission_file' => UploadedFile::fake()->create('teaser.png', 100, 'image/png'),
            'submission_note' => 'Draft pertama selesai',
        ])->assertRedirect(route('dashboard.external.prokers.show', $proker));

        $pddJob->refresh();
        $this->assertSame(JobdeskStatus::InProgress, $pddJob->status);
        $this->assertSame($externalUser->id, $pddJob->submitted_by);
        $this->assertNotNull($pddJob->submission_file_path);

        // Cannot submit jobdesk of another division
        $this->actingAs($externalUser)->post(route('dashboard.external.prokers.jobdesks.submit', [$proker, $acaraJob]), [
            'submission_url' => 'https://example.com/hack',
        ])->assertForbidden();

        // Strictly forbidden from internal modules
        $this->actingAs($externalUser)->get(route('dashboard.pengurus.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('dashboard.pengurus.plotting.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('dashboard.publications.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('dashboard.archives.bank.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('dashboard.adoption.index'))->assertForbidden();
        $this->actingAs($externalUser)->get(route('dashboard.admin.index'))->assertForbidden();

        // Meeting list shows proker meeting only, NOT all_pengurus meeting
        $this->actingAs($externalUser)
            ->get(route('dashboard.meetings.index'))
            ->assertOk()
            ->assertSee('Rapat Koordinasi TIC')
            ->assertDontSee('Rapat Pleno Internal HIMATIF');
    }

    public function test_external_user_is_blocked_when_all_assigned_prokers_are_inactive(): void
    {
        $env = $this->seedBaseEnvironment();
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];

        $externalUser = User::query()->create([
            'role' => UserRole::External,
            'name' => 'Nadia Putri',
            'nim' => '242410102099',
            'email' => '242410102099@mail.unej.ac.id',
            'password' => Hash::make('Secret123'),
            'is_active' => true,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $externalUser->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $externalUser->name,
            'nim' => $externalUser->nim,
        ]);

        // Deactivate proker
        $proker->update(['status' => false]);

        // Session middleware immediately logs them out
        $this->actingAs($externalUser)
            ->get(route('dashboard.external.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        // Login attempt is also rejected
        $this->post('/login', [
            'email' => '242410102099@mail.unej.ac.id',
            'password' => 'Secret123',
        ])->assertSessionHasErrors('email');
    }

    public function test_external_provisioning_reuses_existing_account_and_rejects_internal_pengurus(): void
    {
        $env = $this->seedBaseEnvironment();
        $ketupel = $env['ketupel'];
        $internal = $env['internalMember'];
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];
        $proker->update(['allows_external_committee' => true]);

        // Reject internal pengurus
        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.store', $proker), [
            'is_external' => '1',
            'proker_division_id' => $pddDiv->id,
            'name' => $internal->name,
            'nim' => $internal->nim,
        ])->assertSessionHasErrors('committee');

        // Create external account on proker 1
        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.committee.store', $proker), [
            'is_external' => '1',
            'proker_division_id' => $pddDiv->id,
            'name' => 'Dina Eksternal',
            'nim' => '242410103333',
        ])->assertSessionHasNoErrors();

        // Create second proker & reuse same external account
        $proker2 = Proker::query()->create([
            'period_id' => $env['period']->id,
            'division_id' => $env['division']->id,
            'name' => 'Talk In Tech 2026',
            'slug' => 'talk-in-tech-2026',
            'status' => true,
            'allows_external_committee' => true,
        ]);

        $this->actingAs($env['bphUmum'])->post(route('dashboard.admin.prokers.committee.store', $proker2), [
            'proker_division_id' => $pddDiv->id,
            'name' => 'Dina Eksternal',
            'nim' => '242410103333',
        ]);

        $this->assertSame(1, User::query()->where('nim', '242410103333')->count());
    }

    public function test_external_portal_shows_revision_badge_and_my_certificates(): void
    {
        $env = $this->seedBaseEnvironment();
        $proker = $env['proker'];
        $pddDiv = $env['pddDiv'];

        $external = User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Salsa Panitia Luar',
            'nim' => '252410104444',
            'email' => '252410104444@mail.unej.ac.id',
            'is_active' => true,
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $external->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $external->name,
            'nim' => $external->nim,
        ]);

        ProkerJobdesk::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $pddDiv->id,
            'title' => 'Poster Utama TIC',
            'status' => JobdeskStatus::InProgress,
            'submission_note' => '[Revisi CO]: Perbaiki ukuran font judul',
        ]);

        Certificate::query()->create([
            'proker_id' => $proker->id,
            'title' => 'Panitia TIC 2026',
            'category' => 'Kepanitiaan',
            'recipient_name' => $external->name,
            'recipient_role' => 'Anggota SIE PDD',
            'nim' => $external->nim,
            'certificate_number' => '009/TIC/HIMATIF/2026',
        ]);

        $this->actingAs($external)
            ->get(route('dashboard.external.index'))
            ->assertOk()
            ->assertSee('Perlu Revisi CO')
            ->assertSee('E-Sertifikat Saya')
            ->assertSee('Panitia TIC 2026')
            ->assertSee('009/TIC/HIMATIF/2026');

        $this->actingAs($external)
            ->get(route('dashboard.external.prokers.show', $proker))
            ->assertOk()
            ->assertSee('Perlu Revisi CO');
    }
}
