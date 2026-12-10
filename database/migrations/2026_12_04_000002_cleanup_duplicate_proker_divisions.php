<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $canonicalMap = [
            'ketua-panitia' => [
                'name' => 'Ketua Panitia',
                'is_bph_proker' => true,
                'sort_order' => 1,
                'aliases' => ['ketua'],
                'co_aliases' => [],
                'default_jobdesk' => "Mengkoordinasikan seluruh divisi panitia\nMemimpin rapat progres dan rapat koordinasi bersama BPH\nBertanggung jawab atas kelancaran pelaksanaan proker",
            ],
            'sekretaris' => [
                'name' => 'Sekretaris',
                'is_bph_proker' => true,
                'sort_order' => 2,
                'aliases' => [],
                'co_aliases' => [],
                'default_jobdesk' => "Menyusun proposal kegiatan, surat-menyurat, dan LPJ\nMencatat notulensi rapat dan daftar hadir panitia\nMengarsipkan seluruh dokumen kesekretariatan proker",
            ],
            'bendahara' => [
                'name' => 'Bendahara',
                'is_bph_proker' => true,
                'sort_order' => 3,
                'aliases' => [],
                'co_aliases' => [],
                'default_jobdesk' => "Menyusun RAB bersama seluruh divisi\nMencatat pemasukan, pengeluaran, dan bukti transaksi\nMenyusun laporan keuangan untuk LPJ",
            ],
            'sie-acara' => [
                'name' => 'SIE. Acara',
                'is_bph_proker' => false,
                'sort_order' => 4,
                'aliases' => ['acara'],
                'co_aliases' => ['co-acara'],
                'default_jobdesk' => "Menyusun konsep, rundown, dan teks MC kegiatan\nMengkoordinasikan pemateri, moderator, dan pengisi acara\nMengatur jalannya acara pada hari-H",
            ],
            'sie-humas' => [
                'name' => 'SIE. Humas',
                'is_bph_proker' => false,
                'sort_order' => 5,
                'aliases' => ['hubungan-masyarakat'],
                'co_aliases' => ['co-humas'],
                'default_jobdesk' => "Menyusun skrip dan caption publikasi kegiatan\nMenjadi narahubung peserta, tamu undangan, dan media partner\nMenyebarkan informasi kegiatan ke kanal terkait",
            ],
            'sie-pdd' => [
                'name' => 'SIE. Publikasi, Dekorasi & Dokumentasi',
                'is_bph_proker' => false,
                'sort_order' => 6,
                'aliases' => ['publikasi-dekorasi-dokumentasi'],
                'co_aliases' => ['co-pdd'],
                'default_jobdesk' => "Membuat desain poster, feed, banner, dan sertifikat\nMenyiapkan dekorasi lokasi kegiatan\nMendokumentasikan rangkaian acara dalam bentuk foto/video",
            ],
            'sie-perlengkapan' => [
                'name' => 'SIE. Perlengkapan',
                'is_bph_proker' => false,
                'sort_order' => 7,
                'aliases' => ['perlengkapan'],
                'co_aliases' => ['co-perlengkapan'],
                'default_jobdesk' => "Mendata dan menyiapkan seluruh kebutuhan logistik serta peralatan\nMengurus peminjaman ruangan dan inventaris\nMemastikan kesiapan teknis perlengkapan sebelum dan sesudah acara",
            ],
        ];

        $now = now();

        foreach ($canonicalMap as $slug => $config) {
            $canonical = DB::table('proker_divisions')->where('slug', $slug)->first();

            if (! $canonical) {
                $canonicalId = DB::table('proker_divisions')->insertGetId([
                    'name' => $config['name'],
                    'slug' => $slug,
                    'default_jobdesk' => $config['default_jobdesk'],
                    'is_bph_proker' => $config['is_bph_proker'],
                    'sort_order' => $config['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $canonicalId = $canonical->id;
                DB::table('proker_divisions')->where('id', $canonicalId)->update([
                    'name' => $config['name'],
                    'is_bph_proker' => $config['is_bph_proker'],
                    'sort_order' => $config['sort_order'],
                    'is_active' => true,
                    'default_jobdesk' => $canonical->default_jobdesk ?: $config['default_jobdesk'],
                    'updated_at' => $now,
                ]);
            }

            $allAliases = array_merge($config['aliases'], $config['co_aliases']);

            if ($allAliases === []) {
                continue;
            }

            $duplicates = DB::table('proker_divisions')->whereIn('slug', $allAliases)->get();

            foreach ($duplicates as $dup) {
                if ((int) $dup->id === (int) $canonicalId) {
                    continue;
                }

                $isCoAlias = in_array($dup->slug, $config['co_aliases'], true);

                // Pindahkan panitia ke divisi kanonis (jika berasal dari CO.*, tandai level = co)
                $updateData = ['proker_division_id' => $canonicalId];
                if ($isCoAlias) {
                    $updateData['level'] = 'co';
                } elseif ($config['is_bph_proker']) {
                    $updateData['level'] = 'bph_proker';
                }

                DB::table('proker_users')
                    ->where('proker_division_id', $dup->id)
                    ->update($updateData);

                DB::table('proker_jobdesks')
                    ->where('proker_division_id', $dup->id)
                    ->update(['proker_division_id' => $canonicalId]);

                // Hapus kuota duplikat jika sudah ada di kanonis, atau pindahkan
                $dupQuotas = DB::table('proker_division_quotas')->where('proker_division_id', $dup->id)->get();
                foreach ($dupQuotas as $q) {
                    $exists = DB::table('proker_division_quotas')
                        ->where('proker_id', $q->proker_id)
                        ->where('proker_division_id', $canonicalId)
                        ->exists();

                    if ($exists) {
                        DB::table('proker_division_quotas')->where('id', $q->id)->delete();
                    } else {
                        DB::table('proker_division_quotas')->where('id', $q->id)->update(['proker_division_id' => $canonicalId]);
                    }
                }

                DB::table('proker_divisions')->where('id', $dup->id)->delete();
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan baris duplikat lama
    }
};
