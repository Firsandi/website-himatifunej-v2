# Dokumentasi Serah Terima Teknis — Portal HIMATIF UNEJ V2 (PEMTEK)

Dokumen ini menjadi panduan operasional bagi Divisi **Pengembangan Teknologi (PEMTEK)** dan **Media & Teknologi (MEDIATEK)** untuk mengelola, mendeploy, dan merawat Portal HIMATIF V2 lintas periode kepengurusan.

> **Dokumen Pakem Terkait**:
> - Arsitektur Teknis & Peta Domain: [ARCHITECTURE.md](./ARCHITECTURE.md)
> - Standar UI/UX Clean Minimalist: [DESIGN_SYSTEM.md](./DESIGN_SYSTEM.md)
> - Standar Keamanan & Otorisasi: [SECURITY_AND_COMPLIANCE.md](./SECURITY_AND_COMPLIANCE.md)
> - Sosialisasi Pengurus & SOP Humas/Medsos: [SOSIALISASI_DAN_RAPAT_SOP.md](./SOSIALISASI_DAN_RAPAT_SOP.md)

---

## 1. Ringkasan Teknologi
- **Backend**: Laravel 13 (PHP 8.3+ di cPanel / PHP 8.5 di Docker lokal)
- **Frontend**: Blade + Tailwind CSS v4 + Alpine.js + Vite (aset `public/build/` ikut ter-commit agar tidak perlu Node.js di cPanel)
- **Database**: MySQL 8
- **PWA & Notifikasi**: `public/manifest.webmanifest` + `public/sw.js` + ikon `public/img/pwa-*.png` (installable dari `/login` maupun `/dashboard/...` di HTTPS) + **Pure-PHP Web Push Notifications (VAPID)**.
- **E-Sertifikat Client-Side**: Render PNG & pure-JS PDF langsung di browser via HTML5 Canvas (tanpa ketergantungan `gd`/`imagick` di server).
- **Penyimpanan File**: Aset publik di `storage/app/public/`; file sensitif (bukti bayar iThings, lampiran submission jobdesk, upload file responden HIMATIF Forms) di disk privat `storage/app/private/` dengan controller download berotorisasi.
- **Hosting Produksi**: ArenHost cPanel (`https://v2.himatifunej.my.id`, path repo: `~/repositories/website-himatifunej-v2`)

---

## 2. Peta Peran & Hak Akses (Role & Tupoksi)

