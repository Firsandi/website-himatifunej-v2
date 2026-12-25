/**
 * Global lightweight custom Date, DateTime (24h WIB), and Month picker for HIMATIF Dashboard.
 * Replaces native OS date/datetime-local/month popups with a consistent PDH-styled calendar
 * while staying 100% synced with form submission, onchange handlers, and Alpine x-model.
 */

const MONTHS_FULL = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const DAYS_SHORT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

let activePicker = null;

function pad2(n) {
    return String(n).padStart(2, '0');
}

function closeActivePicker() {
    if (!activePicker) return;
    const { popover, trigger, cleanup } = activePicker;
    popover.remove();
    trigger.setAttribute('aria-expanded', 'false');
    trigger.classList.remove('is-open');
    if (cleanup) cleanup();
    activePicker = null;
}

function parseInputValue(type, raw) {
    const val = (raw || '').trim();
    if (!val) return null;

    if (type === 'month') {
        const m = val.match(/^(\d{4})-(\d{2})$/);
        if (!m) return null;
        return { year: +m[1], month: +m[2] - 1, day: 1, hour: 8, minute: 0 };
    }

    if (type === 'date') {
        const m = val.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return null;
        return { year: +m[1], month: +m[2] - 1, day: +m[3], hour: 8, minute: 0 };
    }

    // datetime-local
    const m = val.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
    if (!m) return null;
    return { year: +m[1], month: +m[2] - 1, day: +m[3], hour: +m[4], minute: +m[5] };
}

function formatIso(type, state) {
    if (!state) return '';
    if (type === 'month') {
        return `${state.year}-${pad2(state.month + 1)}`;
    }
    const datePart = `${state.year}-${pad2(state.month + 1)}-${pad2(state.day)}`;
    if (type === 'date') return datePart;
    return `${datePart}T${pad2(state.hour)}:${pad2(state.minute)}`;
}

function formatDisplay(type, raw, placeholder) {
    const parsed = parseInputValue(type, raw);
    if (!parsed) {
        if (placeholder) return placeholder;
        if (type === 'month') return 'Pilih bulan...';
        if (type === 'datetime-local') return 'Pilih tanggal & jam...';
        return 'Pilih tanggal...';
    }
    if (type === 'month') {
        return `${MONTHS_FULL[parsed.month]} ${parsed.year}`;
    }
    const dStr = `${parsed.day} ${MONTHS_SHORT[parsed.month]} ${parsed.year}`;
    if (type === 'date') return dStr;
    return `${dStr}, ${pad2(parsed.hour)}:${pad2(parsed.minute)} WIB`;
}

