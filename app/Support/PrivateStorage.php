<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class PrivateStorage
{
    /**
     * Disk aktif untuk menyimpan lampiran privat baru (default: 'local').
     */
    public static function disk(): string
    {
        $configured = trim((string) config('filesystems.private_disk', 'local'));
        if ($configured === '' || ! is_array(config("filesystems.disks.{$configured}"))) {
            return 'local';
        }

        return $configured;
    }

    /**
     * Daftar disk berurutan untuk pencarian/penghapusan lampiran privat,
     * dimulai dari disk privat aktif lalu fallback ke 'local' dan 'public' (legacy).
     *
     * @return list<string>
     */
    public static function candidateDisks(bool $includeLegacyPublic = true): array
    {
        $disks = [self::disk(), 'local'];

        if ($includeLegacyPublic) {
            $disks[] = 'public';
        }

        return array_values(array_unique($disks));
    }

    /**
     * Temukan disk yang saat ini menyimpan path lampiran privat.
     */
    public static function resolveDisk(?string $path, bool $includeLegacyPublic = true): ?string
    {
        $normalized = trim((string) $path);
        if ($normalized === '') {
            return null;
        }

        foreach (self::candidateDisks($includeLegacyPublic) as $disk) {
            if (Storage::disk($disk)->exists($normalized)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * Hapus file lampiran privat dari disk aktif serta disk fallback.
     */
    public static function delete(?string $path, bool $includeLegacyPublic = true): void
    {
        $normalized = trim((string) $path);
        if ($normalized === '') {
            return;
        }

        foreach (self::candidateDisks($includeLegacyPublic) as $disk) {
            Storage::disk($disk)->delete($normalized);
        }
    }

    /**
     * Pastikan konfigurasi kredensial Backblaze B2 sudah lengkap.
     */
    public static function isB2Configured(): bool
    {
        $config = config('filesystems.disks.b2', []);

        return is_array($config)
            && filled($config['key'] ?? null)
            && filled($config['secret'] ?? null)
            && filled($config['bucket'] ?? null)
            && filled($config['endpoint'] ?? null);
    }
}
