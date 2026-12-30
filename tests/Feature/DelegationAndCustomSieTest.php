<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\JobdeskStatus;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\ProkerJobdesk;
use App\Models\ProkerUser;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DelegationAndCustomSieTest extends TestCase
{
    use RefreshDatabase;

    public function test_proker_specific_sie_is_scoped_only_to_target_proker(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $prokerA = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Lomba Nasional',
            'slug' => 'lomba-nasional',
            'status' => true,
        ]);

        $prokerB = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Sharing Session',
            'slug' => 'sharing-session',
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.plotting.divisions.store'), [
                'proker_id' => $prokerA->id,
                'name' => 'SIE. Juri',
                'default_jobdesk' => 'Mendampingi dewan juri',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('proker_divisions', [
            'proker_id' => $prokerA->id,
            'name' => 'SIE. Juri',
        ]);

        $this->assertTrue(ProkerDivision::query()->forProker($prokerA->id)->where('name', 'SIE. Juri')->exists());
        $this->assertFalse(ProkerDivision::query()->forProker($prokerB->id)->where('name', 'SIE. Juri')->exists());
        $this->assertFalse(ProkerDivision::query()->global()->where('name', 'SIE. Juri')->exists());
    }

    public function test_medfo_and_medsos_unlock_publication_and_short_urls_while_other_anggota_are_blocked(): void
    {
        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $medfoDiv = Division::query()->firstOrCreate(
            ['slug' => 'media-informasi'],
            ['name' => 'Media Informasi']
        );
        $humasDiv = Division::query()->firstOrCreate(
            ['slug' => 'hubungan-masyarakat'],
            ['name' => 'Hubungan Masyarakat']
        );

        $medfoUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $medfoUser->id,
            'division_id' => $medfoDiv->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $regularUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $regularUser->id,
            'division_id' => $humasDiv->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $this->actingAs($medfoUser)->get(route('dashboard.admin.posts.index'))->assertOk();
        $this->actingAs($medfoUser)->get(route('dashboard.admin.short-urls.index'))->assertOk();
        $this->actingAs($medfoUser)->get(route('dashboard.admin.forms.index'))->assertOk();
        $this->actingAs($medfoUser)->get(route('dashboard.admin.certificates.index'))->assertForbidden();

        $this->actingAs($regularUser)->get(route('dashboard.admin.posts.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('dashboard.admin.short-urls.index'))->assertOk();

        // Pengurus biasa bisa buat & kelola Short URL sendiri, tapi 403 untuk milik orang lain
        $this->actingAs($regularUser)->post(route('dashboard.admin.short-urls.store'), [
            'code' => 'link-pengurus',
            'original_url' => 'https://himatif.unej.ac.id/info',
        ])->assertRedirect(route('dashboard.admin.short-urls.index'));

        $medfoLink = ShortUrl::query()->create([
            'code' => 'link-medfo',
            'original_url' => 'https://himatif.unej.ac.id/medfo',
            'is_active' => true,
            'created_by' => $medfoUser->id,
        ]);

        $this->actingAs($regularUser)->delete(route('dashboard.admin.short-urls.destroy', $medfoLink))->assertForbidden();
        $this->actingAs($medfoUser)->delete(route('dashboard.admin.short-urls.destroy', $medfoLink))->assertRedirect();
    }

    public function test_bph_proker_can_manage_forms_only_for_their_own_proker_and_sees_upgraded_dashboard(): void
    {
        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $prokerA = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Proker Alpha',
            'slug' => 'proker-alpha',
            'status' => true,
        ]);

        $prokerB = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Proker Beta',
            'slug' => 'proker-beta',
            'status' => true,
        ]);

        $ketuaDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'ketua-panitia'],
            ['name' => 'Ketua Panitia']
        );

        $bphUser = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        $divisi = Division::query()->firstOrCreate(['slug' => 'psdm'], ['name' => 'PSDM']);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $bphUser->id,
            'division_id' => $divisi->id,
            'position' => DivisionPosition::Anggota,
        ]);
        ProkerUser::query()->create([
            'proker_id' => $prokerA->id,
            'user_id' => $bphUser->id,
            'proker_division_id' => $ketuaDiv->id,
            'name' => $bphUser->name,
            'nim' => '242410101050',
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        ProkerJobdesk::query()->create([
            'proker_id' => $prokerA->id,
            'proker_division_id' => $ketuaDiv->id,
            'title' => 'Susun Proposal Kegiatan',
            'status' => JobdeskStatus::InProgress,
        ]);

        $formA = CustomForm::query()->create([
            'proker_id' => $prokerA->id,
            'title' => 'Form Alpha',
            'slug' => 'form-alpha',
            'is_active' => true,
        ]);

        $formB = CustomForm::query()->create([
            'proker_id' => $prokerB->id,
            'title' => 'Form Beta',
            'slug' => 'form-beta',
            'is_active' => true,
        ]);

        // BPH Proker A can view Form A, forbidden on Form B
        $this->actingAs($bphUser)
            ->get(route('dashboard.admin.forms.index'))
            ->assertOk()
            ->assertSee('Form Alpha')
            ->assertDontSee('Form Beta');

        $this->actingAs($bphUser)
            ->get(route('dashboard.admin.forms.responses', $formA))
            ->assertOk();

        $this->actingAs($bphUser)
            ->get(route('dashboard.admin.forms.responses', $formB))
            ->assertForbidden();

        // Upgraded Dashboard Pengurus shows active jobdesk and unlocked Form & E-Sertifikat shortcut
        $this->actingAs($bphUser)
            ->get(route('dashboard.pengurus.index'))
            ->assertOk()
            ->assertSee('Susun Proposal Kegiatan')
            ->assertSee('HIMATIF Forms');
    }

    public function test_jobdesk_sections_sie_sheets_and_auto_detected_external_links_work(): void
    {
        $period = Period::query()->create([
            'name' => 'Periode 2026/2027',
            'slug' => '2026-2027',
            'is_active' => true,
        ]);

        $proker = Proker::query()->create([
            'period_id' => $period->id,
            'name' => 'Pemilu 2026',
            'slug' => 'pemilu-2026',
            'status' => true,
        ]);

        $ketuaDiv = ProkerDivision::query()->firstOrCreate(['slug' => 'ketua-panitia'], ['name' => 'Ketua Panitia']);
        $acaraDiv = ProkerDivision::query()->firstOrCreate(['slug' => 'sie-acara'], ['name' => 'SIE. Acara']);
        $pddDiv = ProkerDivision::query()->firstOrCreate(['slug' => 'sie-pdd'], ['name' => 'SIE. PDD']);

        $ketua = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $ketua->id,
            'proker_division_id' => $ketuaDiv->id,
            'name' => $ketua->name,
            'nim' => '242410101010',
            'level' => ProkerMemberLevel::BphProker,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $anggotaAcara = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $anggotaAcara->id,
            'proker_division_id' => $acaraDiv->id,
            'name' => $anggotaAcara->name,
            'nim' => '252410101011',
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        $anggotaPdd = User::factory()->create(['role' => UserRole::Pengurus, 'is_active' => true]);
        ProkerUser::query()->create([
            'proker_id' => $proker->id,
            'user_id' => $anggotaPdd->id,
            'proker_division_id' => $pddDiv->id,
            'name' => $anggotaPdd->name,
            'nim' => '252410101012',
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
        ]);

        // Ketua creates a jobdesk with a custom Section/Tahap on SIE. Acara
        $this->actingAs($ketua)
            ->post(route('dashboard.pengurus.prokers.jobdesks.store', $proker), [
                'proker_division_id' => $acaraDiv->id,
                'section' => 'Masa Sosialisasi',
                'title' => 'Susun Rundown Sosialisasi',
            ])
            ->assertRedirect(route('dashboard.pengurus.prokers.edit', [
                'proker' => $proker,
                'tab' => 'jobdesk',
                'division' => $acaraDiv->id,
            ]));

        $jobdesk = ProkerJobdesk::query()->where('title', 'Susun Rundown Sosialisasi')->firstOrFail();
        $this->assertSame('Masa Sosialisasi', $jobdesk->section);

        // shortName() strips SIE. and abbreviates long division names
        $pddLong = ProkerDivision::query()->create([
            'name' => 'SIE. Publikasi, Dekorasi, dan Dokumentasi',
            'slug' => 'sie-pdd-long-test',
            'is_bph_proker' => false,
            'is_active' => true,
        ]);
        $this->assertSame('PDD', $pddLong->shortName());
        $this->assertSame('Acara', $acaraDiv->shortName());

        // Bulk paste adds multiple jobdesks and skips duplicates
        $this->actingAs($ketua)
            ->post(route('dashboard.pengurus.prokers.jobdesks.bulk', $proker), [
                'proker_division_id' => $acaraDiv->id,
                'section' => 'Masa Kampanye',
                'items_text' => "1. Susun Rundown Sosialisasi\n- Siapkan moderator debat\n2. Atur sesi tanya jawab",
            ])
            ->assertRedirect(route('dashboard.pengurus.prokers.edit', [
                'proker' => $proker,
                'tab' => 'jobdesk',
                'division' => $acaraDiv->id,
            ]));

        $this->assertDatabaseHas('proker_jobdesks', [
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Masa Kampanye',
            'title' => 'Siapkan moderator debat',
        ]);
        $this->assertDatabaseHas('proker_jobdesks', [
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Masa Kampanye',
            'title' => 'Atur sesi tanya jawab',
        ]);

        // CSV import preview auto-detects columns + commit imports cleanly
        $csvContent = "Tahap,Tugas,Deadline,Status,Link\nHari-H,Koordinasi MC,2026-12-20,Selesai,https://docs.google.com/document/d/ImportDoc123/edit\n,Cek sound system,2026-12-20,Proses,\n";
        $csvFile = UploadedFile::fake()->createWithContent('jobdesk.csv', $csvContent);

        $previewRes = $this->actingAs($ketua)
            ->postJson(route('dashboard.pengurus.prokers.jobdesks.import-preview', $proker), [
                'csv_file' => $csvFile,
            ])
            ->assertOk();

        $previewData = $previewRes->json();
        $this->assertSame(1, $previewData['guess']['title']);
        $this->assertSame(0, $previewData['guess']['section']);

        $this->actingAs($ketua)
            ->post(route('dashboard.pengurus.prokers.jobdesks.import-commit', $proker), [
                'proker_division_id' => $acaraDiv->id,
                'title_col' => 1,
                'section_col' => 0,
                'deadline_col' => 2,
                'status_col' => 3,
                'url_col' => 4,
                'rows_json' => json_encode($previewData['rows']),
            ])
            ->assertRedirect(route('dashboard.pengurus.prokers.edit', [
                'proker' => $proker,
                'tab' => 'jobdesk',
                'division' => $acaraDiv->id,
            ]));

        $this->assertDatabaseHas('proker_jobdesks', [
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Hari-H',
            'title' => 'Koordinasi MC',
            'status' => JobdeskStatus::Done->value,
        ]);
        $this->assertDatabaseHas('proker_jobdesks', [
            'proker_id' => $proker->id,
            'proker_division_id' => $acaraDiv->id,
            'section' => 'Hari-H',
            'title' => 'Cek sound system',
            'status' => JobdeskStatus::InProgress->value,
        ]);

        // Anggota from another SIE cannot submit to SIE. Acara's jobdesk
        $this->actingAs($anggotaPdd)
            ->post(route('dashboard.pengurus.prokers.jobdesks.submit', [$proker, $jobdesk]), [
                'submission_url' => 'https://docs.google.com/document/d/AbCdEf12345/edit',
            ])
            ->assertForbidden();

        // Anggota SIE. Acara submits Google Docs link + note
        $this->actingAs($anggotaAcara)
            ->post(route('dashboard.pengurus.prokers.jobdesks.submit', [$proker, $jobdesk]), [
                'submission_url' => 'https://docs.google.com/document/d/AbCdEf12345/edit',
                'submission_note' => 'Siap dicek CO Acara',
            ])
            ->assertRedirect(route('dashboard.pengurus.prokers.edit', [
                'proker' => $proker,
                'tab' => 'jobdesk',
                'division' => $acaraDiv->id,
            ]));

        $jobdesk->refresh();
        $this->assertSame(JobdeskStatus::InProgress, $jobdesk->status);
        $this->assertSame('Siap dicek CO Acara', $jobdesk->submission_note);

        $platform = $jobdesk->submissionPlatform();
        $this->assertSame('Google Docs', $platform['label']);
        $this->assertSame('https://docs.google.com/document/d/AbCdEf12345/preview', $platform['embed_url']);

        // View renders section heading and clean platform badge instead of raw URL
        $this->actingAs($anggotaAcara)
            ->get(route('dashboard.pengurus.prokers.edit', ['proker' => $proker, 'tab' => 'jobdesk', 'division' => $acaraDiv->id]))
            ->assertOk()
            ->assertSee('Masa Sosialisasi')
            ->assertSee('Google Docs')
            ->assertSee('Siap dicek CO Acara');
    }
}