function setNativeValue(input, nextVal, labelEl, trigger) {
    const prev = input.value;
    input.value = nextVal;
    labelEl.textContent = formatDisplay(input.type, nextVal, input.getAttribute('placeholder'));
    trigger.classList.toggle('is-placeholder', !nextVal);
    if (prev !== nextVal) {
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function syncTrigger(input, wrapper, trigger, labelEl) {
    const style = window.getComputedStyle(input);
    const isHidden = input.hidden || style.display === 'none';
    wrapper.style.display = isHidden ? 'none' : '';

    trigger.disabled = Boolean(input.disabled);
    trigger.classList.toggle('is-disabled', Boolean(input.disabled));

    const val = input.value || '';
    labelEl.textContent = formatDisplay(input.type, val, input.getAttribute('placeholder'));
    trigger.classList.toggle('is-placeholder', !val);
}

function openPicker(input, trigger, labelEl) {
    if (input.disabled) return;
    if (activePicker && activePicker.input === input) {
        closeActivePicker();
        return;
    }
    closeActivePicker();

    const type = input.type; // 'date' | 'datetime-local' | 'month'
    const now = new Date();
    const initial = parseInputValue(type, input.value);

    let viewYear = initial ? initial.year : now.getFullYear();
    let viewMonth = initial ? initial.month : now.getMonth();
    let selected = initial ? { ...initial } : null;

    const popover = document.createElement('div');
    popover.className = 'dash-cdate-popover';
    popover.setAttribute('role', 'dialog');

    const render = () => {
        popover.innerHTML = '';

        // Header
        const header = document.createElement('div');
        header.className = 'dash-cdate-header';

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'dash-cdate-nav';
        prevBtn.innerHTML = '&lsaquo;';
        prevBtn.setAttribute('aria-label', type === 'month' ? 'Tahun sebelumnya' : 'Bulan sebelumnya');
        prevBtn.addEventListener('click', () => {
            if (type === 'month') {
                viewYear--;
            } else if (viewMonth === 0) {
                viewMonth = 11;
                viewYear--;
            } else {
                viewMonth--;
            }
            render();
        });

        const title = document.createElement('div');
        title.className = 'dash-cdate-title';
        title.textContent = type === 'month' ? String(viewYear) : `${MONTHS_FULL[viewMonth]} ${viewYear}`;

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'dash-cdate-nav';
        nextBtn.innerHTML = '&rsaquo;';
        nextBtn.setAttribute('aria-label', type === 'month' ? 'Tahun berikutnya' : 'Bulan berikutnya');
        nextBtn.addEventListener('click', () => {
            if (type === 'month') {
                viewYear++;
            } else if (viewMonth === 11) {
                viewMonth = 0;
                viewYear++;
            } else {
                viewMonth++;
            }
            render();
        });

        header.appendChild(prevBtn);
        header.appendChild(title);
        header.appendChild(nextBtn);
        popover.appendChild(header);

        if (type === 'month') {
            const monthGrid = document.createElement('div');
            monthGrid.className = 'dash-cdate-month-grid';
            MONTHS_SHORT.forEach((label, mIdx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dash-cdate-month-btn';
                btn.textContent = label;
                const isSel = selected && selected.year === viewYear && selected.month === mIdx;
                const isCurr = now.getFullYear() === viewYear && now.getMonth() === mIdx;
                if (isSel) btn.classList.add('is-selected');
                else if (isCurr) btn.classList.add('is-today');

                btn.addEventListener('click', () => {
                    selected = { year: viewYear, month: mIdx, day: 1, hour: 0, minute: 0 };
                    setNativeValue(input, formatIso('month', selected), labelEl, trigger);
                    closeActivePicker();
                    trigger.focus();
                });
                monthGrid.appendChild(btn);
            });
            popover.appendChild(monthGrid);
        } else {
            // Day-of-week header
            const dowRow = document.createElement('div');
            dowRow.className = 'dash-cdate-dow';
            DAYS_SHORT.forEach((d) => {
                const sp = document.createElement('span');
                sp.textContent = d;
                dowRow.appendChild(sp);
            });
            popover.appendChild(dowRow);

            // Day grid
            const grid = document.createElement('div');
            grid.className = 'dash-cdate-grid';

            const firstDay = new Date(viewYear, viewMonth, 1);
            const offset = (firstDay.getDay() + 6) % 7; // Monday = 0
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

            for (let i = 0; i < offset; i++) {
                const empty = document.createElement('span');
                grid.appendChild(empty);
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dash-cdate-day';
                btn.textContent = String(d);

                const isSel = selected && selected.year === viewYear && selected.month === viewMonth && selected.day === d;
                const isToday = now.getFullYear() === viewYear && now.getMonth() === viewMonth && now.getDate() === d;
                if (isSel) btn.classList.add('is-selected');
                else if (isToday) btn.classList.add('is-today');

                btn.addEventListener('click', () => {
                    const prevHour = selected ? selected.hour : 8;
                    const prevMin = selected ? selected.minute : 0;
                    selected = { year: viewYear, month: viewMonth, day: d, hour: prevHour, minute: prevMin };
                    setNativeValue(input, formatIso(type, selected), labelEl, trigger);
                    if (type === 'date') {
                        closeActivePicker();
                        trigger.focus();
                    } else {
                        render();
                    }
                });
                grid.appendChild(btn);
            }
            popover.appendChild(grid);

            // Time controls for datetime-local (24-hour WIB)
            if (type === 'datetime-local') {
                const timeBox = document.createElement('div');
                timeBox.className = 'dash-cdate-time';

                const timeTop = document.createElement('div');
                timeTop.className = 'dash-cdate-time-row';

                const timeLabel = document.createElement('span');
                timeLabel.className = 'dash-cdate-time-label';
                timeLabel.textContent = 'Jam (WIB)';

                const controls = document.createElement('div');
                controls.className = 'dash-cdate-time-inputs';

                const hourInput = document.createElement('input');
                hourInput.type = 'number';
                hourInput.min = '0';
                hourInput.max = '23';
                hourInput.className = 'dash-cdate-time-num';
                hourInput.value = pad2(selected ? selected.hour : 8);

                const colon = document.createElement('span');
                colon.className = 'dash-cdate-time-colon';
                colon.textContent = ':';

                const minInput = document.createElement('input');
                minInput.type = 'number';
                minInput.min = '0';
                minInput.max = '59';
                minInput.className = 'dash-cdate-time-num';
                minInput.value = pad2(selected ? selected.minute : 0);

                const applyTime = () => {
                    const h = Math.max(0, Math.min(23, parseInt(hourInput.value || '0', 10) || 0));
                    const m = Math.max(0, Math.min(59, parseInt(minInput.value || '0', 10) || 0));
                    hourInput.value = pad2(h);
                    minInput.value = pad2(m);
                    if (!selected) {
                        selected = { year: viewYear, month: viewMonth, day: now.getDate(), hour: h, minute: m };
                    } else {
                        selected.hour = h;
                        selected.minute = m;
                    }
                    setNativeValue(input, formatIso(type, selected), labelEl, trigger);
                };

                hourInput.addEventListener('change', applyTime);
                minInput.addEventListener('change', applyTime);

                controls.appendChild(hourInput);
                controls.appendChild(colon);
                controls.appendChild(minInput);
                timeTop.appendChild(timeLabel);
                timeTop.appendChild(controls);
                timeBox.appendChild(timeTop);

                // Quick time presets
                const presets = document.createElement('div');
                presets.className = 'dash-cdate-presets';
                [
                    [8, 0, '08:00'],
                    [12, 0, '12:00'],
                    [15, 0, '15:00'],
                    [19, 0, '19:00'],
                    [23, 59, '23:59'],
                ].forEach(([h, m, txt]) => {
                    const pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'dash-cdate-preset';
                    if (selected && selected.hour === h && selected.minute === m) {
                        pBtn.classList.add('is-active');
                    }
                    pBtn.textContent = txt;
                    pBtn.addEventListener('click', () => {
                        if (!selected) {
                            selected = { year: viewYear, month: viewMonth, day: now.getDate(), hour: h, minute: m };
                        } else {
                            selected.hour = h;
                            selected.minute = m;
                        }
                        setNativeValue(input, formatIso(type, selected), labelEl, trigger);
                        render();
                    });
                    presets.appendChild(pBtn);
                });
                timeBox.appendChild(presets);
                popover.appendChild(timeBox);
            }
        }

        // Footer actions
        const footer = document.createElement('div');
        footer.className = 'dash-cdate-footer';

        const leftActions = document.createElement('div');
        leftActions.className = 'dash-cdate-footer-left';

        const todayBtn = document.createElement('button');
        todayBtn.type = 'button';
        todayBtn.className = 'dash-cdate-link';
        todayBtn.textContent = type === 'month' ? 'Bulan Ini' : 'Hari Ini';
        todayBtn.addEventListener('click', () => {
            viewYear = now.getFullYear();
            viewMonth = now.getMonth();
            selected = {
                year: now.getFullYear(),
                month: now.getMonth(),
                day: now.getDate(),
                hour: selected ? selected.hour : now.getHours(),
                minute: selected ? selected.minute : 0,
            };
            setNativeValue(input, formatIso(type, selected), labelEl, trigger);
            if (type !== 'datetime-local') {
                closeActivePicker();
                trigger.focus();
            } else {
                render();
            }
        });
        leftActions.appendChild(todayBtn);

        if (!input.required) {
            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'dash-cdate-link is-danger';
            clearBtn.textContent = 'Kosongkan';
            clearBtn.addEventListener('click', () => {
                selected = null;
                setNativeValue(input, '', labelEl, trigger);
                closeActivePicker();
                trigger.focus();
            });
            leftActions.appendChild(clearBtn);
        }

        footer.appendChild(leftActions);

        if (type === 'datetime-local') {
            const doneBtn = document.createElement('button');
            doneBtn.type = 'button';
            doneBtn.className = 'dash-cdate-done';
            doneBtn.textContent = 'Selesai';
            doneBtn.addEventListener('click', () => {
                closeActivePicker();
                trigger.focus();
            });
            footer.appendChild(doneBtn);
        }

        popover.appendChild(footer);
    };

    render();
    document.body.appendChild(popover);
    // Prevent clicks inside floating picker from triggering Alpine @click.outside/@click.away on parent popovers/modals
    popover.addEventListener('mousedown', (e) => e.stopPropagation());
    popover.addEventListener('pointerdown', (e) => e.stopPropagation());
    popover.addEventListener('click', (e) => e.stopPropagation());

    const positionPopover = () => {
        const rect = trigger.getBoundingClientRect();
        const popW = popover.offsetWidth || 292;
        const popH = popover.offsetHeight || 340;
        const spaceBelow = window.innerHeight - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUpward = spaceBelow < popH && spaceAbove > spaceBelow;

        const left = Math.min(rect.left, window.innerWidth - popW - 12);
        popover.style.left = `${Math.max(12, left)}px`;

        if (openUpward) {
            popover.style.top = 'auto';
            popover.style.bottom = `${Math.max(12, window.innerHeight - rect.top + 6)}px`;
        } else {
            popover.style.bottom = 'auto';
            popover.style.top = `${Math.min(window.innerHeight - popH - 12, rect.bottom + 6)}px`;
        }
    };

    positionPopover();
    requestAnimationFrame(() => {
        positionPopover();
        popover.classList.add('is-visible');
    });

    trigger.setAttribute('aria-expanded', 'true');
    trigger.classList.add('is-open');

    const onOutside = (e) => {
        if (!popover.contains(e.target) && !trigger.contains(e.target)) {
            closeActivePicker();
        }
    };
    const onKey = (e) => {
        if (e.key === 'Escape') {
            closeActivePicker();
            trigger.focus();
        }
    };
    const onResize = () => positionPopover();

    document.addEventListener('mousedown', onOutside, true);
    document.addEventListener('keydown', onKey);
    window.addEventListener('resize', onResize);

    activePicker = {
        input,
        trigger,
        popover,
        cleanup: () => {
            document.removeEventListener('mousedown', onOutside, true);
            document.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', onResize);
        },
    };
}

function enhanceDateInput(input) {
    if (
        input.dataset.cdateInit === '1' ||
        input.hasAttribute('data-native-date') ||
        !['date', 'datetime-local', 'month'].includes(input.type)
    ) {
        return;
    }

    input.dataset.cdateInit = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'dash-cselect-wrap';
    if (input.classList.contains('w-full') || input.classList.contains('dash-input')) {
        wrapper.classList.add('w-full');
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'dash-cselect-trigger dash-cdate-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');

    if (input.classList.contains('text-xs') || input.classList.contains('py-1.5')) {
        trigger.classList.add('is-compact');
    }

    const labelEl = document.createElement('span');
    labelEl.className = 'dash-cselect-label';

    const icon = document.createElement('span');
    icon.className = 'dash-cdate-icon';
    icon.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>';

    trigger.appendChild(labelEl);
    trigger.appendChild(icon);

    input.classList.add('dash-cselect-native');
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    wrapper.appendChild(trigger);

    syncTrigger(input, wrapper, trigger, labelEl);

    trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        openPicker(input, trigger, labelEl);
    });

    input.addEventListener('change', () => syncTrigger(input, wrapper, trigger, labelEl));
    input.addEventListener('input', () => syncTrigger(input, wrapper, trigger, labelEl));

    const observer = new MutationObserver(() => {
        syncTrigger(input, wrapper, trigger, labelEl);
    });
    observer.observe(input, {
        attributes: true,
        attributeFilter: ['style', 'disabled', 'hidden', 'class', 'value'],
    });
}

export function initCustomDatePickers() {
    const selector = 'input[type="date"], input[type="datetime-local"], input[type="month"]';
    const scan = (root = document) => {
        root.querySelectorAll(selector).forEach(enhanceDateInput);
    };

    requestAnimationFrame(() => {
        scan(document);

        const bodyObserver = new MutationObserver((mutations) => {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (!(node instanceof HTMLElement)) continue;
                    if (node.matches && node.matches(selector)) enhanceDateInput(node);
                    else if (node.querySelectorAll) scan(node);
                }
            }
        });
        bodyObserver.observe(document.body, { childList: true, subtree: true });
    });
}
