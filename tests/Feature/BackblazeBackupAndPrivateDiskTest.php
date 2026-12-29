<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CustomForm;
use App\Models\CustomFormAnswer;
use App\Models\CustomFormField;
use App\Models\IthingsOrder;
use App\Models\ProkerJobdesk;
use App\Models\User;
use App\Support\PrivateStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackblazeBackupAndPrivateDiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_b2_command_fails_cleanly_when_credentials_are_missing(): void
    {
        config([
            'filesystems.disks.b2.driver' => 's3',
            'filesystems.disks.b2.key' => null,
            'filesystems.disks.b2.secret' => null,
            'filesystems.disks.b2.bucket' => null,
            'filesystems.disks.b2.endpoint' => null,
        ]);

        $this->artisan('backup:b2', ['--test' => true])
            ->expectsOutputToContain('Konfigurasi Backblaze B2 belum lengkap')
            ->assertExitCode(1);
    }

    public function test_backup_b2_connection_test_writes_and_cleans_up_probe_file(): void
    {
        Storage::fake('b2');

        $this->artisan('backup:b2', ['--test' => true])
            ->expectsOutputToContain('SUKSES: Koneksi baca/tulis/hapus ke Backblaze B2 berfungsi normal.')
            ->assertExitCode(0);

        $this->assertSame([], Storage::disk('b2')->allFiles('backups'));
    }

    public function test_backup_b2_files_only_syncs_public_and_private_incrementally(): void
    {
        Storage::fake('b2');
        Storage::fake('public');
        Storage::fake('local');

        Storage::disk('public')->put('posts/banner.jpg', 'public-photo-bytes');
        Storage::disk('local')->put('jobdesks/submissions/report.pdf', 'private-pdf-bytes');
        Storage::disk('public')->put('.gitignore', "*\n");

        $this->artisan('backup:b2', ['--files-only' => true])
            ->expectsOutputToContain('2 diunggah, 0 dilewati')
            ->assertExitCode(0);

        Storage::disk('b2')->assertExists('backups/storage/public/posts/banner.jpg');
        Storage::disk('b2')->assertExists('backups/storage/private/jobdesks/submissions/report.pdf');
        Storage::disk('b2')->assertMissing('backups/storage/public/.gitignore');

        // Jalankan ulang tanpa perubahan: semua dilewati, 0 diunggah ulang
        $this->artisan('backup:b2', ['--files-only' => true])
            ->expectsOutputToContain('0 diunggah, 2 dilewati')
            ->assertExitCode(0);

        // Tambah 1 file baru: hanya 1 yang diunggah
        Storage::disk('public')->put('prokers/logo.png', 'new-logo-bytes');

        $this->artisan('backup:b2', ['--files-only' => true])
            ->expectsOutputToContain('1 diunggah, 2 dilewati')
            ->assertExitCode(0);

        Storage::disk('b2')->assertExists('backups/storage/public/prokers/logo.png');
    }

    public function test_backup_b2_archive_uploads_and_optionally_deletes_local_file(): void
    {
        Storage::fake('b2');

        $tmpDir = storage_path('backups/test-archives');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $archivePath = $tmpDir.'/cpanel-backup-sample.tar.gz';
        file_put_contents($archivePath, str_repeat('HIMATIF-ARCHIVE-', 128));

        try {
            $this->artisan('backup:b2', [
                '--archive' => $archivePath,
                '--delete-local' => true,
            ])
                ->expectsOutputToContain('Arsip berhasil terunggah & terverifikasi: backups/archives/cpanel-backup-sample.tar.gz')
                ->assertExitCode(0);

            Storage::disk('b2')->assertExists('backups/archives/cpanel-backup-sample.tar.gz');
            $this->assertFileDoesNotExist($archivePath);
        } finally {
            @unlink($archivePath);
            @rmdir($tmpDir);
        }
    }

    public function test_private_storage_switch_uses_b2_and_preserves_local_and_public_fallback(): void
    {
        Storage::fake('b2');
        Storage::fake('local');
        Storage::fake('public');

        config(['filesystems.private_disk' => 'b2']);
        $this->assertSame('b2', PrivateStorage::disk());

        // File baru di b2 ditemukan di b2
        Storage::disk('b2')->put('ithings/payment-proofs/new-proof.jpg', 'b2-bytes');
        $orderB2 = new IthingsOrder(['payment_proof_path' => 'ithings/payment-proofs/new-proof.jpg']);
        $this->assertSame('b2', $orderB2->resolvePaymentProofDisk());

        // File lama di local tetap ditemukan lewat fallback
        Storage::disk('local')->put('jobdesks/submissions/old-local.pdf', 'local-bytes');
        $jobdeskLocal = new ProkerJobdesk(['submission_file_path' => 'jobdesks/submissions/old-local.pdf']);
        $this->assertSame('local', $jobdeskLocal->resolveSubmissionFileDisk());

        // File legacy di public tetap ditemukan lewat fallback
        Storage::disk('public')->put('forms/1/legacy-public.pdf', 'public-bytes');
        $answerLegacy = new CustomFormAnswer(['file_path' => 'forms/1/legacy-public.pdf']);
        $this->assertSame('public', $answerLegacy->resolveFileDisk());

        // Penghapusan membersihkan dari disk yang menyimpan file tersebut
        $orderB2->deletePaymentProof();
        $jobdeskLocal->deleteSubmissionFile();
        $answerLegacy->deleteStoredFile();

        Storage::disk('b2')->assertMissing('ithings/payment-proofs/new-proof.jpg');
        Storage::disk('local')->assertMissing('jobdesks/submissions/old-local.pdf');
        Storage::disk('public')->assertMissing('forms/1/legacy-public.pdf');
    }

    public function test_public_form_file_upload_respects_private_disk_switch_and_admin_can_download(): void
    {
        Storage::fake('b2');
        Storage::fake('local');
        Storage::fake('public');
        config(['filesystems.private_disk' => 'b2']);

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $form = CustomForm::create([
            'title' => 'Form Upload B2 Test',
            'slug' => 'form-upload-b2-test',
            'is_active' => true,
            'allow_multiple_submissions' => true,
        ]);

        $field = CustomFormField::create([
            'custom_form_id' => $form->id,
            'label' => 'Lampiran Berkas',
            'type' => 'file',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $response = $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$field->id => UploadedFile::fake()->create('berkas.pdf', 32, 'application/pdf'),
        ]);

        $response->assertRedirect();

        $answer = CustomFormAnswer::query()->where('field_id', $field->id)->firstOrFail();
        $this->assertNotNull($answer->file_path);
        Storage::disk('b2')->assertExists($answer->file_path);
        Storage::disk('local')->assertMissing($answer->file_path);

        $downloadResponse = $this->actingAs($admin)
            ->get(route('dashboard.admin.forms.answers.file', [$form, $answer]));

        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_backup_b2_restore_lists_and_restores_db_and_storage_files(): void
    {
        Storage::fake('b2');
        Storage::fake('public');
        Storage::fake('local');

        Storage::disk('b2')->put('backups/db/db-himatif-20261229-023000.sql.gz', 'fake-gzip-db');
        Storage::disk('b2')->put('backups/storage/public/posts/photo.jpg', 'restored-public-photo');
        Storage::disk('b2')->put('backups/storage/private/jobdesks/submissions/doc.pdf', 'restored-private-doc');

        // 1. --list menampilkan ringkasan backup
        $this->artisan('backup:b2-restore', ['--list' => true])
            ->expectsOutputToContain('db-himatif-20261229-023000.sql.gz')
            ->expectsOutputToContain('1 file')
            ->assertExitCode(0);

        // 2. --files=all memulihkan public & private
        $this->artisan('backup:b2-restore', ['--files' => 'all'])
            ->expectsOutputToContain('2 dipulihkan, 0 dilewati')
            ->assertExitCode(0);

        Storage::disk('public')->assertExists('posts/photo.jpg');
        Storage::disk('local')->assertExists('jobdesks/submissions/doc.pdf');

        // Jalankan ulang tanpa --overwrite -> semua dilewati
        $this->artisan('backup:b2-restore', ['--files' => 'all'])
            ->expectsOutputToContain('0 dipulihkan, 2 dilewati')
            ->assertExitCode(0);

        // 3. --db=latest mengunduh dump ke storage/backups/restored-...
        $expectedRestored = storage_path('backups/restored-db-himatif-20261229-023000.sql.gz');
        @unlink($expectedRestored);

        try {
            $this->artisan('backup:b2-restore', ['--db' => 'latest'])
                ->expectsOutputToContain('Backup database berhasil diunduh ke:')
                ->assertExitCode(0);

            $this->assertFileExists($expectedRestored);
            $this->assertSame('fake-gzip-db', file_get_contents($expectedRestored));
        } finally {
            @unlink($expectedRestored);
        }
    }
}
