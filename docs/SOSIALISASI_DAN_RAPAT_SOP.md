# Panduan Sosialisasi & Materi Rapat SOP — Portal HIMATIF UNEJ V2

Dokumen ini menjadi pegangan utama untuk memperkenalkan seluruh fitur Website & Portal HIMATIF V2 kepada pengurus, memimpin rapat penyelarasan SOP bersama **Humas (khususnya Medsos)**, **Medfo**, dan **BPH Umum**, serta menjaga adopsi sistem tetap konsisten di lapangan.

---

## 1. Katalog Master Seluruh Fitur (Website & Portal V2)

### A. Website Publik (Frontpage)

| No | Fitur | Route | Ringkasan Fungsi |
|---|---|---|---|
| 1 | Beranda | `/` | Profil HIMATIF, periode kabinet aktif, highlight proker & berita terbaru. |
| 2 | Tentang HIMATIF | `/tentang` | Sejarah, visi-misi, review alumni, dan konten dinamis dari Site Settings. |
| 3 | Divisi & Pengurus | `/pengurus` | Direktori pengurus per periode & divisi dengan foto resmi serta video profil *hover*. |
| 4 | Program Kerja | `/proker`, `/proker/{slug}` | Deskripsi, timeline, galeri, CP/IG/dokumen/sertifikat, badge `Buka` & kedua tombol `Daftar Sekarang` tersinkronisasi otomatis ke HIMATIF Forms aktif (cadangan link eksternal). |
| 5 | Berita / Blog | `/berita`, `/berita/{slug}` | Artikel dan informasi kegiatan per kategori (mendukung import dari `.docx` dan Google Docs di dashboard). |
| 6 | HIMATIF Forms | `/f/{slug}` | Formulir publik ala Google Forms: banner, warna tema, jadwal buka-tutup (WIB), kuota responden, anti-spam honeypot, upload lampiran ke disk privat, webhook Google Sheets, dan integrasi DPT Pemilu. |
| 7 | E-Sertifikat Dinamis | `/sertifikat` | Pencarian publik internal & eksternal (Nama, NIM, Instansi, Nomor, Judul), render PNG & pure-JS PDF langsung di browser, email ter-mask, unduh via `public_token`, kirim ke email terdaftar. |
| 8 | Pemilu HIMATIF | `/pemilu`, `/pemilu/vote`, `/pemilu/info` | Validasi NIM TI Aktif, countdown voting, auto-fill NIM & token dari link email (dibersihkan dari address bar), pengumuman pemenang otomatis 1 jam pasca voting (default angka rahasia 7 hari). |
| 9 | iThings Marketplace | `/ithings`, `/ithings/checkout`, `/ithings/lacak` | Katalog & galeri produk, variasi ukuran, Batch PO vs Ready Stock, kode promo, checkout + email konfirmasi pesanan, opsi Ambil Sendiri / pengiriman, upload bukti bayar privat, dan pelacakan pesanan. |
| 10 | NIM Checker & Short URL | `/nim-checker`, `/s/{kode}` | Pengecekan keaktifan mahasiswa TI serta pemendek tautan resmi organisasi dengan pencatatan klik. |

### B. Portal Internal Pengurus (`/dashboard`)