| Peran / Divisi | Akses Utama |
|---|---|
| **Admin** (`role = admin`) | Akun darurat (*break-glass*) dengan akses penuh seluruh sistem (tidak dikelola lewat UI `UserController`). |
| **Divisi PEMTEK** (Kasubdiv & Anggota `pengembangan-teknologi`) + **Kadiv MEDIATEK** | Gate `manage-system`: Keanggotaan (tab Pengurus vs Panitia Eksternal + Import Massal), Periode, Divisi, Master Proker, Data NIM, Pengaturan Situs, Publikasi, Form, E-Sertifikat, Short URL, Pantauan Adopsi. |
| **BPH Inti** (Ketum, Sekre, Bendahara) | Semua akses BPH Umum ditambah wewenang **ACC Final & Rollback ACC** pada Approval Publikasi. |
| **BPH Umum** (Kadiv, Kasubdiv) | Panel Plotting BPH (termasuk toggle `Buka Panitia Eksternal`), Feedback & React **Aman** pada Approval Publikasi, Pantauan Adopsi, Lihat Profil Pengurus lain, Pemilu Full, iThings, Publikasi. Menu pilih SIE mandiri otomatis disembunyikan. |
| **Subdivisi Medsos** (`media-sosial`) | Review & ACC/Revisi skrip publikasi (Tahap 2), review khusus **Timeline Share (IG & WA)**, Publikasi & Berita, Short URL. |
| **Subdivisi Medfo** (`media-informasi`) | Review & ACC/Revisi visual desain publikasi (Tahap 4), Publikasi & Berita, Short URL. |
| **Panitia Pemilu** (`manage-pemilu` / `manage-pemilu-full`) | BPH Proker Pemilu & Admin/BPH Umum memegang kontrol penuh (`manage-pemilu-full`); CO Divisi Pemilu mengelola operasional DPT, kandidat, TPS Operator, dan Bilik Kiosk. |
| **Panitia iThings** (`manage-ithings`) | Admin, PEMTEK, BPH Umum, dan panitia resmi proker iThings aktif mengelola katalog, Batch PO, promo, pesanan, bukti bayar privat, dan rekap produksi. |
| **BPH Proker / Ketupel** | Kelola Proker (Info, Kepanitiaan + Panitia Eksternal, Jobdesk, Arsip), Form & E-Sertifikat proker sendiri, Pengajuan desain lolos Medfo ke BPH Umum (Tahap 5). |
| **CO Divisi Proker** | Kelola & review Jobdesk divisinya (`ACC Selesai` / `Minta Revisi`); **CO Humas** mengajukan skrip ke Medsos (Tahap 1) & jadwal **Timeline Share (IG & WA)**; **CO PDD** mengkonsulkan desain ke Medfo (Tahap 3). |
| **Pengurus Periode 1–2** | Plotting Proker mandiri, Proker Saya, Jobdesk, Akun Saya, Panduan Portal. |
| **Pengurus Periode ke-3** | Tidak ikut plotting kepanitiaan; menu plotting mandiri disembunyikan otomatis. |
| **Panitia Eksternal** (`role = external`) | Portal terisolasi 4 menu di `/dashboard/panitia` (proker aktif yang diikuti, kumpul & unduh lampiran jobdesk divisi sendiri, badge `Perlu Revisi CO`, rapat proker, kartu `E-Sertifikat Saya`). |

### Aturan Login & Akun
- Pengurus wajib login menggunakan **Google Email Kampus (`<NIM>@mail.unej.ac.id`)** atau **NIM + Password** (email pribadi ditolak).
- Password pribadi wajib minimal **8 karakter kombinasi** (huruf besar, huruf kecil, angka).
- Avatar di menu **Akun Saya** disimpan pada kolom `users.avatar` (khusus internal dashboard) dan **tidak mengubah** `users.photo` / `users.profile_video` resmi di halaman publik `/pengurus`.

---

## 3. SOP Deploy & Backup di cPanel (1 Perintah)

Setiap kali ada pembaruan di branch `main`, jalankan script aman ini di Terminal cPanel:

```bash
cd ~/repositories/website-himatifunej-v2
bash scripts/deploy-cpanel.sh
```

Script otomatis melakukan:
1. **Backup MySQL** ke `storage/backups/db-*.sql.gz` (otomatis menyimpan 10 backup terakhir).
2. Menjaga blok handler PHP 8.3 (`ea-php83`) di `public/.htaccess` agar tidak tertimpa saat `git pull`.
3. `git pull origin main` → `migrate --force` → `optimize:clear` → `optimize`.

> **Catatan Penyimpanan Privat**: Jangan pernah menghapus folder repo maupun `storage/app/private/` di cPanel karena menyimpan bukti pembayaran iThings, lampiran submission jobdesk, dan upload file responden HIMATIF Forms. File lama yang masih berada di `storage/app/public/` tetap didukung lewat fallback otomatis.

---

## 4. Konfigurasi Wajib di cPanel

### A. `.env` Produksi
Pastikan variabel berikut terisi benar di `.env` cPanel:
```env
APP_URL=https://v2.himatifunej.my.id
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://v2.himatifunej.my.id/auth/google/callback
```

