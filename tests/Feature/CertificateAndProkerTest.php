<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CustomForm;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateAndProkerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'name' => 'Admin Cert',
            'email' => 'admin.cert@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_upload_certificate_and_public_can_search_and_email(): void
    {
        Storage::fake('public');
        Mail::fake();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('dashboard.admin.certificates.store'), [
                'title' => 'Panitia Coding Day 2026',
                'category' => 'Kepanitiaan',
                'recipient_name' => 'Siti Aminah',
                'nim' => '232410101099',
                'file' => UploadedFile::fake()->create('sertif.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard.admin.certificates.index'));

        $cert = Certificate::query()->where('nim', '232410101099')->firstOrFail();

        $this->get('/sertifikat?q=232410101099')
            ->assertOk()
            ->assertSee('Panitia Coding Day 2026')
            ->assertSee('Siti Aminah');

        $this->post(route('frontpage.certificates.send-email', $cert), [
            'email' => '232410101099@mail.unej.ac.id',
        ])->assertRedirect();

        Mail::assertSent(CertificateMail::class, fn (CertificateMail $mail) => $mail->hasTo('232410101099@mail.unej.ac.id'));
    }

    public function test_external_participant_certificate_and_navbar_menu(): void
    {
        Storage::fake('public');
        Mail::fake();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('dashboard.admin.certificates.store'), [
                'title' => 'Juara 1 TIC Web Development 2026',
                'category' => 'Juara',
                'recipient_name' => 'Andi Eksternal',
                'nim' => '',
                'institution' => 'Universitas Brawijaya',
                'recipient_email' => 'andi.tic@gmail.com',
                'certificate_number' => 'TIC/WEB/2026/001',
                'file' => UploadedFile::fake()->create('tic-juara.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('dashboard.admin.certificates.index'));

        $cert = Certificate::query()->where('recipient_name', 'Andi Eksternal')->firstOrFail();
        $this->assertNull($cert->nim);
        $this->assertSame('Universitas Brawijaya', $cert->institution);

        // Navbar contains E-SERTIFIKAT link & public search works by institution / title
        $this->get('/sertifikat?q=Brawijaya')
            ->assertOk()
            ->assertSee('E-SERTIFIKAT')
            ->assertSee('Juara 1 TIC Web Development 2026')
            ->assertSee('Universitas Brawijaya');

        $this->post(route('frontpage.certificates.send-email', $cert), [
            'email' => 'andi.tic@gmail.com',
        ])->assertRedirect();

        Mail::assertSent(CertificateMail::class, fn (CertificateMail $mail) => $mail->hasTo('andi.tic@gmail.com'));
    }

    public function test_proker_supports_timeline_gallery_and_linked_form_cta(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $proker = Proker::query()->create([
            'name' => 'ITeC 2026',
            'slug' => 'itec-2026',
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('dashboard.admin.prokers.update', $proker), [
                'name' => 'ITeC 2026',
                'status' => '1',
                'is_timeline_open' => '1',
                'is_dokumentasi_open' => '1',
                'timeline_submitted' => '1',
                'timeline_titles' => ['Pendaftaran'],
                'timeline_starts' => ['2026-11-01'],
                'timeline_ends' => ['2026-11-30'],
                'dokumentasi_files' => [UploadedFile::fake()->createWithContent(
                    'galeri1.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=')
                )],
            ])
            ->assertRedirect(route('dashboard.admin.prokers.edit', $proker));

        $proker->refresh();
        $this->assertCount(1, $proker->timeline);
        $this->assertCount(1, $proker->dokumentasi);

        $form = CustomForm::query()->create([
            'proker_id' => $proker->id,
            'title' => 'Pendaftaran ITeC 2026',
            'slug' => 'daftar-itec-2026',
            'is_active' => true,
        ]);

        $this->get(route('frontpage.proker.show', $proker))
            ->assertOk()
            ->assertSee($form->publicUrl())
            ->assertSee('Daftar Sekarang');
    }
}
