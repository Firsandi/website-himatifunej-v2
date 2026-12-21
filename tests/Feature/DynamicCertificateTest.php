<?php

namespace Tests\Feature;

use App\Enums\DivisionPosition;
use App\Enums\ProkerAssignmentStatus;
use App\Enums\ProkerMemberLevel;
use App\Enums\UserRole;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Division;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'template-tic.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=')
        );
    }

    public function test_template_upload_layout_update_and_delete_protection(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $proker = Proker::query()->create(['name' => 'TIC 2026', 'slug' => 'tic-cert-2026', 'status' => true]);

        $this->actingAs($admin)->post(route('dashboard.admin.certificates.templates.store'), [
            'proker_id' => $proker->id,
            'name' => 'Template Panitia TIC 2026',
            'category' => 'Kepanitiaan',
            'template_image' => $this->fakePng(),
        ])->assertRedirect(route('dashboard.admin.certificates.index'));

        $template = CertificateTemplate::query()->firstOrFail();
        Storage::disk('public')->assertExists($template->image_path);

        $customLayout = CertificateTemplate::defaultLayoutConfig();
        $customLayout['name']['y'] = 52.5;
        $customLayout['name']['color'] = '#8C2518';

        $this->actingAs($admin)->put(route('dashboard.admin.certificates.templates.update', $template), [
            'name' => 'Template Panitia TIC 2026 Rev',
            'category' => 'Kepanitiaan',
            'layout_json' => json_encode($customLayout),
        ])->assertRedirect(route('dashboard.admin.certificates.index'));

        $template->refresh();
        $this->assertSame('Template Panitia TIC 2026 Rev', $template->name);
        $this->assertSame(52.5, $template->resolvedLayoutConfig()['name']['y']);
        $this->assertSame('#8C2518', $template->resolvedLayoutConfig()['name']['color']);

        // Create a certificate using the template -> delete template must be blocked
        $cert = Certificate::query()->create([
            'proker_id' => $proker->id,
            'certificate_template_id' => $template->id,
            'title' => 'Panitia TIC 2026',
            'category' => 'Kepanitiaan',
            'recipient_name' => 'Budi Utomo',
            'recipient_role' => 'Anggota SIE PDD',
        ]);

        $this->actingAs($admin)
            ->delete(route('dashboard.admin.certificates.templates.destroy', $template))
            ->assertSessionHasErrors('certificate');

        $this->assertDatabaseHas('certificate_templates', ['id' => $template->id]);

        // After deleting the certificate, template can be deleted cleanly
        $cert->delete();
        $this->actingAs($admin)
            ->delete(route('dashboard.admin.certificates.templates.destroy', $template))
            ->assertRedirect(route('dashboard.admin.certificates.index'));

        $this->assertDatabaseMissing('certificate_templates', ['id' => $template->id]);
    }

    public function test_sync_from_proker_issues_internal_and_external_certificates_without_duplicates(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $proker = Proker::query()->create(['name' => 'TIC 2026', 'slug' => 'tic-sync-2026', 'status' => true]);

        $pddDiv = ProkerDivision::query()->firstOrCreate(
            ['slug' => 'pdd'],
            ['name' => 'SIE PDD', 'is_bph_proker' => false, 'is_active' => true, 'sort_order' => 2]
        );

        $coUser = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Rina CO',
            'nim' => '252410101111',
            'email' => '252410101111@mail.unej.ac.id',
        ]);
        $extUser = User::factory()->create([
            'role' => UserRole::External,
            'name' => 'Budi Eksternal',
            'nim' => '252410102222',
            'email' => '252410102222@mail.unej.ac.id',
        ]);

        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $coUser->id,
            'level' => ProkerMemberLevel::Co,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'bph',
            'name' => $coUser->name,
            'nim' => $coUser->nim,
        ]);
        $proker->prokerUsers()->create([
            'proker_division_id' => $pddDiv->id,
            'user_id' => $extUser->id,
            'level' => ProkerMemberLevel::Anggota,
            'status' => ProkerAssignmentStatus::Ditetapkan,
            'assigned_by' => 'external',
            'name' => $extUser->name,
            'nim' => $extUser->nim,
        ]);

        $template = CertificateTemplate::query()->create([
            'proker_id' => $proker->id,
            'name' => 'Template Panitia TIC',
            'category' => 'Kepanitiaan',
            'image_path' => 'certificates/templates/sample.png',
            'layout_config' => CertificateTemplate::defaultLayoutConfig(),
        ]);

        // First sync creates 2 certificates (CO + External)
        $this->actingAs($admin)->post(route('dashboard.admin.certificates.sync-proker'), [
            'proker_id' => $proker->id,
            'certificate_template_id' => $template->id,
            'title' => 'Panitia TIC 2026',
            'category' => 'Kepanitiaan',
            'number_prefix' => 'TIC/HIMATIF/2026',
        ])->assertRedirect();

        $this->assertSame(2, Certificate::query()->where('certificate_template_id', $template->id)->count());
        $this->assertDatabaseHas('certificates', [
            'recipient_name' => 'Rina CO',
            'recipient_role' => "Koordinator {$pddDiv->name}",
            'file_path' => null,
        ]);
        $this->assertDatabaseHas('certificates', [
            'recipient_name' => 'Budi Eksternal',
            'recipient_role' => "Anggota {$pddDiv->name}",
            'file_path' => null,
        ]);

        // Second sync skips both duplicates
        $this->actingAs($admin)->post(route('dashboard.admin.certificates.sync-proker'), [
            'proker_id' => $proker->id,
            'certificate_template_id' => $template->id,
            'title' => 'Panitia TIC 2026',
            'category' => 'Kepanitiaan',
        ])->assertRedirect();

        $this->assertSame(2, Certificate::query()->where('certificate_template_id', $template->id)->count());
    }

    public function test_bulk_import_typo_edit_public_download_page_and_email_link(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $template = CertificateTemplate::query()->create([
            'name' => 'Template Peserta Talk In Tech',
            'category' => 'Peserta',
            'image_path' => 'certificates/templates/tit.png',
            'layout_config' => CertificateTemplate::defaultLayoutConfig(),
        ]);

        $this->actingAs($admin)->post(route('dashboard.admin.certificates.bulk-import'), [
            'certificate_template_id' => $template->id,
            'title' => 'Peserta Talk In Tech 2026',
            'category' => 'Peserta',
            'default_role' => 'Peserta',
            'source' => 'text',
            'bulk_rows' => "Nama, NIM, Peran, Instansi, Email, No\nBudi Utomoo, 242410105555, Peserta, Universitas Jember, budi@mail.unej.ac.id, 001/TIT/2026\nSiti Rahma, , Peserta, Universitas Airlangga, siti@gmail.com, 002/TIT/2026",
        ])->assertRedirect(route('dashboard.admin.certificates.index'));

        $cert = Certificate::query()->where('nim', '242410105555')->firstOrFail();
        $this->assertNotNull($cert->public_token);

        // Quick typo fix
        $this->actingAs($admin)->put(route('dashboard.admin.certificates.update', $cert), [
            'recipient_name' => 'Budi Utomo',
            'recipient_role' => 'Peserta Terbaik',
            'nim' => '242410105555',
            'institution' => 'Universitas Jember',
            'certificate_number' => '001/TIT/2026',
        ])->assertRedirect();

        $cert->refresh();
        $this->assertSame('Budi Utomo', $cert->recipient_name);

        // Public search & direct download page work cleanly
        $this->get('/sertifikat?q=Budi+Utomo')
            ->assertOk()
            ->assertSee('Budi Utomo')
            ->assertSee('Unduh PNG')
            ->assertSee('Unduh PDF');

        $this->get(route('frontpage.certificates.download', $cert->public_token))
            ->assertOk()
            ->assertSee('Budi Utomo')
            ->assertSee('Peserta Talk In Tech 2026')
            ->assertSee('Unduh PNG')
            ->assertSee('Unduh PDF');

        // Email sends direct link without requiring a stored per-person attachment
        $this->post(route('frontpage.certificates.send-email', $cert), [
            'email' => 'budi@mail.unej.ac.id',
        ])->assertRedirect();

        Mail::assertSent(CertificateMail::class, function (CertificateMail $mail) use ($cert): bool {
            return $mail->hasTo('budi@mail.unej.ac.id')
                && $mail->certificate->id === $cert->id
                && $mail->attachments() === [];
        });
    }

    public function test_sync_from_period_issues_pengurus_certificates_with_role_division_and_dedupe(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $period = Period::query()->create([
            'name' => 'HIMATIF PERIODE 2025 / 2026',
            'slug' => '2025',
            'cabinet_name' => 'Periode 2025/2026',
            'is_active' => true,
        ]);

        $mediatek = Division::query()->create([
            'name' => 'Media dan Teknologi',
            'slug' => 'mediatek-cert-test',
            'short_name' => 'MEDIATEK',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $pemtek = Division::query()->create([
            'parent_id' => $mediatek->id,
            'name' => 'Pengembangan Media dan Teknologi',
            'slug' => 'pemtek-cert-test',
            'short_name' => 'PEMTEK',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $humas = Division::query()->create([
            'name' => 'Hubungan Masyarakat',
            'slug' => 'humas-cert-test',
            'short_name' => 'HUMAS',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $pengurusA = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Firsandi Pratama',
            'nim' => '242410102001',
            'email' => '242410102001@mail.unej.ac.id',
        ]);
        $pengurusB = User::factory()->create([
            'role' => UserRole::Pengurus,
            'name' => 'Nadia Humas',
            'nim' => '242410102002',
            'email' => '242410102002@mail.unej.ac.id',
        ]);

        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $pengurusA->id,
            'division_id' => $pemtek->id,
            'position' => DivisionPosition::KepalaSubdivisi,
        ]);
        PeriodUser::query()->create([
            'period_id' => $period->id,
            'user_id' => $pengurusB->id,
            'division_id' => $humas->id,
            'position' => DivisionPosition::Anggota,
        ]);

        $template = CertificateTemplate::query()->create([
            'name' => 'Template Pengurus 2025/2026',
            'category' => 'Pengurus',
            'image_path' => 'certificates/templates/pengurus.png',
            'layout_config' => CertificateTemplate::defaultLayoutConfig(),
        ]);

        // Filter by parent division MEDIATEK includes child PEMTEK, excludes HUMAS
        $this->actingAs($admin)->post(route('dashboard.admin.certificates.sync-pengurus'), [
            'period_id' => $period->id,
            'division_id' => $mediatek->id,
            'certificate_template_id' => $template->id,
            'title' => 'Sertifikat Pengurus HIMATIF 2025/2026',
            'category' => 'Pengurus',
            'number_prefix' => 'PENGURUS/HIMATIF/2026',
        ])->assertRedirect();

        $this->assertSame(1, Certificate::query()->where('certificate_template_id', $template->id)->count());
        $this->assertDatabaseHas('certificates', [
            'recipient_name' => 'Firsandi Pratama',
            'recipient_role' => 'Kepala Subdivisi - Pengembangan Media dan Teknologi',
            'category' => 'Pengurus',
            'certificate_number' => '001/PENGURUS/HIMATIF/2026',
        ]);

        // Syncing whole period adds Nadia Humas and skips Firsandi (dedupe)
        $this->actingAs($admin)->post(route('dashboard.admin.certificates.sync-pengurus'), [
            'period_id' => $period->id,
            'certificate_template_id' => $template->id,
            'title' => 'Sertifikat Pengurus HIMATIF 2025/2026',
            'category' => 'Pengurus',
            'number_prefix' => 'PENGURUS/HIMATIF/2026',
        ])->assertRedirect();

        $this->assertSame(2, Certificate::query()->where('certificate_template_id', $template->id)->count());
        $this->assertDatabaseHas('certificates', [
            'recipient_name' => 'Nadia Humas',
            'recipient_role' => 'Anggota - Hubungan Masyarakat',
            'category' => 'Pengurus',
            'certificate_number' => '002/PENGURUS/HIMATIF/2026',
        ]);
    }

    public function test_bulk_destroy_certificates_and_auto_list_tab(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $certA = Certificate::query()->create([
            'title' => 'Sertifikat A',
            'category' => 'Peserta',
            'recipient_name' => 'Penerima Satu',
        ]);
        $certB = Certificate::query()->create([
            'title' => 'Sertifikat B',
            'category' => 'Peserta',
            'recipient_name' => 'Penerima Dua',
        ]);
        $certC = Certificate::query()->create([
            'title' => 'Sertifikat C',
            'category' => 'Peserta',
            'recipient_name' => 'Penerima Tiga',
        ]);

        // Auto list tab on query param
        $this->actingAs($admin)
            ->get(route('dashboard.admin.certificates.index', ['tab' => 'list']))
            ->assertOk()
            ->assertSee('Salin Link')
            ->assertSee('Penerima Satu');

        $this->actingAs($admin)
            ->get(route('dashboard.admin.certificates.index', ['q' => 'Penerima Dua']))
            ->assertOk()
            ->assertSee('Penerima Dua');

        // Bulk destroy removes selected certs and keeps unselected
        $this->actingAs($admin)
            ->delete(route('dashboard.admin.certificates.bulk-destroy'), [
                'certificate_ids' => [$certA->id, $certB->id],
            ])
            ->assertRedirect(route('dashboard.admin.certificates.index', ['tab' => 'list']));

        $this->assertDatabaseMissing('certificates', ['id' => $certA->id]);
        $this->assertDatabaseMissing('certificates', ['id' => $certB->id]);
        $this->assertDatabaseHas('certificates', ['id' => $certC->id]);
    }
}