### B. Cron Job (Untuk Reminder 6/24/48 Jam, Scheduler Pemilu & Backup Harian B2)
Di **cPanel → Cron Jobs**, pasang 1 jadwal **Once Per Minute (`* * * * *`)**:
```bash
/usr/local/bin/ea-php83 /home/himatif1/repositories/website-himatifunej-v2/artisan schedule:run >> /dev/null 2>&1
```

> **Alias Terminal cPanel (Disarankan, cukup jalankan sekali)**:
> Agar perintah `php`, `composer`, `b2backup`, dan `b2restore` langsung memakai PHP 8.3 di Terminal cPanel tanpa mengetik path panjang:
> ```bash
> cat << 'EOF' >> ~/.bashrc
> alias php="/usr/local/bin/ea-php83"
> alias composer="/usr/local/bin/ea-php83 $(which composer)"
> alias b2backup="/usr/local/bin/ea-php83 /home/himatif1/repositories/website-himatifunej-v2/artisan backup:b2"
> alias b2restore="/usr/local/bin/ea-php83 /home/himatif1/repositories/website-himatifunej-v2/artisan backup:b2-restore"
> EOF
> source ~/.bashrc
> ```
> Setelah itu di Terminal cPanel cukup ketik `b2backup --test`, `b2backup`, `b2restore --list`, `b2restore --db=latest`, atau `b2restore --files=all`.

### C. Backup Off-site Backblaze B2 (Setup, Pengambilan & Restore)
Website menggunakan **Backblaze B2** (Private Bucket, free tier 10 GB tanpa kartu kredit, region disarankan `US West`) untuk backup otomatis harian pukul **02:30 WIB** melalui cron `schedule:run` (aktif otomatis selama variabel `B2_*` terisi di `.env`):

```env
FILESYSTEM_PRIVATE_DISK=local

B2_KEY_ID=...
B2_APPLICATION_KEY=...
B2_REGION=us-west-004
B2_BUCKET=nama-bucket-private
B2_ENDPOINT=https://s3.us-west-004.backblazeb2.com
B2_USE_PATH_STYLE_ENDPOINT=true
B2_BACKUP_PREFIX=backups
B2_BACKUP_RETENTION_DAYS=14
```

- **Struktur folder di bucket B2**:
  - `backups/db/` → dump database MySQL (`.sql.gz`, otomatis hapus file lebih tua dari `B2_BACKUP_RETENTION_DAYS` hari; di cPanel hanya dipertahankan 2 file terbaru).
  - `backups/storage/public/` → sinkronisasi *incremental* seluruh foto/media publik (`storage/app/public/`).
  - `backups/storage/private/` → sinkronisasi *incremental* seluruh lampiran privat (`storage/app/private/`).
  - `backups/archives/` → file arsip `.tar.gz` cPanel jika diunggah lewat `--archive=... --delete-local`.
- **Lifecycle Bucket**: Di dashboard Backblaze → *Buckets → Lifecycle Settings*, pilih **Keep only the last version of the file** agar versi file lama tidak menumpuk kuota gratis 10 GB.
- **Saklar Lampiran Privat**: Secara default lampiran privat disimpan di disk `local`. Jika ingin upload baru (jobdesk, HIMATIF Forms, bukti bayar iThings) langsung disimpan di Backblaze B2, ubah `FILESYSTEM_PRIVATE_DISK=b2` di `.env` lalu `optimize:clear` (file lama di `local`/`public` tetap terbaca lewat fallback otomatis).

