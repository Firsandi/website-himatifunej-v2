<?php

namespace App\Console\Commands;

use App\Support\PrivateStorage;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Component\Process\Process;
use Throwable;

class BackupToBackblaze extends Command
{
    protected $signature = 'backup:b2
        {--db-only : Hanya backup database ke Backblaze B2}
        {--files-only : Hanya sinkronisasi incremental storage/app/public & storage/app/private}
        {--archive= : Path file arsip lokal (.tar.gz / .zip) untuk diunggah ke backups/archives/}
        {--delete-local : Hapus file --archive lokal setelah verifikasi upload ke B2 berhasil}
        {--retention= : Retensi backup DB di B2 dalam hari (default dari B2_BACKUP_RETENTION_DAYS)}
        {--v1-path= : Path opsional folder Laravel V1 untuk ikut dibackup ke backups/v1/ (default dari B2_V1_PATH)}
        {--disk=b2 : Nama disk tujuan pada config/filesystems.php}
        {--test : Uji koneksi tulis & hapus ke Backblaze B2}';

    protected $description = 'Backup database, sinkronisasi incremental storage/app, atau pindahkan arsip .tar.gz ke Backblaze B2';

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
        $prefix = trim((string) config('filesystems.disks.b2.backup_prefix', 'backups'), '/');
        if ($prefix === '') {
            $prefix = 'backups';
        }

        if ($this->option('test')) {
            return $this->runConnectionTest($disk, $prefix);
        }

        $archiveOption = $this->option('archive');
        if (is_string($archiveOption) && trim($archiveOption) !== '') {
            return $this->uploadArchive($disk, $prefix, trim($archiveOption), (bool) $this->option('delete-local'));
        }

        $dbOnly = (bool) $this->option('db-only');
        $filesOnly = (bool) $this->option('files-only');
        $runDb = ! $filesOnly;
        $runFiles = ! $dbOnly;

        $exitCode = self::SUCCESS;

        $retentionDays = $this->option('retention') !== null
            ? max(1, (int) $this->option('retention'))
            : max(1, (int) config('filesystems.disks.b2.backup_retention_days', 14));

        if ($runDb) {
            if (! $this->backupDatabase($disk, $prefix, $retentionDays)) {
                $exitCode = self::FAILURE;
            }
        }

        if ($runFiles) {
            if (! $this->syncStorageFiles($disk, $prefix)) {
                $exitCode = self::FAILURE;
            }
        }

        $v1Path = trim((string) ($this->option('v1-path') ?: config('filesystems.disks.b2.v1_path', '')));
        if ($v1Path !== '') {
            if (! $this->backupExternalLaravelApp($disk, "{$prefix}/v1", $v1Path, $runDb, $runFiles, $retentionDays)) {
                $exitCode = self::FAILURE;
            }
        }

