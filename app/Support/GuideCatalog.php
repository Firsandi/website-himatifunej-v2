<?php

namespace App\Support;

use Illuminate\Support\Collection;

class GuideCatalog
{
    /**
     * All guide categories in display order.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function categories(bool $canSeeSystemTab = false): array
    {
        $categories = [
            [
                'id' => 'akun',
                'label' => 'Akun & Notif',
                'title' => 'Akun Kampus, Aplikasi HP & Notifikasi',
                'description' => 'Login email kampus UNEJ atau NIM, pasang aplikasi di HP, dan aktifkan notifikasi.',
                'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                'restricted' => false,
            ],
            [
                'id' => 'plotting',
                'label' => 'Plotting Proker',
                'title' => 'Plotting Kepanitiaan Proker',
                'description' => 'Pemilihan SIE mandiri pengurus periode 1-2 serta pengelolaan Panel Plotting oleh BPH.',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'restricted' => false,
            ],
            [
                'id' => 'proker',
                'label' => 'Proker & Rapat',
                'title' => 'Proker, Jobdesk, Arsip & Rapat',
                'description' => 'Ruang kerja proker 4 tab, pengumpulan jobdesk, arsip 6 slot, dan notulensi rapat.',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                'restricted' => false,
            ],
            [
                'id' => 'publikasi',
                'label' => 'Publikasi',
                'title' => 'Approval Publikasi & Timeline Share',
                'description' => 'SOP 7 tahap konsultasi konten (Humas, Medsos, PDD, Medfo, BPH) dan jadwal upload IG & WA.',
                'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z',
                'restricted' => false,
            ],
            [
                'id' => 'layanan',
                'label' => 'Event & Layanan',
                'title' => 'Event, Formulir & Layanan',
                'description' => 'HIMATIF Forms, E-Sertifikat, Pemilu HIMATIF, dan iThings Marketplace.',
                'icon' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                'restricted' => false,
            ],
        ];

        if ($canSeeSystemTab) {
            $categories[] = [
                'id' => 'sistem',
                'label' => 'Sistem & PEMTEK',
                'title' => 'Administrasi Sistem & PEMTEK',
                'description' => 'Data master organisasi, NIM Checker, Short URL, Pantauan Adopsi, dan deployment.',
                'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
                'restricted' => true,
            ];
        }

        return $categories;
    }

    /**
     * All guide articles filtered by access level.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function articles(bool $canSeeSystemTab = false): Collection
    {
        return collect(self::rawArticles())
            ->filter(fn (array $article): bool => $canSeeSystemTab || ! ($article['restricted'] ?? false))
            ->values();
    }

    /**
     * Find a single article by slug (unfiltered so controller can distinguish 404 vs 403).
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return collect(self::rawArticles())->firstWhere('slug', $slug);
    }

    /**
     * Resolve legacy tab + section parameters to a primary article slug.
     */
    public static function defaultSlugForTab(string $tab, ?string $section = null): string
    {
        if ($tab === 'layanan' && $section !== null) {
            return match ($section) {
                'forms' => 'himatif-forms',
                'sertifikat' => 'e-sertifikat-dinamis',
                'pemilu' => 'pemilu-tps-kiosk',
                'ithings' => 'ithings-marketplace',
                default => 'himatif-forms',
            };
        }

        return match ($tab) {
            'akun' => 'akun-pwa-notifikasi',
            'plotting' => 'plotting-mandiri',
            'proker' => 'kelola-proker-4-tab',
            'publikasi' => 'sop-publikasi-7-tahap',
            'layanan' => 'himatif-forms',
            'sistem' => 'administrasi-sistem-pemtek',
            default => 'akun-pwa-notifikasi',
        };
    }