| No | Fitur | Route | Pengguna Utama | Ringkasan Fungsi |
|---|---|---|---|---|
| 1 | Login Kampus & Aktivasi | `/login`, `/dashboard/onboarding` | Semua Pengurus | Login wajib Google `@mail.unej.ac.id` atau NIM + Password (min. 8 karakter kombinasi), lupa/reset password, Onboarding Wizard wajib, dan Tur Interaktif *role-aware*. |
| 2 | Akun Saya | `/dashboard/akun` | Semua Pengurus | Edit kontak WA/IG, ubah password, putar ulang tur, dan unggah avatar internal (tidak mengubah foto PDH resmi di `/pengurus`). |
| 3 | Panduan Portal | `/dashboard/panduan` | Semua Pengurus | Buku saku *self-service* dengan kartu pintar *Mulai dari Tugas Anda*, 5-6 tab modul, accordion layanan, tombol salin SOP ke WA, dan deep-link dari tombol `? Cara Pakai`. |
| 4 | PWA & Web Push | Global Dashboard + `/dashboard/notifikasi` | Semua | Installable ke layar utama HP, lonceng notifikasi, **Pure-PHP Web Push (VAPID)**, dan pengingat otomatis (jam tenang 22.00-07.00 WIB). |
| 5 | Panel Plotting BPH | `/dashboard/plotting` | BPH Umum & PEMTEK | Atur window jadwal, kuota SIE internal/eksternal, toggle `Buka Panitia Eksternal`, tetapkan BPH Proker, tambah SIE kustom, finalisasi/reopen/reset. |
| 6 | Plotting Mandiri | `/dashboard/pengurus/plotting` | Pengurus Periode 1-2 | Lihat kuota & jobdesk SIE, pilih proker sesuai aturan pemerataan. (Otomatis disembunyikan untuk BPH Umum dan pengurus periode ke-3.) |
| 7 | Proker Saya (4 Tab) | `/dashboard/pengurus/prokers` | Panitia / CO / BPH Proker | Tab **Info & Pendaftaran**, **Kepanitiaan** (termasuk impor massal Panitia Eksternal), **Jobdesk** (per divisi & tahap, upload privat, review cepat CO `ACC Selesai`/`Minta Revisi`, impor CSV/Sheets/Tempel Cepat, transfer lintas periode), dan **Arsip** (6 slot inti + fleksibel). |
| 8 | Bank Referensi Arsip | `/dashboard/arsip-proker` | Pengurus (scoped) / BPH / PEMTEK | Referensi *read-only* lintas periode untuk arsip, jobdesk, dan susunan panitia periode sebelumnya. |
| 9 | Jadwal Rapat & Notulensi | `/dashboard/rapat` | Pengurus & Panitia Eksternal (scoped) | Jadwal rapat umum/proker, catat notulensi, dan reminder otomatis H-1 & 1 jam sebelum rapat. |
| 10 | Approval Publikasi (7 Tahap) | `/dashboard/publikasi-tiket` | CO Humas, Medsos, CO PDD, Medfo, Ketupel, BPH | Alur tiket Skrip -> Medsos -> Desain -> Medfo -> Ketupel -> BPH Umum -> Siap Tayang/Tayang, dengan reminder 6/24/48 jam. |
| 11 | Timeline Share (IG & WA) | `/dashboard/publikasi-timeline` | CO Humas, Medsos, BPH (pantau) | Booking jadwal upload maks. H-5 (WA Story per divisi, Feed, Story, Reels/TikTok), review eksklusif Medsos, sinkronisasi dua arah dengan Tiket 7 Tahap. |
| 12 | Form Builder & E-Sertifikat | `/dashboard/admin/forms`, `/dashboard/admin/certificates` | BPH Proker (scoped), BPH Umum, PEMTEK | Form 3-tab + ekspor CSV/Excel/JSON/TSV + webhook Sheets; E-Sertifikat HTML5 Canvas + patokan PDD `2000 x 1414 px` + 1-klik tarik Panitia Proker / Pengurus Periode. |
| 13 | Pemilu (TPS & Kiosk) & iThings | `/dashboard/admin/elections`, `/dashboard/admin/ithings-orders` | Panitia Pemilu / Panitia iThings / BPH | Pemilu: DPT TI Aktif, token H-1 jam, TPS Operator + QR Fast-Lane, Bilik Kiosk auto-lock. iThings: produk, Batch PO, promo (khusus Admin/PEMTEK/BPH), bukti bayar privat, rekap produksi CSV. |
| 14 | Manajemen Sistem & Adopsi | `/dashboard/admin/*`, `/dashboard/adopsi` | PEMTEK (BPH lihat adopsi) | Periode (auto-expire >3 periode), Divisi, Keanggotaan (tab Pengurus vs Panitia Eksternal + bulk import password acak), Master Proker, NIM Checker (AJAX + PDDikti), Short URL, Site Settings, Review Alumni, dan Pantauan Adopsi (+ indikator **Notif Push HP**). |

