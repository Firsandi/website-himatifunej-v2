# Website HIMATIF UNEJ v2

Portal web resmi dan sistem manajemen organisasi **Himpunan Mahasiswa Teknologi Informasi (HIMATIF) Fakultas Ilmu Komputer Universitas Jember** versi 2.

Dibangun ulang dengan arsitektur modern menggunakan **Laravel 13**, **Tailwind CSS**, **Alpine.js**, dan **MySQL 8**.

---

## Fitur Utama

### Frontpage Publik
- **Beranda & Tentang HIMATIF**: Profil organisasi, periode kabinet aktif, review alumni, dan konten dinamis.
- **Pengurus & Divisi**: Direktori pengurus per periode & divisi, mendukung foto profil serta video profil interaktif (*hover*).
- **Program Kerja (`/proker`)**: Detail proker lengkap dengan timeline kegiatan, galeri dokumentasi, struktur kepanitiaan, badge status pendaftaran, dan tombol CTA pendaftaran otomatis tersinkronisasi dengan HIMATIF Forms (cadangan link eksternal).
- **Berita / Blog (`/berita`)**: Artikel & informasi kegiatan dengan kategori, pagination, serta import dari `.docx` dan Google Docs.
- **Pemilu HIMATIF (`/pemilu`)**: Pemilihan berbasis validasi NIM TI aktif, form konfirmasi mode Online/Offline terintegrasi DPT, pengiriman token email otomatis H-1 jam, TPS Operator dengan QR Fast-Lane, dan layar Bilik Suara Kiosk yang otomatis terkunci di luar masa voting.
- **iThings Marketplace (`/ithings`)**: Katalog & galeri merchandise, variasi ukuran, Batch PO, kode promo, checkout + email konfirmasi pesanan, opsi Ambil Sendiri / pengiriman, upload bukti bayar privat, dan pelacakan pesanan.
- **E-Sertifikat Dinamis (`/sertifikat`)**: Pencarian sertifikat berdasarkan **Nama**, **NIM**, atau instansi, render **PNG & pure-JS PDF** langsung di browser (HTML5 Canvas), *masked email*, unduh via `public_token`, serta kirim email tervalidasi.
- **HIMATIF Forms (`/f/{slug}`)**: Formulir pendaftaran/survei publik ala Google Forms lengkap dengan banner header, tema warna, jadwal buka-tutup (WIB), kuota respons, dan upload lampiran ke disk privat.
- **Short URL (`/s/{code}`)**: Pemendek tautan internal organisasi dengan pencatatan jumlah klik.
- **NIM Checker (`/nim-checker`)**: Pengecekan data & status keaktifan NIM mahasiswa TI.

