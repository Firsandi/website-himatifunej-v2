import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import './certificate-renderer';
import { initCustomSelects } from './custom-select';
import { initCustomDatePickers } from './custom-datepicker';
import { initHimatifSplashScreen } from './splash-assembly';
import { initSubmitGuard } from './submit-guard';
import { initWalkthrough } from './walkthrough';

window.Alpine = Alpine;
window.QRCode = QRCode;
window.himatifCompressImage = async (blobOrFile, maxDim = 1400, outputType = 'image/png', trimTransparent = true) => {
    const bitmap = await createImageBitmap(blobOrFile);
    try {
        const srcCanvas = document.createElement('canvas');
        srcCanvas.width = bitmap.width;
        srcCanvas.height = bitmap.height;
        const srcCtx = srcCanvas.getContext('2d', { willReadFrequently: true });
        srcCtx.clearRect(0, 0, srcCanvas.width, srcCanvas.height);
        srcCtx.drawImage(bitmap, 0, 0);

        let cropX = 0;
        let cropY = 0;
        let cropW = srcCanvas.width;
        let cropH = srcCanvas.height;

        if (trimTransparent) {
            const { data, width, height } = srcCtx.getImageData(0, 0, srcCanvas.width, srcCanvas.height);
            let minX = width;
            let minY = height;
            let maxX = -1;
            let maxY = -1;
            const step = width * height > 2_000_000 ? 2 : 1;

            for (let y = 0; y < height; y += step) {
                for (let x = 0; x < width; x += step) {
                    if (data[(y * width + x) * 4 + 3] > 12) {
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                    }
                }
            }

            if (maxX > minX && maxY > minY) {
                const padX = Math.round((maxX - minX) * 0.02);
                const padY = Math.round((maxY - minY) * 0.02);
                cropX = Math.max(0, minX - padX);
                cropY = Math.max(0, minY - padY);
                cropW = Math.min(width - cropX, (maxX - minX + 1) + padX * 2);
                cropH = Math.min(height - cropY, (maxY - minY + 1) + padY * 2);
            }
        }

        const scale = Math.min(1, maxDim / Math.max(cropW, cropH));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(cropW * scale));
        canvas.height = Math.max(1, Math.round(cropH * scale));
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(srcCanvas, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

        const preferred = outputType === 'image/webp' ? 'image/webp' : 'image/png';
        let resultBlob = await new Promise((resolve) => canvas.toBlob(resolve, preferred, preferred === 'image/webp' ? 0.9 : undefined));
        if (resultBlob && resultBlob.size > 3 * 1024 * 1024 && preferred === 'image/png') {
            const webpBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.9));
            if (webpBlob && webpBlob.size < resultBlob.size) resultBlob = webpBlob;
        }
        const finalBlob = resultBlob || blobOrFile;
        const ext = finalBlob.type === 'image/webp' ? 'webp' : 'png';
        return { blob: finalBlob, ext, mime: finalBlob.type || 'image/png' };
    } finally {
        bitmap.close?.();
    }
};
Alpine.start();

const initResponsiveDashTables = () => {
    document.querySelectorAll('table.dash-table:not([data-no-card-mobile])').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th')).map((th) =>
            (th.textContent || '').replace(/\s+/g, ' ').trim()
        );
        if (!headers.length) return;

        table.querySelectorAll('tbody tr').forEach((tr) => {
            const cells = Array.from(tr.children).filter((el) => el.tagName === 'TD');
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                cells[0].setAttribute('data-empty-cell', '1');
                return;
            }
            cells.forEach((td, idx) => {
                if (!td.hasAttribute('data-label') && headers[idx]) {
                    td.setAttribute('data-label', headers[idx]);
                }
            });
        });
    });
};

const initDashboardSkeletonLoader = () => {
    const showMainSkeleton = () => {
        const main = document.querySelector('main');
        if (!main || document.getElementById('dash-page-skeleton')) return;

        const overlay = document.createElement('div');
        overlay.id = 'dash-page-skeleton';
        overlay.className = 'mt-4 space-y-3 animate-pulse';
        overlay.innerHTML =
            '<div class="grid grid-cols-2 lg:grid-cols-4 gap-3">' +
                '<div class="h-20 rounded-2xl bg-[#E6DEC8]/70"></div>' +
                '<div class="h-20 rounded-2xl bg-[#E6DEC8]/70"></div>' +
                '<div class="h-20 rounded-2xl bg-[#E6DEC8]/70 hidden lg:block"></div>' +
                '<div class="h-20 rounded-2xl bg-[#E6DEC8]/70 hidden lg:block"></div>' +
            '</div>' +
            '<div class="rounded-2xl bg-white border border-[#DDD4C0]/70 p-4 space-y-3">' +
                '<div class="h-4 w-1/3 rounded bg-[#E6DEC8]/80"></div>' +
                '<div class="h-10 w-full rounded-xl bg-[#F2ECE0]"></div>' +
                '<div class="h-10 w-full rounded-xl bg-[#F2ECE0]"></div>' +
                '<div class="h-10 w-full rounded-xl bg-[#F2ECE0]"></div>' +
            '</div>';

        const existingWrap = main.querySelector('.dash-table-wrap, [data-skeleton-target]');
        if (existingWrap) {
            existingWrap.style.opacity = '0.35';
            existingWrap.parentNode?.insertBefore(overlay, existingWrap);
        } else {
            main.appendChild(overlay);
        }
    };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' && !form.hasAttribute('data-no-skeleton') && form.closest('main')) {
            showMainSkeleton();
        }
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest('main nav a[href], main [data-skeleton-link]');
        if (!link || link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) return;
        const href = link.getAttribute('href') || '';
        if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
            showMainSkeleton();
        }
    });

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            document.getElementById('dash-page-skeleton')?.remove();
            document.querySelectorAll('.dash-table-wrap, [data-skeleton-target]').forEach((el) => {
                el.style.opacity = '';
            });
        }
    });
};

const bootCustomControls = () => {
    initHimatifSplashScreen();
    initCustomSelects();
    initCustomDatePickers();
    initResponsiveDashTables();
    initSubmitGuard();
    initDashboardSkeletonLoader();
    initWalkthrough();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootCustomControls);
} else {
    bootCustomControls();
}