### C. Portal Terisolasi Panitia Eksternal (`/dashboard/panitia`)

- Terdiri dari 4 menu ringkas khusus panitia non-pengurus: **Beranda**, **Proker Saya**, **Jadwal Rapat**, dan **Akun Saya**.
- Auto-provisioning akun `<NIM>@mail.unej.ac.id` (login Google UNEJ atau password), selalu dikunci di level `Anggota` SIE (dilarang di BPH Proker).
- Menampilkan badge merah **`Perlu Revisi CO`**, upload & download lampiran jobdesk privat khusus divisi sendiri, tombol **`Cara Pakai Portal`**, dan kartu **`E-Sertifikat Saya`** (PNG/PDF).
- Otomatis terkunci dan logout begitu seluruh proker yang diikuti berstatus nonaktif.

### D. Automasi & Keamanan Inti

- **Scheduler otomatis** (`schedule:run` per menit di cPanel): kirim token Pemilu Online H-1 jam, reminder terpadu (Publikasi 6/24/48 jam, Rapat H-1/1 jam, Deadline Jobdesk, Penutupan Plotting dengan jam tenang 22.00-07.00 WIB), dan sinkronisasi periode tahunan (`periods:sync-current`).
- **Penyimpanan privat (`storage/app/private`)**: bukti bayar iThings, lampiran submission jobdesk, dan file upload responden HIMATIF Forms hanya disajikan lewat controller download berotorisasi (`X-Content-Type-Options: nosniff`).
- **Akun darurat (*break-glass*)**: Role `Admin` tidak ditampilkan atau dikelola lewat UI `UserController`.

---

## 2. Strategi Sosialisasi 2 Gelombang

### Gelombang 1 — Briefing *Key People* (15-20 Menit)
Peserta: **BPH Umum, Kadiv/Kasubdiv, Tim Medsos, Tim Medfo, dan PEMTEK** (sekitar 10-15 orang).
Tujuan: Memahami alur pengawasan & review agar mereka menjadi mentor di divisinya masing-masing.

### Gelombang 2 — *Live Onboarding* di Rapat Pleno (15 Menit)
Tampilkan halaman **`/dashboard/adopsi`** di proyektor secara *real-time* sambil seluruh pengurus mempraktikkan langsung di HP:

| Menit | Agenda | Output Nyata |
|---|---|---|
| 00-02 | Kenapa pindah ke Portal V2 (1 pintu dokumen, anti-tenggelam di WA, notifikasi otomatis, arsip lintas periode) | Semua pengurus paham manfaat utamanya |
| 02-07 | Praktik langsung di HP: buka portal -> Login Google `@mail.unej.ac.id` -> Aktivasi password NIM -> lengkapi WA/IG | Kolom **Sudah Login**, **Onboarding**, & **Password NIM** naik di proyektor |
| 07-10 | Install PWA ke layar utama HP & aktifkan banner **Notifikasi Push** (ingatkan pengguna Brave & Safari iOS) | Kolom **Notif Push HP** naik di proyektor |
| 10-13 | Demo cepat 1 alur saja sesuai momen terdekat (misal: **Plotting Proker** + tombol `? Cara Pakai` & menu **Panduan**) | Pengurus tahu di mana mencari bantuan sendiri |
| 13-15 | Sesi kendala teknis cepat (login gagal / email belum terdaftar / notifikasi diblokir) | Semua pengurus siap jalan |

