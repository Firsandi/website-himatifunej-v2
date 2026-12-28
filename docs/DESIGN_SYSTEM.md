# Design System & Panduan UI/UX Clean Minimalist — HIMATIF UNEJ V2

Dokumen ini merupakan **pakem tunggal desain antarmuka** untuk seluruh pengembangan dan pembaruan UI pada Website & Portal HIMATIF UNEJ V2, baik untuk **Frontpage Publik** maupun **Dashboard Internal**.

> Aset desain master tersimpan di `design/himatif-v2-master.figcraft` dan `design/himatif-v2-master.fig`.

---

## 1. Filosofi Clean Minimalist HIMATIF

Desain HIMATIF V2 mempertahankan identitas warna resmi organisasi namun menerapkannya dengan pendekatan **Clean Minimalist**: tenang, kontras mudah dibaca, minim ornamen dekoratif, dan fokus pada aksi utama pengguna.

### Aturan Proporsi Warna 70-20-10
- **70% Permukaan Terang (Surface & Whitespace)**: Gunakan warna krem hangat (`#FEF9F1` di Frontpage, `#FAF5EB` di Dashboard) dan putih bersih (`#FFFFFF`) sebagai latar utama halaman serta kartu konten agar mata tidak cepat lelah.
- **20% Kontras Struktural & Teks Utama**: Gunakan biru navy gelap (`#013049` / `#02314A` di Frontpage, `#0B2538` / `#102332` di Dashboard) untuk tipografi utama, sidebar, dan blok seksi kontras tegas.
- **10% Aksen Fungsional**: Gunakan merah marun (`#910E19` di Frontpage, `#8C2518` di Dashboard) **khusus** untuk tombol CTA utama (*Primary CTA*), *eyebrow label*, status aktif/urgent, atau garis aksen tipis — **bukan** sebagai warna latar penuh seluruh kartu konten.

### Prinsip Tata Letak & Hierarki
- **Satu Primary CTA per Area Pandang**: Setiap header halaman atau kartu hanya boleh menonjolkan maksimal satu tombol utama (`dash-btn-primary` / tombol marun). Aksi sekunder dikelompokkan sebagai tombol *outline*, *soft*, atau *dropdown*.
- **Geometri Konsisten**: Gunakan radius standar `rounded-2xl` (komponen/kartu kecil) atau `rounded-3xl` (kartu utama) dengan border tipis `1px` (`border-[#013049]/10` di Frontpage, `border-[#DDD4C0]/70` di Dashboard).
- **Hindari Ornamen Poster Berlebih**: Jangan menumpuk pita dekorasi pinggir, potongan sudut asimetris (`clip-path`), sudut radius ekstrem (`rounded-br-[8rem]`, `border-radius: 120px`), border tebal abu-abu (`border-4 border-gray-600`), atau gradasi langsung dari krem terang ke navy gelap (`linear-gradient(#FEF9F1, #013049)`) yang menghasilkan warna tengah keruh.

---

## 2. Dua Konteks Desain & Bundle Vite

Aplikasi memisahkan antarmuka publik dan internal ke dalam dua bundle Vite berbeda agar identitas visual dan bobot aset tetap optimal.

### A. Frontpage & Layar Publik
Digunakan pada seluruh halaman yang dilihat masyarakat umum dan mahasiswa non-pengurus, **termasuk Bilik Suara / Kiosk Pemilu** (`resources/views/dashboard/admin/elections/kiosk.blade.php`).

- **Asset Bundle**: `@vite(['resources/css/frontpage.css', 'resources/js/frontpage.js'])`
- **Tipografi**: `Nunito` (`--font-sans`)
- **Token Warna (`resources/css/frontpage.css`)**:

| Token | Hex | Penggunaan |
|---|---|---|
| `--color-himatif-cream` | `#FEF9F1` | Latar halaman utama & permukaan terang |
| White | `#FFFFFF` | Permukaan kartu konten & panel input |
| `--color-himatif-navy` | `#002F49` | Aksen footer & elemen interaktif navy |
| `--color-himatif-dark` | `#013049` | Teks utama, heading, tombol sekunder |
| `--color-himatif-section` | `#02314A` | Latar seksi gelap kontras |
| `--color-himatif-red` | `#910E19` | Primary CTA, eyebrow label, badge penting |
| `--color-himatif-ink` | `#00101A` | Teks kontras tinggi & navbar pill |

