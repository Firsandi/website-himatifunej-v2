<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Tahap0And1PlottingTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_helpers_detect_bph_umum_bph_inti_and_subdivisions_from_period_user(): void
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026',
            'cabinet_name' => 'Periode 2026/2027',
            'is_active' => true,
        ]);

        $bphDiv = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $pemtekDiv = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);
        $medsosDiv = Division::query()->create(['name' => 'Media Sosial', 'slug' => 'media-sosial']);
        $medfoDiv = Division::query()->create(['name' => 'Media Informasi', 'slug' => 'media-informasi']);

        $ketum = User::factory()->create(['role' => UserRole::Pengurus]);
        $kasubdivPemtek = User::factory()->create(['role' => UserRole::Pengurus]);
        $anggotaMedsos = User::factory()->create(['role' => UserRole::Pengurus]);
        $anggotaMedfo = User::factory()->create(['role' => UserRole::Pengurus]);

        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $ketum->id, 'division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $kasubdivPemtek->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::KepalaSubdivisi]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $anggotaMedsos->id, 'division_id' => $medsosDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $anggotaMedfo->id, 'division_id' => $medfoDiv->id, 'position' => DivisionPosition::Anggota]);

        $this->assertTrue($ketum->isBphInti());
        $this->assertTrue($ketum->isBphUmum());
        $this->assertFalse($kasubdivPemtek->isBphInti());
        $this->assertTrue($kasubdivPemtek->isBphUmum());
        $this->assertTrue($kasubdivPemtek->isPemtek());
        $this->assertFalse($anggotaMedsos->isBphUmum());
        $this->assertTrue($anggotaMedsos->isMedsos());
        $this->assertTrue($anggotaMedfo->isMedfo());

        $this->actingAs($kasubdivPemtek)->get(route('dashboard.plotting.index'))->assertOk();
        $this->actingAs($anggotaMedsos)->get(route('dashboard.plotting.index'))->assertForbidden();
    }

    public function test_google_oauth_enforces_strict_whitelist_and_blocks_unregistered_students(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $pengurus = User::factory()->create([
            'role' => UserRole::Pengurus,
            'email' => '232410101001@mail.unej.ac.id',
            'is_active' => true,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::sequence()
                ->push(['access_token' => 'fake-token'], 200)
                ->push(['access_token' => 'fake-token-2'], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::sequence()
                ->push([
                    'email' => 'random.student@mail.unej.ac.id',
                    'email_verified' => true,
                ], 200)
                ->push([
                    'email' => '232410101001@mail.unej.ac.id',
                    'email_verified' => true,
                ], 200),
        ]);

        // 1. Mahasiswa random satu jurusan (tidak terdaftar di users) harus ditolak
        $response = $this->withSession(['google_oauth_state' => 'valid-state'])
            ->get(route('auth.google.callback', ['state' => 'valid-state', 'code' => 'auth-code']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'random.student@mail.unej.ac.id']);

        // 2. Pengurus terdaftar & aktif berhasil login
        $okResponse = $this->withSession(['google_oauth_state' => 'valid-state-2'])
            ->get(route('auth.google.callback', ['state' => 'valid-state-2', 'code' => 'auth-code-2']));

        $okResponse->assertRedirect(route('dashboard.onboarding.show'));
        $this->assertAuthenticatedAs($pengurus);
    }

    public function test_full_plotting_flow_rule_validation_finalization_and_jobdesk_permissions(): void
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026',
            'cabinet_name' => 'Periode 2026/2027',
            'is_active' => true,
        ]);

        $bphDiv = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $anggotaDiv = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);

        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102001']);
        $ketupel = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102002']);
        $sekretaris = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102003']);
        $bendahara = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102004']);
        $pengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '262410102005']);
        $anggotaBiasa = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '262410102006']);

        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $bphUmum->id, 'division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum]);
        foreach ([$ketupel, $sekretaris, $bendahara, $pengurus, $anggotaBiasa] as $member) {
            PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $member->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Anggota]);
        }

        $ketuaPanitiaDiv = ProkerDivision::query()->updateOrCreate(['slug' => 'ketua-panitia'], ['name' => 'Ketua Panitia', 'is_bph_proker' => true, 'default_jobdesk' => 'Pimpin rapat progres']);
        $sekretarisDiv = ProkerDivision::query()->updateOrCreate(['slug' => 'sekretaris'], ['name' => 'Sekretaris', 'is_bph_proker' => true, 'default_jobdesk' => 'Buat proposal dan LPJ']);
        $bendaharaDiv = ProkerDivision::query()->updateOrCreate(['slug' => 'bendahara'], ['name' => 'Bendahara', 'is_bph_proker' => true, 'default_jobdesk' => 'Susun RAB']);
        $logistikDiv = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-perlengkapan'], ['name' => 'SIE. Perlengkapan', 'is_bph_proker' => false, 'default_jobdesk' => "Siapkan inventaris\nPeminjaman ruangan"]);
        $acaraDiv = ProkerDivision::query()->updateOrCreate(['slug' => 'sie-acara'], ['name' => 'SIE. Acara', 'is_bph_proker' => false, 'default_jobdesk' => 'Buat rundown acara']);

        $proker1 = Proker::query()->create(['period_id' => $period->id, 'name' => 'Pemilu', 'slug' => 'pemilu', 'status' => true]);
        $proker2 = Proker::query()->create(['period_id' => $period->id, 'name' => 'Makrab', 'slug' => 'makrab', 'status' => true]);
        $proker3 = Proker::query()->create(['period_id' => $period->id, 'name' => 'TIC', 'slug' => 'tic', 'status' => true]);

        // 1. BPH Umum membuka jadwal plotting (maks 2x divisi sama, maks 3 proker)
        $this->actingAs($bphUmum)->put(route('dashboard.plotting.window.update'), [
            'period_id' => $period->id,
            'is_open' => '1',
            'max_same_division' => 2,
            'min_prokers' => 1,
            'max_prokers' => 3,
            'count_bph_proker_toward_limit' => '1',
        ])->assertRedirect();

        // 2. BPH Umum menunjuk 3 BPH Proker (Ketua Pelaksana, Sekretaris, Bendahara) untuk Proker 1 dan atur kuota divisi
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $proker1), [
            'ketua_pelaksana_id' => $ketupel->id,
            'sekretaris_id' => $sekretaris->id,
            'bendahara_id' => $bendahara->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proker_users', ['proker_id' => $proker1->id, 'user_id' => $ketupel->id, 'proker_division_id' => $ketuaPanitiaDiv->id, 'level' => ProkerMemberLevel::BphProker->value]);
        $this->assertDatabaseHas('proker_users', ['proker_id' => $proker1->id, 'user_id' => $sekretaris->id, 'proker_division_id' => $sekretarisDiv->id, 'level' => ProkerMemberLevel::BphProker->value]);
        $this->assertDatabaseHas('proker_users', ['proker_id' => $proker1->id, 'user_id' => $bendahara->id, 'proker_division_id' => $bendaharaDiv->id, 'level' => ProkerMemberLevel::BphProker->value]);

        foreach ([$proker1, $proker2, $proker3] as $proker) {
            $this->actingAs($bphUmum)->put(route('dashboard.plotting.quotas.update', $proker), [
                'quotas' => [
                    $logistikDiv->id => 5,
                    $acaraDiv->id => 5,
                ],
            ])->assertRedirect();
        }

        // 3. Pengurus memilih Perlengkapan di Proker 1 & Proker 2 (berhasil), lalu ke-3 di Proker 3 (ditolak)
        $this->actingAs($pengurus)->post(route('dashboard.pengurus.plotting.apply', $proker1), [
            'proker_division_id' => $logistikDiv->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($pengurus)->post(route('dashboard.pengurus.plotting.apply', $proker2), [
            'proker_division_id' => $logistikDiv->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($pengurus)->post(route('dashboard.pengurus.plotting.apply', $proker3), [
            'proker_division_id' => $logistikDiv->id,
        ])->assertSessionHasErrors('plotting');

        // Pilih divisi lain (Acara) di Proker 3 -> berhasil
        $this->actingAs($pengurus)->post(route('dashboard.pengurus.plotting.apply', $proker3), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasNoErrors();

        // 4. Pada proker reguler (non-COD), penetapan CO & ACC pendaftar dilakukan oleh BPH Umum (bukan BPH Proker)
        $pengurusAssignment = ProkerUser::query()
            ->where('proker_id', $proker1->id)
            ->where('user_id', $pengurus->id)
            ->firstOrFail();

        // BPH Proker pada proker reguler (non-COD) tidak punya akses mengubah kepanitiaan/CO
        $this->actingAs($ketupel)->patch(route('dashboard.pengurus.prokers.committee.update', [$proker1, $pengurusAssignment]), [
            'proker_division_id' => $logistikDiv->id,
            'level' => ProkerMemberLevel::Co->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertForbidden();

        // BPH Umum menetapkan pengurus sebagai CO Perlengkapan di Proker 1
        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.assignments.update', $pengurusAssignment), [
            'proker_division_id' => $logistikDiv->id,
            'level' => ProkerMemberLevel::Co->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($anggotaBiasa)->post(route('dashboard.pengurus.plotting.apply', $proker1), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasNoErrors();

        $anggotaAssignment = ProkerUser::query()
            ->where('proker_id', $proker1->id)
            ->where('user_id', $anggotaBiasa->id)
            ->firstOrFail();

        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.assignments.update', $anggotaAssignment), [
            'proker_division_id' => $acaraDiv->id,
            'level' => ProkerMemberLevel::Anggota->value,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // CO & Anggota biasa tidak punya akses mengatur kepanitiaan
        $this->actingAs($pengurus)->post(route('dashboard.pengurus.prokers.committee.store', $proker1), [
            'user_id' => $anggotaBiasa->id,
            'proker_division_id' => $logistikDiv->id,
            'level' => ProkerMemberLevel::Anggota->value,
        ])->assertForbidden();

        // 5. Finalisasi plotting -> otomatis generate jobdesk template
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.finalize'), [
            'period_id' => $period->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('proker_jobdesks', [
            'proker_id' => $proker1->id,
            'proker_division_id' => $logistikDiv->id,
            'title' => 'Siapkan inventaris',
            'is_from_template' => true,
        ]);

        // 6. Izin Jobdesk: Ketupel bisa tambah ke divisi mana pun (termasuk Sekretaris); Sekretaris tidak bisa ke Ketupel/Bendahara, tapi bisa ke dirinya sendiri & SIE; CO hanya divisinya sendiri; Anggota 403
        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $acaraDiv->id,
            'title' => 'Finalisasi Teks MC',
            'deadline_at' => '2026-12-20',
        ])->assertRedirect();

        $this->actingAs($ketupel)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $sekretarisDiv->id,
            'title' => 'Susun Proposal Kegiatan',
        ])->assertRedirect();

        $this->actingAs($sekretaris)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $ketuaPanitiaDiv->id,
            'title' => 'Sekretaris tidak boleh beri jobdesk ke Ketupel',
        ])->assertForbidden();

        $this->actingAs($sekretaris)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $bendaharaDiv->id,
            'title' => 'Sekretaris tidak boleh beri jobdesk ke Bendahara',
        ])->assertForbidden();

        $this->actingAs($sekretaris)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $sekretarisDiv->id,
            'title' => 'Buat Surat Undangan',
        ])->assertRedirect();

        $this->actingAs($sekretaris)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $acaraDiv->id,
            'title' => 'Siapkan Absensi Peserta',
        ])->assertRedirect();

        $this->actingAs($pengurus)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $logistikDiv->id,
            'title' => 'Cetak Banner',
        ])->assertRedirect();

        $this->actingAs($pengurus)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $acaraDiv->id,
            'title' => 'Coba ubah divisi lain',
        ])->assertForbidden();

        $this->actingAs($anggotaBiasa)->get(route('dashboard.pengurus.prokers.edit', $proker1))->assertOk();
        $this->actingAs($anggotaBiasa)->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker1), [
            'proker_division_id' => $acaraDiv->id,
            'title' => 'Anggota biasa tidak boleh tambah',
        ])->assertForbidden();

        $this->assertTrue(ProkerJobdesk::query()->where('title', 'Finalisasi Teks MC')->exists());
        $this->assertTrue(ProkerJobdesk::query()->where('title', 'Cetak Banner')->exists());
    }

    public function test_plotting_hides_inactive_prokers_enforces_latest_two_cohorts_and_excludes_bph_umum(): void
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF 2026/2027',
            'slug' => '2026',
            'cabinet_name' => 'Periode 2026/2027',
            'is_active' => true,
        ]);

        $bphDiv = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $anggotaDiv = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);

        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102001', 'name' => 'Ketum BPH']);
        $senior24 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102002', 'name' => 'Senior 2024']);
        $ketupel25 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102010', 'name' => 'Ketupel 2025']);
        $anggota25 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102011', 'name' => 'Anggota 2025']);
        $maba26 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '262410102013', 'name' => 'Maba 2026']);
        $demisioner25 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102012', 'name' => 'Demisioner 2025']);

        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $bphUmum->id, 'division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $senior24->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $ketupel25->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $anggota25->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $maba26->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $demisioner25->id, 'division_id' => $anggotaDiv->id, 'position' => DivisionPosition::Demisioner]);

        $acaraDiv = ProkerDivision::query()->where('slug', 'sie-acara')->firstOrFail();

        $activeProker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'COD Aktif',
            'slug' => 'cod-aktif',
            'status' => true,
            'is_self_plotting_open' => true,
        ]);

        $inactiveProker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Proker Nonaktif Lama',
            'slug' => 'proker-nonaktif-lama',
            'status' => false,
            'is_self_plotting_open' => true,
        ]);

        // Buka jadwal plotting
        $this->actingAs($bphUmum)->put(route('dashboard.plotting.window.update'), [
            'period_id' => $period->id,
            'is_open' => '1',
            'max_same_division' => 2,
            'min_prokers' => 1,
            'max_prokers' => 3,
        ])->assertRedirect();

        // Set COD khusus angkatan tahun ke-2 (2025 untuk periode 2026/2027)
        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.prokers.settings', $activeProker), [
            'is_self_plotting_open' => '1',
            'second_year_only' => '1',
            'allows_external_committee' => '1',
        ])->assertRedirect();

        // 1. Proker tidak aktif tidak muncul di Panel Plotting BPH Umum & tidak bisa diatur
        $this->actingAs($bphUmum)
            ->get(route('dashboard.plotting.index'))
            ->assertOk()
            ->assertSee('COD Aktif')
            ->assertDontSee('Proker Nonaktif Lama');

        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $inactiveProker), [
            'ketua_pelaksana_id' => $ketupel25->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($bphUmum)->put(route('dashboard.plotting.quotas.update', $activeProker), [
            'quotas' => [$acaraDiv->id => 1],
            'external_quotas' => [$acaraDiv->id => 1],
        ])->assertRedirect();

        // 2. BPH Umum, angkatan ke-3 (2024), angkatan ke-1 (2026 di proker khusus tahun ke-2), dan Demisioner ditolak
        $this->actingAs($bphUmum)->post(route('dashboard.pengurus.plotting.apply', $activeProker), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($senior24)->post(route('dashboard.pengurus.plotting.apply', $activeProker), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($maba26)->post(route('dashboard.pengurus.plotting.apply', $activeProker), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($demisioner25)->post(route('dashboard.pengurus.plotting.apply', $activeProker), [
            'proker_division_id' => $acaraDiv->id,
        ])->assertSessionHasErrors('plotting');

        // 3. Penunjukan BPH Proker menolak BPH Umum, angkatan 2024, angkatan 2026 (bukan tahun ke-2), dan rangkap jabatan
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $activeProker), [
            'ketua_pelaksana_id' => $bphUmum->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $activeProker), [
            'ketua_pelaksana_id' => $senior24->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $activeProker), [
            'ketua_pelaksana_id' => $maba26->id,
        ])->assertSessionHasErrors('plotting');

        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $activeProker), [
            'ketua_pelaksana_id' => $ketupel25->id,
            'sekretaris_id' => $ketupel25->id,
        ])->assertSessionHasErrors('plotting');

        // 4. Penunjukan Ketupel dari angkatan tahun ke-2 (2025) berhasil
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $activeProker), [
            'ketua_pelaksana_id' => $ketupel25->id,
        ])->assertSessionHasNoErrors();

        // 5. Ubah COD ke mode Penunjukan Langsung BPH Proker -> Ketupel (ketupel25) hanya bisa menunjuk SIE dari periode ke-2, dan bisa tambah panitia eksternal darurat
        $this->actingAs($bphUmum)->patch(route('dashboard.plotting.prokers.settings', $activeProker), [
            'second_year_only' => '1',
            'allows_external_committee' => '1',
        ])->assertRedirect();

        $this->actingAs($ketupel25)->post(route('dashboard.pengurus.prokers.committee.store', $activeProker), [
            'user_id' => $maba26->id,
            'proker_division_id' => $acaraDiv->id,
            'level' => ProkerMemberLevel::Anggota->value,
        ])->assertSessionHasErrors('committee');

        $this->actingAs($ketupel25)->post(route('dashboard.pengurus.prokers.committee.store', $activeProker), [
            'user_id' => $anggota25->id,
            'proker_division_id' => $acaraDiv->id,
            'level' => ProkerMemberLevel::Anggota->value,
        ])->assertSessionHasNoErrors();

        $this->actingAs($ketupel25)->post(route('dashboard.pengurus.prokers.committee.store', $activeProker), [
            'is_external' => '1',
            'proker_division_id' => $acaraDiv->id,
            'name' => 'Volunteer Luar',
            'nim' => '252410109999',
        ])->assertSessionHasNoErrors();

        // Kuota eksternal = 1 sudah penuh -> volunteer ke-2 ditolak
        $this->actingAs($ketupel25)->post(route('dashboard.pengurus.prokers.committee.store', $activeProker), [
            'is_external' => '1',
            'proker_division_id' => $acaraDiv->id,
            'name' => 'Volunteer Kedua',
            'nim' => '252410109998',
        ])->assertSessionHasErrors('committee');

        $this->assertDatabaseHas('proker_users', [
            'proker_id' => $activeProker->id,
            'user_id' => $anggota25->id,
            'proker_division_id' => $acaraDiv->id,
            'status' => ProkerAssignmentStatus::Ditetapkan->value,
        ]);

        $externalUser = User::query()->where('nim', '252410109999')->first();
        $this->assertNotNull($externalUser);
        $this->assertSame(UserRole::External, $externalUser->role);
        $this->assertSame('252410109999@mail.unej.ac.id', $externalUser->email);

        $this->assertDatabaseHas('proker_users', [
            'proker_id' => $activeProker->id,
            'user_id' => $externalUser->id,
            'name' => 'Volunteer Luar',
            'assigned_by' => 'external',
        ]);

        // 6. Reset Plotting menghapus seluruh pengajuan/penetapan pada proker aktif periode ini
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.reset'), [
            'period_id' => $period->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(0, ProkerUser::query()->where('proker_id', $activeProker->id)->count());
    }

    public function test_two_cohort_oprek_members_both_become_second_period_eligible_for_cod_next_year(): void
    {
        $period2026 = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2026 / 2027',
            'slug' => '2026',
            'is_active' => false,
        ]);
        $period2027 = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2027 / 2028',
            'slug' => '2027',
            'is_active' => true,
        ]);

        $bphDiv = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $pemtekDiv = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);

        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102001']);
        // Angkatan 25 dan 26 sama-sama baru masuk saat oprek 2026/2027 -> di 2027/2028 keduanya periode ke-2
        $oprek25 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102010']);
        $oprek26 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '262410102011']);
        // Maba baru masuk di 2027/2028 -> masih periode ke-1
        $baru27 = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '272410102012']);

        PeriodUser::query()->create(['period_id' => $period2026->id, 'user_id' => $oprek25->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period2026->id, 'user_id' => $oprek26->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);

        PeriodUser::query()->create(['period_id' => $period2027->id, 'user_id' => $bphUmum->id, 'division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $period2027->id, 'user_id' => $oprek25->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period2027->id, 'user_id' => $oprek26->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period2027->id, 'user_id' => $baru27->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);

        $this->assertSame(2, $oprek25->tenureInPeriod($period2027));
        $this->assertSame(2, $oprek26->tenureInPeriod($period2027));
        $this->assertSame(1, $baru27->tenureInPeriod($period2027));

        $cod = Proker::query()->create([
            'period_id' => $period2027->id,
            'name' => 'COD 2027',
            'slug' => 'cod-2027',
            'status' => true,
            'is_self_plotting_open' => true,
            'allowed_year_entry' => 2026,
        ]);

        // Baik angkatan 25 maupun 26 yang sama-sama baru gabung di 2026/2027 bisa ditunjuk jadi BPH Proker COD di 2027/2028
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $cod), [
            'ketua_pelaksana_id' => $oprek25->id,
            'sekretaris_id' => $oprek26->id,
        ])->assertSessionHasNoErrors();

        // Pengurus baru periode ke-1 (baru27) tetap ditolak
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $cod), [
            'bendahara_id' => $baru27->id,
        ])->assertSessionHasErrors('plotting');
    }

    public function test_appointed_ithings_committee_unlocks_ithings_module_and_bph_can_add_custom_sie(): void
    {
        $period = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2026 / 2027',
            'slug' => '2026',
            'is_active' => true,
        ]);

        $bphDiv = Division::query()->create(['name' => 'BPH', 'slug' => 'badan-pengurus-harian']);
        $pemtekDiv = Division::query()->create(['name' => 'PEMTEK', 'slug' => 'pengembangan-teknologi']);
        $humasDiv = Division::query()->create(['name' => 'HUMAS', 'slug' => 'humas']);

        $bphUmum = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '242410102001']);
        $ketupelIthings = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102010']);
        $otherPengurus = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102011']);

        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $bphUmum->id, 'division_id' => $bphDiv->id, 'position' => DivisionPosition::KetuaUmum]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $ketupelIthings->id, 'division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $otherPengurus->id, 'division_id' => $humasDiv->id, 'position' => DivisionPosition::Anggota]);

        $ithingsProker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'iThings',
            'slug' => 'ithings',
            'status' => true,
        ]);

        // Sebelum ditunjuk, keduanya 403 ke iThings
        $this->actingAs($ketupelIthings)->get(route('dashboard.admin.ithings-products.index'))->assertForbidden();
        $this->actingAs($otherPengurus)->get(route('dashboard.admin.ithings-products.index'))->assertForbidden();

        // BPH Umum menunjuk ketupelIthings sebagai Ketua Pelaksana iThings
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $ithingsProker), [
            'ketua_pelaksana_id' => $ketupelIthings->id,
        ])->assertSessionHasNoErrors();

        // Fitur iThings langsung ter-unlock untuk ketupelIthings, tetap 403 untuk pengurus lain
        $this->actingAs($ketupelIthings)
            ->get(route('dashboard.admin.ithings-products.index'))
            ->assertOk()
            ->assertSee(route('dashboard.admin.ithings-orders.index'));
        $this->actingAs($ketupelIthings)
            ->get(route('dashboard.admin.ithings-categories.index'))
            ->assertOk();
        $this->actingAs($otherPengurus)
            ->get(route('dashboard.admin.ithings-products.index'))
            ->assertForbidden();

        // BPH Umum dapat menambah divisi SIE baru (mis. SIE. Konsumsi) & menghapusnya jika belum dipakai
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.divisions.store'), [
            'name' => 'SIE. Konsumsi',
            'default_jobdesk' => "Menyiapkan konsumsi panitia\nDistribusi konsumsi hari-H",
        ])->assertRedirect()->assertSessionHasNoErrors();

        $konsumsi = ProkerDivision::query()->where('slug', 'sie-konsumsi')->firstOrFail();
        $this->assertFalse($konsumsi->is_bph_proker);

        $this->actingAs($bphUmum)->delete(route('dashboard.plotting.divisions.destroy', $konsumsi))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('proker_divisions', ['id' => $konsumsi->id]);

        // Pemilu: Ketua Pemilu, CO Divisi Pemilu, & BPH Umum otomatis unlock Kelola Pemilu; anggota biasa tetap 403
        $pemiluProker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Pemilu HIMATIF',
            'slug' => 'pemilu-himatif',
            'status' => true,
        ]);

        $coPemilu = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102012']);
        $anggotaPemilu = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true, 'nim' => '252410102013']);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $coPemilu->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);
        PeriodUser::query()->create(['period_id' => $period->id, 'user_id' => $anggotaPemilu->id, 'division_id' => $pemtekDiv->id, 'position' => DivisionPosition::Anggota]);

        $this->actingAs($otherPengurus)->get(route('dashboard.admin.elections.index'))->assertForbidden();

        // Tunjuk otherPengurus jadi Ketua Panitia Pemilu
        $this->actingAs($bphUmum)->post(route('dashboard.plotting.bph.assign', $pemiluProker), [
            'ketua_pelaksana_id' => $otherPengurus->id,
        ])->assertSessionHasNoErrors();

        $acaraDiv = ProkerDivision::query()->where('slug', 'sie-acara')->firstOrFail();
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'proker_division_id' => $acaraDiv->id,
            'user_id' => $coPemilu->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'name' => $coPemilu->name,
            'nim' => $coPemilu->nim,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $pemiluProker->id,
            'proker_division_id' => $acaraDiv->id,
            'user_id' => $anggotaPemilu->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'name' => $anggotaPemilu->name,
            'nim' => $anggotaPemilu->nim,
        ]);

        $this->actingAs($bphUmum)->get(route('dashboard.admin.elections.index'))->assertOk();
        $this->actingAs($otherPengurus)->get(route('dashboard.admin.elections.index'))->assertOk()->assertSee(route('dashboard.admin.elections.index'));
        $this->actingAs($coPemilu)->get(route('dashboard.admin.elections.index'))->assertOk();
        $this->actingAs($anggotaPemilu)->get(route('dashboard.admin.elections.index'))->assertForbidden();
    }
}
