/**
 * Global anti double-submit guard for all database-mutating forms (POST/PUT/PATCH/DELETE).
 * Disables submit buttons on submit, preserves clicked submitter name/value, and shows
 * a spinner + "Sedang diproses..." label. Automatically resets on bfcache restore.
 */
export function initSubmitGuard() {
    if (window.__himatifSubmitGuardReady) return;
    window.__himatifSubmitGuardReady = true;

    const SPINNER_SVG =
        '<svg class="inline-block w-3.5 h-3.5 mr-1.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">' +
        '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3.5"></circle>' +
        '<path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>' +
        '</svg>';

    const resetFormButtons = (form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[data-orig-html], input[data-orig-val]').forEach((btn) => {
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-wait');
            if (btn.dataset.origHtml !== undefined) {
                btn.innerHTML = btn.dataset.origHtml;
                delete btn.dataset.origHtml;
            }
            if (btn.dataset.origVal !== undefined) {
                btn.value = btn.dataset.origVal;
                delete btn.dataset.origVal;
            }
        });
        form.querySelectorAll('input[data-submitter-mirror="1"]').forEach((el) => el.remove());
    };

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (event.defaultPrevented) return;
            if (form.hasAttribute('data-no-submit-lock')) return;
            if ((form.getAttribute('target') || '').toLowerCase() === '_blank') return;

            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return;

            // If a data-confirm modal is intercepting this form, wait until confirmed
            if (form.hasAttribute('data-confirm') && !['1', 'true'].includes(form.dataset.confirmed || '')) return;

            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = '1';

            const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;

            // Preserve submitter name/value before disabling the button
            if (submitter && submitter.getAttribute('name')) {
                const mirror = document.createElement('input');
                mirror.type = 'hidden';
                mirror.name = submitter.getAttribute('name');
                mirror.value = submitter.getAttribute('value') ?? '';
                mirror.dataset.submitterMirror = '1';
                form.appendChild(mirror);
            }

            const buttons = Array.from(
                form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
            );

            buttons.forEach((btn) => {
                if (btn.disabled) return;
                const isPrimary = submitter ? btn === submitter : buttons.length === 1;
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-wait');

                if (isPrimary) {
                    const loadingText = btn.getAttribute('data-loading-text') || 'Sedang diproses...';
                    if (btn.tagName === 'BUTTON') {
                        btn.dataset.origHtml = btn.innerHTML;
                        btn.innerHTML = `<span class="inline-flex items-center justify-center">${SPINNER_SVG}<span>${loadingText}</span></span>`;
                    } else {
                        btn.dataset.origVal = btn.value;
                        btn.value = loadingText;
                    }
                }
            });
        },
        false
    );

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.querySelectorAll('form[data-submitting="1"]').forEach(resetFormButtons);
        }
    });
}