- **Skala Tipografi Mobile (`<= 768px`, didefinisikan di `:root`)**:
  - `--fp-m-hero-title`: `1.5rem` (24px) — Judul utama halaman (`H1`)
  - `--fp-m-pill-title`: `1.125rem` (18px) — Header seksi / pill label
  - `--fp-m-section-title`: `1.25rem` (20px) — Judul seksi (`H2`)
  - `--fp-m-subtitle`: `0.9375rem` (15px) — Subjudul / teks pengantar
  - `--fp-m-card-title`: `0.9375rem` (15px) — Judul kartu 1 kolom
  - `--fp-m-card-title-sm`: `0.875rem` (14px) — Judul kartu 2 kolom
  - `--fp-m-body`: `0.875rem` (14px) — Paragraf & isi teks
  - `--fp-m-meta`: `0.75rem` (12px) — Tanggal, cuplikan, teks bantu
  - `--fp-m-badge`: `0.6875rem` (11px) — Badge & tag kecil

- **Pola Pakem Halaman Frontpage**:
  - **Header Editorial**: Gunakan *eyebrow* kecil (`text-xs font-extrabold uppercase tracking-widest text-[#910E19]`) di atas `H1` proporsional (`text-3xl sm:text-5xl font-black text-[#013049]`), bukan pill merah raksasa bertumpuk `H1` `text-8xl`.
  - **Keterbacaan Paragraf**: Gunakan rata kiri (`text-left`) dengan batas lebar `max-w-prose` (atau `max-w-2xl` untuk intro terpusat). Hindari `text-justify` pada kolom sempit dan hindari `<br>` manual untuk memutus kalimat.
  - **Kartu Konten (Proker, Berita, Alumni, iThings)**: Gunakan latar putih/krem dengan border halus, gambar rasio konsisten (`aspect-video` atau `aspect-square`), ukuran judul seragam antar kartu dengan `line-clamp-2`, dan seluruh informasi penting terbaca tanpa wajib *hover*.

### B. Dashboard Internal (Admin, Pengurus, Panitia Eksternal)
Digunakan pada seluruh rute `/dashboard/*` (kecuali layar Bilik Kiosk Pemilu) serta halaman autentikasi `/login`, `/forgot-password`, `/reset-password`.

- **Asset Bundle**: `@vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])`
- **Tipografi**:
  - Body: `Instrument Sans` (`--font-sans`)
  - Heading (`h1`, `h2`, `h3`, `.font-display`): `Bricolage Grotesque` (`--font-display`)
  - Data teknis / NIM / Kode Pesanan / Token (`.font-mono`): `JetBrains Mono` (`--font-mono`)
- **Token Warna PDH (`resources/css/dashboard.css`)**:

| Token | Hex | Penggunaan |
|---|---|---|
| `--color-pdh-cream` | `#FAF5EB` | Latar kanvas utama dashboard |
| `--color-pdh-sand` | `#F2ECE0` | Latar header tabel, input, tombol soft |
| `--color-pdh-khaki` | `#E6DEC8` | Container tab segmented & panel sekunder |
| `--color-pdh-border` | `#DDD4C0` | Border standar kartu, input, pemisah |
| `--color-pdh-navy` | `#0B2538` | Sidebar, tombol sekunder, heading tegas |
| `--color-pdh-maroon` | `#8C2518` | Primary CTA, menu aktif, indikator urgent |
| `--color-pdh-maroon-hover` | `#721D13` | State hover Primary CTA |
| `--color-pdh-ink` | `#102332` | Warna teks utama |
| `--color-pdh-muted` | `#5F6368` | Teks sekunder, label meta, placeholder |

- **Skala Tipografi Mobile (`< 640px`, didefinisikan di `:root`)**:
  - `--dash-m-h1`: `1.375rem` (22px)
  - `--dash-m-h2`: `1.1875rem` (19px)
  - `--dash-m-h3`: `0.9375rem` (15px)
  - `--dash-m-h4`: `0.875rem` (14px)
  - `--dash-m-body`: `0.8125rem` (13px)
  - `--dash-m-label`: `0.75rem` (12px)
  - `--dash-m-badge`: `0.6875rem` (11px)

---

## 3. Katalog Utility Class & Komponen Blade Standar

Selalu gunakan class dan komponen di bawah ini sebelum membuat gaya kustom baru:

### Utility Classes (`resources/css/dashboard.css`)
- **Kartu & Tabel**:
  - `.dash-card` — Kartu Bento putih dengan `rounded-[28px]`, border tipis `#DDD4C0/60`, dan bayangan halus.
  - `.dash-table-wrap` + `.dash-table`, `.dash-thead`, `.dash-th`, `.dash-td`, `.dash-tr` — Tabel responsif yang **otomatis berubah menjadi daftar kartu vertikal di layar `< 640px`**.
    - Tambahkan `data-label="Nama Kolom"` pada setiap `<td>` agar label kolom tampil rapi di mobile.
    - Tambahkan `data-empty-cell="1"` pada `<td>` baris kosong (*empty state*).
    - Tambahkan atribut `data-no-card-mobile` pada `<table>` hanya jika tabel memang wajib tetap horizontal (*scroll-x*).