### Jadwal Rollout Fitur (*Just-in-Time*)
- **Minggu 1 (Semua Pengurus)**: Login Kampus, Install PWA + Notif Push, dan Plotting Proker.
- **Saat Proker Mulai (Ketupel & CO)**: Kelola Proker 4 Tab, Jobdesk, Upload Privat, Review CO, Panitia Eksternal, Arsip, dan Jadwal Rapat.
- **Saat Persiapan Publikasi (CO Humas, CO PDD, Medsos, Medfo, BPH)**: Approval Publikasi 7 Tahap & Timeline Share (IG & WA).
- **Menjelang Event / Pemilu / iThings (Panitia Terkait)**: HIMATIF Forms, E-Sertifikat Dinamis, Pemilu TPS/Kiosk, dan iThings Marketplace.

---

## 3. Materi Khusus Rapat SOP Humas & Medsos

### A. Peta Wewenang Publikasi

| Peran | Wewenang di Tiket 7 Tahap (`/dashboard/publikasi-tiket`) | Wewenang di Timeline Share (`/dashboard/publikasi-timeline`) |
|---|---|---|
| **Anggota Biasa (non-CO)** | Tidak punya akses membuat tiket, mengajukan, atau menandai tayang | Tidak punya akses mengajukan jadwal |
| **CO Humas Proker** | Membuat tiket & mengirim/revisi skrip (Tahap 1); menandai `Sudah Tayang` (Tahap 7) | Mengajukan jadwal upload (maks. H-5), revisi jadwal, reminder hari-H |
| **Tim Medsos** | Review, ACC, atau minta revisi skrip (Tahap 2); menandai `Sudah Tayang` (Tahap 7) | **Reviewer eksklusif** ACC / Minta Revisi jadwal IG & WA Story |
| **CO PDD Proker** | Setor & revisi link desain Canva/Figma/Drive (Tahap 3) | Tidak mengelola booking jadwal |
| **Tim Medfo** | Review, ACC, atau minta revisi visual & brand guideline (Tahap 4) | Tidak mereview jadwal Timeline Share |
| **Ketupel / BPH Proker** | Dapat membuat tiket; mengajukan desain lolos Medfo ke BPH Umum (Tahap 5); menandai tayang (CO/BPH sesuai izin) | Memantau & membantu koordinasi jadwal proker |
| **BPH Umum** | Memberikan ACC final (Tahap 6) agar status menjadi `Siap Tayang` | **Mode Pantau (*read-only*)** |

### B. SOP 1 — Approval Publikasi 7 Tahap

1. **Tahap 1 (Skrip - CO Humas Proker)**: Buat tiket di `/dashboard/publikasi-tiket`, pilih proker, isi judul konten, draft skrip/caption (atau link dokumen), lalu kirim ke Medsos.
2. **Tahap 2 (Review Medsos)**: Tim Medsos memeriksa kesesuaian pesan, ejaan, CTA, dan tautan penting. Pilih **ACC** (lanjut ke CO PDD) atau **Minta Revisi** (kembali ke CO Humas beserta catatan).
3. **Tahap 3 (Desain - CO PDD Proker)**: Setelah skrip ACC, CO PDD menyetor link Canva/Figma/Google Drive desain sesuai skrip yang telah disetujui.
4. **Tahap 4 (Review Medfo)**: Tim Medfo mengecek kualitas visual, resolusi, dan brand guideline HIMATIF. Pilih **ACC** atau **Minta Revisi**.
5. **Tahap 5 (Pengajuan Ketupel)**: Ketua Pelaksana/BPH Proker memeriksa kesiapan akhir lalu mengajukan ke BPH Umum.
6. **Tahap 6 (Review Final BPH Umum)**: BPH Umum memberikan ACC final sehingga status tiket berubah menjadi **Siap Tayang**.
7. **Tahap 7 (Tayang)**: Konten diunggah sesuai jadwal di Timeline Share, lalu CO atau Medsos menandai tiket **Sudah Tayang** (dengan link unggahan bila ada).