#### Cara Mengambil / Restore Backup dari Backblaze B2
1. **Via Command `backup:b2-restore` di Terminal cPanel (Paling Cepat & Aman)**:
   - Lihat daftar backup DB, arsip, dan jumlah file di B2:
     ```bash
     /usr/local/bin/ea-php83 artisan backup:b2-restore --list
     # (atau cukup: b2restore --list jika alias sudah dipasang)
     ```
   - Unduh backup database terbaru ke `storage/backups/restored-*.sql.gz`:
     ```bash
     /usr/local/bin/ea-php83 artisan backup:b2-restore --db=latest
     ```
     Lalu impor ke MySQL cPanel (atau via phpMyAdmin):
     ```bash
     gunzip < storage/backups/restored-db-xxx.sql.gz | mysql -u <DB_USER> -p <DB_DATABASE>
     ```
   - Pulihkan file upload `storage/app/` secara streaming (otomatis melewati file yang sudah ada di cPanel kecuali ditambah `--overwrite`):
     ```bash
     /usr/local/bin/ea-php83 artisan backup:b2-restore --files=all
     # Bisa juga parsial: --files=public atau --files=private
     ```
   - Unduh arsip `.tar.gz` tertentu dari `backups/archives/`:
     ```bash
     /usr/local/bin/ea-php83 artisan backup:b2-restore --archive=nama-backup.tar.gz
     ```
2. **Via Web Dashboard Backblaze (Alternatif untuk unduh satuan ke laptop)**:
   - Login ke Backblaze → **Buckets → Browse Files** → buka `backups/db/`, `backups/storage/public/`, atau `backups/storage/private/` → pilih file → klik **Download**.

---

## 5. Daftar Perintah Artisan Penting

| Perintah | Kegunaan |
|---|---|
| `ea-php83 artisan mail:test <email>` | Uji koneksi SMTP cPanel secara instan. |
| `ea-php83 artisan notifications:send-reminders` | Jalankan pengecekan reminder terpadu (Publikasi 6/24/48 jam, Rapat, Jobdesk, Plotting) secara manual (`--force` untuk mengabaikan jam tenang 22.00-07.00 WIB). |
| `ea-php83 artisan elections:dispatch-online-tokens` | Kirim token email otomatis H-1 jam khusus pemilih Pemilu mode `Online`. |
| `ea-php83 artisan webpush:vapid` | Generate pasangan VAPID keys opsional untuk Web Push PWA (tanpa isi `.env`, keys otomatis dibuat terenkripsi di DB). |
| `ea-php83 artisan periods:sync-current` | Sinkronkan periode tahun berjalan & nonaktifkan pengurus >3 periode. |
| `ea-php83 artisan backup:b2 --test` | Uji koneksi tulis/hapus ke Backblaze B2. |
| `ea-php83 artisan backup:b2` | Backup DB (`.sql.gz`) + sync incremental `storage/app/public` & `storage/app/private` ke Backblaze B2 (otomatis jalan harian 02:30 jika `B2_*` terisi). |
| `ea-php83 artisan backup:b2 --archive=<path> --delete-local` | Unggah file arsip `.tar.gz` cPanel ke `backups/archives/` di B2 via stream lalu hapus lokal setelah terverifikasi. |
| `ea-php83 artisan backup:b2-restore --list` | Lihat daftar backup DB, arsip, & file di Backblaze B2 (mendukung `--db=latest`, `--files=all\|public\|private`, `--archive=<file>`). |
| `ea-php83 artisan db:seed --class=QaDummyAccountsSeeder --force` | Buat 2 akun dummy QA untuk pengujian fungsional. |
| `ea-php83 artisan qa:cleanup-dummies` | Hapus bersih 2 akun dummy QA sebelum rilis publik. |

---

## 6. Checklist Wajib Sebelum Rilis ke Seluruh Pengurus
- [ ] Uji SMTP dengan `ea-php83 artisan mail:test <nim>@mail.unej.ac.id` dan pastikan email masuk.
- [ ] Ganti password default akun `admin@himatif.id` dengan password kuat.
- [ ] Hapus 2 akun dummy QA dengan `ea-php83 artisan qa:cleanup-dummies`.
- [ ] Pastikan Cron Job `schedule:run` aktif di cPanel.
- [ ] Pastikan `storage/backups/` memiliki minimal 1 backup database terbaru.

---

## 7. Runbook Pergantian Periode Kepengurusan Tahunan

