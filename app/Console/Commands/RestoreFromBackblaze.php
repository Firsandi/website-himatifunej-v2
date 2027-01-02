<?php

namespace App\Console\Commands;

use App\Support\PrivateStorage;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Throwable;

class RestoreFromBackblaze extends Command
{
    protected $signature = 'backup:b2-restore
        {--list : Tampilkan daftar backup DB, arsip, dan ringkasan file di Backblaze B2}
        {--db= : Unduh backup database dari B2 (isi "latest" atau nama file .sql.gz)}
        {--files= : Pulihkan file storage dari B2 ("all", "public", atau "private")}
        {--archive= : Unduh file arsip .tar.gz dari backups/archives/ ke storage/backups/}
        {--overwrite : Timpa file lokal jika sudah ada saat memulihkan --files}
        {--prefix= : Override prefix folder di B2 (contoh: backups/v1 untuk restore backup V1)}
        {--disk=b2 : Nama disk sumber pada config/filesystems.php}';

    protected $description = 'Lihat daftar, unduh, dan pulihkan backup database atau storage/app dari Backblaze B2';

    public function handle(): int
    {
        $diskName = (string) ($this->option('disk') ?: 'b2');

        if (! is_array(config("filesystems.disks.{$diskName}"))) {
            $this->error("Disk '{$diskName}' tidak ditemukan di config/filesystems.php.");

            return self::FAILURE;
        }

        if ($diskName === 'b2' && ! PrivateStorage::isB2Configured()) {
            $isFakedLocal = false;
            try {
                $resolved = Storage::disk($diskName);
                $isFakedLocal = method_exists($resolved, 'getAdapter')
                    && $resolved->getAdapter() instanceof LocalFilesystemAdapter;
            } catch (Throwable) {
                $isFakedLocal = false;
            }

            if (! $isFakedLocal) {
                $this->error('Konfigurasi Backblaze B2 belum lengkap. Pastikan B2_KEY_ID, B2_APPLICATION_KEY, B2_BUCKET, dan B2_ENDPOINT terisi di .env.');

                return self::FAILURE;
            }
        }

        $disk = Storage::disk($diskName);
        $prefix = trim((string) ($this->option('prefix') ?: config('filesystems.disks.b2.backup_prefix', 'backups')), '/');
        if ($prefix === '') {
            $prefix = 'backups';
        }

        $dbOption = $this->option('db');
        $filesOption = $this->option('files');
        $archiveOption = $this->option('archive');
        $listOption = (bool) $this->option('list');

        if (! $listOption && ! filled($dbOption) && ! filled($filesOption) && ! filled($archiveOption)) {
            $listOption = true;
        }

        if ($listOption) {
            return $this->listBackups($disk, $prefix);
        }

        $exitCode = self::SUCCESS;

        if (is_string($dbOption) && trim($dbOption) !== '') {
            if (! $this->restoreDatabaseFile($disk, $prefix, trim($dbOption))) {
                $exitCode = self::FAILURE;
            }
        }

        if (is_string($filesOption) && trim($filesOption) !== '') {
            if (! $this->restoreStorageFiles($disk, $prefix, strtolower(trim($filesOption)), (bool) $this->option('overwrite'))) {
                $exitCode = self::FAILURE;
            }
        }

        if (is_string($archiveOption) && trim($archiveOption) !== '') {
            if (! $this->restoreArchive($disk, $prefix, trim($archiveOption))) {
                $exitCode = self::FAILURE;
            }
        }

        return $exitCode;
    }

    private function listBackups(Filesystem $disk, string $prefix): int
    {
        $dbFiles = $disk->files("{$prefix}/db");
        usort($dbFiles, static fn (string $a, string $b): int => $disk->lastModified($b) <=> $disk->lastModified($a));

        $this->info('=== Backup Database di Backblaze B2 ===');
        if ($dbFiles === []) {
            $this->line('  (Belum ada backup database)');
        } else {
            foreach (array_slice($dbFiles, 0, 15) as $path) {
                $size = $this->formatBytes($disk->size($path));
                $time = date('Y-m-d H:i', $disk->lastModified($path));
                $this->line('  - '.basename($path)." ({$size}, {$time})");
            }
        }

        $archives = $disk->files("{$prefix}/archives");
        $this->newLine();
        $this->info('=== Arsip .tar.gz di Backblaze B2 ===');
        if ($archives === []) {
            $this->line('  (Belum ada arsip)');
        } else {
            foreach ($archives as $path) {
                $size = $this->formatBytes($disk->size($path));
                $this->line('  - '.basename($path)." ({$size})");
            }
        }

        $publicCount = count($disk->allFiles("{$prefix}/storage/public"));
        $privateCount = count($disk->allFiles("{$prefix}/storage/private"));
        $this->newLine();
        $this->info('=== Ringkasan Sync storage/app di Backblaze B2 ===');
        $this->line("  - Public  ({$prefix}/storage/public)  : {$publicCount} file");
        $this->line("  - Private ({$prefix}/storage/private) : {$privateCount} file");

        $v1DbFiles = $disk->files("{$prefix}/v1/db");
        $v1PublicCount = count($disk->allFiles("{$prefix}/v1/storage/public"));
        if ($v1DbFiles !== [] || $v1PublicCount > 0) {
            usort($v1DbFiles, static fn (string $a, string $b): int => $disk->lastModified($b) <=> $disk->lastModified($a));
            $this->newLine();
            $this->info('=== Backup Tambahan V1 di Backblaze B2 ===');
            $this->line('  - Database V1 : '.count($v1DbFiles).' file'.($v1DbFiles !== [] ? ' (terbaru: '.basename($v1DbFiles[0]).')' : ''));
            $this->line("  - Storage V1  : {$v1PublicCount} file public");
            $this->line("  (Gunakan --prefix={$prefix}/v1 untuk mengunduh backup V1)");
        }

        return self::SUCCESS;
    }