**Aturan Reminder Otomatis:**
- **6 jam** tanpa tindakan di suatu tahap: reminder pertama ke peninjau tahap tersebut.
- **24 jam**: reminder kedua.
- **48 jam**: eskalasi ke jenjang koordinasi terkait.
- **Jam tenang**: 22.00-07.00 WIB (notifikasi ditahan hingga pagi).

### C. SOP 2 — Timeline Share (Instagram & WhatsApp Story)

1. **Kewajiban Booking H-5**: Seluruh jadwal upload wajib diajukan di `/dashboard/publikasi-timeline` maksimal **H-5** sebelum tanggal upload untuk mencegah bentrokan antar proker.
2. **Cakupan Kanal**:
   - **Instagram**: `Feed`, `Story`, `Reels / TikTok`.
   - **Share Story WhatsApp**: mengikuti pembagian divisi resmi (`BPH`, `LITBANG`, `PSDM`, `HUMAS`, `MEDIATEK`).
3. **Review Eksklusif Medsos**: Persetujuan atau permintaan revisi tanggal upload hanya dilakukan oleh **Tim Medsos**. BPH Umum memantau secara *read-only*.
4. **Jam Konsultasi**: Diskusi konten bersama Tim Medsos dibatasi pukul **07.00-21.00 WIB**.
5. **Hari-H Upload**: **CO Humas Proker** wajib mengirimkan reminder kepada Tim Medsos sesuai jadwal yang telah di-ACC.
6. **Sinkronisasi Dua Arah**: Tautkan jadwal ke **Tiket Approval 7 Tahap** sehingga caption dan desain final yang sudah ACC dapat langsung dilihat, disalin, dan dipantau status tayangnya dari halaman Timeline Share.

### D. SOP 3 — Pendukung Publikasi Lainnya

- **Berita Website (`/berita`)**: Pengelolaan dilakukan oleh Medsos/Medfo/BPH Umum melalui `/dashboard/admin/posts` (mendukung impor cepat dari Word `.docx` atau Google Docs).
- **Short URL (`/s/{kode}`)**: Gunakan pemendek tautan resmi HIMATIF (`/dashboard/admin/short-urls`) agar link di caption IG/WA rapi dan jumlah klik terpantau.
- **Prinsip Anti-Bypass WA**: Permintaan ACC konten atau booking tanggal lewat chat pribadi WA (tanpa tiket/jadwal di Portal) **tidak diproses**, kecuali kondisi darurat yang disetujui BPH Umum dan tetap dicatat menyusul di Portal.

### E. Daftar Keputusan yang Perlu Diketok Saat Rapat Humas & Medsos

- [ ] Tanggal efektif pemberlakuan wajib Tiket 7 Tahap & Timeline Share (tidak menerima ACC via chat pribadi WA).
- [ ] Penetapan batas toleransi untuk pengajuan mendadak `< H-5` (siapa yang berwenang memberi dispensasi darurat).
- [ ] Kesepakatan SLA internal review tiap tahap (target ideal < 6 jam / maks. 24 jam sebelum reminder otomatis aktif).
- [ ] Konfirmasi rotasi/pembagian PIC harian Tim Medsos untuk memantau **Timeline Share** dan reminder hari-H dari CO Humas.
- [ ] Konfirmasi format standar caption & hashtag yang disetujui (agar CO Humas menulis rapi sejak Tahap 1).
- [ ] Kesepakatan siapa yang menandai **Sudah Tayang** untuk unggahan IG (Medsos) vs WA Story (CO Humas/Medsos).
- [ ] Jadwal simulasi 1 tiket dummy bersama perwakilan CO Humas & CO PDD dari proker terdekat.

---

## 4. Template Pesan Broadcast WhatsApp Siap Pakai

### Template 1 — Aktivasi Akun Pengurus (Pra-Pleno / Saat Pleno)

