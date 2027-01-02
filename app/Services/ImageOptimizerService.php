<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImageOptimizerService
{
    /**
     * Store an uploaded image to the public disk, automatically resizing oversized images
     * and converting to WebP (when GD WebP support is available) so hosting storage stays lean
     * and frontpage images render quickly. Falls back cleanly to standard store() if GD is absent.
     */
    public function storeOptimized(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 1600,
        int $quality = 82,
        string $disk = 'public',
    ): string {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: '');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! extension_loaded('gd')) {
            return $file->store($directory, $disk);
        }

        try {
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                return $file->store($directory, $disk);
            }

            $src = @imagecreatefromstring($raw);
            if ($src === false) {
                return $file->store($directory, $disk);
            }

            $width = imagesx($src);
            $height = imagesy($src);

            if ($width <= 0 || $height <= 0) {
                imagedestroy($src);

                return $file->store($directory, $disk);
            }

            $target = $src;
            if (max($width, $height) > $maxDimension) {
                $ratio = $maxDimension / max($width, $height);
                $newW = max(1, (int) round($width * $ratio));
                $newH = max(1, (int) round($height * $ratio));

                $resized = imagecreatetruecolor($newW, $newH);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
                imagedestroy($src);
                $target = $resized;
            } else {
                imagealphablending($target, false);
                imagesavealpha($target, true);
            }

            ob_start();
            $encoded = false;
            $outExt = 'webp';

            if (function_exists('imagewebp')) {
                $encoded = @imagewebp($target, null, $quality);
            } elseif (function_exists('imagejpeg')) {
                $outExt = 'jpg';
                $encoded = @imagejpeg($target, null, $quality);
            }

            $bytes = ob_get_clean();
            imagedestroy($target);

            if (! $encoded || ! is_string($bytes) || $bytes === '') {
                return $file->store($directory, $disk);
            }

            $relativePath = trim($directory, '/').'/'.Str::random(40).'.'.$outExt;
            if (! Storage::disk($disk)->put($relativePath, $bytes)) {
                return $file->store($directory, $disk);
            }

            return $relativePath;
        } catch (Throwable) {
            return $file->store($directory, $disk);
        }
    }
}