        return $exitCode;
    }

    private function runConnectionTest(Filesystem $disk, string $prefix): int
    {
        $probePath = "{$prefix}/.connection-test-".now()->format('YmdHis').'.txt';
        $payload = 'HIMATIF Backblaze B2 probe at '.now()->toIso8601String();

        $this->info('Menguji koneksi ke Backblaze B2 ...');

        try {
            $written = $disk->put($probePath, $payload);
            if (! $written || ! $disk->exists($probePath)) {
                $this->error('GAGAL menulis file uji ke Backblaze B2. Periksa kredensial, bucket, dan endpoint.');

                return self::FAILURE;
            }

            $disk->delete($probePath);
            $this->info('SUKSES: Koneksi baca/tulis/hapus ke Backblaze B2 berfungsi normal.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('GAGAL terhubung ke Backblaze B2: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function uploadArchive(Filesystem $disk, string $prefix, string $archivePath, bool $deleteLocal): int
    {
        $resolved = str_starts_with($archivePath, '/')
            ? $archivePath
            : base_path($archivePath);

        if (! is_file($resolved) || ! is_readable($resolved)) {
            $this->error("File arsip tidak ditemukan atau tidak dapat dibaca: {$resolved}");

            return self::FAILURE;
        }

        $localSize = filesize($resolved);
        if ($localSize === false) {
            $this->error("Gagal membaca ukuran file arsip: {$resolved}");

            return self::FAILURE;
        }

        $filename = basename($resolved);
        $remotePath = "{$prefix}/archives/{$filename}";

        $this->info("Mengunggah arsip {$filename} (".$this->formatBytes($localSize).") ke {$remotePath} ...");

        $stream = fopen($resolved, 'rb');
        if ($stream === false) {
            $this->error("Gagal membuka stream file arsip: {$resolved}");

            return self::FAILURE;
        }

        try {
            $uploaded = $disk->writeStream($remotePath, $stream);
        } catch (Throwable $e) {
            $this->error('Gagal mengunggah arsip ke Backblaze B2: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (! $uploaded || ! $disk->exists($remotePath)) {
            $this->error("Upload gagal diverifikasi pada remote path: {$remotePath}");

            return self::FAILURE;
        }

        $remoteSize = $disk->size($remotePath);
        if ($remoteSize !== $localSize) {
            $this->error("Ukuran file di B2 ({$remoteSize} B) tidak cocok dengan lokal ({$localSize} B). File lokal dipertahankan.");

            return self::FAILURE;
        }

        $this->info("Arsip berhasil terunggah & terverifikasi: {$remotePath}");

        if ($deleteLocal) {
            if (@unlink($resolved)) {
                $this->info("File arsip lokal dihapus untuk menghemat kuota disk: {$resolved}");
            } else {
                $this->warn("Arsip sudah aman di B2, tetapi gagal menghapus file lokal: {$resolved}");
            }
        }

        return self::SUCCESS;
    }

    private function backupDatabase(Filesystem $disk, string $prefix, int $retentionDays): bool
    {
        $connectionName = (string) config('database.default');
        $connection = config("database.connections.{$connectionName}");
        $driver = (string) ($connection['driver'] ?? '');

        $backupDir = storage_path('backups');
        if (! $this->ensurePrivateBackupDir($backupDir)) {
            $this->error("Gagal membuat direktori backup lokal: {$backupDir}");

            return false;
        }

        $timestamp = now()->format('Ymd-His');
        $dbLabel = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) ($connection['database'] ?? $connectionName));
        $dbLabel = trim((string) $dbLabel, '-') ?: 'database';
        if (strlen($dbLabel) > 40) {
            $dbLabel = substr($dbLabel, -40);
        }

        $localFile = "{$backupDir}/db-{$dbLabel}-{$timestamp}.sql.gz";

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if (! $this->dumpMysqlToGzip($connection, $localFile)) {
                return false;
            }
        } elseif ($driver === 'sqlite') {
            $sqlitePath = (string) ($connection['database'] ?? '');
            if ($sqlitePath === ':memory:' || ! is_file($sqlitePath)) {
                $this->warn('Koneksi SQLite in-memory atau file tidak ditemukan; backup DB dilewati.');

                return true;
            }
            $localFile = "{$backupDir}/db-sqlite-{$timestamp}.sqlite.gz";
            if (! $this->compressFileToGzip($sqlitePath, $localFile)) {
                return false;
            }
        } else {
            $this->warn("Driver database '{$driver}' belum didukung untuk auto-dump.");

            return false;
        }

        @chmod($localFile, 0600);

        $remotePath = "{$prefix}/db/".basename($localFile);
        $stream = fopen($localFile, 'rb');
        if ($stream === false) {
            $this->error("Gagal membaca file backup lokal: {$localFile}");

            return false;
        }

        try {
            $uploaded = $disk->writeStream($remotePath, $stream);
        } catch (Throwable $e) {
            $this->error('Gagal upload backup database ke B2: '.$e->getMessage());

            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (! $uploaded || ! $disk->exists($remotePath)) {
            $this->error("Upload backup database gagal diverifikasi di B2: {$remotePath}");

            return false;
        }

        $size = filesize($localFile) ?: 0;
        $remoteSize = $disk->size($remotePath);
        if ($remoteSize !== $size) {
            $this->error("Ukuran backup database di B2 ({$remoteSize} B) tidak cocok dengan lokal ({$size} B). Backup lokal & lama dipertahankan.");

            return false;
        }

        $this->info("Backup database berhasil diunggah: {$remotePath} (".$this->formatBytes($size).')');

        // Simpan maksimal 2 backup database lokal terbaru agar kuota cPanel hemat
        $this->pruneLocalDbBackups($backupDir, 2);

        // Hapus backup database di B2 yang lebih tua dari retensi
        $prunedRemote = $this->pruneRemoteDbBackups($disk, "{$prefix}/db", $retentionDays);
        if ($prunedRemote > 0) {
            $this->info("Retensi B2: {$prunedRemote} backup database lama (> {$retentionDays} hari) dihapus.");
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function dumpMysqlToGzip(array $connection, string $targetGzipPath): bool
    {
        $database = (string) ($connection['database'] ?? '');
        $username = (string) ($connection['username'] ?? '');
        $password = (string) ($connection['password'] ?? '');
        $host = (string) ($connection['host'] ?? '127.0.0.1');
        $port = (string) ($connection['port'] ?? '3306');

        if ($database === '' || $username === '') {
            $this->error('Konfigurasi DB_DATABASE atau DB_USERNAME kosong.');

            return false;
        }

        $process = new Process(
            [
                'mysqldump',
                '-h', $host,
                '-P', $port,
                '-u', $username,
                '--single-transaction',
                '--quick',
                $database,
            ],
            null,
            ['MYSQL_PWD' => $password],
            null,
            600
        );

        $gz = gzopen($targetGzipPath, 'wb9');
        if ($gz === false) {
            $this->error("Gagal membuat file gzip: {$targetGzipPath}");

            return false;
        }

        try {
            $process->run(static function (string $type, string $buffer) use ($gz): void {
                if ($type === Process::OUT) {
                    gzwrite($gz, $buffer);
                }
            });
        } finally {
            gzclose($gz);
        }

        if (! $process->isSuccessful()) {
            @unlink($targetGzipPath);
            $this->error('mysqldump gagal: '.trim($process->getErrorOutput()));

            return false;
        }

        @chmod($targetGzipPath, 0600);

        return true;
    }

    private function compressFileToGzip(string $sourcePath, string $targetGzipPath): bool
    {
        $in = fopen($sourcePath, 'rb');
        $gz = gzopen($targetGzipPath, 'wb9');

        if ($in === false || $gz === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($gz)) {
                gzclose($gz);
            }

            return false;
        }

        try {
            while (! feof($in)) {
                $chunk = fread($in, 1024 * 512);
                if ($chunk !== false && $chunk !== '') {
                    gzwrite($gz, $chunk);
                }
            }
        } finally {
            fclose($in);
            gzclose($gz);
        }

        return true;
    }

    private function syncStorageFiles(Filesystem $disk, string $prefix): bool
    {
        $sources = [
            'public' => 'public',
            'local' => 'private',
        ];

        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($sources as $localDiskName => $remoteSubdir) {
            $localDisk = Storage::disk($localDiskName);
            $remoteRoot = "{$prefix}/storage/{$remoteSubdir}";
            $remoteIndex = $this->buildRemoteFileIndex($disk, $remoteRoot);

            foreach ($localDisk->allFiles() as $relativePath) {
                $basename = basename($relativePath);
                if ($basename === '.gitignore' || $basename === '.DS_Store') {
                    continue;
                }

                $remotePath = "{$remoteRoot}/".ltrim($relativePath, '/');
                $localSize = $localDisk->size($relativePath);
                $localMtime = $localDisk->lastModified($relativePath);

                $remoteMeta = $remoteIndex[$remotePath] ?? null;
                if ($remoteMeta !== null
                    && $remoteMeta['size'] === $localSize
                    && ($remoteMeta['last_modified'] === null || $remoteMeta['last_modified'] >= $localMtime)
                ) {
                    $skipped++;

                    continue;
                }

                $stream = $localDisk->readStream($relativePath);
                if ($stream === false || $stream === null) {
                    $failed++;

                    continue;
                }

                try {
                    $ok = $disk->writeStream($remotePath, $stream);
                    if ($ok) {
                        $uploaded++;
                    } else {
                        $failed++;
                    }
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Gagal sync {$relativePath}: {$e->getMessage()}");
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }
        }

        $this->info("Sinkronisasi incremental storage/app selesai: {$uploaded} diunggah, {$skipped} dilewati (sudah sama), {$failed} gagal.");

        return $failed === 0;
    }

    private function backupExternalLaravelApp(
        Filesystem $disk,
        string $remotePrefix,
        string $appPath,
        bool $runDb,
        bool $runFiles,
        int $retentionDays,
    ): bool {
        $resolved = rtrim($appPath, '/');
        if (! is_dir($resolved)) {
            $this->warn("Direktori aplikasi V1 tidak ditemukan (dilewati): {$resolved}");

            return true;
        }

        $this->newLine();
        $this->info("=== Backup Tambahan V1 ({$resolved}) -> {$remotePrefix} ===");
        $ok = true;

        if ($runDb) {
            $envFile = "{$resolved}/.env";
            if (! is_file($envFile) || ! is_readable($envFile)) {
                $this->warn("File .env V1 tidak ditemukan atau tidak bisa dibaca: {$envFile}");
                $ok = false;
            } else {
                $envVars = $this->parseSimpleEnvFile($envFile);
                $driver = strtolower((string) ($envVars['DB_CONNECTION'] ?? 'mysql'));
                $dbName = (string) ($envVars['DB_DATABASE'] ?? '');
                $dbUser = (string) ($envVars['DB_USERNAME'] ?? '');
                $dbPass = (string) ($envVars['DB_PASSWORD'] ?? '');
                $dbHost = (string) ($envVars['DB_HOST'] ?? '127.0.0.1');
                $dbPort = (string) ($envVars['DB_PORT'] ?? '3306');

                if (! in_array($driver, ['mysql', 'mariadb'], true) || $dbName === '' || $dbUser === '') {
                    $this->warn("Konfigurasi DB V1 tidak lengkap atau driver '{$driver}' tidak didukung.");
                    $ok = false;
                } else {
                    $backupDir = storage_path('backups');
                    $this->ensurePrivateBackupDir($backupDir);
                    $timestamp = now()->format('Ymd-His');
                    $dbLabel = trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $dbName), '-') ?: 'v1';
                    if (strlen($dbLabel) > 40) {
                        $dbLabel = substr($dbLabel, -40);
                    }
                    $tmpFile = "{$backupDir}/tmp-v1-db-{$dbLabel}-{$timestamp}.sql.gz";

                    if ($this->dumpMysqlToGzip([
                        'database' => $dbName,
                        'username' => $dbUser,
                        'password' => $dbPass,
                        'host' => $dbHost,
                        'port' => $dbPort,
                    ], $tmpFile)) {
                        $remotePath = "{$remotePrefix}/db/db-{$dbLabel}-{$timestamp}.sql.gz";
                        $stream = fopen($tmpFile, 'rb');
                        if ($stream !== false) {
                            try {
                                $uploaded = $disk->writeStream($remotePath, $stream);
                            } catch (Throwable $e) {
                                $uploaded = false;
                                $this->error('Gagal upload backup DB V1 ke B2: '.$e->getMessage());
                            } finally {
                                if (is_resource($stream)) {
                                    fclose($stream);
                                }
                            }

                            $size = filesize($tmpFile) ?: 0;
                            @unlink($tmpFile);

                            if ($uploaded && $disk->exists($remotePath)) {
                                $this->info("Backup DB V1 berhasil diunggah: {$remotePath} (".$this->formatBytes($size).')');
                                $pruned = $this->pruneRemoteDbBackups($disk, "{$remotePrefix}/db", $retentionDays);
                                if ($pruned > 0) {
                                    $this->info("Retensi B2 V1: {$pruned} backup DB V1 lama (> {$retentionDays} hari) dihapus.");
                                }
                            } else {
                                $this->error("Upload backup DB V1 gagal diverifikasi di B2: {$remotePath}");
                                $ok = false;
                            }
                        } else {
                            @unlink($tmpFile);
                            $ok = false;
                        }
                    } else {
                        @unlink($tmpFile);
                        $ok = false;
                    }
                }
            }
        }

        if ($runFiles) {
            $dirs = [
                "{$resolved}/storage/app/public" => 'public',
                "{$resolved}/storage/app/private" => 'private',
            ];

            $uploaded = 0;
            $skipped = 0;
            $failed = 0;

            foreach ($dirs as $localRoot => $remoteSubdir) {
                if (! is_dir($localRoot)) {
                    continue;
                }

                $remoteRoot = "{$remotePrefix}/storage/{$remoteSubdir}";
                $remoteIndex = $this->buildRemoteFileIndex($disk, $remoteRoot);

                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($localRoot, \FilesystemIterator::SKIP_DOTS)
                );

                /** @var \SplFileInfo $fileInfo */
                foreach ($iterator as $fileInfo) {
                    if (! $fileInfo->isFile()) {
                        continue;
                    }
                    $basename = $fileInfo->getBasename();
                    if ($basename === '.gitignore' || $basename === '.DS_Store') {
                        continue;
                    }

                    $fullPath = $fileInfo->getPathname();
                    $relative = ltrim(str_replace('\\', '/', substr($fullPath, strlen($localRoot))), '/');
                    $remotePath = "{$remoteRoot}/{$relative}";
                    $localSize = $fileInfo->getSize();
                    $localMtime = $fileInfo->getMTime();

                    $remoteMeta = $remoteIndex[$remotePath] ?? null;
                    if ($remoteMeta !== null
                        && $remoteMeta['size'] === $localSize
                        && ($remoteMeta['last_modified'] === null || $remoteMeta['last_modified'] >= $localMtime)
                    ) {
                        $skipped++;

                        continue;
                    }

                    $stream = @fopen($fullPath, 'rb');
                    if ($stream === false) {
                        $failed++;

                        continue;
                    }

                    try {
                        if ($disk->writeStream($remotePath, $stream)) {
                            $uploaded++;
                        } else {
                            $failed++;
                        }
                    } catch (Throwable $e) {
                        $failed++;
                        $this->warn("Gagal sync V1 {$relative}: {$e->getMessage()}");
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            }

            $this->info("Sinkronisasi incremental storage/app V1 selesai: {$uploaded} diunggah, {$skipped} dilewati, {$failed} gagal.");
            if ($failed > 0) {
                $ok = false;
            }
        }

        return $ok;
    }

    /**
     * @return array<string, string>
     */
    private function parseSimpleEnvFile(string $path): array
    {
        $result = [];
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return $result;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $trimmed, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === '') {
                continue;
            }
            if ((str_starts_with($value, '"') && str_ends_with($value, '"'))
                || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Ambil daftar ukuran & timestamp file remote dalam satu lintasan listContents agar hemat Class B API calls B2.
     *
     * @return array<string, array{size: int|null, last_modified: int|null}>
     */
    private function buildRemoteFileIndex(Filesystem $disk, string $remoteRoot): array
    {
        $index = [];

        try {
            if (method_exists($disk, 'getDriver')) {
                $listing = $disk->getDriver()->listContents($remoteRoot, true);
                foreach ($listing as $item) {
                    if ($item instanceof FileAttributes) {
                        $index[$item->path()] = [
                            'size' => $item->fileSize(),
                            'last_modified' => $item->lastModified(),
                        ];
                    }
                }

                return $index;
            }
        } catch (Throwable) {
            // Fallback ke allFiles jika adapter tidak mendukung listContents
        }

        try {
            foreach ($disk->allFiles($remoteRoot) as $path) {
                $index[$path] = [
                    'size' => $disk->size($path),
                    'last_modified' => $disk->lastModified($path),
                ];
            }
        } catch (Throwable) {
            return [];
        }

        return $index;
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

    private function pruneLocalDbBackups(string $backupDir, int $keepCount): void
    {
        $files = glob("{$backupDir}/db-*.gz") ?: [];
        usort($files, static fn (string $a, string $b): int => (filemtime($b) ?: 0) <=> (filemtime($a) ?: 0));

        foreach (array_slice($files, $keepCount) as $oldFile) {
            @unlink($oldFile);
        }

        $tmpCutoff = time() - 3600;
        foreach (glob("{$backupDir}/tmp-v1-db-*.gz") ?: [] as $tmpFile) {
            if ((filemtime($tmpFile) ?: 0) < $tmpCutoff) {
                @unlink($tmpFile);
            }
        }

        $restoredCutoff = time() - 86400;
        foreach (glob("{$backupDir}/restored-*.gz") ?: [] as $restoredFile) {
            if ((filemtime($restoredFile) ?: 0) < $restoredCutoff) {
                @unlink($restoredFile);
            }
        }
    }

    private function pruneRemoteDbBackups(Filesystem $disk, string $remoteDbDir, int $retentionDays): int
    {
        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        try {
            foreach ($disk->files($remoteDbDir) as $path) {
                if ($disk->lastModified($path) < $cutoff) {
                    if ($disk->delete($path)) {
                        $deleted++;
                    }
                }
            }
        } catch (Throwable) {
            return $deleted;
        }

        return $deleted;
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
