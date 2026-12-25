/**
 * Global lightweight custom dropdown enhancer for HIMATIF Dashboard.
 * Replaces native OS <select> popups with a consistent PDH-styled floating menu
 * while staying 100% synced with form submission, onchange handlers, and Alpine x-model.
 */

let activeDropdown = null;

function closeActiveDropdown() {
    if (!activeDropdown) return;
    const { menu, trigger, cleanup } = activeDropdown;
    menu.remove();
    trigger.setAttribute('aria-expanded', 'false');
    trigger.classList.remove('is-open');
    if (cleanup) cleanup();
    activeDropdown = null;
}

function isOptionVisible(opt) {
    if (opt.hidden) return false;
    const style = window.getComputedStyle(opt);
    return style.display !== 'none';
}

function syncTrigger(select, wrapper, trigger, labelEl) {
    const style = window.getComputedStyle(select);
    const isHidden = select.hidden || style.display === 'none';
    wrapper.style.display = isHidden ? 'none' : '';

    trigger.disabled = Boolean(select.disabled);
    trigger.classList.toggle('is-disabled', Boolean(select.disabled));

    const selected = select.options[select.selectedIndex];
    labelEl.textContent = selected ? selected.textContent.trim() : 'Pilih...';
}

function openDropdown(select, trigger, labelEl) {
    if (select.disabled) return;
    if (activeDropdown && activeDropdown.select === select) {
        closeActiveDropdown();
        return;
    }
    closeActiveDropdown();

    const menu = document.createElement('div');
    menu.className = 'dash-cselect-menu';
    menu.setAttribute('role', 'listbox');

    const visibleOptions = Array.from(select.options).filter(isOptionVisible);
    let searchInput = null;

    if (visibleOptions.length > 10) {
        const searchWrap = document.createElement('div');
        searchWrap.className = 'dash-cselect-search-wrap';
        searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'dash-cselect-search';
        searchInput.placeholder = 'Cari pilihan...';
        searchWrap.appendChild(searchInput);
        menu.appendChild(searchWrap);
    }

    const list = document.createElement('div');
    list.className = 'dash-cselect-list';
    menu.appendChild(list);

    const renderItems = (query = '') => {
        const q = query.trim().toLowerCase();
        list.innerHTML = '';
        let rendered = 0;

        for (const opt of visibleOptions) {
            const text = opt.textContent.trim();
            if (q && !text.toLowerCase().includes(q)) continue;
            rendered++;

            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dash-cselect-item';
            if (opt.dataset.subdivision === '1') item.classList.add('is-subdivision');
            if (opt.selected) item.classList.add('is-selected');
            if (opt.disabled) item.disabled = true;

            const span = document.createElement('span');
            span.className = 'dash-cselect-item-text';
            span.textContent = text;
            item.appendChild(span);

            if (opt.selected) {
                const check = document.createElement('span');
                check.className = 'dash-cselect-check';
                check.innerHTML = '<svg width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10.5l3.2 3.2L15 7"/></svg>';
                item.appendChild(check);
            }

            item.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (opt.disabled) return;
                const changed = select.value !== opt.value;
                select.value = opt.value;
                labelEl.textContent = text;
                closeActiveDropdown();
                if (changed) {
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                trigger.focus();
            });

            list.appendChild(item);
        }

        if (rendered === 0) {
            const empty = document.createElement('div');
            empty.className = 'dash-cselect-empty';
            empty.textContent = 'Tidak ada pilihan cocok';
            list.appendChild(empty);
        }
    };

    renderItems();
    if (searchInput) {
        searchInput.addEventListener('input', () => renderItems(searchInput.value));
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeActiveDropdown();
                trigger.focus();
            }
        });
    }

    document.body.appendChild(menu);
    // Prevent clicks inside floating menu from triggering Alpine @click.outside/@click.away on parent modals
    menu.addEventListener('mousedown', (e) => e.stopPropagation());
    menu.addEventListener('pointerdown', (e) => e.stopPropagation());
    menu.addEventListener('click', (e) => e.stopPropagation());

    const positionMenu = () => {
        const rect = trigger.getBoundingClientRect();
        const menuHeight = Math.min(menu.scrollHeight || 280, 300);
        const spaceBelow = window.innerHeight - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUpward = spaceBelow < Math.min(menuHeight, 200) && spaceAbove > spaceBelow;

        menu.style.minWidth = `${Math.max(rect.width, 180)}px`;
        menu.style.maxWidth = `${Math.min(window.innerWidth - 24, Math.max(rect.width + 80, 320))}px`;
        const left = Math.min(rect.left, window.innerWidth - menu.offsetWidth - 12);
        menu.style.left = `${Math.max(12, left)}px`;

        if (openUpward) {
            menu.style.top = 'auto';
            menu.style.bottom = `${window.innerHeight - rect.top + 6}px`;
        } else {
            menu.style.bottom = 'auto';
            menu.style.top = `${rect.bottom + 6}px`;
        }
    };

    positionMenu();
    requestAnimationFrame(() => {
        positionMenu();
        menu.classList.add('is-visible');
        if (searchInput && window.matchMedia && window.matchMedia('(pointer: fine)').matches) {
            searchInput.focus({ preventScroll: true });
        }
        const selectedEl = list.querySelector('.is-selected');
        if (selectedEl) {
            const top = selectedEl.offsetTop - list.clientHeight / 2 + selectedEl.offsetHeight / 2;
            list.scrollTop = Math.max(0, top);
        }
    });

    trigger.setAttribute('aria-expanded', 'true');
    trigger.classList.add('is-open');

    const onOutside = (e) => {
        if (!menu.contains(e.target) && !trigger.contains(e.target)) {
            closeActiveDropdown();
        }
    };
    const onKey = (e) => {
        if (e.key === 'Escape') {
            closeActiveDropdown();
            trigger.focus();
        }
    };
    const onResize = () => {
        if (searchInput && document.activeElement === searchInput) {
            positionMenu();
            return;
        }
        positionMenu();
    };
    const onScroll = (e) => {
        if (e && e.target instanceof Node && menu.contains(e.target)) {
            return;
        }
        const rect = trigger.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
            closeActiveDropdown();
            return;
        }
        if (rect.bottom < 0 || rect.top > window.innerHeight) {
            closeActiveDropdown();
            return;
        }
        positionMenu();
    };

    document.addEventListener('mousedown', onOutside, true);
    document.addEventListener('keydown', onKey);
    window.addEventListener('resize', onResize);
    window.addEventListener('scroll', onScroll, true);

    activeDropdown = {
        select,
        trigger,
        menu,
        cleanup: () => {
            document.removeEventListener('mousedown', onOutside, true);
            document.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', onResize);
            window.removeEventListener('scroll', onScroll, true);
        },
    };
}

