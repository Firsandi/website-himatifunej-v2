# Arsitektur Sistem — Website HIMATIF UNEJ V2

Dokumen ini menjelaskan anatomi teknis, pemisahan modul, domain data, strategi penyimpanan file, jadwal otomatisasi, serta alur pengembangan Website & Portal HIMATIF UNEJ V2.

> Untuk panduan operasional cPanel lihat [HANDOVER_PEMTEK.md](./HANDOVER_PEMTEK.md), standar UI/UX di [DESIGN_SYSTEM.md](./DESIGN_SYSTEM.md), dan standar keamanan di [SECURITY_AND_COMPLIANCE.md](./SECURITY_AND_COMPLIANCE.md).

---

## 1. Gambaran Arsitektur & Siklus Request

```mermaid
flowchart TD
    Client["Browser / Mobile PWA (public/sw.js)"] --> WebMW["Web Middleware (AuthenticateSession, EnsureUserIsActive, SecurityHeaders)"]
    WebMW --> Routes["Route Layer (routes/web.php)"]

    Routes --> AuthCtrl["Auth Controllers (Login, Google OAuth, Password Reset)"]
    Routes --> FrontCtrl["Frontpage Controllers (Publik & Portal /f, /sertifikat, /pemilu, /ithings)"]
    Routes --> DashCtrl["Dashboard Controllers (Admin/Gate, Pengurus, External, Shared)"]

    DashCtrl --> Policy["Gates (AppServiceProvider) & ProkerPolicy"]
    Policy --> Services["Domain Services (app/Services/*)"]
    FrontCtrl --> Services
    AuthCtrl --> Services

    Services --> DB["MySQL 8 Produksi / SQLite In-Memory Testing"]
    Services --> PubDisk["Public Disk (storage/app/public)"]
    Services --> PrivDisk["Private Disk (storage/app/private)"]
```

### Stack Teknologi Utama
- **Backend**: Laravel 13 (PHP 8.5 lokal/Docker, `ea-php83` pada shared hosting cPanel).
- **Database**: MySQL 8 (produksi & Docker) serta SQLite in-memory (PHPUnit).
- **Frontend**: Blade Components, Tailwind CSS v4, Alpine.js, Vite (`npm run build`).
- **PWA & Push**: `public/manifest.webmanifest`, `public/sw.js`, dan **Pure-PHP Web Push (RFC 8291/8292)** tanpa dependensi Composer tambahan.
- **Tanpa Ketergantungan `gd`/`imagick`**: Proses render E-Sertifikat (PNG & PDF) dipindahkan ke sisi browser melalui HTML5 Canvas (`resources/js/certificate-renderer.js`).

---

## 2. Struktur Direktori & Pemisahan Tanggung Jawab

### Controllers (`app/Http/Controllers/`)
- **`Auth/`**: `LoginController`, `GoogleAuthController` (OAuth email kampus `@mail.unej.ac.id`), `PasswordResetController`.
- **`Frontpage/`**: Seluruh halaman publik — `HomeController`, `PengurusController`, `ProkerController`, `BeritaController`, `IthingsController`, `IndonesiaRegionController`, `PemiluController`, `PublicFormController`, `CertificateController`, `NimCheckerController`, `ShortUrlRedirectController`.
- **`Dashboard/` (Shared Authenticated)**: Modul lintas peran — `AccountController`, `OnboardingController`, `AdoptionMonitorController`, `NotificationController`, `MeetingController`, `ProkerArchiveController`, `PublicationTicketController`, `PublicationScheduleController`, `PlottingController` (panel BPH).
- **`Dashboard/Admin/` (Operasional Berbasis Gate)**: Prefix URL `/dashboard/admin/*` bukan eksklusif untuk role `Admin`, melainkan dikelompokkan berdasarkan **Gate** (`manage-system`, `manage-system-critical`, `manage-publication`, `manage-pemilu`, `manage-pemilu-full`, `manage-ithings`, `manage-forms`, `manage-certificates`, `manage-short-urls`). Hanya halaman overview `/dashboard/admin` yang dibatasi khusus `role:admin` (*break-glass*).
- **`Dashboard/Pengurus/`**: Ruang kerja operasional pengurus (`DashboardController`, `PlottingController`, `ProkerController`, `JobdeskController`).
- **`Dashboard/External/`**: Portal terisolasi 4 menu bagi panitia non-pengurus (`DashboardController`, `ProkerController`).

