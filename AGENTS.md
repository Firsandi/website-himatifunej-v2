# Website HIMATIF UNEJ V2 — Agent Guidelines & Project Memory

Dokumen ini dimuat otomatis di setiap percakapan baru pada repository ini. Ikuti seluruh aturan, alur kerja, dan konvensi di bawah ini tanpa menunggu diminta ulang.

> Aturan framework Laravel Boost tambahan tersedia di [CLAUDE.md](CLAUDE.md).
> Dokumentasi pakem proyek: [ARCHITECTURE.md](docs/ARCHITECTURE.md) | [DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) | [SECURITY_AND_COMPLIANCE.md](docs/SECURITY_AND_COMPLIANCE.md) | [HANDOVER_PEMTEK.md](docs/HANDOVER_PEMTEK.md) | [SOSIALISASI_DAN_RAPAT_SOP.md](docs/SOSIALISASI_DAN_RAPAT_SOP.md).

## 1. Tech Stack & Lingkungan

- **Backend**: Laravel 13 (PHP 8.5 lokal / `ea-php83` di cPanel), MySQL 8 (produksi) & SQLite in-memory (PHPUnit).
- **Frontend**: Blade, Tailwind CSS v4, Alpine.js, Vite (`npm run build`), PWA (`public/manifest.webmanifest` + `public/sw.js`).
- **Locale**: `APP_LOCALE=id` (fallback pagination tersedia di `lang/id/pagination.php`).
- **PHP Extensions**: Lingkungan lokal tidak mengandalkan `gd` / `imagick`; proses berat seperti E-Sertifikat dilakukan client-side di browser (HTML5 Canvas).
- **Carbon 3**: `diffInMinutes($past)` / `diffInSeconds($past)` menghasilkan angka **negatif** secara default. Selalu gunakan `absolute: true` atau perbandingan eksplisit (`->isPast()` / `->addMinutes(60)->isPast()`).

## 2. Model Hak Akses & Keamanan

- **Role `Admin` adalah akun darurat (*break-glass*)**:
  - Operasional harian sepenuhnya berbasis divisi/jabatan periode aktif & kepanitiaan proker (`manage-system`, `manage-publication`, `manage-pemilu`, `manage-pemilu-full`, `manage-ithings`, `manage-plotting`, `manage-forms`, `manage-certificates`, `manage-short-urls`).
  - **Jangan** menampilkan atau mengizinkan pembuatan, promosi, edit, ekspor, atau toggle status akun `Admin` melalui web UI (`UserController`).
- **Status Aktif, Masa Jabatan & Onboarding**:
  - `EnsureUserIsActive` (middleware global web) dan `Gate::before()` di `AppServiceProvider` memblokir user dengan `is_active = false`.
  - Pengurus wajib login via **Google Email Kampus (`<NIM>@mail.unej.ac.id`)** atau **NIM + Password** (min. 8 karakter: huruf besar, kecil, angka).
  - Pengurus dengan `must_change_password = true` wajib diarahkan ke onboarding (`/dashboard/onboarding`) sebelum mengakses dashboard lain. Route onboarding dibatasi khusus `role:pengurus`.
  - Pengurus periode ke-3 tidak ikut plotting mandiri; pengurus >3 periode otomatis dinonaktifkan lewat `periods:sync-current`.
  - Avatar dashboard internal disimpan di `users.avatar` dan tidak mengubah `users.photo` / `users.profile_video` resmi di `/pengurus`.
- **Panitia Eksternal (`UserRole::External`)**:
  - Portal terisolasi 4 menu di `/dashboard/panitia` (khusus proker aktif yang diikuti; otomatis terkunci saat semua proker nonaktif).
  - Auto-provisioning akun `<NIM>@mail.unej.ac.id` saat ditambahkan panitia (login Google OAuth UNEJ atau password).
  - Selalu dikunci di level `ProkerMemberLevel::Anggota` (tidak boleh dipromosikan ke `CO` / `BPH Proker` di `updateCommittee()`, dan dilarang ditempatkan ke divisi `is_bph_proker`).
  - Di `UserController`: pisahkan tab `Pengurus` vs `Panitia Eksternal`, **jangan** overwrite `$user->role` ke `Pengurus` saat `update()`, dan jangan simpan `period_user` untuk akun eksternal.
- **Approval Publikasi (`/dashboard/publikasi-tiket`)**:
  - Alur 7 tahap: Skrip CO Humas -> Review Medsos -> Desain CO PDD -> Review Medfo -> Ajukan Ketupel -> Review BPH Umum -> Siap Tayang/Tayang.
  - Akses backend wajib dicek (`canAccessPublicationTickets()`); anggota biasa non-CO dilarang mengakses, membuat tiket, atau menandai tayang.
  - Pembuatan tiket hanya untuk Admin, BPH Umum, BPH Proker, atau CO Humas (`PublicationTicket::userCanCreateForProker()`).
  - `userCanMarkPublished()` di level proker hanya untuk CO (bukan anggota biasa).
