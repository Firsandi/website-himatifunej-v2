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