```text
Halo teman-teman Pengurus HIMATIF!

Mulai periode ini seluruh koordinasi internal (Plotting, Jobdesk, Arsip, Rapat, hingga Approval Publikasi) terpusat di Portal HIMATIF V2.

Langkah aktivasi akun (2 menit):
1. Buka: https://v2.himatifunej.my.id/login
2. Klik "Masuk dengan Google" menggunakan email kampus (<NIM>@mail.unej.ac.id)
3. Lengkapi Aktivasi Akun & buat password pribadi (min. 8 karakter: huruf besar, kecil, angka)
4. Install app ke layar utama HP & klik "Aktifkan Notifikasi" di banner atas dashboard (pengguna Brave: aktifkan dulu Google services for push messaging di Settings)

Bingung cara pakainya? Cek menu "Panduan" di sidebar atau klik tombol "Cara Pakai" di tiap halaman.
Jika email/divisi belum sesuai, silakan lapor ke PEMTEK. Terima kasih!
```

### Template 2 — Pembukaan Plotting Proker

```text
PENGUMUMAN: PLOTTING PROKER TELAH DIBUKA

Halo pengurus periode 1 & 2, pemilihan SIE kepanitiaan sudah dibuka di Portal HIMATIF:
1. Buka menu "Plotting Proker"
2. Baca gambaran proker, sisa kuota, dan daftar tupoksi tiap SIE
3. Klik "Pilih SIE" sesuai minat & batas pemerataan sebelum jadwal ditutup

Batas akhir: [ISI TANGGAL & JAM WIB]
Panduan singkat tersedia di tombol "Cara Pakai" pada halaman Plotting.
```

### Template 3 — Pengingat SOP untuk CO Humas & CO PDD Proker

```text
Halo CO Humas & CO PDD Proker!

Sesuai hasil rapat SOP Publikasi & Medsos, mulai [ISI TANGGAL] seluruh pengajuan konten wajib melalui Portal HIMATIF:

1. Tiket 7 Tahap (Menu Approval Publikasi)
   CO Humas (Skrip) -> Medsos -> CO PDD (Desain) -> Medfo -> Ketupel -> BPH Umum -> Tayang
2. Timeline Share IG & WA (Menu Timeline Share)
   Wajib diajukan CO Humas maksimal H-5 sebelum tanggal upload. Review jadwal khusus oleh Tim Medsos.
3. Jam konsultasi Medsos: 07.00 - 21.00 WIB. Saat hari-H, CO Humas kirim reminder ke Medsos sesuai jadwal ACC.

Ringkasan lengkap & alur tiap peran tersedia di menu Panduan -> tab "4. Publikasi & Timeline".
```

---

## 5. Outline 4 Video Tutorial Singkat (60-90 Detik / Video)

Rekam layar HP/laptop sederhana tanpa edit rumit, unggah ke Google Drive atau YouTube Unlisted, lalu bagikan di grup pengurus:

1. **Video 1 (60 detik) — Login, Aktivasi, Install PWA & Web Push**: Dari `/login` -> Google Kampus -> set password -> install ke layar utama -> izinkan notifikasi push.
2. **Video 2 (60 detik) — Plotting & Kumpul Jobdesk**: Pilih SIE -> buka `Proker Saya` -> setor link/file privat -> contoh CO klik `ACC Selesai` / `Minta Revisi`.
3. **Video 3 (90 detik) — Approval Publikasi 7 Tahap & Timeline Share**: Buat tiket skrip (CO Humas) -> ACC Medsos -> setor desain (CO PDD) -> tautkan ke jadwal H-5 di Timeline Share.
4. **Video 4 (90 detik) — HIMATIF Forms & E-Sertifikat Dinamis**: Buat form & tautkan ke proker (cek tombol `Daftar Sekarang` di `/proker`) -> unggah template `2000 x 1414 px` -> 1-klik tarik panitia proker.
