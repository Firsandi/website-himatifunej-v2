<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Meeting;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerArchive;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditM2SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Period $periodPast;

    private Period $periodActive;

    private Period $periodNext;

    private Division $divBph;

    private Division $divPsdm;

    private Division $divLitbang;

    private Division $divHumas;

    private Division $divMedsos;

    private Division $divMediatek;

    private Division $divMedfo;

    private Division $divPemtek;

    private ProkerDivision $pdKetua;

    private ProkerDivision $pdSieA;

    private ProkerDivision $pdSieB;

    private Proker $prokerRegular;

    private Proker $prokerPastActive;

    private Proker $prokerUnrelated;

    private int $userSeq = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periodPast = Period::query()->create(['name' => 'HIMATIF PERIODE 2025 / 2026', 'slug' => '2025', 'is_active' => false]);
        $this->periodActive = Period::query()->create(['name' => 'HIMATIF PERIODE 2026 / 2027', 'slug' => '2026', 'is_active' => true]);
        $this->periodNext = Period::query()->create(['name' => 'HIMATIF PERIODE 2027 / 2028', 'slug' => '2027', 'is_active' => false]);

        $this->divBph = Division::query()->create(['name' => 'Badan Pengurus Harian', 'slug' => 'badan-pengurus-harian', 'short_name' => 'BPH', 'sort_order' => 1]);
        $this->divPsdm = Division::query()->create(['name' => 'Pengembangan Sumber Daya Mahasiswa', 'slug' => 'pengembangan-sumber-daya-mahasiswa', 'short_name' => 'PSDM', 'sort_order' => 2]);
        $this->divLitbang = Division::query()->create(['name' => 'Penelitian dan Pengembangan', 'slug' => 'penelitian-dan-pengembangan', 'short_name' => 'LITBANG', 'sort_order' => 3]);
        $this->divHumas = Division::query()->create(['name' => 'Hubungan Mahasiswa', 'slug' => 'hubungan-mahasiswa', 'short_name' => 'HUMAS', 'sort_order' => 4]);
        $this->divMedsos = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial', 'short_name' => 'MEDSOS', 'parent_id' => $this->divHumas->id, 'sort_order' => 5]);
        $this->divMediatek = Division::query()->create(['name' => 'Media & Teknologi', 'slug' => 'media-teknologi', 'short_name' => 'MEDIATEK', 'sort_order' => 6]);
        $this->divMedfo = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'media-informasi', 'short_name' => 'MEDFO', 'parent_id' => $this->divMediatek->id, 'sort_order' => 7]);
        $this->divPemtek = Division::query()->create(['name' => 'Pengembangan Teknologi', 'slug' => 'pengembangan-teknologi', 'short_name' => 'PEMTEK', 'parent_id' => $this->divMediatek->id, 'sort_order' => 8]);

        $this->pdKetua = ProkerDivision::query()->updateOrCreate(['slug' => 'ketua-panitia'], ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'sort_order' => 1]);
        $this->pdSieA = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-acara'], ['name' => 'SIE Acara', 'is_bph_proker' => false, 'sort_order' => 2]);
        $this->pdSieB = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-pdd'], ['name' => 'SIE PDD', 'is_bph_proker' => false, 'sort_order' => 3]);

        $this->prokerRegular = Proker::query()->create([
            'period_id' => $this->periodActive->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Seminar TI 2026',
            'slug' => 'seminar-ti-2026',
            'status' => true,
            'is_self_plotting_open' => false,
        ]);

        $this->prokerPastActive = Proker::query()->create([
            'period_id' => $this->periodPast->id,
            'division_id' => $this->divPsdm->id,
            'name' => 'Seminar TI 2025',
            'slug' => 'seminar-ti-2025',
            'status' => true,
            'is_self_plotting_open' => false,
        ]);

        $this->prokerUnrelated = Proker::query()->create([
            'period_id' => $this->periodActive->id,
            'division_id' => $this->divHumas->id,
            'name' => 'Kunjungan Industri 2026',
            'slug' => 'kunjungan-industri-2026',
            'status' => true,
            'is_self_plotting_open' => false,
        ]);
    }

    private function asActor(User $user): static
    {
        Auth::forgetGuards();
        $this->flushSession();

        return $this->actingAs($user);
    }

    private function makeUser(UserRole $role = UserRole::Pengurus, int $yearEntry = 2025): User
    {
        $idx = $this->userSeq++;
        $nim = sprintf('%02d24101020%02d', $yearEntry % 100, $idx);

        return User::query()->create([
            'role' => $role,
            'name' => 'Actor '.$idx,
            'nim' => $nim,
            'email' => $role === UserRole::Admin ? "admin{$idx}@example.test" : "{$nim}@mail.unej.ac.id",
            'password' => 'Password123',
            'is_active' => true,
            'year_entry' => $yearEntry,
            'onboarded_at' => now(),
            'password_set_at' => now(),
            'must_change_password' => false,
        ]);
    }

    private function assignPeriod(User $user, Period $period, Division $division, DivisionPosition $position): void
    {
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position' => $position,
            'sort_order' => $position->priority(),
        ]);
    }

    private function assignProker(User $user, Proker $proker, ProkerDivision $div, ProkerMemberLevel $level): ProkerUser
    {
        return ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'proker_division_id' => $div->id,
            'user_id' => $user->id,
            'level' => $level,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'admin',
            'name' => $user->name,
            'nim' => $user->nim,
        ]);
    }

    public function test_m2_01_demisioner_loses_division_gates_and_proker_policy_access(): void
    {
        $demPemtek = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($demPemtek, $this->periodActive, $this->divPemtek, DivisionPosition::Demisioner);
        $this->assertFalse(Gate::forUser($demPemtek)->allows('manage-system'));
        $this->assertFalse(Gate::forUser($demPemtek)->allows('manage-ithings'));
        $this->assertFalse(Gate::forUser($demPemtek)->allows('manage-publication'));
        $this->assertFalse(Gate::forUser($demPemtek)->allows('manage-certificates'));

        $demMedfo = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($demMedfo, $this->periodActive, $this->divMedfo, DivisionPosition::Demisioner);
        $this->assertFalse(Gate::forUser($demMedfo)->allows('manage-publication'));

        $demMedsos = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($demMedsos, $this->periodActive, $this->divMedsos, DivisionPosition::Demisioner);
        $this->assertFalse(Gate::forUser($demMedsos)->allows('manage-publication'));

        $demPsdm = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($demPsdm, $this->periodActive, $this->divPsdm, DivisionPosition::Demisioner);
        $this->assertFalse(Gate::forUser($demPsdm)->allows('view', $this->prokerRegular));
        $this->assertFalse(Gate::forUser($demPsdm)->allows('update', $this->prokerRegular));
        $this->assertFalse(Gate::forUser($demPsdm)->allows('updateTimeline', $this->prokerRegular));

        // Legitimate active members keep their rights
        $activePemtek = $this->makeUser();
        $this->assignPeriod($activePemtek, $this->periodActive, $this->divPemtek, DivisionPosition::Anggota);
        $this->assertTrue(Gate::forUser($activePemtek)->allows('manage-system'));
    }

    public function test_m2_02_past_period_status_true_proker_does_not_grant_privileges(): void
    {
        $pastIthings = Proker::query()->create(['period_id' => $this->periodPast->id, 'division_id' => $this->divLitbang->id, 'name' => 'iThings 2025', 'slug' => 'ithings-2025', 'status' => true]);
        $pastPemilu = Proker::query()->create(['period_id' => $this->periodPast->id, 'division_id' => $this->divLitbang->id, 'name' => 'Pemilu 2025', 'slug' => 'pemilu-2025', 'status' => true]);

        $staleBph = $this->makeUser();
        $this->assignPeriod($staleBph, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);
        $this->assignProker($staleBph, $pastIthings, $this->pdKetua, ProkerMemberLevel::BphProker);
        $this->assignProker($staleBph, $pastPemilu, $this->pdKetua, ProkerMemberLevel::BphProker);
        $this->assignProker($staleBph, $this->prokerPastActive, $this->pdKetua, ProkerMemberLevel::BphProker);

        $this->assertFalse(Gate::forUser($staleBph)->allows('manage-ithings'));
        $this->assertFalse($staleBph->canManageIthingsSettings());
        $this->assertFalse(Gate::forUser($staleBph)->allows('manage-pemilu'));
        $this->assertFalse(Gate::forUser($staleBph)->allows('manage-pemilu-full'));
        $this->assertFalse(Gate::forUser($staleBph)->allows('manage-certificates'));
        $this->assertFalse($staleBph->canAccessPublicationTickets());

        // Read-only view remains, writes blocked on past-period proker
        $this->assertTrue(Gate::forUser($staleBph)->allows('view', $this->prokerPastActive));
        $this->assertFalse(Gate::forUser($staleBph)->allows('update', $this->prokerPastActive));
        $this->assertFalse(Gate::forUser($staleBph)->allows('updateTimeline', $this->prokerPastActive));
        $this->assertFalse(Gate::forUser($staleBph)->allows('manageCommittee', $this->prokerPastActive));
        $this->assertFalse(Gate::forUser($staleBph)->allows('manageJobdesk', [$this->prokerPastActive, $this->pdSieA->id]));
        $this->assertFalse(Gate::forUser($staleBph)->allows('submitJobdesk', [$this->prokerPastActive, $this->pdSieA->id]));

        // Legitimate active-period BPH Proker still retains rights
        $activePemilu = Proker::query()->create(['period_id' => $this->periodActive->id, 'division_id' => $this->divLitbang->id, 'name' => 'Pemilu 2026', 'slug' => 'pemilu-2026', 'status' => true]);
        $activeBph = $this->makeUser();
        $this->assignPeriod($activeBph, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);
        $this->assignProker($activeBph, $activePemilu, $this->pdKetua, ProkerMemberLevel::BphProker);
        $this->assertTrue(Gate::forUser($activeBph)->allows('manage-pemilu-full'));
        $this->assertTrue(Gate::forUser($activeBph)->allows('manage-certificates'));
    }

    public function test_m2_03_m2_04_m2_05_privilege_escalations_are_blocked(): void
    {
        $pemtekMember = $this->makeUser();
        $this->assignPeriod($pemtekMember, $this->periodActive, $this->divPemtek, DivisionPosition::Anggota);

        $kadivPsdm = $this->makeUser();
        $this->assignPeriod($kadivPsdm, $this->periodActive, $this->divPsdm, DivisionPosition::KepalaDivisi);

        $regularTarget = $this->makeUser();
        $this->assignPeriod($regularTarget, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);

        // M2-03: non-critical PEMTEK blocked from editing/changing email of BPH Umum (Kadiv PSDM)
        $this->asActor($pemtekMember)->get(route('dashboard.admin.users.edit', $kadivPsdm))->assertForbidden();
        $this->asActor($pemtekMember)->put(route('dashboard.admin.users.update', $kadivPsdm), [
            'name' => $kadivPsdm->name,
            'nim' => $kadivPsdm->nim,
            'email' => 'attacker@example.test',
        ])->assertForbidden();
        $this->assertNotSame('attacker@example.test', $kadivPsdm->fresh()->email);

        // Still allowed to edit ordinary non-privileged member
        $this->asActor($pemtekMember)->put(route('dashboard.admin.users.update', $regularTarget), [
            'name' => 'Updated Member',
            'nim' => $regularTarget->nim,
            'email' => $regularTarget->email,
        ])->assertRedirect();
        $this->assertSame('Updated Member', $regularTarget->fresh()->name);

        // M2-04: non-critical PEMTEK blocked from creating/renaming proker with 'pemilu'/'ithings'
        $bph = $this->makeUser();
        $this->assignPeriod($bph, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);
        $this->assignProker($bph, $this->prokerRegular, $this->pdKetua, ProkerMemberLevel::BphProker);

        $this->asActor($pemtekMember)->post(route('dashboard.admin.prokers.store'), [
            'name' => 'Proker Pemilu Palsu',
            'period_id' => $this->periodActive->id,
            'division_id' => $this->divPsdm->id,
        ])->assertForbidden();

        $this->asActor($pemtekMember)->put(route('dashboard.admin.prokers.update', $this->prokerRegular), [
            'name' => 'Seminar Pemilu TI 2026',
            'period_id' => $this->periodActive->id,
            'division_id' => $this->divPsdm->id,
            'status' => 1,
        ])->assertForbidden();
        $this->assertFalse(Gate::forUser($bph->fresh())->allows('manage-pemilu-full'));

        // Legitimate Kasubdiv PEMTEK can rename/manage
        $kasubdiv = $this->makeUser();
        $this->assignPeriod($kasubdiv, $this->periodActive, $this->divPemtek, DivisionPosition::KepalaSubdivisi);
        $this->asActor($kasubdiv)->put(route('dashboard.admin.prokers.update', $this->prokerRegular), [
            'name' => 'Seminar TI 2026 Revisi',
            'period_id' => $this->periodActive->id,
            'division_id' => $this->divPsdm->id,
            'status' => 1,
        ])->assertRedirect();

        // M2-05: lookalike division name containing 'media' & 'teknologi' does NOT grant isPemtekLeader()
        $lookalike = Division::query()->create(['name' => 'Riset Media & Teknologi Kreatif', 'slug' => 'riset-mtk', 'short_name' => 'RMTK']);
        $lookalikeKadiv = $this->makeUser();
        $this->assignPeriod($lookalikeKadiv, $this->periodActive, $lookalike, DivisionPosition::KepalaDivisi);
        $this->assertFalse($lookalikeKadiv->isPemtekLeader());
        $this->assertFalse(Gate::forUser($lookalikeKadiv)->allows('manage-system-critical'));

        // Canonical Kadiv MEDIATEK still works
        $mediatekKadiv = $this->makeUser();
        $this->assignPeriod($mediatekKadiv, $this->periodActive, $this->divMediatek, DivisionPosition::KepalaDivisi);
        $this->assertTrue($mediatekKadiv->isPemtekLeader());
        $this->assertTrue(Gate::forUser($mediatekKadiv)->allows('manage-system-critical'));
    }

    public function test_m2_06_m2_13_period_and_division_integrity_guards(): void
    {
        $kasubdiv = $this->makeUser();
        $this->assignPeriod($kasubdiv, $this->periodActive, $this->divPemtek, DivisionPosition::KepalaSubdivisi);

        // M2-06: active & populated periods cannot be deleted even by Kasubdiv PEMTEK
        $this->assertFalse($this->periodActive->canBeDeleted($kasubdiv));
        $this->asActor($kasubdiv)
            ->delete(route('dashboard.admin.periods.destroy', $this->periodActive))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertDatabaseHas('periods', ['id' => $this->periodActive->id, 'is_active' => true]);

        // Empty inactive future period can still be deleted
        $this->assertTrue($this->periodNext->canBeDeleted($kasubdiv));
        $this->asActor($kasubdiv)
            ->delete(route('dashboard.admin.periods.destroy', $this->periodNext))
            ->assertRedirect(route('dashboard.admin.periods.index'));
        $this->assertDatabaseMissing('periods', ['id' => $this->periodNext->id]);

        // M2-13: self-parenting, indirect cycle, deleting core or populated division are blocked
        $this->asActor($kasubdiv)
            ->put(route('dashboard.admin.divisions.update', $this->divPsdm), [
                'name' => $this->divPsdm->name,
                'short_name' => $this->divPsdm->short_name,
                'parent_id' => $this->divPsdm->id,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->asActor($kasubdiv)
            ->put(route('dashboard.admin.divisions.update', $this->divMediatek), [
                'name' => $this->divMediatek->name,
                'short_name' => $this->divMediatek->short_name,
                'parent_id' => $this->divPemtek->id,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->asActor($kasubdiv)
            ->delete(route('dashboard.admin.divisions.destroy', $this->divPsdm))
            ->assertRedirect(route('dashboard.admin.divisions.index'));
        $this->assertDatabaseHas('divisions', ['id' => $this->divPsdm->id]);

        $this->asActor($kasubdiv)
            ->delete(route('dashboard.admin.divisions.destroy', $this->divMediatek))
            ->assertRedirect(route('dashboard.admin.divisions.index'));
        $this->assertDatabaseHas('divisions', ['id' => $this->divMediatek->id]);

        // Unused non-core division can still be deleted
        $unused = Division::query()->create(['name' => 'Divisi Sementara', 'slug' => 'divisi-sementara', 'short_name' => 'TMP']);
        $this->asActor($kasubdiv)
            ->delete(route('dashboard.admin.divisions.destroy', $unused))
            ->assertRedirect(route('dashboard.admin.divisions.index'));
        $this->assertDatabaseMissing('divisions', ['id' => $unused->id]);
    }

    public function test_m2_07_m2_08_m2_09_jobdesk_archive_and_pemtek_consistency(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('jobdesks/submissions/sie-a.pdf', '%PDF-1.4');

        $jobSieA = ProkerJobdesk::query()->create([
            'proker_id' => $this->prokerRegular->id,
            'proker_division_id' => $this->pdSieA->id,
            'title' => 'Dokumen Rahasia Acara',
            'status' => JobdeskStatus::InProgress,
            'submission_file_path' => 'jobdesks/submissions/sie-a.pdf',
            'submission_file_name' => 'sie-a.pdf',
        ]);

        $sieA = $this->makeUser();
        $sieB = $this->makeUser();
        $ownerMember = $this->makeUser();
        $pemtekMember = $this->makeUser();
        $bphKetua = $this->makeUser();

        $this->assignPeriod($sieA, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);
        $this->assignPeriod($sieB, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);
        $this->assignPeriod($ownerMember, $this->periodActive, $this->divPsdm, DivisionPosition::Anggota);
        $this->assignPeriod($pemtekMember, $this->periodActive, $this->divPemtek, DivisionPosition::Anggota);
        $this->assignPeriod($bphKetua, $this->periodActive, $this->divLitbang, DivisionPosition::Anggota);

        $this->assignProker($sieA, $this->prokerRegular, $this->pdSieA, ProkerMemberLevel::Anggota);
        $this->assignProker($sieB, $this->prokerRegular, $this->pdSieB, ProkerMemberLevel::Anggota);
        $this->assignProker($bphKetua, $this->prokerRegular, $this->pdKetua, ProkerMemberLevel::BphProker);

        // M2-07: internal SIE B & non-committee owner member blocked; SIE A & BPH Proker allowed
        $this->asActor($sieB)->get(route('dashboard.prokers.jobdesks.file', [$this->prokerRegular, $jobSieA]))->assertForbidden();
        $this->asActor($ownerMember)->get(route('dashboard.prokers.jobdesks.file', [$this->prokerRegular, $jobSieA]))->assertForbidden();
        $this->asActor($sieA)->get(route('dashboard.prokers.jobdesks.file', [$this->prokerRegular, $jobSieA]))->assertOk();
        $this->asActor($bphKetua)->get(route('dashboard.prokers.jobdesks.file', [$this->prokerRegular, $jobSieA]))->assertOk();

        // M2-08: regular PEMTEK member cannot bypass ProkerPolicy via archives/file/transfer/meetings
        $this->asActor($pemtekMember)->get(route('dashboard.pengurus.prokers.edit', $this->prokerRegular))->assertForbidden();
        $this->asActor($pemtekMember)->get(route('dashboard.archives.bank.show', $this->prokerRegular))->assertForbidden();
        $this->asActor($pemtekMember)->get(route('dashboard.prokers.jobdesks.file', [$this->prokerRegular, $jobSieA]))->assertForbidden();
        $this->asActor($pemtekMember)->post(route('dashboard.pengurus.prokers.archives.store', $this->prokerRegular), [
            'title' => 'Bypass Archive',
            'category' => ProkerArchive::CATEGORIES[0],
            'url' => 'https://example.test/doc',
        ])->assertForbidden();

        // M2-09: BPH Proker cannot transfer jobdesk from unrelated proker
        ProkerJobdesk::query()->create([
            'proker_id' => $this->prokerUnrelated->id,
            'proker_division_id' => $this->pdSieA->id,
            'title' => 'Rahasia Humas',
            'status' => JobdeskStatus::Done,
        ]);

        $this->asActor($bphKetua)
            ->post(route('dashboard.pengurus.prokers.jobdesks.transfer', $this->prokerRegular), [
                'source_proker_id' => $this->prokerUnrelated->id,
            ])
            ->assertForbidden();
        $this->assertDatabaseMissing('proker_jobdesks', ['proker_id' => $this->prokerRegular->id, 'title' => 'Rahasia Humas']);

        // Allowed to transfer from older edition of same proker (Seminar TI 2025 -> 2026)
        ProkerJobdesk::query()->create([
            'proker_id' => $this->prokerPastActive->id,
            'proker_division_id' => $this->pdSieA->id,
            'title' => 'Arsip Rundown 2025',
            'status' => JobdeskStatus::Done,
        ]);
        $this->asActor($bphKetua)
            ->post(route('dashboard.pengurus.prokers.jobdesks.transfer', $this->prokerRegular), [
                'source_proker_id' => $this->prokerPastActive->id,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('proker_jobdesks', ['proker_id' => $this->prokerRegular->id, 'title' => 'Arsip Rundown 2025']);
    }

    public function test_m2_10_m2_11_m2_12_period_scoping_owner_update_and_meeting_guards(): void
    {
        $pastOwner = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($pastOwner, $this->periodPast, $this->divPsdm, DivisionPosition::Anggota);
        $this->assignProker($pastOwner, $this->prokerPastActive, $this->pdSieA, ProkerMemberLevel::Anggota);

        $activeOwner = $this->makeUser();
        $this->assignPeriod($activeOwner, $this->periodActive, $this->divPsdm, DivisionPosition::Anggota);

        $demisioner = $this->makeUser(UserRole::Pengurus, 2024);
        $this->assignPeriod($demisioner, $this->periodActive, $this->divLitbang, DivisionPosition::Demisioner);

        $bphInti = $this->makeUser();
        $this->assignPeriod($bphInti, $this->periodActive, $this->divBph, DivisionPosition::KetuaUmum);

        // M2-10: past owner does NOT see 2026 proker in index or archive bank
        $this->asActor($pastOwner)
            ->get(route('dashboard.pengurus.prokers.index'))
            ->assertOk()
            ->assertDontSee('Seminar TI 2026');
        $this->asActor($pastOwner)
            ->get(route('dashboard.archives.bank.show', $this->prokerRegular))
            ->assertForbidden();
        // Past owner still sees own 2025 edition
        $this->asActor($pastOwner)
            ->get(route('dashboard.archives.bank.show', $this->prokerPastActive))
            ->assertOk();

        // M2-11: anggota biasa divisi pemilik (non-BPH) hanya boleh view, ditolak update info & timeline
        $this->assertTrue(Gate::forUser($activeOwner)->allows('view', $this->prokerRegular));
        $this->assertFalse(Gate::forUser($activeOwner)->allows('update', $this->prokerRegular));
        $this->assertFalse(Gate::forUser($activeOwner)->allows('updateTimeline', $this->prokerRegular));
        $this->asActor($activeOwner)
            ->put(route('dashboard.pengurus.prokers.update', $this->prokerRegular), [
                'description' => 'Diubah anggota biasa',
            ])
            ->assertForbidden();
        $this->assertFalse(Gate::forUser($demisioner)->allows('update', $this->prokerRegular));
        $this->assertFalse(Gate::forUser($pastOwner)->allows('update', $this->prokerRegular));

        // M2-12: Demisioner & past pengurus cannot see all_pengurus meetings; ex-creator loses manage rights
        $allMeeting = Meeting::query()->create([
            'title' => 'Rapat Pleno 2026',
            'scope' => 'all_pengurus',
            'created_by' => $bphInti->id,
            'scheduled_at' => now()->addDay(),
            'location_type' => 'offline',
        ]);
        $this->assertFalse($allMeeting->isVisibleTo($demisioner));
        $this->assertFalse($allMeeting->isVisibleTo($pastOwner));
        $this->assertTrue($allMeeting->isVisibleTo($activeOwner));

        $prokerMeeting = Meeting::query()->create([
            'title' => 'Rapat Evaluasi 2026',
            'scope' => 'proker',
            'proker_id' => $this->prokerRegular->id,
            'created_by' => $pastOwner->id,
            'scheduled_at' => now()->addDays(2),
            'location_type' => 'online',
        ]);
        $this->assertFalse($prokerMeeting->canBeManagedBy($pastOwner));
        $this->asActor($pastOwner)->delete(route('dashboard.meetings.destroy', $prokerMeeting))->assertForbidden();
        $this->assertTrue($prokerMeeting->canBeManagedBy($bphInti));
    }
}
