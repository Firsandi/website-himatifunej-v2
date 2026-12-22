# Dokumentasi Serah Terima Teknis — Portal HIMATIF UNEJ V2 (PEMTEK)

Dokumen ini menjadi panduan operasional bagi Divisi **Pengembangan Teknologi (PEMTEK)** dan **Media & Teknologi (MEDIATEK)** untuk mengelola, mendeploy, dan merawat Portal HIMATIF V2 lintas periode kepengurusan.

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
| **BPH Umum** (Ketum, Sekre, Bendahara, Kadiv, Kasubdiv) | Panel Plotting BPH (termasuk toggle `Buka Panitia Eksternal`), ACC Final Publikasi, Pantauan Adopsi, Lihat Profil Pengurus lain, Pemilu Full, iThings, Publikasi. Menu pilih SIE mandiri otomatis disembunyikan. |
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

### B. Cron Job (Untuk Reminder 6/24/48 Jam & Scheduler Pemilu)
Di **cPanel → Cron Jobs**, pasang 1 jadwal **Once Per Minute (`* * * * *`)**:
```bash
/usr/local/bin/ea-php83 /home/himatif1/repositories/website-himatifunej-v2/artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Daftar Perintah Artisan Penting

| Perintah | Kegunaan |
|---|---|
| `ea-php83 artisan mail:test <email>` | Uji koneksi SMTP cPanel secara instan. |
| `ea-php83 artisan notifications:send-reminders` | Jalankan pengecekan reminder terpadu (Publikasi 6/24/48 jam, Rapat, Jobdesk, Plotting) secara manual (`--force` untuk mengabaikan jam tenang 22.00-07.00 WIB). |
| `ea-php83 artisan elections:dispatch-online-tokens` | Kirim token email otomatis H-1 jam khusus pemilih Pemilu mode `Online`. |
| `ea-php83 artisan webpush:vapid` | Generate pasangan VAPID keys opsional untuk Web Push PWA (tanpa isi `.env`, keys otomatis dibuat terenkripsi di DB). |
| `ea-php83 artisan periods:sync-current` | Sinkronkan periode tahun berjalan & nonaktifkan pengurus >3 periode. |
| `ea-php83 artisan db:seed --class=QaDummyAccountsSeeder --force` | Buat 2 akun dummy QA untuk pengujian fungsional. |
| `ea-php83 artisan qa:cleanup-dummies` | Hapus bersih 2 akun dummy QA sebelum rilis publik. |

---

## 6. Checklist Wajib Sebelum Rilis ke Seluruh Pengurus
- [ ] Uji SMTP dengan `ea-php83 artisan mail:test <nim>@mail.unej.ac.id` dan pastikan email masuk.
- [ ] Ganti password default akun `admin@himatif.id` dengan password kuat.
- [ ] Hapus 2 akun dummy QA dengan `ea-php83 artisan qa:cleanup-dummies`.
- [ ] Pastikan Cron Job `schedule:run` aktif di cPanel.
- [ ] Pastikan `storage/backups/` memiliki minimal 1 backup database terbaru.