- **Portal Publik `/sertifikat`**:
  - **Jangan** menyisipkan `recipient_email` mentah ke HTML publik (selalu gunakan `maskedRecipientEmail()`).
  - Endpoint `/sertifikat/unduh/{token}` wajib menggunakan `public_token` (tanpa fallback ID numerik).
  - Endpoint `sendEmail` memvalidasi kesesuaian email tujuan terhadap `expectedRecipientEmail()` bila tersedia.
- **Bulk Import Pengurus**: Gunakan password acak (`Str::random(20)`), **bukan** NIM.
- **Lampiran Privat Berotorisasi**: File lampiran pengumpulan jobdesk (`jobdesks/submissions`), upload file responden form publik (`forms/{id}`), dan bukti bayar iThings disimpan di disk privat `'local'` (`storage/app/private`) dan disajikan lewat controller download berotorisasi (`dashboard.prokers.jobdesks.file`, `dashboard.admin.forms.answers.file`, `dashboard.admin.ithings-orders.payment-proof`) dengan header `X-Content-Type-Options: nosniff` serta fallback baca/hapus untuk file lama di disk `'public'`. (`forms/banners` dan `certificates` tetap di `'public'` karena dipakai halaman publik.)
- **Sanitasi HTML & URL**:
  - Semua HTML yang dirender dengan `{!! ... !!}` (berita, deskripsi proker, site settings) wajib melewati `App\Services\HtmlSanitizer`.
  - Semua tautan eksternal (form, proker, rapat, dll.) wajib divalidasi dengan `url:http,https`.
- **Policy Proker**: Akses divisi pada `ProkerPolicy` wajib di-scope ke `period_id` yang sama agar pengurus periode lalu tidak mendapat akses ke proker periode baru.
- **OAuth Google**: Validasi state ketat berbasis session (tanpa fallback IP/cache).
- **HTTP Security Headers**: Aktif lewat `App\Http\Middleware\SecurityHeaders` dan `public/.htaccess` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`).

## 3. Konvensi UI & Frontend

- **Halaman publik wajib mengikuti desain Frontpage HIMATIF**:
  - Setiap halaman yang dilihat publik/non-pengurus (termasuk **Bilik Suara / Kiosk Pemilu** di `resources/views/dashboard/admin/elections/kiosk.blade.php`) wajib memakai `@vite(['resources/css/frontpage.css', 'resources/js/frontpage.js'])` dengan font **Nunito** dan palet `#013049`, `#02314A`, `#FEF9F1`, `#910E19` — bukan desain internal dashboard.
- **Jangan gunakan titik tengah atau bullet dot (`·`, `&middot;`, `•`, `&bull;`)** sebagai pemisah antara nama, NIM, angkatan, atau metadata lain di UI maupun desain Figma/FigCraft. Gunakan badge, kolom, baris terpisah, atau tanda `-` / `|`. (Satu-satunya pengecualian: mask `placeholder="••••••••"` pada input password di `login.blade.php`.)
- **Pagination Dashboard**: Gunakan komponen `<x-dashboard.pagination :paginator="..." />` (SVG panah + angka halaman responsif desktop/mobile + bahasa Indonesia).
- **Arsitektur View Proker**: `resources/views/dashboard/pengurus/prokers/edit.blade.php` sudah dipecah menjadi 4 tab partial (`_tab-info`, `_tab-committee`, `_tab-jobdesk`, `_tab-archive`).
- **Library JS**: Bundle library pihak ketiga secara lokal via `npm` + Vite (contoh: `qrcode` di-import di `resources/js/dashboard.js` sebagai `window.QRCode`), jangan bergantung CDN eksternal.
- **Aset Desain Master**: Konsolidasi desain HIMATIF V2 berada di `design/himatif-v2-master.figcraft` dan `design/himatif-v2-master.fig`.
- **Build Aset**: Setiap mengubah CSS/JS atau class Tailwind baru, jalankan `npm run build` dan ikut commit hasil `public/build/`.

## 4. Aturan Modul Utama (Pemilu, E-Sertifikat, Plotting & Operasional)