    private function restoreDatabaseFile(Filesystem $disk, string $prefix, string $target): bool
    {
        $remoteDir = "{$prefix}/db";
        if ($target === 'latest') {
            $files = $disk->files($remoteDir);
            if ($files === []) {
                $this->error("Tidak ada backup database di {$remoteDir}.");

                return false;
            }
            usort($files, static fn (string $a, string $b): int => $disk->lastModified($b) <=> $disk->lastModified($a));
            $remotePath = $files[0];
        } else {
            $remotePath = "{$remoteDir}/".basename($target);
            if (! $disk->exists($remotePath)) {
                $this->error("File backup database tidak ditemukan di B2: {$remotePath}");

                return false;
            }
        }

        $backupDir = storage_path('backups');
        if (! $this->ensurePrivateBackupDir($backupDir)) {
            $this->error("Gagal membuat direktori tujuan: {$backupDir}");

            return false;
        }

        $localPath = "{$backupDir}/restored-".basename($remotePath);
        if (! $this->downloadStreamToLocal($disk, $remotePath, $localPath)) {
            return false;
        }
        @chmod($localPath, 0600);

        $this->info("Backup database berhasil diunduh ke: {$localPath}");
        $this->line('Langkah impor MySQL di cPanel:');
        $this->line("  gunzip < {$localPath} | mysql -u <DB_USERNAME> -p <DB_DATABASE>");

        return true;
    }

    private function restoreStorageFiles(Filesystem $disk, string $prefix, string $scope, bool $overwrite): bool
    {
        $map = match ($scope) {
            'all' => ['public' => 'public', 'private' => 'local'],
            'public' => ['public' => 'public'],
            'private' => ['private' => 'local'],
            default => null,
        };

        if ($map === null) {
            $this->error("Nilai --files tidak valid: '{$scope}'. Gunakan 'all', 'public', atau 'private'.");

            return false;
        }

        $restored = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($map as $remoteSubdir => $localDiskName) {
            $remoteRoot = "{$prefix}/storage/{$remoteSubdir}";
            $localDisk = Storage::disk($localDiskName);

            foreach ($disk->allFiles($remoteRoot) as $remotePath) {
                $relativePath = ltrim(substr($remotePath, strlen($remoteRoot)), '/');
                if ($relativePath === '') {
                    continue;
                }

                if (! $overwrite && $localDisk->exists($relativePath) && $localDisk->size($relativePath) === $disk->size($remotePath)) {
                    $skipped++;

                    continue;
                }

                $stream = $disk->readStream($remotePath);
                if ($stream === false || $stream === null) {
                    $failed++;

                    continue;
                }

                try {
                    if ($localDisk->writeStream($relativePath, $stream)) {
                        $restored++;
                    } else {
                        $failed++;
                    }
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Gagal memulihkan {$relativePath}: {$e->getMessage()}");
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }
        }

        $this->info("Pemulihan storage/app ({$scope}) selesai: {$restored} dipulihkan, {$skipped} dilewati (sudah ada), {$failed} gagal.");

        return $failed === 0;
    }

    private function restoreArchive(Filesystem $disk, string $prefix, string $filename): bool
    {
        $remotePath = "{$prefix}/archives/".basename($filename);
        if (! $disk->exists($remotePath)) {
            $this->error("Arsip tidak ditemukan di B2: {$remotePath}");

            return false;
        }

        $backupDir = storage_path('backups');
        if (! $this->ensurePrivateBackupDir($backupDir)) {
            $this->error("Gagal membuat direktori tujuan: {$backupDir}");

            return false;
        }

        $localPath = "{$backupDir}/".basename($filename);
        if (! $this->downloadStreamToLocal($disk, $remotePath, $localPath)) {
            return false;
        }
        @chmod($localPath, 0600);

        $this->info("Arsip berhasil diunduh ke: {$localPath}");

        return true;
    }

    private function ensurePrivateBackupDir(string $backupDir): bool
    {
        if (! is_dir($backupDir) && ! mkdir($backupDir, 0700, true) && ! is_dir($backupDir)) {
            return false;
        }

        @chmod($backupDir, 0700);
        $htaccess = "{$backupDir}/.htaccess";
        if (! is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\n");
            @chmod($htaccess, 0600);
        }

        return true;
    }

    private function downloadStreamToLocal(Filesystem $disk, string $remotePath, string $localPath): bool
    {
        $in = $disk->readStream($remotePath);
        if ($in === false || $in === null) {
            $this->error("Gagal membuka stream baca dari B2: {$remotePath}");

            return false;
        }

        $out = fopen($localPath, 'wb');
        if ($out === false) {
            fclose($in);
            $this->error("Gagal menulis file lokal: {$localPath}");

            return false;
        }

        try {
            stream_copy_to_stream($in, $out);
        } finally {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
        }

        return true;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $index = 0;

        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }

        return round($value, 2).' '.$units[$index];
    }
}