- **Tombol (Pill Buttons)**:
  - Ukuran: `.dash-btn` (standar), `.dash-btn-sm` (ringkas untuk tabel/toolbar).
  - Varian: `.dash-btn-primary` (maroon), `.dash-btn-secondary` (navy), `.dash-btn-outline`, `.dash-btn-soft`, `.dash-btn-danger`, `.dash-btn-success`, `.dash-btn-warning`.
- **Form Controls**:
  - `.dash-label`, `.dash-input`, `.dash-select`.
  - Input `<select>` dan tanggal secara otomatis ditingkatkan tampilannya secara lintas browser oleh `resources/js/custom-select.js` (`.dash-cselect-*`) dan `resources/js/custom-datepicker.js` (`.dash-cdate-*`).
- **Badges**:
  - `.dash-badge` dikombinasikan dengan `.dash-badge-success`, `.dash-badge-warning`, `.dash-badge-danger`, `.dash-badge-info`, `.dash-badge-neutral`, atau `.dash-badge-navy`.

### Komponen Blade Reusable (`resources/views/components/dashboard/`)
| Komponen | Fungsi |
|---|---|
| `<x-dashboard.layout>` | kerangka utama sidebar, topbar desktop, bottom nav mobile, drawer notifikasi, dan PWA prompt |
| `<x-dashboard.page-header>` | header halaman standar (eyebrow, judul, deskripsi, slot `:actions`) |
| `<x-dashboard.stat-card>` | kartu KPI konsisten (gunakan aksen maroon hanya untuk metrik *action required* > 0) |
| `<x-dashboard.filter-bar>` | bar pencarian + popover filter terpadu |
| `<x-dashboard.pagination :paginator="..." />` | pagination responsif desktop/mobile berbahasa Indonesia (wajib dipakai di seluruh tabel dashboard) |
| `<x-dashboard.help-button>` | tombol `? Cara Pakai` dengan modal langkah SOP & deep-link ke `/dashboard/panduan` |
| `<x-dashboard.alert>` | notifikasi flash `success` / `error` / `warning` / `info` |
| `<x-dashboard.file-input>` | komponen unggah file seragam dengan nama file terpilih |
| `<x-dashboard.password-fields>` | input password + konfirmasi + indikator kekuatan password |
| `<x-dashboard.election-tabs>` | navigasi tab modul Pemilu |

---

## 4. Aturan Ketat UI (Do & Don't)

### Wajib Dilakukan (Do)
- **Bundling Lokal via Vite**: Install semua pustaka JS melalui `npm` dan import via `resources/js/` (contoh: `window.QRCode` di `dashboard.js`). Setiap mengubah CSS/JS atau menambah class Tailwind baru, wajib jalankan `npm run build` dan ikut commit folder `public/build/`.
- **Animasi Ringan & Cepat**: Gunakan durasi transisi `150ms` hingga `300ms` dengan pergeseran kecil (`translate-y-2`, `ease-out`) agar antarmuka terasa responsif.
- **Aksesibilitas Sentuh & Keyboard**: Pastikan dropdown, modal, dan kartu interaktif dapat diakses lewat klik/tap serta fokus keyboard (`Tab`, `Escape`, `:focus-within`), bukan hanya `:hover`.
- **Konfirmasi Aksi Destruktif**: Gunakan atribut `data-confirm` dari `resources/js/submit-guard.js` pada form hapus/reset/logout agar konsisten tanpa `window.confirm()` bawaan browser.

### Dilarang (Don't)
- **Dilarang Memakai Karakter Titik Tengah atau Bullet Dot sebagai Pemisah Metadata**: Jangan pernah menggunakan titik tengah atau simbol bullet sebagai pemisah antara nama, NIM, angkatan, tanggal, atau status baik di Blade maupun di Figma/FigCraft. Gunakan badge, kolom/baris terpisah, tanda `-`, atau `|`. *(Satu-satunya pengecualian adalah mask placeholder input password pada `resources/views/auth/login.blade.php`.)*
- **Dilarang Memuat Script CDN Eksternal**: Kebijakan `Content-Security-Policy` (`script-src 'self'`) akan memblokir script pihak ketiga.
- **Dilarang Menggunakan Desain Dashboard di Halaman Publik**: Halaman publik (termasuk Kiosk Pemilu) wajib memakai `frontpage.css` + font `Nunito`.
- **Dilarang Menumpuk Banner Persisten yang Mendorong Konten**: Pengingat opsional (seperti ajakan aktifkan Web Push) harus menghormati pilihan dismiss user secara persisten dan tidak mengganggu alur kerja utama.
