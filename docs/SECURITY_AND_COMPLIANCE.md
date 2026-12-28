# Standar Keamanan & Otorisasi — Website HIMATIF UNEJ V2

Dokumen ini menetapkan aturan keamanan, batas otorisasi (*access boundaries*), serta daftar kontrol anti-regresi yang wajib dipatuhi pada setiap perubahan kode Website & Portal HIMATIF UNEJ V2.

---

## 1. Model Autentikasi & Siklus Hidup Akun

### Akun Darurat (*Break-Glass Admin*)
- Role `UserRole::Admin` hanya diperuntukkan bagi kondisi darurat sistem, bukan operasional harian.
- Web UI manajemen user (`UserController`) **dilarang** menampilkan, membuat, mempromosikan, mengedit, mengekspor, atau mengubah status akun `Admin`.

### Akun Pengurus (`UserRole::Pengurus`)
- **Login Wajib Kampus**: Pengurus masuk melalui **Google OAuth Email Kampus (`<NIM>@mail.unej.ac.id`)** dengan validasi `state` berbasis session ketat (tanpa fallback IP/cache) atau **NIM + Password**. Email pribadi ditolak pada login pengurus.
- **Kebijakan Password**: Minimal 8 karakter kombinasi huruf besar, huruf kecil, dan angka (`Password::min(8)->mixedCase()->numbers()`), wajib diterapkan di `AccountController`, `OnboardingController`, `PasswordResetController`, dan `UserController`.
- **Onboarding Wajib**: Pengurus baru (`must_change_password = true`) dipaksa diarahkan ke `/dashboard/onboarding` oleh middleware global `EnsureUserIsActive` sebelum dapat membuka rute dashboard lain.
- **Bulk Import**: Akun hasil impor massal diberi password acak `Str::random(20)` (dilarang menggunakan NIM sebagai password awal) dengan flag `must_change_password = true`.
- **Batas Masa Jabatan**: Pengurus aktif maksimal **3 periode** (`User::MAX_ACTIVE_PERIODS = 3`). Periode ke-3 tidak ikut plotting mandiri; lebih dari 3 periode otomatis dinonaktifkan oleh `periods:sync-current`.
- **Pencabutan Sesi**: Perubahan password (baik mandiri maupun melalui `UserController::update`) wajib memutar `remember_token` dan menghapus sesi aktif user terkait pada tabel `sessions`.

### Akun Panitia Eksternal (`UserRole::External`)
- Terisolasi pada portal 4 menu (`/dashboard/panitia`) dan hanya dapat melihat proker aktif yang diikuti.
- Selalu dikunci pada level `ProkerMemberLevel::Anggota` di divisi SIE non-BPH (`is_bph_proker = false`), tidak pernah memiliki baris `period_user`, dan tidak boleh di-overwrite rolenya ke `Pengurus` di `UserController`.
- Middleware `EnsureUserIsActive` otomatis memutus sesi dan me-logout akun eksternal saat seluruh proker yang diikuti berstatus nonaktif.

### Blokir Akun Nonaktif
- `EnsureUserIsActive` (middleware global web) dan `Gate::before()` di `AppServiceProvider` segera memblokir seluruh akses bagi user dengan `is_active = false`.

---

## 2. Matriks Gate & Policy Otorisasi

Seluruh Gate didefinisikan di `app/Providers/AppServiceProvider.php`:

| Gate / Policy | Pemegang Hak Akses | Ruang Lingkup & Batasan |
|---|---|---|
| `manage-system` | Admin, seluruh anggota PEMTEK, Kadiv MEDIATEK | Operasional harian periode, divisi (read), user non-pimpinan, master proker, Data NIM. |
| `manage-system-critical` | Admin, Kasubdiv PEMTEK, Kadiv MEDIATEK | Aksi struktural & destruktif: aktivasi/hapus periode, CRUD divisi, bulk import & transfer user, toggle status, hapus proker/panitia, ACC link form ke proker, hapus massal NIM. |
| `manage-plotting` | Admin, BPH Umum | Akses Panel Plotting BPH (BPH Umum non-inti bersifat *read-only* pantau). |
| `manage-plotting-actions` | Admin, BPH Inti (Ketum, Sekre, Bendahara) | Ubah window plotting, kuota SIE, tunjuk BPH Proker, finalisasi/reopen/reset plotting. |
| `manage-publication` | Admin, BPH Umum, PEMTEK, Medfo, Medsos | Berita, kategori, review alumni, dan Konten Website (kecuali grup `system` & `ithings`). |
| `manage-pemilu` | Admin, BPH Umum, BPH Proker Pemilu, CO Divisi Pemilu | Operasional kandidat, DPT, pengaturan jadwal, Operator TPS, dan Bilik Kiosk. |
| `manage-pemilu-full` | Admin, BPH Umum, BPH Proker Pemilu | Lihat rekap suara/hasil, buat/edit/hapus/aktifkan election, toggle hasil publik, reset seluruh DPT. |
| `manage-ithings` | Admin, PEMTEK, BPH Umum, panitia resmi proker iThings aktif | Manajemen katalog, kategori, batch PO, pesanan, bukti bayar privat. *(Kode promo dibatasi khusus Admin, PEMTEK, & BPH Umum.)* |
| `manage-forms` | Seluruh Pengurus Aktif & Admin | Membuat & mengelola formulir sendiri atau proker yang dipimpin (isolasi privasi per pembuat/BPH Proker). |
| `manage-certificates` | Admin, BPH Umum, PEMTEK, BPH Proker (scoped) | Manajemen template & penerbitan E-Sertifikat (BPH Proker hanya pada proker sendiri). |
| `manage-short-urls` | Admin, BPH Umum, PEMTEK, Medfo, Medsos | Manajemen Short URL (dilarang memakai awalan path sistem tercadang). |
| `ProkerPolicy` | Pengurus & panitia proker terkait | Akses divisi pada policy wajib di-scope ke `period_id` yang sama agar pengurus periode lama tidak mewarisi akses ke proker periode baru. |
| Tiket Publikasi 7 Tahap | Admin, BPH Umum, PEMTEK, Medfo, Medsos, BPH Proker, CO Humas/PDD | Anggota biasa non-CO dilarang mengakses, membuat tiket (`userCanCreateForProker`), atau menandai tayang (`userCanMarkPublished`). |

---

## 3. Kontrol Keamanan Kritis (Anti-Regresi)

Aturan-aturan berikut merupakan *hard boundaries* yang tidak boleh dilemahkan saat mengubah fitur:

1. **Isolasi `SiteSettingController` (Cegah Kebocoran VAPID & QRIS Toko)**
   - Grup `system` (`webpush_vapid_keys`) dan `ithings` (`ithings_store_settings`) wajib dikecualikan dari `SiteSettingController::index()` dan ditolak (`403`) pada `SiteSettingController::update()`.
2. **Proteksi Anti-SSRF (Server-Side Request Forgery)**
   - **Web Push PWA** (`WebPushService::isAllowedPushEndpoint` & `NotificationController::subscribePush`): wajib `https` port `443`, tanpa userinfo (`user@host`), hanya host layanan Web Push resmi (`fcm.googleapis.com`, `android.googleapis.com`, `updates.push.services.mozilla.com`, `*.push.services.mozilla.com`, `*.push.apple.com`, `*.notify.windows.com`, `*.push.samsungosp.com`), menolak alamat IP literal maupun resolusi IP privat/reserved, dan menonaktifkan redirect (`allow_redirects => false`).
   - **Webhook Google Sheets** (`CustomFormController`): wajib lolos regex `^https://script\.google\.com/macros/s/[A-Za-z0-9_-]+/exec$`.
   - **Impor Google Docs & Sheets** (`PostContentService`, `JobdeskController`): ekstraksi ID dokumen dengan regex ketat dan hanya memanggil host resmi `https://docs.google.com/...`.
3. **Anti-Escalation & Atomisitas `UserController`**
   - Seluruh validasi hak akses di `UserController::store()` dan `update()` dijalankan **sebelum** menulis file media atau baris database, dengan pembuatan akun + penugasan dibungkus `DB::transaction()`.
   - Anggota PEMTEK non-kritis (`!canManageCriticalSystem()`) dilarang menempatkan/memindahkan akun ke divisi berhak-akses khusus (`PEMTEK`, `MEDIATEK`, `MEDFO`, `MEDSOS`, `BPH`), dilarang menetapkan jabatan non-`Anggota`, dan dilarang mengubah password akun berhak-akses khusus milik orang lain.
