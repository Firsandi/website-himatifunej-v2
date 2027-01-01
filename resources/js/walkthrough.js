import { driver } from 'driver.js';

/**
 * Resolve the first visible DOM element matching a selector or comma-separated fallback list.
 */
const resolveVisibleElement = (selector) => {
    if (!selector) return null;
    const candidates = Array.isArray(selector) ? selector : [selector];

    for (const sel of candidates) {
        try {
            const el = document.querySelector(sel);
            if (!el) continue;
            const rect = el.getBoundingClientRect();
            const style = window.getComputedStyle(el);
            const isVisible =
                style.display !== 'none' &&
                style.visibility !== 'hidden' &&
                style.opacity !== '0' &&
                rect.width > 0 &&
                rect.height > 0;
            if (isVisible) return el;
        } catch {
            // Ignore malformed selectors
        }
    }

    return null;
};

/**
 * Registered interactive walkthrough definitions mapped to real HIMATIF dashboard elements.
 */
const WALKTHROUGH_REGISTRY = {
    'guide-center': [
        {
            selector: ['[data-walkthrough="guide-search"]'],
            title: 'Pencarian Panduan Instan',
            description: 'Ketik topik apa pun (misalnya publikasi, plotting, e-sertifikat) atau tekan tombol "/" di keyboard untuk langsung mencari.',
            side: 'bottom',
        },
        {
            selector: ['[data-walkthrough="guide-role-shortcuts"]'],
            title: 'Untuk Peran Anda',
            description: 'Tiga pintasan panduan paling relevan yang otomatis menyesuaikan dengan jabatan dan kepanitiaan aktif Anda.',
            side: 'bottom',
        },
        {
            selector: ['[data-walkthrough="guide-groups"]'],
            title: 'Panduan per Kategori',
            description: 'Klik baris panduan mana pun untuk membuka dokumentasi lengkap beserta langkah detail, catatan penting, dan FAQ.',
            side: 'top',
        },
    ],
    'dashboard-nav': [
        {
            selector: ['aside nav'],
            title: 'Navigasi Utama Dashboard',
            description: 'Seluruh modul sesuai hak akses peran Anda (Proker, Plotting, Publikasi, Layanan, dan Panduan) tersedia di sidebar ini.',
            side: 'right',
        },
        {
            selector: ['main header', 'main h1'],
            title: 'Header Halaman & Aksi Cepat',
            description: 'Setiap halaman menampilkan judul modul, tombol aksi utama berwarna marun, serta tombol "Cara Pakai" untuk bantuan cepat.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-card', 'main'],
            title: 'Area Kerja Utama',
            description: 'Di sinilah data, formulir, dan tugas operasional Anda dikelola. Semua perubahan langsung tersimpan aman ke sistem.',
            side: 'top',
        },
    ],
    publications: [
        {
            selector: ['main h1', 'main header'],
            title: 'Approval Publikasi 7 Tahap',
            description: 'Kelola seluruh pengajuan skrip CO Humas, review Medsos, desain CO PDD, review Medfo, hingga ACC BPH Inti dalam satu alur.',
            side: 'bottom',
        },
        {
            selector: ['main [data-walkthrough="publications-filters"]', 'main form', 'main .dash-card'],
            title: 'Filter & Daftar Tiket Publikasi',
            description: 'Pantau status tiket yang menunggu tindakan Anda, kirim revisi, atau tandai Sudah Tayang setelah dipublikasikan.',
            side: 'top',
        },
    ],
    'publications-timeline': [
        {
            selector: ['main h1', 'main header'],
            title: 'Timeline Share (IG & WA Story)',
            description: 'Ajukan slot tanggal upload maksimal H-5 agar jadwal publikasi antar proker tidak bentrok dan mendapat ACC Medsos.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-card', 'main .dash-table-wrap'],
            title: 'Kalender & Daftar Jadwal Upload',
            description: 'Cek slot tanggal yang sudah di-ACC, salin caption final dari Tiket 7 Tahap yang tertaut, dan pantau pembagian WA Story divisi.',
            side: 'top',
        },
    ],
    'pengurus-plotting': [
        {
            selector: ['main h1', 'main header'],
            title: 'Plotting Kepanitiaan Mandiri',
            description: 'Periksa status jadwal plotting yang sedang dibuka BPH Inti dan kuota pilihan proker Anda.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-card'],
            title: 'Daftar Proker & Sisa Kuota SIE',
            description: 'Buka kartu proker bertanda Plotting Terbuka untuk membaca tupoksi tiap SIE sebelum mengklik Pilih SIE.',
            side: 'top',
        },
    ],
    'bph-plotting': [
        {
            selector: ['main h1', 'main header'],
            title: 'Panel Plotting BPH',
            description: 'Atur jadwal buka-tutup window plotting, pemerataan proker, penetapan BPH Proker, dan toggle Panitia Eksternal.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-card', 'main .dash-table-wrap'],
            title: 'Pengaturan Kuota & Finalisasi',
            description: 'Sesuaikan kuota internal tiap SIE, pantau distribusi pengajuan pengurus, lalu klik Finalisasi setelah jadwal ditutup.',
            side: 'top',
        },
    ],
    'proker-workspace': [
        {
            selector: ['main h1', 'main header'],
            title: 'Ruang Kerja Proker 4 Tab',
            description: 'Seluruh informasi publik, kepanitiaan, jobdesk, dan arsip program kerja dikelola terpusat di halaman ini.',
            side: 'bottom',
        },
        {
            selector: ['main [role="tablist"]', 'main .dash-card'],
            title: 'Navigasi 4 Tab Operasional',
            description: 'Berpindah antara Tab Info, Kepanitiaan (termasuk Panitia Eksternal), Jobdesk (upload privat & review CO), dan 6 Slot Arsip Inti.',
            side: 'bottom',
        },
    ],
    forms: [
        {
            selector: ['main h1', 'main header'],
            title: 'HIMATIF Forms',
            description: 'Buat formulir pendaftaran event, oprek, survei, atau Mode Pemilu tanpa perlu platform eksternal.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-table-wrap', 'main .dash-card'],
            title: 'Daftar Formulir & Respon Privat',
            description: 'Kelola pertanyaan, pantau respon grafik, unduh lampiran privat responden, atau ajukan penautan ke halaman publik /proker.',
            side: 'top',
        },
    ],
    certificates: [
        {
            selector: ['main h1', 'main header'],
            title: 'E-Sertifikat Dinamis (HTML5 Canvas)',
            description: 'Unggah template 2000 x 1414 px, atur posisi teks di canvas, dan terbitkan sertifikat PNG/PDF tanpa membebani storage server.',
            side: 'bottom',
        },
        {
            selector: ['main .dash-card'],
            title: '3 Tab Template, Penerbitan & Distribusi',
            description: 'Gunakan jalur 1-Klik Tarik Panitia Proker, Tarik Pengurus Periode, Impor Massal CSV, atau Tambah Satuan lalu bagikan link /sertifikat.',
            side: 'top',
        },
    ],
};