### Domain Services (`app/Services/`)
| Service | Tanggung Jawab |
|---|---|
| `HtmlSanitizer` | Sanitasi HTML allowlist anti-XSS untuk seluruh konten rich-text (`{!! ... !!}`) |
| `PostContentService` | Normalisasi isi berita, ekstraksi gambar base64, & impor Google Docs |
| `DocxToHtmlService` | Konversi file `.docx` menjadi HTML terstruktur dengan batas ukuran aman |
| `ImageOptimizerService` | Kompresi/penyimpanan gambar unggahan secara aman |
| `ElectionService` | Validasi NIM TI Aktif, manajemen fase Pemilu, voting anonim online & bilik Kiosk, batch email token |
| `PlottingEligibilityService` | Aturan kelayakan plotting pengurus (periode 1-2, pemerataan, angkatan) |
| `ExternalCommitteeAccountService` | Auto-provisioning akun `UserRole::External` `<NIM>@mail.unej.ac.id` & flash kredensial |
| `NotificationService` | Orkestrasi notifikasi lonceng, email, Web Push, dan reminder bertingkat (jam tenang 22.00-07.00 WIB) |
| `WebPushService` | Manajemen VAPID keys terenkripsi, validasi endpoint anti-SSRF, & enkripsi payload `aes128gcm` |
| `IthingsSettingsService` | Pengaturan toko iThings (`SiteSetting` grup `ithings`), normalisasi WA, & generator tautan konfirmasi |
| `IthingsPromoService` | Evaluasi kode promo iThings berbasis harga server & kuota pemakaian |
| `PengurusService` | Agregasi direktori pengurus publik per periode & divisi |
| `SimpleXlsxExportService` | Generator ekspor `.xlsx` ringan tanpa dependensi berat |

### Policies & Enums
- **Policy**: `app/Policies/ProkerPolicy.php` (otorisasi `view`, `update`, `manageCommittee`, `manageJobdesk`, `submitJobdesk` yang di-scope ke `period_id` aktif).
- **Enums (`app/Enums/`)**: `UserRole`, `DivisionPosition`, `ProkerAssignmentStatus`, `ProkerMemberLevel`, `JobdeskStatus`, `PublicationTicketStatus`, `PostStatus`, `StudentStatus`, `VotingMode`, `EmailStatus`, `IthingsOrderStatus`, `IthingsPaymentStatus`.

---

## 3. Peta 7 Domain & 35 Model Database

| Domain | Model Eloquent (`app/Models/`) | Ringkasan Relasi & Fungsi |
|---|---|---|
| **1. Identitas & Organisasi** | `User`, `Period`, `Division`, `PeriodUser` | Struktur kabinet lintas periode, hierarki divisi/subdivisi (`parent_id`), penugasan jabatan & foto/video historis per periode. |
| **2. Plotting & Ruang Kerja Proker** | `PlottingWindow`, `Proker`, `ProkerDivision`, `ProkerDivisionQuota`, `ProkerUser`, `ProkerJobdesk`, `ProkerArchive`, `Meeting` | Jendela plotting, kuota SIE internal/eksternal, kepanitiaan proker, jobdesk per SIE & tahap, 6 slot arsip inti + fleksibel, serta jadwal rapat. |
| **3. Konten & Approval Publikasi** | `Category`, `Post`, `AlumniReview`, `SiteSetting`, `PublicationTicket`, `PublicationTicketLog`, `PublicationSchedule` | Berita website, testimoni alumni, pengaturan konten, tiket approval 7 tahap, log/komentar diskusi, dan kalender Timeline Share IG/WA. |
| **4. Pemilu & NIM Checker** | `NimRecord`, `Election`, `ElectionCandidate`, `ElectionVoter`, `ElectionBallot`, `ElectionKiosk` | Basis data mahasiswa TI, DPT Online/Offline, **surat suara anonim** (`election_ballots` sengaja tanpa `voter_id`), serta sesi bilik TPS Kiosk. |
| **5. iThings Marketplace** | `IthingsCategory`, `IthingsProduct`, `IthingsBatch`, `IthingsPromo`, `IthingsOrder`, `IthingsOrderItem` | Katalog produk PO/Ready Stock, varian harga server-side, batch PO, promo, pesanan ber-idempotency key, dan item rincian. |
| **6. Layanan Organisasi** | `CustomForm`, `CustomFormField`, `CustomFormSubmission`, `CustomFormAnswer`, `CertificateTemplate`, `Certificate`, `ShortUrl` | HIMATIF Forms terintegrasi Proker/Pemilu, template & data E-Sertifikat dinamis (`public_token`), serta Short URL berstatistik klik. |
| **7. Notifikasi & PWA Push** | `PortalNotification`, `PushSubscription` | Notifikasi internal lonceng dashboard dan langganan endpoint Web Push per perangkat user. |

