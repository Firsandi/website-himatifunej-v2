<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    public const string HOME_BPH_PHOTOS_KEY = 'home_bph_photos';

    /**
     * Default 3 BPH photo slots on the homepage (beranda).
     *
     * @var array<string, array{label: string, hint: string, default_asset: string, default_alt: string}>
     */
    public const array HOME_BPH_SLOTS = [
        'hero' => [
            'label' => 'Foto BPH 1 — Hero Utama (Kanan Atas)',
            'hint' => 'Tampil di Hero Beranda & Visi Misi halaman Tentang (mis. Ketua Umum).',
            'default_asset' => 'img/bagian/hanif.png',
            'default_alt' => 'Foto BPH HIMATIF — Hero',
        ],
        'activities' => [
            'label' => 'Foto BPH 2 — Apa Yang Kami Lakukan (Kiri Tengah)',
            'hint' => 'Tampil di sebelah kartu "Apa Yang Kami Lakukan".',
            'default_asset' => 'img/bagian/karin.png',
            'default_alt' => 'Foto BPH HIMATIF — Aktivitas',
        ],
        'vision_mission' => [
            'label' => 'Foto BPH 3 — Visi & Misi (Kanan Bawah)',
            'hint' => 'Tampil di sebelah kartu "Visi dan Misi".',
            'default_asset' => 'img/bagian/arifa.png',
            'default_alt' => 'Foto BPH HIMATIF — Visi & Misi',
        ],
    ];

    protected $fillable = [
        'key',
        'group',
        'label',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public static function ensureHomeBphPhotosSetting(): self
    {
        $defaultData = [];
        foreach (self::HOME_BPH_SLOTS as $slot => $meta) {
            $defaultData[$slot] = [
                'path' => null,
                'alt' => $meta['default_alt'],
            ];
        }

        return self::query()->firstOrCreate(
            ['key' => self::HOME_BPH_PHOTOS_KEY],
            [
                'group' => 'beranda',
                'label' => 'Foto BPH Halaman Beranda',
                'data' => $defaultData,
            ],
        );
    }

    /**
     * Resolve the 3 homepage BPH photos with graceful fallback to default assets.
     *
     * @return array<string, array{label: string, hint: string, path: ?string, url: string, default_url: string, alt: string, is_custom: bool}>
     */
    public static function homeBphPhotos(): array
    {
        $setting = self::query()->where('key', self::HOME_BPH_PHOTOS_KEY)->first();
        $data = is_array($setting?->data) ? $setting->data : [];

        $result = [];
        foreach (self::HOME_BPH_SLOTS as $slot => $meta) {
            $entry = is_array($data[$slot] ?? null) ? $data[$slot] : [];
            $path = is_string($entry['path'] ?? null) && trim($entry['path']) !== ''
                ? ltrim(trim($entry['path']), '/')
                : null;
            $hasCustomFile = $path !== null && Storage::disk('public')->exists($path);
            $defaultUrl = asset($meta['default_asset']);

            $result[$slot] = [
                'label' => $meta['label'],
                'hint' => $meta['hint'],
                'path' => $hasCustomFile ? $path : null,
                'url' => $hasCustomFile ? asset('storage/'.$path) : $defaultUrl,
                'default_url' => $defaultUrl,
                'alt' => is_string($entry['alt'] ?? null) && trim($entry['alt']) !== ''
                    ? trim($entry['alt'])
                    : $meta['default_alt'],
                'is_custom' => $hasCustomFile,
            ];
        }

        return $result;
    }
}