function enhanceSelect(select) {
    if (
        select.dataset.cselectInit === '1' ||
        select.multiple ||
        select.hasAttribute('data-preserve-bg') ||
        select.hasAttribute('data-native-select')
    ) {
        return;
    }

    select.dataset.cselectInit = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'dash-cselect-wrap';
    for (const cls of select.classList) {
        if (
            cls === 'w-full' ||
            cls === 'flex-1' ||
            cls === 'shrink-0' ||
            cls.includes('col-span-') ||
            cls.includes(':w-') ||
            cls.startsWith('w-') ||
            cls.startsWith('min-w-') ||
            cls.startsWith('max-w-')
        ) {
            wrapper.classList.add(cls);
        }
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'dash-cselect-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    if (select.classList.contains('text-xs') || select.classList.contains('py-1.5')) {
        trigger.classList.add('is-compact');
    }
    if (select.classList.contains('rounded-full')) {
        trigger.classList.add('is-pill');
    }

    const labelEl = document.createElement('span');
    labelEl.className = 'dash-cselect-label';

    const chevron = document.createElement('span');
    chevron.className = 'dash-cselect-chevron';
    chevron.innerHTML = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4"/></svg>';

    trigger.appendChild(labelEl);
    trigger.appendChild(chevron);

    select.classList.add('dash-cselect-native');
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    wrapper.appendChild(trigger);

    syncTrigger(select, wrapper, trigger, labelEl);

    trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        openDropdown(select, trigger, labelEl);
    });

    select.addEventListener('change', () => syncTrigger(select, wrapper, trigger, labelEl));

    const observer = new MutationObserver(() => {
        syncTrigger(select, wrapper, trigger, labelEl);
    });
    observer.observe(select, {
        attributes: true,
        attributeFilter: ['style', 'disabled', 'hidden', 'class'],
        childList: true,
        subtree: true,
    });
}

export function initCustomSelects() {
    const scan = (root = document) => {
        root.querySelectorAll('select').forEach(enhanceSelect);
    };

    // Wait a tick so Alpine.js completes initial x-model / x-for hydration
    requestAnimationFrame(() => {
        scan(document);

        const bodyObserver = new MutationObserver((mutations) => {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (!(node instanceof HTMLElement)) continue;
                    if (node.tagName === 'SELECT') enhanceSelect(node);
                    else if (node.querySelectorAll) scan(node);
                }
            }
        });
        bodyObserver.observe(document.body, { childList: true, subtree: true });
    });
}