4. **Pencegahan Cross-Proker IDOR**
   - Setiap validasi `proker_division_id` pada kepanitiaan & jobdesk wajib memastikan divisi berstatus `is_active = true` dan bersifat global (`proker_id IS NULL`) atau milik `$proker->id`.
   - Pencocokan lintas periode pada `ProkerArchiveController` menggunakan perbandingan nama dasar ternormalisasi secara presisi (bukan substring `LIKE '%...%'`).
5. **Integritas Pemilu & Bilik Kiosk**
   - Validasi DPT bersumber dari `nim_records` (format TI `^\d{2}24101020\d{2}$` dan status `Aktif`).
   - Form publik terintegrasi Pemilu **dilarang** menimpa `voting_mode` NIM yang sudah ada di DPT; penautan `election_id` pada form dibatasi khusus `canManagePemilu()`.
   - `kiosk_pin` dihasilkan acak 6 digit saat pembuatan election (tanpa fallback `'1234'`); `PemiluKioskController` menolak verifikasi bila PIN kosong dan menolak `heartbeat`/`submitVote` untuk bilik dengan `is_enabled = false` atau ketika `phase !== 'voting'`.
   - Masing-masing endpoint Kiosk (`heartbeat`, `vote`, `verify-pin`) menggunakan bucket throttle terpisah.
6. **Privasi Publik, Redirect Aman & Lampiran Privat**
   - Portal `/sertifikat`: gunakan `maskedRecipientEmail()`, unduh wajib melalui `public_token` tanpa fallback ID numerik, dan `sendEmail` memvalidasi kesesuaian dengan `expectedRecipientEmail()`.
   - Endpoint `/forgot-password`: email penerima pada pesan status wajib disamarkan (*masked*) untuk meminimalkan enumerasi email pengurus.
   - `NotificationController::open()` dan `public/sw.js`: wajib memvalidasi bahwa target redirect merupakan path internal atau *same-origin*.
   - Lampiran sensitif (jobdesk, jawaban form, bukti bayar iThings) disimpan di disk `'local'` (`storage/app/private`) dan disajikan dengan header `X-Content-Type-Options: nosniff`.
7. **Sanitasi Input/Output, Formula Injection & HTTP Security Headers**
   - Seluruh HTML yang dirender dengan `{!! ... !!}` wajib melalui `App\Services\HtmlSanitizer`.
   - Seluruh tautan eksternal divalidasi dengan `url:http,https`.
   - Ekspor CSV/TSV dinetralkan dari *Spreadsheet Formula Injection* (prefiks `'` untuk awalan `=`, `+`, `-`, `@`).
   - `App\Http\Middleware\SecurityHeaders` dan `public/.htaccess` menetapkan `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` (khusus produksi HTTPS).
8. **Kebersihan Repositori Git**
   - Dilarang keras meng-commit `.env`, `*.sql`, `*.zip`, `docker-compose.override.yml`, private key (`*.pem`, `*.key`), atau folder `referensi/`.

---

## 4. Verifikasi & Suite Test Regresi Wajib

Sebelum merge ke branch `main` atau deploy ke produksi, jalankan suite pengujian:

```bash
php artisan test --compact
```

Suite regresi keamanan & isolasi inti di `tests/Feature/`:
- `SecurityHardeningTest.php` — break-glass Admin, XSS/HtmlSanitizer, isolasi `SiteSetting`, anti-SSRF Web Push, anti-escalation `UserController`, Kiosk PIN & bilik nonaktif, anti open-redirect notifikasi, masking email reset password, scoping divisi proker, dan lampiran privat.
- `ExternalCommitteeTest.php` — isolasi portal Panitia Eksternal & penguncian otomatis saat proker nonaktif.
- `PemiluTpsKioskIntegrationTest.php` & `ElectionManagementTest.php` — validasi DPT, anti-overwrite mode, token H-1 jam, TPS Operator, dan penguncian Kiosk.
- `WebPushNotificationTest.php` & `NotificationAndReminderTest.php` — VAPID encryption, subscription isolation, dan reminder jam tenang.
- `DynamicCertificateTest.php` — privasi masked email, unduh `public_token`, dan sinkronisasi penerima.
- `PublicationPipelineTest.php` & `Tahap0And1PlottingTest.php` — otorisasi 7 tahap publikasi dan aturan plotting.