### Dashboard Admin, Pengurus & Panitia Eksternal (`/dashboard`)
- **Akun Kampus, Onboarding & PWA**: Login Google Email Kampus (`@mail.unej.ac.id`) atau NIM + Password, Onboarding Wizard wajib, Tur Interaktif, Pantauan Adopsi, Panduan Portal, lonceng notifikasi, **Web Push Notifications (pure-PHP VAPID)**, dan reminder otomatis (jam tenang 22.00-07.00 WIB).
- **Plotting Kepanitiaan & Portal Panitia Eksternal (`/dashboard/plotting`, `/dashboard/panitia`)**: Window plotting, kuota per SIE, pemerataan, penunjukan BPH Proker, SIE kustom, toggle `Buka Panitia Eksternal`, impor massal panitia eksternal (paste/CSV/tarik dari HIMATIF Forms), serta portal 4 menu terisolasi untuk panitia eksternal.
- **Manajemen Proker 4 Tab, Jobdesk, Arsip & Rapat**: Tab Info, Kepanitiaan, Jobdesk (per divisi & tahap, upload file privat, review cepat CO `ACC Selesai`/`Minta Revisi`, impor CSV/Google Sheets/Tempel Cepat, transfer lintas periode), Bank Referensi Arsip Lintas Periode (`/dashboard/arsip-proker`), serta Jadwal Rapat & Notulensi (`/dashboard/rapat`).
- **Approval Publikasi 7 Tahap & Timeline Share (`/dashboard/publikasi-tiket`, `/dashboard/publikasi-timeline`)**: Alur Skrip CO Humas -> Review Medsos -> Desain CO PDD -> Review Medfo -> Ajukan Ketupel -> Review BPH Umum -> Tayang, lengkap dengan penjadwalan upload IG & WA Story (H-5, review khusus Medsos, sinkronisasi dua arah dengan tiket).
- **Manajemen Organisasi**: Periode Kabinet, Divisi, Keanggotaan (User pengurus vs panitia eksternal, import massal password acak, transfer periode, export CSV, toggle aktif), dan Master Program Kerja.
- **Form Builder (HIMATIF Forms)**: 3-tab builder (*Pertanyaan*, *Pengaturan*, *Respon*), template cepat, ringkasan grafik respons, export **CSV / Excel / JSON / Salin TSV ke Google Sheets**, sinkronisasi Google Sheets via Apps Script Webhook, serta integrasi otomatis ke DPT Pemilu.
- **Manajemen E-Sertifikat Dinamis**: Editor posisi teks pada canvas + patokan safe area PDD (2000 x 1414 px), 1-klik tarik Panitia Proker, 1-klik tarik Pengurus Periode, impor massal, tambah satuan, dan hapus massal.
- **Manajemen Berita, Pemilu, iThings, Review Alumni, Short URL, NIM Checker (update AJAX instan & link PDDikti), & Konten Halaman**.

---

## Dokumentasi Lengkap

Seluruh panduan teknis, desain, keamanan, dan operasional tersimpan terpusat tanpa duplikasi:

