<?php

namespace App\Support;

class FeatureHelpCatalog
{
    /**
     * Retrieve help-drawer content for a dashboard feature key.
     *
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        $all = self::all();

        return $all[$key] ?? null;
    }

    /**
     * Central single source of truth for all dashboard feature help panels.
     *
     * Rules:
     * - Short title
     * - Each step: 1-2 word title + 1 short plain-Indonesian sentence (no numbers in text, no arrow role badges)
     * - Role label ONLY on steps with restricted access when not already obvious
     * - Max 2 important notes preserving access restrictions, privacy, and reminder schedules
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'forms' => [
                'title' => 'Cara pakai Formulir',
                'guide_slug' => 'himatif-forms',
                'walkthrough' => 'forms',
                'steps' => [
                    [
                        'title' => 'Buat Formulir',
                        'text' => 'Pilih Form Kosong atau template siap pakai untuk membuat formulir mandiri tanpa perlu persetujuan.',
                    ],
                    [
                        'title' => 'Bagikan Tautan',
                        'text' => 'Susun pertanyaan, atur jadwal buka-tutup atau kuota, lalu salin tautan publik untuk dibagikan.',
                    ],
                    [
                        'title' => 'Tautkan Proker',
                        'role' => 'ACC PEMTEK',
                        'text' => 'Hubungkan formulir ke Program Kerja bila ingin tombol daftarnya tampil di halaman publik Proker.',
                    ],
                    [
                        'title' => 'Pantau Respon',
                        'text' => 'Buka menu Respon untuk melihat ringkasan jawaban, mengunduh lampiran peserta, atau mengekspor data.',
                    ],
                ],
                'notes' => [
                    'File unggahan responden bersifat privat dan hanya dapat dibuka oleh pengelola formulir.',
                    'Penautan formulir ke DPT Pemilu hanya tersedia untuk panitia yang memiliki izin kelola Pemilu.',
                ],
            ],

            'publications' => [
                'title' => 'Cara pakai Publikasi',
                'guide_slug' => 'sop-publikasi-7-tahap',
                'walkthrough' => 'publications',
                'steps' => [
                    [
                        'badge' => '1-2',
                        'title' => 'Skrip',
                        'text' => 'CO Humas atau BPH Proker menyetor draf skrip untuk diperiksa dan disetujui Tim Medsos.',
                    ],
                    [
                        'badge' => '3-4',
                        'title' => 'Desain',
                        'text' => 'CO PDD menyetor tautan desain sesuai skrip disetujui untuk diperiksa kualitas visualnya oleh Tim Medfo.',
                    ],
                    [
                        'badge' => '5',
                        'title' => 'Ajukan BPH',
                        'text' => 'Ketupel atau BPH Proker mengajukan konten yang lolos Medfo kepada BPH Umum.',
                    ],
                    [
                        'badge' => '6',
                        'title' => 'Persetujuan Final',
                        'text' => 'BPH Umum memberi masukan atau tanda Aman, lalu BPH Inti memberi persetujuan final sebelum tayang.',
                    ],
                    [
                        'badge' => '7',
                        'title' => 'Tayang',
                        'text' => 'Setelah diunggah sesuai jadwal, CO Humas/PDD, BPH Proker, Medsos, Medfo, atau BPH Umum menandai tiket sudah tayang.',
                    ],
                ],
                'notes' => [
                    'Anggota biasa non-CO tidak dapat membuat tiket maupun menandai tayang; persetujuan BPH Inti dapat dibatalkan kembali sebelum tayang.',
                    'Pengingat otomatis aktif di 6, 24, dan 48 jam dengan jam tenang pukul 22.00 sampai 07.00 WIB.',
                ],
            ],

            'publications-timeline' => [
                'title' => 'Cara pakai Timeline Share',
                'guide_slug' => 'timeline-share-ig-wa',
                'walkthrough' => 'publications-timeline',
                'steps' => [
                    [
                        'title' => 'Ajukan Jadwal',
                        'text' => 'CO Humas atau BPH Proker mengajukan tanggal unggah maksimal H-5 beserta kanal IG atau WA Story.',
                    ],
                    [
                        'title' => 'Tautkan Tiket',
                        'text' => 'Hubungkan jadwal dengan Tiket Publikasi agar skrip dan desain final otomatis tersinkron.',
                    ],
                    [
                        'title' => 'Review Medsos',
                        'role' => 'Tim Medsos',
                        'text' => 'Tim Medsos memeriksa ketersediaan tanggal lalu menyetujui jadwal atau meminta geser slot.',
                    ],
                    [
                        'title' => 'Ingatkan Hari-H',
                        'text' => 'Konsultasi dilayani pukul 07.00 sampai 21.00 WIB dan CO Humas mengingatkan Medsos pada hari tayang.',
                    ],
                ],
                'notes' => [
                    'Pembagian jadwal WA Story mengikuti divisi BPH, LITBANG, PSDM, HUMAS, dan MEDIATEK; BPH Umum hanya memantau.',
                    'Jadwal wajib diajukan maksimal H-5 agar tidak bentrok dengan publikasi proker lain.',
                ],
            ],

            'certificates' => [
                'title' => 'Cara pakai E-Sertifikat',
                'guide_slug' => 'e-sertifikat-dinamis',
                'walkthrough' => 'certificates',
                'steps' => [
                    [
                        'title' => 'Unggah Template',
                        'text' => 'Siapkan gambar kosong ukuran 2000 x 1414 piksel lalu klik pratinjau untuk mengatur letak teks.',
                    ],
                    [
                        'title' => 'Terbitkan Data',
                        'text' => 'Pilih tarik panitia proker, tarik pengurus periode, impor massal, atau tambah satuan.',
                    ],
                    [
                        'title' => 'Bagikan Tautan',
                        'text' => 'Salin tautan sertifikat atau arahkan penerima ke halaman publik /sertifikat untuk mengunduh gambar atau PDF.',
                    ],
                ],
                'notes' => [
                    'Alamat email penerima disamarkan di halaman publik dan setiap tautan unduhan memakai kode acak unik.',
                    'BPH Proker hanya dapat mengelola template dan sertifikat untuk program kerja yang dipimpinnya.',
                ],
            ],

            'pengurus-plotting' => [
                'title' => 'Cara pakai Plotting',
                'guide_slug' => 'plotting-mandiri',
                'walkthrough' => 'pengurus-plotting',
                'steps' => [
                    [
                        'title' => 'Pilih SIE',
                        'text' => 'Klik tombol SIE pada proker yang diminati atau tekan Detail untuk membaca gambaran acara dan tupoksi.',
                    ],
                    [
                        'title' => 'Urutkan Prioritas',
                        'text' => 'Atur urutan pilihan di panel Pilihan Saya dan centang Mau jadi CO bila berminat menjadi koordinator.',
                    ],
                    [
                        'title' => 'Kirim Pilihan',
                        'text' => 'Periksa ringkasan lalu kirim sebelum batas waktu; pilihan masih bisa diubah dan dikirim ulang sampai jadwal ditutup.',
                    ],
                ],
                'notes' => [
                    'Anda dapat menyimpan Draft terlebih dahulu tanpa harus memenuhi jumlah minimal proker sebelum mengirim.',
                    'Pengurus periode ketiga dan BPH Umum tidak mengikuti plotting mandiri.',
                ],
            ],

            'bph-plotting' => [
                'title' => 'Cara pakai Panel Plotting',
                'guide_slug' => 'panel-plotting-bph',
                'walkthrough' => 'bph-plotting',
                'steps' => [
                    [
                        'title' => 'Atur Jadwal',
                        'role' => 'BPH Inti',
                        'text' => 'Tetapkan waktu buka-tutup plotting, batas minimal dan maksimal proker, serta batas divisi sama.',
                    ],
                    [
                        'title' => 'Tetapkan BPH',
                        'role' => 'BPH Inti',
                        'text' => 'Pilih jajaran BPH Proker, daftar SIE, kuota internal, dan opsi Panitia Eksternal bila dibutuhkan.',
                    ],
                    [
                        'title' => 'Pantau Progres',
                        'text' => 'BPH Umum dan BPH Inti memantau sebaran pengajuan agar seluruh proker terisi merata.',
                    ],
                    [
                        'title' => 'Finalisasi',
                        'role' => 'BPH Inti',
                        'text' => 'Klik Finalisasi setelah jadwal ditutup untuk menetapkan susunan kepanitiaan ke seluruh proker.',
                    ],
                ],
                'notes' => [
                    'BPH Umum beroperasi dalam mode pantau hanya baca; perubahan data dan finalisasi khusus BPH Inti.',
                    'Tombol Reset Plotting menghapus seluruh pengajuan dan penetapan pada periode aktif.',
                ],
            ],

            'proker-workspace' => [
                'title' => 'Cara pakai Ruang Proker',
                'guide_slug' => 'kelola-proker-4-tab',
                'walkthrough' => 'proker-workspace',
                'steps' => [
                    [
                        'title' => 'Info Proker',
                        'role' => 'BPH Proker',
                        'text' => 'Perbarui deskripsi, akun Instagram, dan narahubung; tautan formulir aktif otomatis tersinkron ke halaman publik.',
                    ],
                    [
                        'title' => 'Kepanitiaan',
                        'role' => 'BPH Proker',
                        'text' => 'Kelola anggota SIE resmi serta tambahkan Panitia Eksternal bila opsi tersebut aktif.',
                    ],
                    [
                        'title' => 'Jobdesk',
                        'text' => 'Anggota menyetor tautan atau file tugas, lalu CO Divisi menyetujui selesai atau meminta revisi.',
                    ],
                    [
                        'title' => 'Arsip Dokumen',
                        'text' => 'BPH Proker dan CO melengkapi enam arsip inti serta dokumen pendukung untuk referensi periode berikutnya.',
                    ],
                ],
                'notes' => [
                    'File lampiran jobdesk bersifat privat dan hanya bisa dibuka panitia berwenang di proker ini.',
                    'Panitia Eksternal selalu dikunci pada level Anggota SIE dan tidak dapat masuk ke divisi BPH Proker.',
                ],
            ],

            'prokers-list' => [
                'title' => 'Cara pakai Proker Saya',
                'guide_slug' => 'kelola-proker-4-tab',
                'steps' => [
                    [
                        'title' => 'Pilih Proker',
                        'text' => 'Klik salah satu program kerja yang Anda ikuti untuk masuk ke ruang kerja empat tab.',
                    ],
                    [
                        'title' => 'Kerjakan Tugas',
                        'text' => 'Pantau daftar jobdesk divisi Anda, kumpulkan hasil kerja, dan cek catatan revisi dari CO.',
                    ],
                    [
                        'title' => 'Lengkapi Arsip',
                        'text' => 'Bantu BPH Proker dan CO menyimpan dokumen kegiatan agar tersimpan rapi di Bank Arsip.',
                    ],
                ],
                'notes' => [
                    'Daftar di halaman ini hanya menampilkan program kerja tempat Anda terdaftar sebagai panitia.',
                ],
            ],

            'external-portal' => [
                'title' => 'Cara pakai Portal Panitia',
                'guide_slug' => null,
                'steps' => [
                    [
                        'title' => 'Cek Tugas',
                        'text' => 'Buka proker aktif yang Anda ikuti untuk melihat daftar jobdesk dan tenggat waktu divisi Anda.',
                    ],
                    [
                        'title' => 'Kumpulkan Hasil',
                        'text' => 'Klik Kumpulkan lalu tempel tautan dokumen atau unggah file lampiran tugas Anda.',
                    ],
                    [
                        'title' => 'Pantau Revisi',
                        'text' => 'Perbaiki tugas bertanda Perlu Revisi CO lalu kirim ulang hingga disetujui selesai.',
                    ],
                    [
                        'title' => 'Unduh Sertifikat',
                        'text' => 'Setelah kegiatan selesai dan sertifikat diterbitkan, unduh langsung dari kartu E-Sertifikat di beranda.',
                    ],
                ],
                'notes' => [
                    'Lampiran tugas bersifat privat dan hanya bisa dibuka panitia berwenang di divisi Anda.',
                    'Akses portal otomatis berakhir setelah seluruh program kerja yang Anda ikuti dinyatakan selesai.',
                ],
            ],

            'meetings' => [
                'title' => 'Cara pakai Jadwal Rapat',
                'guide_slug' => 'jadwal-rapat-dan-arsip',
                'steps' => [
                    [
                        'title' => 'Buat Jadwal',
                        'role' => 'BPH & CO',
                        'text' => 'Isi judul rapat, pilih lingkup pengurus umum atau proker, lalu tentukan waktu serta lokasi atau tautan.',
                    ],
                    [
                        'title' => 'Terima Pengingat',
                        'text' => 'Peserta terkait otomatis mendapat notifikasi pada H-1 hari dan 1 jam sebelum rapat dimulai.',
                    ],
                    [
                        'title' => 'Catat Notulensi',
                        'role' => 'BPH & CO',
                        'text' => 'Buka tombol Notulensi pada kartu rapat untuk menyimpan ringkasan keputusan dan tindak lanjut.',
                    ],
                ],
                'notes' => [
                    'Pengingat rapat menghormati jam tenang pukul 22.00 sampai 07.00 WIB.',
                    'Panitia Eksternal hanya melihat rapat yang ditautkan ke program kerja aktif yang mereka ikuti.',
                ],
            ],

            'archives' => [
                'title' => 'Cara pakai Bank Arsip',
                'guide_slug' => 'jadwal-rapat-dan-arsip',
                'steps' => [
                    [
                        'title' => 'Cari Referensi',
                        'text' => 'Filter berdasarkan periode atau kata kunci untuk menemukan program kerja periode sebelumnya.',
                    ],
                    [
                        'title' => 'Buka Dokumen',
                        'text' => 'Klik proker untuk melihat Proposal, RAB, LPJ, Notulensi, Dokumentasi, dan arsip pendukung lainnya.',
                    ],
                ],
                'notes' => [
                    'Halaman ini bersifat hanya baca agar dokumen periode sebelumnya tetap aman.',
                    'Untuk menambah atau memperbarui arsip proker aktif, buka tab Arsip di menu Proker Saya.',
                ],
            ],

            'notifications' => [
                'title' => 'Cara pakai Notifikasi',
                'guide_slug' => 'akun-pwa-notifikasi',
                'steps' => [
                    [
                        'title' => 'Buka Pemberitahuan',
                        'text' => 'Klik salah satu notifikasi untuk langsung menuju tiket, rapat, atau tugas yang bersangkutan.',
                    ],
                    [
                        'title' => 'Nyalakan Push',
                        'text' => 'Aktifkan notifikasi perangkat agar pengingat tetap masuk meski browser sedang ditutup.',
                    ],
                    [
                        'title' => 'Tandai Dibaca',
                        'text' => 'Gunakan tombol Tandai Semua Dibaca untuk merapikan daftar pemberitahuan lama.',
                    ],
                ],
                'notes' => [
                    'Pengingat otomatis mengikuti jam tenang pukul 22.00 sampai 07.00 WIB.',
                    'Pengguna iPhone perlu memasang portal ke Layar Utama melalui Safari agar notifikasi aktif.',
                ],
            ],

            'adoption' => [
                'title' => 'Cara pakai Pantauan Adopsi',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Cek Kesiapan',
                        'text' => 'Pantau persentase pengurus yang sudah login, membuat password pribadi, melengkapi kontak, dan menyalakan notifikasi.',
                    ],
                    [
                        'title' => 'Saring Daftar',
                        'text' => 'Gunakan filter untuk menemukan pengurus yang belum login atau belum mengaktifkan notifikasi perangkat.',
                    ],
                    [
                        'title' => 'Tindak Lanjuti',
                        'text' => 'Arahkan pengurus yang belum siap agar segera menyelesaikan aktivasi akun saat rapat pleno.',
                    ],
                ],
                'notes' => [
                    'Halaman ini khusus untuk Divisi PEMTEK, BPH Umum, dan Admin.',
                ],
            ],

            'periods' => [
                'title' => 'Cara pakai Periode',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Tambah Periode',
                        'role' => 'Kasubdiv PEMTEK',
                        'text' => 'Buat data periode kepengurusan baru sebelum memindahkan atau mengimpor pengurus.',
                    ],
                    [
                        'title' => 'Aktifkan Periode',
                        'role' => 'Kasubdiv PEMTEK',
                        'text' => 'Jadikan satu periode sebagai periode aktif agar seluruh menu dashboard mengacu pada periode tersebut.',
                    ],
                ],
                'notes' => [
                    'Pembuatan, aktivasi, dan penghapusan periode dibatasi untuk Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'divisions' => [
                'title' => 'Cara pakai Divisi',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Periksa Struktur',
                        'text' => 'Tinjau daftar divisi induk dan subdivisi yang tampil pada halaman publik dan pilihan keanggotaan.',
                    ],
                    [
                        'title' => 'Ubah Divisi',
                        'role' => 'Kasubdiv PEMTEK',
                        'text' => 'Tambahkan atau perbarui nama, singkatan, urutan tampil, dan induk divisi bila struktur berubah.',
                    ],
                ],
                'notes' => [
                    'Perubahan struktur divisi hanya dapat dilakukan oleh Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'users' => [
                'title' => 'Cara pakai Keanggotaan',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Pisahkan Tab',
                        'text' => 'Gunakan tab Pengurus dan Panitia Eksternal secara terpisah agar peran akun tidak tertukar.',
                    ],
                    [
                        'title' => 'Tambah Anggota',
                        'text' => 'Tambahkan pengurus satuan atau gunakan Impor Massal saat awal periode kepengurusan.',
                    ],
                    [
                        'title' => 'Transfer Periode',
                        'role' => 'Kasubdiv PEMTEK',
                        'text' => 'Gunakan menu Transfer Periode untuk memindahkan pengurus lanjut ke periode aktif berikutnya.',
                    ],
                ],
                'notes' => [
                    'Impor massal selalu membuat password acak yang aman; akun Admin darurat sengaja disembunyikan dari halaman ini.',
                    'Impor massal, transfer periode, dan nonaktifkan akun dibatasi untuk Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'admin-prokers' => [
                'title' => 'Cara pakai Master Proker',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Tambah Proker',
                        'text' => 'Buat program kerja baru beserta periode, divisi penanggung jawab, deskripsi, dan status aktifnya.',
                    ],
                    [
                        'title' => 'Atur Panitia',
                        'text' => 'Kelola susunan kepanitiaan awal bila diperlukan sebelum ruang kerja proker digunakan.',
                    ],
                    [
                        'title' => 'Cek Publikasi',
                        'text' => 'Pastikan status aktif menyala agar proker tampil di halaman publik website.',
                    ],
                ],
                'notes' => [
                    'Penghapusan proker dan pencabutan panitia dibatasi untuk Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'nim-records' => [
                'title' => 'Cara pakai Data NIM',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Saring Angkatan',
                        'text' => 'Gunakan filter angkatan atau kolom pencarian untuk menemukan mahasiswa Teknologi Informasi.',
                    ],
                    [
                        'title' => 'Perbarui Status',
                        'text' => 'Ubah status mahasiswa langsung pada baris data atau gunakan pilihan massal untuk beberapa NIM sekaligus.',
                    ],
                    [
                        'title' => 'Cek PDDikti',
                        'text' => 'Gunakan tombol PDDikti pada baris mahasiswa bila perlu memastikan status keaktifan kuliah.',
                    ],
                ],
                'notes' => [
                    'Data mahasiswa berstatus Aktif di sini menjadi acuan utama validasi pemilih Pemilu HIMATIF.',
                    'Impor massal dan hapus data NIM dibatasi untuk Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'short-urls' => [
                'title' => 'Cara pakai Short URL',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Buat Tautan',
                        'text' => 'Tempel alamat tujuan lengkap lalu tentukan kode ringkas atau biarkan dibuat otomatis.',
                    ],
                    [
                        'title' => 'Salin & Bagikan',
                        'text' => 'Salin tautan pendek untuk dibagikan pada poster, bio Instagram, atau pesan siaran.',
                    ],
                    [
                        'title' => 'Pantau Klik',
                        'text' => 'Lihat jumlah klik serta nonaktifkan tautan sementara bila kegiatan sudah berakhir.',
                    ],
                ],
                'notes' => [
                    'Hanya alamat web yang diawali http:// atau https:// yang dapat diperpendek.',
                ],
            ],

            'audit-logs' => [
                'title' => 'Cara pakai Log Aktivitas',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Saring Kejadian',
                        'text' => 'Cari berdasarkan nama pelaku atau jenis tindakan untuk menelusuri riwayat perubahan penting.',
                    ],
                    [
                        'title' => 'Periksa Detail',
                        'text' => 'Tinjau waktu kejadian dan rincian data yang berubah untuk keperluan evaluasi keamanan.',
                    ],
                ],
                'notes' => [
                    'Catatan aktivitas bersifat hanya baca dan khusus untuk Kasubdiv PEMTEK, Kadiv MEDIATEK, dan Admin.',
                ],
            ],

            'posts' => [
                'title' => 'Cara pakai Berita',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Tulis Berita',
                        'text' => 'Klik Tambah Berita lalu tulis langsung atau impor naskah dari dokumen Word maupun Google Docs.',
                    ],
                    [
                        'title' => 'Pilih Kategori',
                        'text' => 'Tentukan kategori berita, gambar sampul, dan ringkasan agar tampil rapi di halaman publik.',
                    ],
                    [
                        'title' => 'Terbitkan',
                        'text' => 'Simpan sebagai draf bila masih perlu ditinjau atau ubah ke Terbit agar langsung tampil.',
                    ],
                ],
                'notes' => [
                    'Seluruh isi berita otomatis dibersihkan dari skrip berbahaya sebelum ditampilkan ke publik.',
                ],
            ],

            'categories' => [
                'title' => 'Cara pakai Kategori Berita',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Tambah Kategori',
                        'text' => 'Masukkan nama kategori baru untuk mengelompokkan artikel di halaman Berita.',
                    ],
                    [
                        'title' => 'Kelola Daftar',
                        'text' => 'Ubah nama kategori atau hapus kategori yang sudah tidak dipakai.',
                    ],
                ],
                'notes' => [
                    'Pastikan kategori tidak sedang digunakan berita aktif sebelum menghapusnya.',
                ],
            ],

            'review-alumni' => [
                'title' => 'Cara pakai Review Alumni',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Tambah Testimoni',
                        'text' => 'Masukkan nama alumni, angkatan, profesi, foto, dan kutipan kesan selama di HIMATIF.',
                    ],
                    [
                        'title' => 'Atur Tayang',
                        'text' => 'Perbarui atau nonaktifkan testimoni agar tampilan halaman depan selalu mutakhir.',
                    ],
                ],
                'notes' => [
                    'Testimoni aktif otomatis tampil pada bagian ulasan alumni di halaman depan website.',
                ],
            ],

            'site-settings' => [
                'title' => 'Cara pakai Konten Website',
                'guide_slug' => 'administrasi-sistem-pemtek',
                'steps' => [
                    [
                        'title' => 'Pilih Bagian',
                        'text' => 'Cari blok teks atau informasi halaman depan yang ingin diperbarui.',
                    ],
                    [
                        'title' => 'Simpan Perubahan',
                        'text' => 'Sunting isi konten lalu klik Simpan agar langsung terbarui di website publik.',
                    ],
                ],
                'notes' => [
                    'Perubahan di halaman ini langsung memengaruhi tampilan publik website HIMATIF.',
                ],
            ],

            'elections' => [
                'title' => 'Cara pakai Pemilu',
                'guide_slug' => 'pemilu-tps-kiosk',
                'steps' => [
                    [
                        'title' => 'Buat Pemilihan',
                        'role' => 'BPH Pemilu',
                        'text' => 'Buat sesi pemilu baru, atur jadwal voting, lalu aktifkan bila sudah siap dijalankan.',
                    ],
                    [
                        'title' => 'Siapkan Kandidat',
                        'text' => 'Masuk ke detail pemilu untuk menambahkan pasangan calon beserta visi dan misinya.',
                    ],
                    [
                        'title' => 'Kelola DPT',
                        'text' => 'Sinkronkan pemilih dari Data NIM aktif atau formulir konfirmasi mode pilih Online dan Offline.',
                    ],
                    [
                        'title' => 'Pantau TPS',
                        'text' => 'Gunakan panel TPS Operator saat hari pemungutan suara untuk membuka Bilik Suara pemilih Offline.',
                    ],
                ],
                'notes' => [
                    'Aktivasi pemilu, publikasi hasil suara, dan reset DPT dibatasi untuk BPH Umum, BPH Proker Pemilu, dan Admin.',
                    'Token pemilih Online dikirim otomatis H-1 jam sebelum voting; Bilik Suara otomatis terkunci di luar jam voting.',
                ],
            ],

            'election-candidates' => [
                'title' => 'Cara pakai Kandidat',
                'guide_slug' => 'pemilu-tps-kiosk',
                'steps' => [
                    [
                        'title' => 'Tambah Paslon',
                        'text' => 'Masukkan nomor urut, nama kandidat, foto, serta visi dan misi lengkap.',
                    ],
                    [
                        'title' => 'Periksa Urutan',
                        'text' => 'Pastikan foto dan nomor urut sudah sesuai sebelum masa pemungutan suara dimulai.',
                    ],
                ],
                'notes' => [
                    'Hindari mengubah data kandidat saat pemungutan suara sedang berlangsung.',
                ],
            ],

            'election-voters' => [
                'title' => 'Cara pakai DPT Pemilih',
                'guide_slug' => 'pemilu-tps-kiosk',
                'steps' => [
                    [
                        'title' => 'Muat DPT',
                        'text' => 'Tarik daftar mahasiswa TI aktif dari Data NIM atau hubungkan formulir konfirmasi mode pilih.',
                    ],
                    [
                        'title' => 'Atur Mode',
                        'text' => 'Ubah mode pilih Online atau Offline langsung dari tabel jika ada pemilih yang pindah jalur.',
                    ],
                    [
                        'title' => 'Kirim Token',
                        'text' => 'Token pemilih Online dikirim otomatis H-1 jam, atau kirim ulang satuan bila email belum masuk.',
                    ],
                ],
                'notes' => [
                    'Formulir publik tidak dapat menimpa mode pilih NIM yang sudah terdaftar di DPT.',
                    'Reset seluruh DPT hanya dapat dilakukan oleh BPH Umum, BPH Proker Pemilu, dan Admin.',
                ],
            ],

            'election-tps' => [
                'title' => 'Cara pakai TPS Operator',
                'guide_slug' => 'pemilu-tps-kiosk',
                'steps' => [
                    [
                        'title' => 'Siapkan Bilik',
                        'text' => 'Buat perangkat Bilik Suara lalu buka tautan bilik pada komputer atau tablet TPS.',
                    ],
                    [
                        'title' => 'Cari Pemilih',
                        'text' => 'Ketik atau pindai NIM pemilih Offline untuk memastikan statusnya belum memilih.',
                    ],
                    [
                        'title' => 'Buka Bilik',
                        'text' => 'Klik Buka Bilik agar surat suara tampil; bilik otomatis terkunci kembali setelah pemilih selesai.',
                    ],
                ],
                'notes' => [
                    'Pencarian pemilih dan pembukaan Bilik Suara otomatis dikunci di luar jam voting aktif.',
                    'Segera kunci bilik dari panel ini bila muncul peringatan gangguan pada perangkat TPS.',
                ],
            ],

            'ithings-orders' => [
                'title' => 'Cara pakai Pesanan iThings',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Cek Pembayaran',
                        'text' => 'Buka detail pesanan untuk memeriksa bukti transfer pembeli secara aman.',
                    ],
                    [
                        'title' => 'Perbarui Status',
                        'text' => 'Ubah status pesanan ke Diproses, Siap Diambil, Dikirim, atau Selesai sesuai progres.',
                    ],
                    [
                        'title' => 'Unduh Rekap',
                        'text' => 'Ekspor Rekap Produksi setelah periode Pre-Order ditutup untuk diserahkan ke vendor.',
                    ],
                ],
                'notes' => [
                    'Bukti bayar pembeli bersifat privat dan hanya bisa dibuka oleh panitia iThings atau pengelola berwenang.',
                    'Penghapusan data pesanan dibatasi untuk Admin dan Divisi PEMTEK.',
                ],
            ],

            'ithings-batches' => [
                'title' => 'Cara pakai Batch PO',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Buat Batch',
                        'text' => 'Tambahkan nama periode Pre-Order beserta jadwal buka dan tutup pemesanan.',
                    ],
                    [
                        'title' => 'Aktifkan Batch',
                        'text' => 'Aktifkan satu batch yang sedang berjalan agar pesanan produk Pre-Order masuk ke batch tersebut.',
                    ],
                ],
                'notes' => [
                    'Hanya satu Batch PO yang aktif pada satu waktu agar rekap produksi tetap rapi.',
                ],
            ],

            'ithings-products' => [
                'title' => 'Cara pakai Produk iThings',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Tambah Produk',
                        'text' => 'Isi nama, kategori, harga, jenis Ready Stock atau Pre-Order, varian ukuran, dan foto produk.',
                    ],
                    [
                        'title' => 'Atur Stok',
                        'text' => 'Perbarui ketersediaan stok atau nonaktifkan produk yang sudah habis.',
                    ],
                ],
                'notes' => [
                    'Produk berstatus aktif otomatis tampil di katalog publik /ithings.',
                ],
            ],

            'ithings-categories' => [
                'title' => 'Cara pakai Kategori iThings',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Kelola Kategori',
                        'text' => 'Tambahkan atau ubah kategori merchandise agar pembeli mudah menyaring katalog.',
                    ],
                ],
                'notes' => [
                    'Pastikan tidak ada produk aktif pada kategori sebelum menghapusnya.',
                ],
            ],

            'ithings-promos' => [
                'title' => 'Cara pakai Kode Promo',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Buat Promo',
                        'text' => 'Tentukan kode promo, jenis potongan, batas pemakaian, dan masa berlaku.',
                    ],
                    [
                        'title' => 'Aktif atau Nonaktif',
                        'text' => 'Gunakan tombol status untuk mengaktifkan atau menghentikan promo sewaktu-waktu.',
                    ],
                ],
                'notes' => [
                    'Pengelolaan kode promo dibatasi khusus untuk Admin, Divisi PEMTEK, dan BPH Umum.',
                ],
            ],

            'ithings-settings' => [
                'title' => 'Cara pakai Pengaturan Toko',
                'guide_slug' => 'ithings-marketplace',
                'steps' => [
                    [
                        'title' => 'Atur Pembayaran',
                        'text' => 'Perbarui nomor rekening, QRIS, narahubung WhatsApp, dan lokasi pengambilan pesanan.',
                    ],
                    [
                        'title' => 'Simpan Pengaturan',
                        'text' => 'Klik Simpan agar informasi pembayaran terbaru langsung tampil saat pembeli checkout.',
                    ],
                ],
                'notes' => [
                    'Pengaturan toko dibatasi untuk Admin, Divisi PEMTEK, dan BPH Umum.',
                ],
            ],
        ];
    }
}