Ikuti urutan langkah berikut setiap awal kepengurusan baru agar data historis, masa jabatan 3 periode, dan plotting proker tetap rapi:

1. **Pastikan Arsip Periode Lama Lengkap**:
   - Minta BPH Proker periode sebelumnya melengkapi 6 slot arsip inti (Proposal, RAB, LPJ, Notulensi, Dokumentasi, Sertifikat) pada tiap proker sehingga bisa diakses lewat Bank Referensi Arsip (`/dashboard/arsip-proker`).
2. **Buat & Aktifkan Periode Baru**:
   - Buka **Organisasi -> Periode** (`/dashboard/admin/periods`), buat periode baru (misal `2027/2028`), lalu klik **Aktifkan** (khusus Kasubdiv PEMTEK, Kadiv MEDIATEK, atau Admin).
3. **Transfer Pengurus Lanjut & Impor Pengurus Baru**:
   - Gunakan menu **Transfer Periode** (`/dashboard/admin/users/transfer`) untuk memindahkan pengurus yang lanjut ke periode baru; pengurus yang tidak dicentang otomatis dinonaktifkan.
   - Tambahkan pengurus baru melalui **Impor Massal** di `/dashboard/admin/users` (password acak otomatis dibuat, pengurus baru login lewat Google Email Kampus `@mail.unej.ac.id` dan menjalani Onboarding Wizard).
4. **Sinkronisasi Masa Jabatan**:
   - Jalankan `ea-php83 artisan periods:sync-current` (atau tunggu scheduler harian) untuk memastikan pengurus yang telah melewati batas 3 periode otomatis nonaktif.
5. **Siapkan Master Proker & Buka Plotting**:
   - Tambahkan master program kerja untuk periode aktif di `/dashboard/admin/prokers`.
   - Koordinasi dengan BPH Inti untuk mengatur kuota SIE, toggle `Buka Panitia Eksternal`, penunjukan BPH Proker, dan jadwal window di **Panel Plotting BPH** (`/dashboard/plotting`).

---

## 8. Troubleshooting Cepat di Produksi (cPanel)

| Gejala | Penyebab Umum | Solusi Cepat |
|---|---|---|
| **`419 Page Expired`** saat login | `SESSION_SECURE_COOKIE=true` diaktifkan saat SSL/HTTPS belum aktif, atau `APP_URL` tidak cocok dengan domain yang dibuka | Pastikan akses melalui `https://`, sesuaikan `APP_URL=https://v2.himatifunej.my.id`, lalu jalankan `ea-php83 artisan optimize:clear && ea-php83 artisan optimize`. |
| **Gambar `/storage/...` 404** | Symlink `public/storage` belum dibuat atau terputus | Jalankan `ea-php83 artisan storage:link` dari root repo cPanel. Pastikan folder `storage/app/public/` tidak terhapus. |
| **Notifikasi Web Push gagal di Brave / iOS** | Browser Brave memblokir Google Push Messaging secara default; iOS Safari mewajibkan aplikasi di-install ke Home Screen dulu | Brave: aktifkan `Use Google services for push messaging` di `brave://settings/privacy`. iOS: pilih *Share -> Add to Home Screen* lalu aktifkan notifikasi dari ikon PWA. |
| **Email tidak terkirim (OTP/Token/Reset)** | Kredensial SMTP `.env` salah, port diblokir, atau batas kirim hosting tercapai | Uji langsung dengan `ea-php83 artisan mail:test <email>` dan periksa log di `storage/logs/laravel.log`. |
| **Error setelah `git pull` / migrasi gagal** | Cache config lama atau perubahan skema perlu rollback | Cek `storage/logs/laravel.log`. Jika perlu restore database dari backup otomatis `deploy-cpanel.sh`, ekstrak file terbaru di `storage/backups/db-*.sql.gz` dan impor ulang ke database MySQL cPanel. |