| Dokumen | Fokus & Kegunaan |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur sistem, struktur controller/service/enum, peta 7 domain & 35 model database, dual-disk storage, scheduler, dan workflow Git/Vite/Graphify. |
| [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) | Pakem UI/UX *Clean Minimalist HIMATIF* (Frontpage vs Dashboard PDH, proporsi warna 70-20-10, tipografi, komponen Blade, serta aturan *Do & Don't*). |
| [docs/SECURITY_AND_COMPLIANCE.md](docs/SECURITY_AND_COMPLIANCE.md) | Model autentikasi, matriks Gate/Policy RBAC, kontrol anti-SSRF/anti-IDOR/anti-escalation, integritas Pemilu & Kiosk, dan suite test regresi. |
| [docs/HANDOVER_PEMTEK.md](docs/HANDOVER_PEMTEK.md) | Panduan serah terima operasional PEMTEK, SOP deploy cPanel (`scripts/deploy-cpanel.sh`), runbook pergantian periode tahunan, dan troubleshooting produksi. |
| [docs/SOSIALISASI_DAN_RAPAT_SOP.md](docs/SOSIALISASI_DAN_RAPAT_SOP.md) | Katalog fitur untuk pengurus, strategi sosialisasi, SOP Publikasi 7 Tahap & Timeline Share, serta template broadcast WA. |
| [AGENTS.md](AGENTS.md) | Ringkasan konvensi proyek dan memori teknis otomatis untuk asisten pengembangan AI. |

---

## Keamanan Aplikasi
- **Autentikasi & RBAC**: Role `Admin` khusus akun darurat (*break-glass*); operasional harian berbasis divisi/jabatan periode aktif & kepanitiaan proker. Password hashing `bcrypt` (12 rounds), rate limiting login per `email|ip` (5x/menit) + per IP (`throttle:15,1`), regenerasi session, cookie `HttpOnly` + `SameSite=Lax`, OAuth Google dengan validasi state session ketat, dan login pengurus wajib `@mail.unej.ac.id` atau NIM + Password (min. 8 karakter kombinasi).
- **Lampiran Privat Berotorisasi**: Upload lampiran jobdesk (`jobdesks/submissions`), file jawaban formulir publik (`forms/{id}`), dan bukti pembayaran iThings disimpan di disk privat `storage/app/private` (`local`) dan disajikan lewat controller download berotorisasi (`X-Content-Type-Options: nosniff`).
- **Proteksi Endpoint Publik**: Rate limiting pada submit form (`/f/{slug}`), checkout & lacak iThings, voting pemilu (`/pemilu/vote/submit`), kirim email sertifikat (`/sertifikat/{id}/send-email`), *honeypot* anti-bot, *masked email* publik, dan unduh sertifikat wajib `public_token`.
- **Validasi, Sanitasi & Security Headers**: Sanitasi HTML melalui `App\Services\HtmlSanitizer`, whitelist domain HTTPS (`script.google.com`) anti-SSRF untuk webhook Google Sheets, validasi `url:http,https`, pembatasan ekstensi upload aman, proteksi *CSV/Excel Formula Injection*, serta header `X-Frame-Options`, `X-Content-Type-Options`, dan `Referrer-Policy`.

---

## Menjalankan Secara Lokal

### Opsi 1: Menggunakan Docker (Direkomendasikan)
Pastikan Docker & Docker Compose terpasang, lalu jalankan:

```bash
cp .env.example .env
# Generate APP_KEY di .env (atau isi APP_KEY yang valid)
php artisan key:generate

docker compose up -d --build
```

Aplikasi berjalan di `http://localhost:8000` dengan MySQL pada port `3307` dan timezone `Asia/Jakarta` (WIB).

> **Catatan**: `docker-compose.yml` membaca `APP_KEY` dari file `.env` agar session login dan *remember me* tetap bertahan meski container di-rebuild.

### Opsi 2: Manual (PHP 8.4+ / Composer / Node.js)
```bash
cp .env.example .env
composer install
npm ci && npm run build
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

---

## Deployment ke cPanel

Repositori ini menyertakan `.cpanel.yml` untuk deployment otomatis via **cPanel Git™ Version Control** dengan struktur symlink:
```
/home/<user>/v2.himatifunej.my.id -> /home/<user>/repositories/website-himatifunej-v2/public
```

Langkah awal di server cPanel:
1. Buat database & user MySQL di menu **MySQL® Databases**, lalu berikan **ALL PRIVILEGES**.
2. Buat file `.env` di folder repositori server (`/home/<user>/repositories/website-himatifunej-v2/.env`) dengan konfigurasi produksi:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://v2.himatifunej.my.id`
   - `APP_TIMEZONE=Asia/Jakarta`
   - `SESSION_SECURE_COOKIE=true`
   - Kredensial `DB_*` dan `MAIL_*` sesuai server cPanel.
3. Jalankan sekali lewat Terminal cPanel:
   ```bash
   cd /home/<user>/repositories/website-himatifunej-v2
   php artisan migrate --force
   php artisan db:seed --force   # hanya saat database masih kosong
   php artisan storage:link
   php artisan optimize
   ```
4. Untuk update rutin berikutnya, jalankan 1 perintah:
   ```bash
   bash scripts/deploy-cpanel.sh
   ```
   (otomatis backup database ke `storage/backups/`, menjaga blok PHP cPanel di `public/.htaccess`, `git pull origin main`, `migrate --force`, dan rebuild cache).
5. Aktifkan Cron Job cPanel (`* * * * *`) untuk reminder otomatis, token Pemilu H-1 jam, dan sinkronisasi periode:
   ```bash
   /usr/local/bin/ea-php83 /home/<user>/repositories/website-himatifunej-v2/artisan schedule:run >> /dev/null 2>&1
   ```

> **Keamanan**: Jangan pernah meng-commit file `.env`, dump database (`*.sql`), atau private key (`*.pem` / `*.key`) ke Git.

---

## Pengujian

Jalankan seluruh *feature tests*:
```bash
php artisan test
```