    /**
     * Master structured documentation dataset reflecting actual HIMATIF V2 workflows.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function rawArticles(): array
    {
        return [
            [
                'slug' => 'akun-pwa-notifikasi',
                'category' => 'akun',
                'section' => null,
                'title' => 'Akun Kampus, Aplikasi HP & Notifikasi',
                'short_description' => 'Login memakai email kampus UNEJ atau NIM, pasang portal ke layar utama HP, dan nyalakan notifikasi.',
                'reading_time' => '3 menit baca',
                'roles' => ['Semua Pengurus'],
                'restricted' => false,
                'walkthrough_id' => 'dashboard-nav',
                'action_route' => 'dashboard.account.show',
                'action_label' => 'Buka Akun Saya',
                'keywords' => ['login', 'google', 'nim', 'password', 'pwa', 'install', 'hp', 'notifikasi', 'web push', 'avatar', 'brave', 'iphone', 'safari'],
                'intro' => [
                    'Setiap pengurus memiliki dua cara masuk resmi ke Portal HIMATIF: melalui tombol Masuk dengan Google memakai email kampus UNEJ (<NIM>@mail.unej.ac.id) atau kombinasi NIM dan password pribadi.',
                    'Anda juga dapat memasang portal ini ke layar utama HP dan menyalakan notifikasi agar tidak ketinggalan jadwal rapat, status plotting, revisi jobdesk, maupun antrean publikasi.',
                ],
                'prerequisites' => [
                    ['role' => 'Semua Pengurus Aktif', 'access' => 'Memiliki akun aktif untuk periode berjalan dengan email kampus @mail.unej.ac.id yang sudah didaftarkan PEMTEK.'],
                    ['role' => 'Browser Perangkat', 'access' => 'Gunakan Chrome, Edge, Brave, atau Safari (iOS 16.4+) agar pemasangan ke layar utama dan notifikasi berjalan normal.'],
                ],
                'steps' => [
                    [
                        'role' => 'Semua Pengurus',
                        'title' => 'Masuk dengan Email Kampus atau NIM',
                        'detail' => 'Buka halaman login lalu pilih Masuk dengan Google memakai email <NIM>@mail.unej.ac.id. Email pribadi non-kampus akan ditolak otomatis.',
                        'note' => 'Saat login pertama kali, selesaikan halaman Aktivasi Akun dan buat password pribadi minimal 8 karakter (huruf besar, huruf kecil, dan angka).',
                    ],
                    [
                        'role' => 'Semua Pengurus',
                        'title' => 'Lengkapi Profil & Avatar di Akun Saya',
                        'detail' => 'Buka menu Akun Saya untuk mengisi nomor WhatsApp, Instagram, LinkedIn, serta foto avatar dashboard. Anda juga dapat mengganti password atau keluar dari perangkat lain.',
                        'note' => 'Avatar yang diunggah di Akun Saya hanya tampil di dashboard internal dan tidak mengubah foto/video PDH resmi Anda di halaman publik /pengurus.',
                    ],
                    [
                        'role' => 'Android & iPhone',
                        'title' => 'Pasang Portal ke Layar Utama HP',
                        'detail' => 'Di Android (Chrome/Brave/Edge), ketuk tombol Install App di pojok kanan atas atau menu titik tiga -> Tambahkan ke layar utama. Di iPhone/iPad (Safari), ketuk ikon Bagikan (Share) -> Tambah ke Layar Utama.',
                    ],
                    [
                        'role' => 'Semua Pengurus',
                        'title' => 'Aktifkan Notifikasi Perangkat',
                        'detail' => 'Klik banner Aktifkan Notifikasi di bagian atas dashboard atau buka menu lonceng Notifikasi, lalu pilih Izinkan (Allow) saat browser meminta izin.',
                        'note' => 'Khusus pengguna browser Brave, aktifkan dahulu opsi "Use Google services for push messaging" di pengaturan Privacy & Security Brave.',
                    ],
                ],
                'important_notes' => [
                    'Pengingat otomatis menghormati jam tenang pukul 22.00 - 07.00 WIB agar tidak mengganggu waktu istirahat.',
                    'Jika lupa password, klik Lupa Password di halaman login memakai NIM atau email kampus (jeda 60 detik antar permintaan).',
                    'Akun pengurus yang sudah berstatus nonaktif otomatis tidak dapat mengakses halaman dashboard.',
                ],
                'faqs' => [
                    [
                        'q' => 'Kenapa email Gmail pribadi saya ditolak saat login Google?',
                        'a' => 'Demi keamanan dan validasi identitas mahasiswa aktif, login Google pengurus hanya menerima email kampus resmi berdomain @mail.unej.ac.id yang cocok dengan data NIM terdaftar.',
                    ],
                    [
                        'q' => 'Notifikasi tidak muncul di iPhone saya, apa penyebabnya?',
                        'a' => 'Di iPhone/iPad (iOS 16.4+), notifikasi baru aktif setelah portal ditambahkan ke Layar Utama melalui Safari dan dibuka lewat ikon aplikasi tersebut.',
                    ],
                    [
                        'q' => 'Apakah mengganti avatar di Akun Saya akan mengganti foto saya di halaman publik Pengurus?',
                        'a' => 'Tidak. Avatar dashboard disimpan terpisah untuk keperluan internal, sedangkan foto dan video PDH resmi di /pengurus tetap terjaga.',
                    ],
                ],
                'related' => ['plotting-mandiri', 'kelola-proker-4-tab', 'jadwal-rapat-dan-arsip'],
            ],
            [
                'slug' => 'plotting-mandiri',
                'category' => 'plotting',
                'section' => null,
                'title' => 'Plotting Mandiri: Memilih SIE Kepanitiaan',
                'short_description' => 'Cek jadwal plotting terbuka, baca tupoksi tiap SIE, ajukan pilihan divisi, dan pantau penetapan.',
                'reading_time' => '4 menit baca',
                'roles' => ['Pengurus Periode 1 - 2'],
                'restricted' => false,
                'walkthrough_id' => 'pengurus-plotting',
                'action_route' => 'dashboard.pengurus.plotting.index',
                'action_label' => 'Buka Plotting Proker',
                'keywords' => ['plotting', 'sie', 'divisi', 'kuota', 'tupoksi', 'daftar panitia', 'batal', 'ditetapkan'],
                'intro' => [
                    'Plotting Mandiri memudahkan pengurus periode ke-1 dan ke-2 memilih divisi (SIE) kepanitiaan program kerja secara transparan sesuai minat, tupoksi, dan sisa kuota yang tersedia.',
                    'Jadwal buka-tutup plotting serta aturan pemerataan jumlah proker diatur oleh BPH Inti melalui Panel Plotting.',
                ],
                'prerequisites' => [
                    ['role' => 'Pengurus Periode 1 - 2', 'access' => 'Berhak memilih SIE secara mandiri selama jadwal plotting berstatus Sedang Dibuka.'],
                    ['role' => 'Pengurus Periode ke-3 & BPH Umum', 'access' => 'Tidak mengikuti plotting mandiri sehingga menu ini otomatis disembunyikan.'],
                ],
                'steps' => [
                    [
                        'role' => 'Pengurus',
                        'title' => 'Cek Status Jadwal & Batas Pilihan',
                        'detail' => 'Buka menu Plotting Proker di sidebar. Pastikan status bertanda Sedang Dibuka dan perhatikan batas jumlah proker sesuai aturan pemerataan periode aktif.',
                    ],
                    [
                        'role' => 'Pengurus',
                        'title' => 'Pelajari Gambaran Proker & Tupoksi SIE',
                        'detail' => 'Klik kartu proker bertanda Plotting Terbuka untuk melihat deskripsi acara, BPH Proker penanggung jawab, sisa kuota internal per SIE, dan rincian tupoksinya.',
                        'note' => 'Proker bertanda Penunjukan Langsung ditentukan langsung oleh BPH Proker sehingga tidak membuka tombol pilih mandiri.',
                    ],
                    [
                        'role' => 'Pengurus',
                        'title' => 'Ajukan Pilihan SIE',
                        'detail' => 'Klik tombol Pilih SIE pada divisi yang diinginkan. Status pengajuan Anda akan tercatat sebagai Diajukan.',
                    ],
                    [
                        'role' => 'BPH Proker & BPH Inti',
                        'title' => 'Tunggu Verifikasi & Finalisasi',
                        'detail' => 'Setelah BPH Proker memverifikasi pengajuan dan BPH Inti melakukan finalisasi, status berubah menjadi Ditetapkan dan proker otomatis muncul di menu Proker Saya.',
                        'note' => 'Pembatalan mandiri hanya dapat dilakukan selama jadwal plotting masih dibuka dan status Anda belum Ditetapkan.',
                    ],
                ],
                'important_notes' => [
                    'Pengurus periode ke-3 tidak mengikuti plotting mandiri; pengurus yang melewati 3 periode otomatis dinonaktifkan saat pergantian periode.',
                    'Jika ada kebutuhan perubahan SIE setelah jadwal ditutup, hubungi BPH Proker atau BPH Inti untuk penyesuaian.',
                ],
                'faqs' => [
                    [
                        'q' => 'Kenapa menu Plotting Proker tidak muncul di sidebar saya?',
                        'a' => 'Menu Plotting Mandiri hanya tampil untuk pengurus periode 1 dan 2 non-BPH Umum. Jika Anda BPH Umum, gunakan menu Panel Plotting.',
                    ],
                    [
                        'q' => 'Bisakah saya membatalkan pilihan SIE yang sudah diajukan?',
                        'a' => 'Bisa, selama jadwal plotting masih berstatus Sedang Dibuka dan pengajuan Anda belum diubah menjadi Ditetapkan.',
                    ],
                ],
                'related' => ['panel-plotting-bph', 'kelola-proker-4-tab', 'akun-pwa-notifikasi'],
            ],
            [
                'slug' => 'panel-plotting-bph',
                'category' => 'plotting',
                'section' => null,
                'title' => 'Panel Plotting: Jadwal, BPH Proker & Kuota',
                'short_description' => 'Atur jadwal buka-tutup plotting, penetapan BPH Proker, kuota SIE, opsi Panitia Eksternal, dan finalisasi.',
                'reading_time' => '5 menit baca',
                'roles' => ['BPH Inti', 'BPH Umum'],
                'restricted' => false,
                'walkthrough_id' => 'bph-plotting',
                'action_route' => 'dashboard.plotting.index',
                'action_label' => 'Buka Panel Plotting',
                'keywords' => ['panel plotting', 'bph inti', 'bph umum', 'window', 'kuota', 'finalisasi', 'panitia eksternal', 'override'],
                'intro' => [
                    'Panel Plotting adalah pusat kendali penetapan struktur kepanitiaan seluruh program kerja dalam satu periode aktif. Wewenang aksi penuh dimiliki BPH Inti, sementara BPH Umum (Kadiv/Kasubdiv) memantau dalam mode pantau.',
                ],
                'prerequisites' => [
                    ['role' => 'BPH Inti (Ketum, Sekretaris, Bendahara) & Admin', 'access' => 'Akses penuh mengatur jadwal plotting, kuota, BPH Proker, opsi Panitia Eksternal, finalisasi, dan buka kembali.'],
                    ['role' => 'BPH Umum (Kadiv / Kasubdiv)', 'access' => 'Akses Mode Pantau (hanya baca) untuk mengawasi pemerataan anggota divisinya.'],
                ],
                'steps' => [
                    [
                        'role' => 'BPH Inti',
                        'title' => 'Atur Jadwal & Aturan Pemerataan',
                        'detail' => 'Buka Panel Plotting lalu tetapkan tanggal dan jam buka-tutup plotting serta batas minimal/maksimal proker per pengurus.',
                    ],
                    [
                        'role' => 'BPH Inti',
                        'title' => 'Tetapkan BPH Proker & Daftar SIE',
                        'detail' => 'Pilih proker, gunakan daftar SIE umum atau tambah SIE khusus proker, lalu tetapkan Ketua Pelaksana dan jajaran BPH Proker terlebih dahulu.',
                    ],
                    [
                        'role' => 'BPH Inti',
                        'title' => 'Atur Kuota Internal & Opsi Panitia Eksternal',
                        'detail' => 'Masukkan kuota pengurus internal untuk tiap SIE. Aktifkan opsi Buka Panitia Eksternal hanya pada proker yang menerima volunteer luar.',
                        'note' => 'Pada proker khusus internal (opsi mati), kolom kuota eksternal otomatis disembunyikan agar tampilan tetap ringkas.',
                    ],
                    [
                        'role' => 'BPH Inti & BPH Umum',
                        'title' => 'Pantau Progres & Klik Finalisasi',
                        'detail' => 'Selama jadwal berjalan, pantau distribusi pengajuan SIE. Setelah jadwal ditutup dan susunan diverifikasi BPH Proker, klik Finalisasi untuk mengunci kepanitiaan.',
                        'note' => 'Jika perlu revisi mendesak setelah finalisasi, tersedia tombol Buka Kembali untuk BPH Inti.',
                    ],
                ],
                'important_notes' => [
                    'Perhitungan panitia internal dan eksternal dipisahkan otomatis sesuai jalur penugasannya.',
                    'Finalisasi otomatis membuka ruang kerja proker bagi seluruh panitia yang berstatus Ditetapkan.',
                ],
                'faqs' => [
                    [
                        'q' => 'Mengapa saya hanya bisa melihat data tanpa tombol simpan di Panel Plotting?',
                        'a' => 'Akun BPH Umum (Kepala Divisi / Kepala Subdivisi) beroperasi dalam Mode Pantau. Perubahan konfigurasi dilakukan oleh BPH Inti.',
                    ],
                ],
                'related' => ['plotting-mandiri', 'kelola-proker-4-tab'],
            ],
            [
                'slug' => 'kelola-proker-4-tab',
                'category' => 'proker',
                'section' => null,
                'title' => 'Ruang Kerja Proker: Info, Panitia, Jobdesk & Arsip',
                'short_description' => 'Kelola informasi publik, panitia eksternal, pengumpulan & review jobdesk, serta 6 slot arsip proker.',
                'reading_time' => '5 menit baca',
                'roles' => ['Anggota SIE', 'CO Divisi', 'BPH Proker'],
                'restricted' => false,
                'walkthrough_id' => 'proker-workspace',
                'action_route' => 'dashboard.pengurus.prokers.index',
                'action_label' => 'Buka Proker Saya',
                'keywords' => ['proker', 'tab', 'kepanitiaan', 'panitia eksternal', 'jobdesk', 'upload', 'privat', 'revisi co', 'arsip', 'transfer'],
                'intro' => [
                    'Setiap program kerja yang Anda ikuti memiliki ruang kerja terpusat di menu Proker Saya. Halaman ini dibagi menjadi 4 tab agar informasi publik, daftar panitia, jobdesk, dan arsip dokumen tertata rapi.',
                ],
                'prerequisites' => [
                    ['role' => 'Anggota SIE', 'access' => 'Melihat detail proker, mengumpulkan link atau file jobdesk pada divisinya, serta mengikuti rapat.'],
                    ['role' => 'CO Divisi', 'access' => 'Menambah atau mengimpor jobdesk divisinya, melakukan review (ACC Selesai / Minta Revisi), dan menambah arsip tambahan.'],
                    ['role' => 'BPH Proker', 'access' => 'Kendali penuh ke-4 tab termasuk info pendaftaran, panitia eksternal, seluruh divisi jobdesk, dan 6 slot arsip inti.'],
                ],
                'steps' => [
                    [
                        'role' => 'BPH Proker',
                        'title' => 'Tab 1: Info & Sinkronisasi Pendaftaran',
                        'detail' => 'Perbarui deskripsi kegiatan, akun Instagram proker, dan Contact Person. Bila proker ditautkan ke HIMATIF Forms aktif, badge Buka di /proker dan tombol Daftar Sekarang otomatis mengarah ke formulir tersebut.',
                    ],
                    [
                        'role' => 'BPH Proker',
                        'title' => 'Tab 2: Kepanitiaan & Panitia Eksternal',
                        'detail' => 'Kelola struktur SIE resmi. Bila opsi Buka Panitia Eksternal aktif, tambahkan volunteer lewat input satuan, tempel teks, impor CSV, atau tarik dari HIMATIF Forms.',
                        'note' => 'Akun Panitia Eksternal otomatis dibuat memakai email kampus <NIM>@mail.unej.ac.id, dikunci di level Anggota SIE, dan mendapat portal khusus di /dashboard/panitia.',
                    ],
                    [
                        'role' => 'Anggota & CO',
                        'title' => 'Tab 3: Jobdesk, Upload Lampiran & Review CO',
                        'detail' => 'Anggota mengumpulkan link dokumen (Docs/Drive/Canva/Figma) atau mengunggah file lampiran yang hanya bisa diakses panitia berwenang. CO Divisi menerima notifikasi dan bisa langsung klik ACC Selesai atau Minta Revisi.',
                        'note' => 'CO/BPH juga dapat menyalin daftar jobdesk dari proker periode sebelumnya melalui tombol Transfer Jobdesk.',
                    ],
                    [
                        'role' => 'BPH & CO',
                        'title' => 'Tab 4: 6 Slot Arsip Inti & Dokumen Tambahan',
                        'detail' => 'Lengkapi 6 arsip wajib (Proposal, RAB, LPJ, Notulensi, Dokumentasi, Sertifikat) dan arsip tambahan (Skrip MC, ToR, Surat, Desain) agar otomatis masuk ke Bank Referensi Arsip.',
                    ],
                ],
                'important_notes' => [
                    'Seluruh file lampiran jobdesk bersifat privat dan hanya dapat dibuka oleh panitia berwenang di proker terkait.',
                    'Panitia Eksternal tidak dapat dipromosikan ke level CO atau BPH Proker dan tidak dapat ditempatkan di divisi BPH Proker.',
                    'Tugas yang ditandai Minta Revisi otomatis menampilkan tanda Perlu Revisi CO pada portal panitia.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah link pendaftaran eksternal masih diperlukan jika sudah memakai HIMATIF Forms?',
                        'a' => 'Link eksternal hanya menjadi cadangan. Selama HIMATIF Forms yang ditautkan ke proker berstatus aktif dan disetujui, halaman publik /proker otomatis menggunakan link formulir internal tersebut.',
                    ],
                    [
                        'q' => 'Bagaimana cara Panitia Eksternal login ke portal mereka?',
                        'a' => 'Panitia Eksternal langsung login memakai tombol Masuk dengan Google (<NIM>@mail.unej.ac.id) atau password yang diberikan, lalu diarahkan otomatis ke /dashboard/panitia.',
                    ],
                ],
                'related' => ['jadwal-rapat-dan-arsip', 'sop-publikasi-7-tahap', 'e-sertifikat-dinamis'],
            ],
            [
                'slug' => 'jadwal-rapat-dan-arsip',
                'category' => 'proker',
                'section' => null,
                'title' => 'Jadwal Rapat, Notulensi & Bank Arsip',
                'short_description' => 'Jadwalkan rapat dengan pengingat otomatis H-1 dan 1 jam sebelumnya, catat notulensi, dan buka arsip lintas periode.',
                'reading_time' => '3 menit baca',
                'roles' => ['Semua Pengurus', 'CO Divisi', 'BPH Proker'],
                'restricted' => false,
                'walkthrough_id' => null,
                'action_route' => 'dashboard.meetings.index',
                'action_label' => 'Buka Jadwal Rapat',
                'keywords' => ['rapat', 'notulensi', 'reminder', 'arsip', 'bank referensi', 'proposal', 'lpj', 'rab'],
                'intro' => [
                    'Agar agenda koordinasi dan dokumentasi proker tidak hilang saat pergantian periode, portal menyediakan menu Jadwal Rapat & Notulensi serta Bank Referensi Arsip lintas periode.',
                ],
                'prerequisites' => [
                    ['role' => 'Semua Pengurus', 'access' => 'Melihat jadwal rapat terkait, membaca notulensi, dan menelusuri Bank Referensi Arsip (hanya baca).'],
                    ['role' => 'BPH Umum / BPH Proker / CO', 'access' => 'Membuat jadwal rapat baru serta mengisi atau memperbarui catatan notulensi rapat.'],
                ],
                'steps' => [
                    [
                        'role' => 'Penyelenggara Rapat',
                        'title' => 'Buat Jadwal Rapat & Tautan Meeting',
                        'detail' => 'Buka menu Jadwal Rapat, isi judul rapat, lingkup (pengurus umum atau proker tertentu), tanggal/jam, serta lokasi atau tautan meeting online.',
                    ],
                    [
                        'role' => 'Sistem Otomatis',
                        'title' => 'Pengingat Otomatis H-1 & 1 Jam Sebelum Rapat',
                        'detail' => 'Sistem mengirim notifikasi pengingat kepada peserta terkait pada H-1 hari dan 1 jam sebelum rapat dimulai (menghormati jam tenang 22.00 - 07.00 WIB).',
                    ],
                    [
                        'role' => 'Notulis / BPH',
                        'title' => 'Catat Notulensi Langsung di Portal',
                        'detail' => 'Setelah rapat berlangsung, klik tombol Notulensi pada kartu rapat untuk mencatat hasil keputusan dan tindak lanjut agar mudah dicari kembali.',
                    ],
                    [
                        'role' => 'Semua Pengurus',
                        'title' => 'Pelajari Referensi di Bank Arsip Proker',
                        'detail' => 'Buka menu Bank Referensi Arsip untuk melihat Proposal, RAB, LPJ, dan dokumentasi proker dari periode-periode sebelumnya sebagai acuan.',
                    ],
                ],
                'important_notes' => [
                    'Semua tautan rapat eksternal (Zoom, Google Meet, Google Drive) harus menggunakan alamat web valid (https://).',
                    'Bank Referensi Arsip bersifat hanya baca sehingga dokumen periode lalu tetap aman.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah Panitia Eksternal bisa melihat jadwal rapat prokernya?',
                        'a' => 'Ya, rapat yang ditautkan ke proker aktif tempat Panitia Eksternal bertugas akan tampil di portal mereka tanpa menampilkan rapat internal pengurus umum.',
                    ],
                ],
                'related' => ['kelola-proker-4-tab', 'plotting-mandiri'],
            ],
            [
                'slug' => 'sop-publikasi-7-tahap',
                'category' => 'publikasi',
                'section' => null,
                'title' => 'SOP 7 Tahap Approval Publikasi',
                'short_description' => 'Alur konsultasi konten dari skrip CO Humas, review Medsos, desain CO PDD, review Medfo, hingga ACC BPH & tayang.',
                'reading_time' => '5 menit baca',
                'roles' => ['CO Humas', 'Medsos', 'CO PDD', 'Medfo', 'BPH Proker', 'BPH Umum'],
                'restricted' => false,
                'walkthrough_id' => 'publications',
                'action_route' => 'dashboard.publications.index',
                'action_label' => 'Buka Approval Publikasi',
                'has_wa_sop' => true,
                'keywords' => ['publikasi', 'tiket', '7 tahap', 'skrip', 'co humas', 'medsos', 'co pdd', 'medfo', 'ketupel', 'bph', 'acc', 'revisi', 'tayang'],
                'intro' => [
                    'Seluruh pengajuan, konsultasi, dan revisi konten publikasi program kerja wajib melalui menu Approval Publikasi (Tiket 7 Tahap). Alur ini menjaga koordinasi tetap satu pintu dan mencatat setiap revisi dengan jelas.',
                ],
                'prerequisites' => [
                    ['role' => 'Pembuat Tiket', 'access' => 'Khusus CO Humas Proker, BPH Proker, BPH Umum, atau Admin. Anggota biasa non-CO tidak memiliki akses membuat tiket maupun menandai tayang.'],
                    ['role' => 'Reviewer Berjenjang', 'access' => 'Subdivisi Medsos (Tahap 2), Subdivisi Medfo (Tahap 4), dan BPH Umum / BPH Inti (Tahap 6).'],
                ],
                'steps' => [
                    [
                        'role' => 'CO Humas / BPH Proker',
                        'title' => 'Tahap 1: Buat Tiket & Setor Draft Skrip',
                        'detail' => 'Buat tiket baru pada proker terkait dan masukkan draft skrip/caption lengkap beserta CTA. Hanya CO Humas Proker atau BPH Proker yang berwenang mengajukan tiket.',
                    ],
                    [
                        'role' => 'Subdivisi Medsos',
                        'title' => 'Tahap 2: Review Skrip & Caption',
                        'detail' => 'Tim Medsos memeriksa tata bahasa, kelengkapan informasi, dan CTA. Klik ACC untuk meneruskan ke tahap desain atau kirim catatan revisi balik ke CO Humas.',
                    ],
                    [
                        'role' => 'CO PDD Proker',
                        'title' => 'Tahap 3: Setor Link Desain',
                        'detail' => 'Setelah skrip berstatus ACC, CO PDD Proker menyetor link desain (Canva, Figma, atau Google Drive) yang sesuai dengan skrip yang telah disetujui.',
                    ],
                    [
                        'role' => 'Subdivisi Medfo',
                        'title' => 'Tahap 4: Review Visual & Brand Guideline',
                        'detail' => 'Tim Medfo memeriksa kualitas visual, tipografi, dan kesesuaian identitas HIMATIF. Klik ACC atau kirim catatan revisi ke CO PDD.',
                    ],
                    [
                        'role' => 'Ketupel / BPH Proker',
                        'title' => 'Tahap 5: Ajukan ke BPH Umum',
                        'detail' => 'Ketua Pelaksana atau BPH Proker meninjau kesiapan akhir konten yang sudah lolos Medfo lalu mengajukannya ke BPH Umum untuk persetujuan final.',
                    ],
                    [
                        'role' => 'BPH Umum & BPH Inti',
                        'title' => 'Tahap 6: Konsultasi BPH Umum & ACC Final BPH Inti',
                        'detail' => 'BPH Umum dapat memberi masukan atau tanda Aman. ACC final diberikan oleh BPH Inti sehingga tiket berstatus Siap Tayang (dapat dibatalkan kembali bila ada kejanggalan sebelum tayang).',
                    ],
                    [
                        'role' => 'CO / Medsos',
                        'title' => 'Tahap 7: Publikasi & Tandai Sudah Tayang',
                        'detail' => 'Setelah konten resmi diunggah sesuai jadwal Timeline Share, CO atau Tim Medsos menandai tiket sebagai Sudah Tayang dan menyertakan tautan unggahan.',
                    ],
                ],
                'important_notes' => [
                    'Sistem mengirim pengingat otomatis jika tiket tertahan selama 6 jam, 24 jam, dan eskalasi 48 jam (menghormati jam tenang 22.00 - 07.00 WIB).',
                    'Anggota biasa non-CO tidak dapat mengakses menu Approval Publikasi, membuat tiket, ataupun menandai tiket tayang.',
                ],
                'faqs' => [
                    [
                        'q' => 'Kenapa anggota SIE Humas atau PDD tidak bisa membuka menu Approval Publikasi?',
                        'a' => 'Sesuai SOP, jalur konsultasi dan pengajuan tiket di portal dikhususkan untuk CO Divisi (CO Humas/PDD), BPH Proker, Tim Medsos, Tim Medfo, dan BPH Umum agar koordinasi satu pintu.',
                    ],
                    [
                        'q' => 'Apa yang terjadi jika desain diminta revisi oleh Medfo?',
                        'a' => 'Status tiket kembali ke CO PDD disertai catatan revisi. Setelah diperbaiki, CO PDD cukup memperbarui link desain pada tiket yang sama tanpa membuat tiket baru.',
                    ],
                ],
                'related' => ['timeline-share-ig-wa', 'kelola-proker-4-tab'],
            ],
            [
                'slug' => 'timeline-share-ig-wa',
                'category' => 'publikasi',
                'section' => null,
                'title' => 'SOP Timeline Share (IG & WA Story)',
                'short_description' => 'Booking slot jadwal upload maksimal H-5, ACC eksklusif Tim Medsos, dan sinkronisasi dengan Tiket 7 Tahap.',
                'reading_time' => '4 menit baca',
                'roles' => ['CO Humas', 'Medsos', 'BPH Proker', 'BPH Umum'],
                'restricted' => false,
                'walkthrough_id' => 'publications-timeline',
                'action_route' => 'dashboard.publications.timeline.index',
                'action_label' => 'Buka Timeline Share',
                'has_wa_sop' => true,
                'keywords' => ['timeline', 'share', 'instagram', 'ig', 'whatsapp', 'wa story', 'h-5', 'medsos', 'jadwal upload', 'reels', 'feed'],
                'intro' => [
                    'Timeline Share menyatukan seluruh jadwal publikasi Instagram (Feed, Story, Reels/TikTok) dan WhatsApp Story agar tidak terjadi bentrokan jadwal antar program kerja.',
                ],
                'prerequisites' => [
                    ['role' => 'CO Humas / BPH Proker', 'access' => 'Mengajukan slot tanggal upload maksimal H-5 sebelum hari tayang.'],
                    ['role' => 'Subdivisi Medsos', 'access' => 'Reviewer eksklusif yang berhak memberikan ACC atau meminta geser jadwal.'],
                    ['role' => 'BPH Umum', 'access' => 'Memantau seluruh jadwal publikasi dalam mode pantau (hanya baca).'],
                ],
                'steps' => [
                    [
                        'role' => 'CO Humas',
                        'title' => 'Ajukan Slot Jadwal Maksimal H-5',
                        'detail' => 'Buka menu Timeline Share, pilih proker, tanggal tayang, dan kanal konten (Feed, Story, Reels/TikTok, atau Share Story WhatsApp sesuai pembagian divisi).',
                    ],
                    [
                        'role' => 'CO Humas',
                        'title' => 'Tautkan dengan Tiket Approval 7 Tahap',
                        'detail' => 'Hubungkan jadwal dengan Tiket Publikasi terkait agar caption dan link desain final yang sudah ACC otomatis tersinkron dua arah.',
                    ],
                    [
                        'role' => 'Subdivisi Medsos',
                        'title' => 'Review & ACC Slot oleh Tim Medsos',
                        'detail' => 'Tim Medsos memeriksa kepadatan kalender dan menyetujui (ACC) atau menyarankan pergeseran jadwal bila ada bentrokan.',
                    ],
                    [
                        'role' => 'CO Humas & Medsos',
                        'title' => 'Konsultasi & Pengingat Hari-H',
                        'detail' => 'Konsultasi konten bersama Medsos dilayani pukul 07.00 - 21.00 WIB. Pada hari-H, CO Humas mengirim pengingat ke Medsos sesuai jadwal ACC dan menandai tayang.',
                    ],
                ],
                'important_notes' => [
                    'Pembagian jadwal Share Story WhatsApp mengikuti kelompok divisi: BPH, LITBANG, PSDM, HUMAS, dan MEDIATEK.',
                    'Berkat sinkronisasi dua arah, caption final dan desain dari Tiket 7 Tahap dapat langsung disalin dari kartu jadwal Timeline Share.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah jadwal upload mendadak kurang dari H-5 tetap bisa diajukan?',
                        'a' => 'Pengajuan tetap wajib dicatat di Timeline Share agar kalender rapi, namun persetujuan slot sepenuhnya bergantung pada ketersediaan dan kebijakan Tim Medsos.',
                    ],
                ],
                'related' => ['sop-publikasi-7-tahap', 'kelola-proker-4-tab'],
            ],
            [
                'slug' => 'himatif-forms',
                'category' => 'layanan',
                'section' => 'forms',
                'title' => 'HIMATIF Forms: Formulir & Sinkron Proker',
                'short_description' => 'Buat formulir dari template cepat, tautkan ke halaman /proker, dan ekspor respon serta lampiran.',
                'reading_time' => '4 menit baca',
                'roles' => ['Semua Pengurus', 'PEMTEK'],
                'restricted' => false,
                'walkthrough_id' => 'forms',
                'action_route' => 'dashboard.admin.forms.index',
                'action_label' => 'Buka HIMATIF Forms',
                'keywords' => ['form', 'formulir', 'gform', 'pendaftaran', 'survei', 'oprek', 'respon', 'excel', 'csv', 'google sheets', 'webhook'],
                'intro' => [
                    'HIMATIF Forms adalah pembuat formulir internal pengganti Google Form yang terhubung langsung dengan halaman publik /proker, impor Panitia Eksternal, serta konfirmasi DPT Pemilu.',
                ],
                'prerequisites' => [
                    ['role' => 'Semua Pengurus Aktif', 'access' => 'Dapat membuat formulir mandiri tanpa perlu ACC dan langsung membagikan link publik /f/{slug}.'],
                    ['role' => 'Kasubdiv PEMTEK / Kadiv MEDIATEK / Admin', 'access' => 'Berwenang memberikan ACC penayangan tautan formulir ke kartu & halaman detail /proker.'],
                    ['role' => 'Panitia Pemilu', 'access' => 'Khusus penautan formulir Mode Pemilu ke pemilihan aktif.'],
                ],
                'steps' => [
                    [
                        'role' => 'Pembuat Form',
                        'title' => 'Pilih Template & Susun Pertanyaan',
                        'detail' => 'Klik Buat Formulir lalu pilih template cepat (Event, Oprek, Survei, Mode Pemilu, atau Form Kosong). Tambahkan pertanyaan teks, pilihan ganda, dropdown, hingga unggah file.',
                    ],
                    [
                        'role' => 'Pengurus & PEMTEK',
                        'title' => 'Atur Jadwal, Kuota & Tautan Proker',
                        'detail' => 'Di tab Pengaturan, tentukan jadwal buka-tutup (WIB), batas kuota, banner header, dan tema warna. Jika ditautkan ke Program Kerja, pengajuan masuk antrean ACC PEMTEK sebelum tayang otomatis di /proker.',
                    ],
                    [
                        'role' => 'Pembuat Form',
                        'title' => 'Bagikan Tautan Publik /f/{slug}',
                        'detail' => 'Gunakan alamat tautan ringkas yang mudah diingat. Anda juga dapat menautkan sinkronisasi Google Sheets bila tim membutuhkannya.',
                    ],
                    [
                        'role' => 'Pembuat Form',
                        'title' => 'Pantau Respon & Ekspor Data',
                        'detail' => 'Buka halaman Respon untuk melihat grafik ringkasan, mengunduh lampiran file responden secara aman, atau ekspor CSV / Excel / JSON / salin tabel.',
                    ],
                ],
                'important_notes' => [
                    'File unggahan responden bersifat privat dan hanya bisa diakses pengelola formulir terkait.',
                    'Menghapus formulir akan turut membersihkan seluruh file lampiran respon terkait secara aman.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah formulir biasa (non-proker) butuh ACC PEMTEK?',
                        'a' => 'Tidak. Formulir mandiri langsung aktif dan bisa dibagikan melalui /f/{slug}. ACC PEMTEK hanya berlaku saat formulir ditautkan agar tampil di halaman publik /proker.',
                    ],
                ],
                'related' => ['kelola-proker-4-tab', 'pemilu-tps-kiosk', 'e-sertifikat-dinamis'],
            ],
            [
                'slug' => 'e-sertifikat-dinamis',
                'category' => 'layanan',
                'section' => 'sertifikat',
                'title' => 'E-Sertifikat: Template & Distribusi',
                'short_description' => 'Unggah template 2000 x 1414 px, atur posisi teks, terbitkan lewat 4 jalur cepat, dan bagikan ke /sertifikat.',
                'reading_time' => '4 menit baca',
                'roles' => ['PDD', 'BPH Proker', 'BPH Umum', 'PEMTEK'],
                'restricted' => false,
                'walkthrough_id' => 'certificates',
                'action_route' => 'dashboard.admin.certificates.index',
                'action_label' => 'Buka E-Sertifikat',
                'keywords' => ['sertifikat', 'e-sertifikat', 'canvas', 'html5', 'template', '2000', '1414', 'pdf', 'png', 'tarik panitia', 'impor massal'],
                'intro' => [
                    'Modul E-Sertifikat mencetak file PNG dan PDF langsung di browser penerima dari satu gambar template dan data nama penerima, sehingga penerbitan massal berlangsung cepat dan hemat ruang penyimpanan.',
                ],
                'prerequisites' => [
                    ['role' => 'BPH Umum, PEMTEK & Admin', 'access' => 'Akses penuh seluruh template dan penerbitan sertifikat.'],
                    ['role' => 'BPH Proker', 'access' => 'Dapat mengelola template dan menerbitkan sertifikat khusus untuk program kerja yang dipimpinnya.'],
                ],
                'steps' => [
                    [
                        'role' => 'PDD & BPH',
                        'title' => 'Tab 1: Siapkan & Unggah Template 2000 x 1414 px',
                        'detail' => 'Gunakan patokan area aman transparan untuk membantu PDD mendesain background kosong ukuran 2000 x 1414 px (A4 Landscape, PNG/JPG maks 8 MB). Unggah lalu klik langsung pratinjau untuk memposisikan Nama, Peran, dan Nomor.',
                    ],
                    [
                        'role' => 'BPH / PEMTEK',
                        'title' => 'Tab 2: Terbitkan Sertifikat via 4 Jalur Cepat',
                        'detail' => 'Pilih jalur paling sesuai: (1) 1-Klik Tarik Panitia Proker, (2) 1-Klik Tarik Pengurus Periode (format Jabatan - Divisi), (3) Impor Massal CSV/teks, atau (4) Tambah Satuan (termasuk peserta eksternal tanpa NIM).',
                    ],
                    [
                        'role' => 'BPH / Penerima',
                        'title' => 'Tab 3: Distribusi & Portal Publik /sertifikat',
                        'detail' => 'Gunakan tombol Salin Link, hapus massal bila perlu, atau arahkan penerima ke /sertifikat untuk mengunduh PNG/PDF maupun mengirim salinan tautan ke email terdaftar.',
                    ],
                ],
                'important_notes' => [
                    'Demi privasi, alamat email penerima selalu disamarkan pada halaman publik /sertifikat dan pengiriman email hanya diizinkan ke email yang cocok dengan data terdaftar.',
                    'Setiap sertifikat memiliki tautan unduhan unik sehingga tidak bisa ditebak dari nomor urut.',
                    'Panitia Eksternal dapat langsung melihat dan mengunduh E-Sertifikat miliknya dari beranda portal /dashboard/panitia.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah desain background template bisa diganti setelah sertifikat diterbitkan?',
                        'a' => 'Bisa. Anda dapat mengganti gambar background template tanpa perlu menerbitkan ulang daftar penerima yang sudah ada.',
                    ],
                ],
                'related' => ['kelola-proker-4-tab', 'himatif-forms'],
            ],
            [
                'slug' => 'pemilu-tps-kiosk',
                'category' => 'layanan',
                'section' => 'pemilu',
                'title' => 'Pemilu HIMATIF: DPT, TPS & Bilik Suara',
                'short_description' => 'Validasi DPT mahasiswa TI aktif, token pemilih online H-1 jam, hingga operasi TPS dan Bilik Suara.',
                'reading_time' => '5 menit baca',
                'roles' => ['Panitia Pemilu', 'BPH Umum'],
                'restricted' => false,
                'walkthrough_id' => null,
                'action_route' => 'dashboard.admin.elections.index',
                'action_label' => 'Buka Panel Pemilu',
                'keywords' => ['pemilu', 'dpt', 'voting', 'token', 'tps', 'operator', 'kiosk', 'bilik suara', 'qr', 'online', 'offline'],
                'intro' => [
                    'Sistem Pemilu HIMATIF mendukung pemungutan suara hybrid (Online lewat token email dan Offline lewat Bilik Suara TPS) dengan validasi langsung terhadap data mahasiswa TI aktif.',
                ],
                'prerequisites' => [
                    ['role' => 'BPH Umum, BPH Proker Pemilu & Admin', 'access' => 'Kontrol penuh pemilu (aktivasi pemilu, publikasi hasil, edit jadwal, reset DPT).'],
                    ['role' => 'CO Divisi Pemilu', 'access' => 'Akses operasional kandidat, DPT, pengiriman token, serta panel TPS Operator & Bilik Suara.'],
                ],
                'steps' => [
                    [
                        'role' => 'PEMTEK / Panitia',
                        'title' => 'Mutakhirkan Data NIM Mahasiswa TI Aktif',
                        'detail' => 'Pastikan data NIM Checker mahasiswa TI berstatus Aktif (pola XX24101020XX) sudah diperbarui karena menjadi acuan validasi DPT.',
                    ],
                    [
                        'role' => 'Panitia Pemilu',
                        'title' => 'Konfirmasi Mode Pilih via HIMATIF Forms',
                        'detail' => 'Buat formulir memakai template Mode Pemilu yang ditautkan ke pemilu aktif. Responden otomatis masuk DPT (Online/Offline).',
                        'note' => 'Formulir publik tidak dapat menimpa mode pilih NIM yang sudah terdaftar di DPT; perubahan mode hanya dilakukan panitia di dashboard.',
                    ],
                    [
                        'role' => 'Sistem Otomatis',
                        'title' => 'Pengiriman Token Pemilih Online (H-1 Jam)',
                        'detail' => 'Sistem otomatis mengirim token email unik H-1 jam sebelum voting dimulai khusus untuk pemilih bermode Online.',
                    ],
                    [
                        'role' => 'TPS Operator',
                        'title' => 'Operasikan TPS Operator & Bilik Suara',
                        'detail' => 'Untuk pemilih Offline, cari atau scan NIM pada panel TPS Operator untuk membuka kunci Bilik Suara yang terhubung. Bilik otomatis terkunci kembali saat pemilih selesai memilih atau di luar jam voting.',
                    ],
                ],
                'important_notes' => [
                    'Di luar jam voting (termasuk setelah voting berakhir), pencarian pemilih TPS dan layar Bilik Suara otomatis terkunci.',
                    'Pengumuman pemenang tampil otomatis 1 jam pasca voting; rincian perolehan angka tetap tertutup kecuali tombol publikasi hasil diaktifkan oleh BPH/Admin.',
                ],
                'faqs' => [
                    [
                        'q' => 'Bagaimana jika pemilih Online salah memilih mode dan ingin memilih Offline di TPS?',
                        'a' => 'Panitia Pemilu dapat mengubah mode pilih pemilih tersebut langsung dari menu Daftar Pemilih (DPT) menggunakan tombol ganti mode.',
                    ],
                ],
                'related' => ['himatif-forms', 'administrasi-sistem-pemtek'],
            ],
            [
                'slug' => 'ithings-marketplace',
                'category' => 'layanan',
                'section' => 'ithings',
                'title' => 'iThings: Batch PO, Pesanan & Rekap Produksi',
                'short_description' => 'Kelola katalog produk, batch Pre-Order, verifikasi bukti bayar, dan unduh rekap produksi CSV.',
                'reading_time' => '4 menit baca',
                'roles' => ['Panitia iThings', 'BPH Umum', 'PEMTEK'],
                'restricted' => false,
                'walkthrough_id' => null,
                'action_route' => 'dashboard.admin.ithings-orders.index',
                'action_label' => 'Buka Pesanan iThings',
                'keywords' => ['ithings', 'merchandise', 'po', 'batch', 'pesanan', 'order', 'bukti bayar', 'promo', 'rekap produksi'],
                'intro' => [
                    'iThings Marketplace mengelola penjualan merchandise resmi HIMATIF baik untuk produk Ready Stock maupun Pre-Order (Batch PO), lengkap dengan halaman pelacakan pesanan publik di /ithings/lacak.',
                ],
                'prerequisites' => [
                    ['role' => 'Panitia Proker iThings Aktif', 'access' => 'Mengelola kategori, produk, batch PO, dan memverifikasi pesanan.'],
                    ['role' => 'Admin, PEMTEK & BPH Umum', 'access' => 'Akses penuh termasuk pengelolaan kode promo dan pengaturan toko.'],
                ],
                'steps' => [
                    [
                        'role' => 'Panitia iThings',
                        'title' => 'Siapkan Kategori, Produk & Batch PO',
                        'detail' => 'Tambahkan produk lengkap dengan galeri foto, varian ukuran, dan status Ready Stock atau Pre-Order. Aktifkan Batch PO yang sedang berjalan.',
                    ],
                    [
                        'role' => 'Pembeli & Sistem',
                        'title' => 'Checkout Otomatis & Pelacakan Publik',
                        'detail' => 'Setiap checkout pembeli mengirim email konfirmasi pesanan serta kode pelacakan yang dapat dipantau di /ithings/lacak.',
                    ],
                    [
                        'role' => 'Panitia iThings',
                        'title' => 'Verifikasi Bukti Bayar & Perbarui Status',
                        'detail' => 'Buka detail pesanan untuk memeriksa bukti transfer secara privat, lalu ubah status pesanan (Diproses, Siap Diambil / Ambil Sendiri, Dikirim, atau Selesai).',
                    ],
                    [
                        'role' => 'Panitia iThings',
                        'title' => 'Unduh Rekap Produksi CSV',
                        'detail' => 'Setelah periode PO ditutup, ekspor Rekap Produksi CSV untuk memudahkan penyerahan rincian ukuran dan jumlah item ke vendor konveksi.',
                    ],
                ],
                'important_notes' => [
                    'Bukti pembayaran pembeli bersifat privat dan hanya dapat dibuka oleh panitia iThings atau pengelola berwenang.',
                    'Pengelolaan kode promo dibatasi khusus Admin, PEMTEK, dan BPH Umum.',
                ],
                'faqs' => [
                    [
                        'q' => 'Apakah pembeli bisa mengambil pesanan langsung di sekretariat tanpa kurir?',
                        'a' => 'Ya, sistem mendukung metode Ambil Sendiri selain pengiriman kurir wilayah Indonesia.',
                    ],
                ],
                'related' => ['kelola-proker-4-tab', 'himatif-forms'],
            ],
            [
                'slug' => 'administrasi-sistem-pemtek',
                'category' => 'sistem',
                'section' => null,
                'title' => 'Administrasi Sistem, PEMTEK & Pantauan Adopsi',
                'short_description' => 'Kelola periode, keanggotaan, NIM Checker, Short URL, Pantauan Adopsi, dan prosedur deploy cPanel.',
                'reading_time' => '5 menit baca',
                'roles' => ['PEMTEK', 'BPH Umum', 'Admin'],
                'restricted' => true,
                'walkthrough_id' => null,
                'action_route' => 'dashboard.adoption.index',
                'action_label' => 'Buka Pantauan Adopsi',
                'keywords' => ['pemtek', 'sistem', 'periode', 'divisi', 'keanggotaan', 'nim checker', 'short url', 'adopsi', 'cpanel', 'deploy', 'audit log'],
                'intro' => [
                    'Modul Administrasi Sistem dikhususkan bagi Divisi PEMTEK, BPH Umum, dan akun Admin darurat (break-glass) untuk menjaga integritas data organisasi, kesiapan adopsi pengurus, dan operasional infrastruktur.',
                ],
                'prerequisites' => [
                    ['role' => 'Anggota PEMTEK', 'access' => 'Operasional harian periode, keanggotaan, proker, NIM Checker, Short URL, dan Pantauan Adopsi.'],
                    ['role' => 'Kasubdiv PEMTEK, Kadiv MEDIATEK & Admin', 'access' => 'Aksi kritis & destruktif (impor massal, transfer periode, hapus data, ACC tautan form proker, Audit Log).'],
                ],
                'steps' => [
                    [
                        'role' => 'PEMTEK',
                        'title' => 'Kelola Periode, Divisi & Keanggotaan',
                        'detail' => 'Pisahkan tab Pengurus vs Panitia Eksternal saat mengelola anggota. Impor massal pengurus selalu membuat password acak aman (bukan NIM). Jangan pernah mengelola akun Admin lewat web UI.',
                    ],
                    [
                        'role' => 'PEMTEK & Medfo/Medsos',
                        'title' => 'Konten Web, Berita & Review Alumni',
                        'detail' => 'Kelola berita (mendukung impor .docx dan Google Docs), review alumni, serta site settings. Seluruh konten HTML otomatis melewati sanitasi HtmlSanitizer.',
                    ],
                    [
                        'role' => 'PEMTEK',
                        'title' => 'NIM Checker & Short URL',
                        'detail' => 'NIM Checker mendukung filter angkatan, update status instan via AJAX, aksi massal, dan tombol 1-klik PDDikti. Short URL (/s/{kode} atau custom path) mencatat jumlah klik otomatis.',
                    ],
                    [
                        'role' => 'PEMTEK & BPH Umum',
                        'title' => 'Pantauan Adopsi & Deploy Produksi cPanel',
                        'detail' => 'Gunakan Pantauan Adopsi saat rapat pleno untuk mengecek login, password NIM, kontak, dan status Notif Push HP pengurus. Deploy produksi dijalankan dari root project cPanel via bash scripts/deploy-cpanel.sh.',
                    ],
                ],
                'important_notes' => [
                    'Script deploy-cpanel.sh otomatis membuat backup MySQL (menyimpan 10 backup terbaru), menjaga handler PHP cPanel di public/.htaccess, menarik branch main, migrasi database, dan mengoptimalkan cache.',
                    'Jangan pernah menghapus folder repository di cPanel karena menyimpan .env, storage/app/public/, dan storage/backups/.',
                ],
                'faqs' => [
                    [
                        'q' => 'Kenapa akun Admin tidak muncul di daftar Keanggotaan?',
                        'a' => 'Akun Admin adalah akun darurat (break-glass) yang sengaja disembunyikan dari web UI agar tidak dapat diedit, diekspor, atau dinonaktifkan secara tidak sengaja.',
                    ],
                ],
                'related' => ['akun-pwa-notifikasi', 'himatif-forms', 'pemilu-tps-kiosk'],
            ],
        ];
    }
}
