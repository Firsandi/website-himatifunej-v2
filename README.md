# Website HIMATIF UNEJ v2

Portal web resmi dan sistem manajemen organisasi **Himpunan Mahasiswa Informatika (HIMATIF) Fakultas Ilmu Komputer Universitas Jember** versi 2.

Dibangun ulang dengan arsitektur modern menggunakan **Laravel 13**, **Tailwind CSS**, **Alpine.js**, dan **MySQL 8**.

---

## Fitur Utama

### Frontpage Publik
- **Beranda & Tentang HIMATIF**: Profil organisasi, periode kabinet aktif, dan konten dinamis.
- **Pengurus & Divisi**: Direktori pengurus per periode & divisi, mendukung foto profil serta video profil interaktif (*hover*).
- **Program Kerja (`/proker`)**: Detail proker lengkap dengan timeline kegiatan, galeri dokumentasi, struktur kepanitiaan, dan tombol CTA pendaftaran terintegrasi ke HIMATIF Forms.
- **Berita / Blog (`/berita`)**: Artikel & informasi kegiatan dengan kategori dan pagination.
- **Pemilu HIMATIF (`/pemilu`)**: Pemilihan berbasis token pemilih dan jadwal periode voting aktif.
- **E-Sertifikat (`/sertifikat`)**: Pencarian sertifikat berdasarkan **Nama** atau **NIM**, pratinjau langsung (gambar/PDF), serta fitur kirim file sertifikat ke email mahasiswa.
- **HIMATIF Forms (`/f/{slug}`)**: Formulir pendaftaran/survei publik ala Google Forms lengkap dengan banner header, tema warna, jadwal buka-tutup (WIB), dan kuota respons.
- **Short URL (`/s/{code}`)**: Pemendek tautan internal organisasi dengan pencatatan jumlah klik.
- **iThings & NIM Checker**: Katalog merchandise iThings serta pengecekan data NIM mahasiswa.

### Dashboard Admin & Pengurus (`/dashboard`)
- **Manajemen Organisasi**: Periode Kabinet, Divisi, Keanggotaan (User + role `admin` / `pengurus`, export CSV, toggle aktif), dan Program Kerja (Timeline builder, multi-upload galeri, picker pengurus aktif untuk kepanitiaan, dan tautan form pendaftaran).
- **Form Builder (HIMATIF Forms)**: 3-tab builder (*Pertanyaan*, *Pengaturan*, *Respon*), template cepat, ringkasan grafik respons, export **CSV / Excel / JSON / Salin TSV ke Google Sheets**, serta sinkronisasi otomatis ke Google Sheets via Apps Script Webhook.
- **Manajemen E-Sertifikat**: Upload sertifikat (PDF/JPG/PNG) tertaut ke Program Kerja, filter pencarian, dan hapus.
- **Manajemen Berita**: Editor artikel dengan fitur import dari dokumen **Word (`.docx`)** dan **Google Docs**.
- **Pemilu, iThings, Review Alumni, Short URL, NIM Checker, & Konten Halaman**.

---

## Keamanan Aplikasi
- **Autentikasi**: Password hashing `bcrypt` (12 rounds), rate limiting login per `email|ip` (5x/menit) + per IP (`throttle:15,1`), regenerasi session anti *session fixation*, dan cookie `HttpOnly` + `SameSite=Lax`.
- **Proteksi Endpoint Publik**: Rate limiting pada submit form (`/f/{slug}`), voting pemilu (`/pemilu/vote/submit`), dan kirim email sertifikat (`/sertifikat/{id}/send-email`), ditambah *honeypot* anti-bot pada formulir publik.
- **Validasi & Sanitasi**: Whitelist domain HTTPS (`script.google.com`) anti-SSRF untuk webhook Google Sheets, validasi `https?://` pada Short URL, pembatasan ekstensi upload aman, dan proteksi *CSV/Excel Formula Injection*.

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

> **Keamanan**: Jangan pernah meng-commit file `.env`, dump database (`*.sql`), atau private key (`*.pem` / `*.key`) ke Git.

---

## Pengujian

Jalankan seluruh *feature tests*:
```bash
php artisan test
```