const buildValidSteps = (walkthroughId) => {
    const rawSteps = WALKTHROUGH_REGISTRY[walkthroughId];
    if (!Array.isArray(rawSteps) || rawSteps.length === 0) {
        return [];
    }

    return rawSteps
        .map((step) => {
            const element = resolveVisibleElement(step.selector);
            if (!element) return null;

            return {
                element,
                popover: {
                    title: step.title,
                    description: step.description,
                    side: step.side || 'bottom',
                    align: step.align || 'start',
                },
            };
        })
        .filter(Boolean);
};

let activeDriver = null;

export const hasValidWalkthrough = (walkthroughId) => {
    return buildValidSteps(walkthroughId).length > 0;
};

export const startWalkthrough = (walkthroughId) => {
    const steps = buildValidSteps(walkthroughId);
    if (steps.length === 0) {
        return false;
    }

    if (activeDriver) {
        try {
            activeDriver.destroy();
        } catch {
            // Ignore cleanup errors
        }
        activeDriver = null;
    }

    activeDriver = driver({
        showProgress: true,
        animate: true,
        smoothScroll: true,
        allowClose: true,
        overlayColor: '#0B2538',
        overlayOpacity: 0.62,
        stagePadding: 8,
        stageRadius: 18,
        popoverClass: 'himatif-driver-popover',
        progressText: 'Langkah {{current}} dari {{total}}',
        nextBtnText: 'Berikutnya &rarr;',
        prevBtnText: '&larr; Sebelumnya',
        doneBtnText: 'Selesai',
        steps,
        onPopoverRender: (popover) => {
            // Add an explicit "Lewati" skip button in the footer for quick dismissal
            const footer = popover.footer;
            if (footer && !footer.querySelector('.himatif-driver-skip')) {
                const skipBtn = document.createElement('button');
                skipBtn.type = 'button';
                skipBtn.className = 'himatif-driver-skip';
                skipBtn.textContent = 'Lewati';
                skipBtn.addEventListener('click', () => {
                    activeDriver?.destroy();
                });
                footer.insertBefore(skipBtn, footer.firstChild);
            }
        },
        onDestroyed: () => {
            activeDriver = null;
        },
    });

    activeDriver.drive();
    return true;
};

export const initWalkthrough = () => {
    window.HimatifWalkthrough = {
        start: startWalkthrough,
        hasValidSteps: hasValidWalkthrough,
        list: () => Object.keys(WALKTHROUGH_REGISTRY),
    };

    // Auto-launch walkthrough when arriving with ?walkthrough=<id>
    const params = new URLSearchParams(window.location.search);
    const requestedTour = params.get('walkthrough');
    if (requestedTour && WALKTHROUGH_REGISTRY[requestedTour]) {
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('walkthrough');
        window.history.replaceState({}, '', cleanUrl);

        window.setTimeout(() => {
            startWalkthrough(requestedTour);
        }, 320);
    }
};
