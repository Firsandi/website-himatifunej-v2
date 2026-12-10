<?php

namespace Database\Seeders;

use App\Enums\DivisionPosition;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Division;
use App\Models\Election;
use App\Models\IthingsCategory;
use App\Models\Period;
use App\Models\PeriodUser;
use App\Models\ProkerDivision;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            ['name' => 'HIMATIF PERIODE 2025 / 2026', 'slug' => '2025', 'cabinet_name' => 'Periode 2025/2026', 'is_active' => true],
            ['name' => 'HIMATIF PERIODE 2024 / 2025', 'slug' => '2024', 'cabinet_name' => 'Periode 2024/2025', 'is_active' => false],
            ['name' => 'HIMATIF PERIODE 2023 / 2024', 'slug' => '2023', 'cabinet_name' => 'Periode 2023/2024', 'is_active' => false],
        ];

        foreach ($periods as $period) {
            Period::query()->updateOrCreate(['slug' => $period['slug']], $period);
        }

        $divisions = [
            ['name' => 'Badan Pengurus Harian', 'slug' => 'badan-pengurus-harian', 'short_name' => 'BPH', 'logo' => 'Badan Pengurus Harian.png', 'sort_order' => 1, 'parent_slug' => null],
            ['name' => 'Pengembangan Sumber Daya Mahasiswa', 'slug' => 'pengembangan-sumber-daya-mahasiswa', 'short_name' => 'PSDM', 'logo' => 'Pengembangan Sumber Daya Mahasiswa.png', 'sort_order' => 2, 'parent_slug' => null],
            ['name' => 'Penelitian dan Pengembangan', 'slug' => 'penelitian-dan-pengembangan', 'short_name' => 'LITBANG', 'logo' => 'Penelitian dan Pengembangan.png', 'sort_order' => 3, 'parent_slug' => null],
            ['name' => 'Hubungan Mahasiswa', 'slug' => 'hubungan-mahasiswa', 'short_name' => 'HUMAS', 'logo' => 'Hubungan Mahasiswa.png', 'sort_order' => 4, 'parent_slug' => null],
            ['name' => 'Hubungan Luar', 'slug' => 'hubungan-luar', 'short_name' => null, 'logo' => null, 'sort_order' => 5, 'parent_slug' => 'hubungan-mahasiswa'],
            ['name' => 'Media Sosial', 'slug' => 'media-sosial', 'short_name' => null, 'logo' => null, 'sort_order' => 6, 'parent_slug' => 'hubungan-mahasiswa'],
            ['name' => 'Media & Teknologi', 'slug' => 'media-teknologi', 'short_name' => 'MEDIATEK', 'logo' => 'Media & Teknologi.png', 'sort_order' => 7, 'parent_slug' => null],
            ['name' => 'Media Informasi', 'slug' => 'media-informasi', 'short_name' => null, 'logo' => null, 'sort_order' => 8, 'parent_slug' => 'media-teknologi'],
            ['name' => 'Pengembangan Teknologi', 'slug' => 'pengembangan-teknologi', 'short_name' => null, 'logo' => null, 'sort_order' => 9, 'parent_slug' => 'media-teknologi'],
        ];

        foreach ($divisions as $div) {
            $parentId = null;
            if ($div['parent_slug']) {
                $parentName = collect($divisions)->firstWhere('slug', $div['parent_slug'])['name'] ?? null;
                $parentId = Division::query()
                    ->where('slug', $div['parent_slug'])
                    ->when($parentName, fn ($q) => $q->orWhere('name', $parentName))
                    ->value('id');
            }

            $existing = Division::query()
                ->where('name', $div['name'])
                ->orWhere('slug', $div['slug'])
                ->orderBy('id')
                ->first();

            if ($existing) {
                $existing->update([
                    'parent_id' => $parentId,
                    'short_name' => $existing->short_name ?: $div['short_name'],
                    'logo' => $existing->logo ?: $div['logo'],
                    'sort_order' => $div['sort_order'],
                    'is_active' => true,
                ]);
            } else {
                Division::query()->create([
                    'parent_id' => $parentId,
                    'name' => $div['name'],
                    'slug' => $div['slug'],
                    'short_name' => $div['short_name'],
                    'logo' => $div['logo'],
                    'sort_order' => $div['sort_order'],
                    'is_active' => true,
                ]);
            }
        }

        $prokerDivisions = [
            ['slug' => 'ketua-panitia', 'name' => 'Ketua Panitia', 'is_bph_proker' => true, 'default_jobdesk' => "Mengkoordinasikan seluruh divisi panitia\nMemimpin rapat progres dan rapat koordinasi bersama BPH\nBertanggung jawab atas kelancaran pelaksanaan proker"],
            ['slug' => 'sekretaris', 'name' => 'Sekretaris', 'is_bph_proker' => true, 'default_jobdesk' => "Menyusun proposal kegiatan, surat-menyurat, dan LPJ\nMencatat notulensi rapat dan daftar hadir panitia\nMengarsipkan seluruh dokumen kesekretariatan proker"],
            ['slug' => 'bendahara', 'name' => 'Bendahara', 'is_bph_proker' => true, 'default_jobdesk' => "Menyusun RAB bersama seluruh divisi\nMencatat pemasukan, pengeluaran, dan bukti transaksi\nMenyusun laporan keuangan untuk LPJ"],
            ['slug' => 'sie-acara', 'name' => 'SIE. Acara', 'is_bph_proker' => false, 'default_jobdesk' => "Menyusun konsep, rundown, dan teks MC kegiatan\nMengkoordinasikan pemateri, moderator, dan pengisi acara\nMengatur jalannya acara pada hari-H"],
            ['slug' => 'sie-humas', 'name' => 'SIE. Humas', 'is_bph_proker' => false, 'default_jobdesk' => "Menyusun skrip dan caption publikasi kegiatan\nMenjadi narahubung peserta, tamu undangan, dan media partner\nMenyebarkan informasi kegiatan ke kanal terkait"],
            ['slug' => 'sie-pdd', 'name' => 'SIE. Publikasi, Dekorasi & Dokumentasi', 'is_bph_proker' => false, 'default_jobdesk' => "Membuat desain poster, feed, banner, dan sertifikat\nMenyiapkan dekorasi lokasi kegiatan\nMendokumentasikan rangkaian acara dalam bentuk foto/video"],
            ['slug' => 'sie-perlengkapan', 'name' => 'SIE. Perlengkapan', 'is_bph_proker' => false, 'default_jobdesk' => "Mendata dan menyiapkan seluruh kebutuhan logistik serta peralatan\nMengurus peminjaman ruangan dan inventaris\nMemastikan kesiapan teknis perlengkapan sebelum dan sesudah acara"],
        ];

        foreach ($prokerDivisions as $index => $item) {
            ProkerDivision::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'is_bph_proker' => $item['is_bph_proker'],
                    'default_jobdesk' => $item['default_jobdesk'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }

        foreach (['Berita', 'Kegiatan', 'Teknologi', 'Pengumuman'] as $categoryName) {
            Category::query()->updateOrCreate(
                ['slug' => str($categoryName)->slug()->toString()],
                ['name' => $categoryName]
            );
        }

        foreach (['Apparel', 'Merchandise', 'Aksesoris'] as $ithingsCategory) {
            IthingsCategory::query()->updateOrCreate(
                ['slug' => str($ithingsCategory)->slug()->toString()],
                ['name' => $ithingsCategory]
            );
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@himatif.id'],
            [
                'role' => UserRole::Admin,
                'name' => 'Admin HIMATIF',
                'nim' => '000000000001',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $pengurus = User::query()->updateOrCreate(
            ['email' => 'pengurus@himatif.id'],
            [
                'role' => UserRole::Pengurus,
                'name' => 'Pengurus HIMATIF',
                'nim' => '000000000002',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $activePeriod = Period::query()->where('slug', '2025')->first();
        $bphDivision = Division::query()->where('slug', 'badan-pengurus-harian')->first();

        if ($activePeriod && $bphDivision) {
            PeriodUser::query()->updateOrCreate(
                ['period_id' => $activePeriod->id, 'user_id' => $pengurus->id],
                [
                    'division_id' => $bphDivision->id,
                    'position' => DivisionPosition::KetuaUmum,
                    'sort_order' => 1,
                ]
            );
        }

        Election::query()->updateOrCreate(
            ['year' => '2026'],
            [
                'theme' => 'Mewujudkan Kepemimpinan Berintegritas, Visioner, dan Kolaboratif untuk Teknologi Informasi',
                'campaign_start_at' => '2026-11-24 08:00:00',
                'voting_start_at' => '2026-11-30 08:00:00',
                'voting_end_at' => '2026-11-30 15:00:00',
                'is_active' => true,
            ]
        );
    }
}