---

## 4. Arsitektur Penyimpanan File & Proses Client-Side

### Strategi Dual-Disk Storage
1. **Public Disk (`storage/app/public` -> `/storage`)**: Hanya untuk aset yang memang tampil di halaman publik (foto/video pengurus, avatar internal, thumbnail berita, logo & galeri proker, foto produk & QRIS iThings, banner form publik, gambar template sertifikat).
2. **Private Disk (`storage/app/private`, disk `'local'`)**: Wajib untuk seluruh lampiran sensitif:
   - Lampiran pengumpulan jobdesk (`jobdesks/submissions`) -> disajikan lewat `dashboard.prokers.jobdesks.file`.
   - File unggahan responden HIMATIF Forms (`forms/{id}`) -> disajikan lewat `dashboard.admin.forms.answers.file`.
   - Bukti transfer pembayaran iThings (`ithings/payment-proofs`) -> disajikan lewat `dashboard.admin.ithings-orders.payment-proof`.
   - Seluruh endpoint download menyertakan header `X-Content-Type-Options: nosniff` dan mendukung fallback baca/hapus ke disk `'public'` untuk file historis.

### Client-Side Heavy Processing
- **E-Sertifikat Dinamis** (`resources/js/certificate-renderer.js`): Server hanya menyimpan 1 gambar template kosong dan koordinat JSON. Penggabungan nama, peran, nomor sertifikat, serta ekspor PNG/PDF berjalan di browser penerima (0 beban CPU server).
- **3D Preview & QR Code**: `resources/js/ithings-3d-viewer.js` dan pustaka `qrcode` dibundel lokal oleh Vite.

---

## 5. Scheduler Latar Belakang (`routes/console.php`)

Satu Cron Job per menit di cPanel (`artisan schedule:run`) menjalankan 3 jadwal otomatis (`withoutOverlapping`):
1. `elections:dispatch-online-tokens` (**setiap menit**) — Mengirim token email otomatis H-1 jam sebelum voting dimulai khusus pemilih mode `Online`.
2. `notifications:send-reminders` (**setiap 15 menit**) — Mengirim reminder bertingkat Publikasi (6/24/48 jam), Rapat (H-1 & 1 jam), Deadline Jobdesk, dan Penutupan Plotting dengan menghormati jam tenang **22.00-07.00 WIB**.
3. `periods:sync-current` (**harian**) — Memastikan periode tahun berjalan tersedia dan menonaktifkan pengurus yang telah melewati batas 3 periode aktif.

---

## 6. Konvensi Pengembangan, Git & Knowledge Graph

- **Carbon 3**: Pemanggilan `diffInMinutes($past)` / `diffInSeconds($past)` di Carbon 3 mengembalikan nilai negatif secara default. Selalu gunakan parameter `absolute: true` atau perbandingan eksplisit (`->isPast()`, `->addMinutes(60)->isPast()`).
- **Build Aset Frontend**: Jalankan `npm run build` setiap kali mengubah CSS/JS/Tailwind dan commit folder `public/build/` karena server produksi cPanel tidak menjalankan Node.js.
- **Alur Branch Git**:
  - Kembangkan fitur/perbaikan pada branch kerja `Firsandi`.
  - Saat rilis: `git checkout main && git merge --ff-only Firsandi && git push origin main`, lalu kembali ke branch `Firsandi`.
  - Remote `origin` terkonfigurasi **dual-push** ke `Firsandi/website-himatifunej-v2.git` dan `himatifilkomunej-dev/v2website-himatif.git`.
- **Pengujian & Formatting**:
  - Jalankan suite test: `php artisan test --compact` (atau melalui container Docker lokal bila PHP dijalankan di Docker).
  - Format kode PHP yang diubah: `vendor/bin/pint --dirty`.
- **Knowledge Graph Lokal (`graphify`)**:
  - Peta relasi modul dan *god nodes* tersedia di `graphify-out/GRAPH_REPORT.md`.
  - Segarkan indeks lokal setelah perubahan arsitektur besar dengan `graphify update .` (`.graphifyignore` wajib tetap mengecualikan `.env`, `*.sql`, `*.zip`, `referensi/`, `vendor/`, `node_modules/`, `storage/`, dan `public/build/`).