- **Alur Integrasi Pemilu**:
  1. Validasi bersumber dari `nim_records` (format NIM TI `^\d{2}24101020\d{2}$` dan status `Aktif`).
  2. Form konfirmasi publik (`CustomForm` dengan `election_id`) otomatis mendaftarkan NIM ke `election_voters`.
  3. **Anti-overwrite DPT**: Form publik **dilarang** menimpa `voting_mode` NIM yang sudah terdaftar di DPT (perubahan mode hanya lewat panitia di dashboard).
  4. **Isolasi Tautan Form Pemilu**: Pengisian `election_id` pada `CustomFormController` dibatasi hanya untuk user dengan `canManagePemilu()`.
  5. Scheduler `elections:dispatch-online-tokens` mengirim token email otomatis H-1 jam khusus pemilih `Online`.
  6. **Penguncian di luar masa voting**: Saat `phase !== 'voting'` (termasuk `'ended'`), endpoint `tps.lookup`, `tps.unlock`, dan layar bilik Kiosk otomatis terkunci/ditolak (`422`), serta `heartbeat` melepaskan sesi aktif.
  7. **Statistik `voted_online`**: Selalu sertakan `whereNull('vote_channel')->orWhere('vote_channel', '!=', 'kiosk')`.
- **E-Sertifikat Dinamis (`/dashboard/admin/certificates` & `/sertifikat`)**:
  - Render client-side via HTML5 Canvas (`resources/js/certificate-renderer.js`) untuk PNG & pure-JS PDF (hemat storage, 0 beban CPU server, tanpa fitur QR verifikasi).
  - 4 jalur penerbitan: `1-Klik Tarik Panitia Proker` (`sync-proker`), `1-Klik Tarik Pengurus Periode` (`sync-pengurus`, format peran `Jabatan - Divisi`, kategori default `Pengurus`), `Impor Massal` (CSV/teks), dan `Tambah Satuan`.
  - Dilengkapi generator patokan PNG transparan untuk PDD (`2000 x 1414 px`), garis bantu safe area, klik-langsung posisi teks di canvas editor, ganti gambar background template opsional, aksi hapus massal (`bulk-destroy`), tombol `Salin Link`, dan auto-tab ke `Daftar Sertifikat` via session flash `certificates_tab => 'list'` (tanpa mengubah URL redirect dasar).
- **Plotting Proker, Jobdesk, Rapat & Arsip**:
  - Toggle per-proker `allows_external_committee` (`Buka Panitia Eksternal`) menyembunyikan input kuota eksternal pada proker internal-only.
  - Hitung panitia internal vs eksternal berdasarkan `assigned_by = 'external'` (bukan `user_id`).
  - Bulk import panitia eksternal mendukung paste teks, CSV, atau tarik dari `CustomForm` terhubung (dengan validasi format email).
  - Jobdesk mendukung upload file langsung, notifikasi submission ke CO Divisi, review cepat `ACC Selesai` / `Minta Revisi` (prefiks catatan `[Revisi CO]:`), dan transfer jobdesk lintas periode.
  - Portal Panitia Eksternal menampilkan badge merah `Perlu Revisi CO` dan kartu `E-Sertifikat Saya` (PNG/PDF).
  - Notifikasi lonceng + reminder publikasi 6/24/48 jam menghormati jam tenang 22.00–07.00 WIB.
- **NIM Checker (`/dashboard/admin/nim-records`)**:
  - Mendukung filter angkatan, `per_page` (`25/50/100`), multi-select checkbox, bulk update status, bulk delete, update status instan via AJAX (`Accept: application/json`), dan tombol 1-klik `PDDikti ↗`.
  - Tidak membuat scraper otomatis PDDikti (dilindungi anti-bot/CAPTCHA).
- **CustomForm & Sinkronisasi Pendaftaran Proker**: Normalisasi `slug` dengan `Str::slug()` sebelum validasi `unique`, dan hapus semua file lampiran submission (di disk privat & fallback `public`) saat form dihapus. Status dan URL pendaftaran proker (`Proker::isEffectivelyRegistrationOpen()` & `Proker::effectiveRegistrationUrl()`) tersinkronisasi penuh antara HIMATIF Forms aktif dan fallback link eksternal di `/proker`, `/proker/{slug}` (CTA atas & bawah), serta daftar proker dashboard admin/pengurus.

## 5. Git Workflow & Remote

- **Branch Kerja**: Gunakan branch `Firsandi` untuk pengembangan. Saat diminta deploy/merge, merge fast-forward (`git merge --ff-only Firsandi`) ke `main`, push ke `origin`, lalu kembali ke branch `Firsandi`.
- **Dual Push Remote `origin`**:
  - Fetch: `https://github.com/Firsandi/website-himatifunej-v2.git`
  - Push ke kedua repo: `Firsandi/website-himatifunej-v2.git` dan `himatifilkomunej-dev/v2website-himatif.git`.
- **Jangan pernah di-commit**: `.env`, `*.sql`, `*.zip`, `docker-compose.override.yml`, dan folder `referensi/`.

## 6. Deployment cPanel (Produksi)

- **Path di cPanel**: `/home/himatif1/repositories/website-himatifunej-v2`
- **Remote cPanel**: `https://github.com/himatifilkomunej-dev/v2website-himatif.git`
- **Script Deploy**: Jalankan dari root project di cPanel:
  ```bash
  bash scripts/deploy-cpanel.sh
  ```
  Script ini otomatis melakukan:
  1. Backup database MySQL ke `storage/backups/` (menyimpan 10 backup terbaru).
  2. Menjaga blok handler PHP cPanel di `public/.htaccess`.
  3. `git pull origin main`.
  4. `php artisan migrate --force`.
  5. `php artisan optimize:clear && php artisan optimize`.
- **Jangan hapus folder repo** di cPanel lewat File Manager/Git Version Control karena berisi `.env`, `storage/app/public/`, dan `storage/backups/`. Jika perlu pindah remote, cukup gunakan `git remote set-url origin <url>`.
- **Checklist `.env` produksi**:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - Aktifkan `APP_URL=https://v2.himatifunej.my.id` dan `SESSION_SECURE_COOKIE=true` **hanya setelah SSL/HTTPS aktif** (jika belum HTTPS, `SESSION_SECURE_COOKIE=true` akan menyebabkan error `419 Page Expired` saat login).

- **Cron Job cPanel** (Once Per Minute `* * * * *`):
  ```bash
  /usr/local/bin/ea-php83 /home/himatif1/repositories/website-himatifunej-v2/artisan schedule:run >> /dev/null 2>&1
  ```
- **Perintah Artisan Operasional**: `mail:test <email>`, `notifications:send-reminders` (`--force`), `periods:sync-current`, `qa:cleanup-dummies`.
- **Referensi serah terima lengkap**: [docs/HANDOVER_PEMTEK.md](docs/HANDOVER_PEMTEK.md).

## 7. Verifikasi & Testing

- **PERINGATAN KRITIS DATABASE LOKAL**: **DILARANG KERAS** menjalankan PHPUnit terhadap database MySQL lokal/Docker! Container `himatif-v2-app` memiliki env OS `DB_CONNECTION=mysql` dari `docker-compose.yml`. Saat menjalankan test lewat Docker, **WAJIB** paksa SQLite in-memory:
  ```bash
  docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: himatif-v2-app php artisan test --compact
  ```
  (`tests/TestCase.php` juga sudah diberi guard keras yang langsung menghentikan test jika koneksi bukan `sqlite :memory:`.)
- Jalankan test suite setelah perubahan kode:
  ```bash
  php artisan test --compact
  ```
- Test regresi penting yang sudah tersedia:
  - `tests/Feature/SecurityHardeningTest.php`
  - `tests/Feature/ExternalCommitteeTest.php`
  - `tests/Feature/DynamicCertificateTest.php`
  - `tests/Feature/UxAndOperationsImprovementsTest.php`
  - `tests/Feature/PublicationPipelineTest.php`
  - `tests/Feature/NotificationAndReminderTest.php`
  - `tests/Feature/Tahap0And1PlottingTest.php`
  - `tests/Feature/NimCheckerAndPaginationTest.php`
  - `tests/Feature/PemiluTpsKioskIntegrationTest.php`
- Untuk kode PHP yang diubah, jalankan Laravel Pint bila perlu: `vendor/bin/pint --dirty --format agent`.

## 8. Knowledge Graph (Graphify)

- Repository ini dilengkapi local AST knowledge graph di `graphify-out/` (`GRAPH_REPORT.md`, `graph.json`, `graph.html`) serta workspace skill di `.agents/skills/graphify/SKILL.md`.
- Sebelum melakukan grep luas atau membaca banyak file untuk memahami relasi antar-modul, cek `graphify-out/GRAPH_REPORT.md` terlebih dahulu atau gunakan perintah CLI Graphify:
  - Ringkas (*file:line*): `graphify def <Symbol>`, `graphify callers <Symbol>`, `graphify callees <Symbol>`, `graphify chain <From> <To>`, `graphify tests <Symbol>`.
  - Eksplorasi/dampak: `graphify query "<pertanyaan>"`, `graphify explain "<Node>"`, `graphify path "<A>" "<B>"`, `graphify affected "<Node>"`, `graphify god-nodes`.
- Setelah perubahan arsitektur besar atau penambahan banyak class/route, segarkan graph lokal (tanpa perlu API key LLM) dengan:
  ```bash
  graphify update .
  ```
  (atau rebuild penuh dengan `graphify extract . --code-only && graphify cluster-only . --no-label`).
- **Keamanan Indeks**: `.graphifyignore` wajib tetap mengecualikan `.env`, `.env.*`, `*.sql`, `*.zip`, `referensi/`, `vendor/`, `node_modules/`, `storage/`, dan `public/build/` agar tidak ada data sensitif atau artefak berat yang masuk ke `graphify-out/`.
