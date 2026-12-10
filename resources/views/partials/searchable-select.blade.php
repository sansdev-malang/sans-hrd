@once
<script>
(function () {
    if (window.__saansSearchableSelectLoaded || window.__searchableSelectInit) return;
    window.__saansSearchableSelectLoaded = true;
    window.__searchableSelectInit = true;

    const isMobileShell = () => document.body?.dataset?.mobileUi === '1';

    const LAYOUT_CLASS_RE = /^(?:(?:sm|md|lg|xl|2xl):)?(?:col-span-|row-span-|col-start-|col-end-|flex-1$|flex-auto$|flex-initial$|flex-none$|grow(?:-0)?$|shrink(?:-0)?$|basis-|order-|self-|w-|min-w-|max-w-|place-self-)/;

    function isOptionVisible(opt) {
        if (!opt || opt.hidden) return false;
        if (opt.style && opt.style.display === 'none') return false;
        return true;
    }

    function extractFieldTitle(select, wrapper) {
        if (select.dataset.title) return select.dataset.title.trim();
        if (select.dataset.label) return select.dataset.label.trim();

        const container = wrapper.parentElement;
        if (container) {
            const lbl = select.id
                ? (container.querySelector(`label[for="${select.id}"]`) || document.querySelector(`label[for="${select.id}"]`))
                : container.querySelector('label');
            if (lbl) {
                const raw = (lbl.textContent || '')
                    .replace(/\*/g, '')
                    .replace(/\(opsional\)/gi, '')
                    .replace(/\s+/g, ' ')
                    .trim();
                if (raw && raw.length <= 60) return raw;
            }
        }

        const firstOpt = select.options && select.options[0];
        if (firstOpt && firstOpt.value === '') {
            const txt = firstOpt.textContent.replace(/^[-–—\s]+|[-–—\s]+$/g, '').trim();
            if (txt && txt.length <= 45) return txt;
        }

        return 'Pilih Opsi';
    }

    function buildMobileTriggerClass(rawClass) {
        const tokens = (rawClass || '').split(/\s+/).filter(Boolean);
        const isCompact = tokens.includes('h-10');
        const useWhiteSurface = tokens.includes('bg-white') || tokens.includes('dark:bg-zinc-900');
        const extraTextStyle = tokens.includes('font-mono') ? 'font-mono' : 'font-bold';

        const heightClass = isCompact ? 'h-10' : 'h-11';
        const surfaceClass = useWhiteSurface
            ? 'bg-white dark:bg-zinc-900 border-slate-200/90 dark:border-zinc-800 shadow-sm'
            : 'bg-slate-50 dark:bg-zinc-950 border-slate-200 dark:border-zinc-800';

        return `saans-select-trigger w-full ${heightClass} px-3.5 rounded-2xl ${surfaceClass} border text-xs ${extraTextStyle} text-slate-800 dark:text-slate-100 flex items-center justify-between gap-2 text-left cursor-pointer select-none transition focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 disabled:opacity-60 disabled:cursor-not-allowed`;
    }

    function createSheetElement() {
        let backdrop = document.getElementById('saans-ss-sheet');
        if (backdrop) return backdrop;

        backdrop = document.createElement('div');
        backdrop.id = 'saans-ss-sheet';
        backdrop.className = 'fixed inset-0 z-[10060] hidden items-end justify-center bg-slate-950/60 backdrop-blur-[2px] p-0';
        backdrop.style.zIndex = '10060';
        backdrop.addEventListener('pointerdown', (e) => e.stopPropagation());
        backdrop.addEventListener('mousedown', (e) => e.stopPropagation());
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');

        backdrop.innerHTML = `
            <div data-ss-card class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-t-3xl px-4 pt-3 pb-6 border-t border-slate-200 dark:border-zinc-800 shadow-2xl transform translate-y-4 opacity-0 transition duration-150 ease-out" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom));" onclick="event.stopPropagation()">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        <h3 data-ss-title class="text-sm font-extrabold text-slate-900 dark:text-white truncate">Pilih Opsi</h3>
                        <p data-ss-subtitle class="text-[11px] font-medium text-slate-400 dark:text-zinc-400 mt-0.5 hidden"></p>
                    </div>
                    <button type="button" data-ss-close class="px-3 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-bold text-slate-600 dark:text-zinc-300 active:scale-95 transition shrink-0">
                        Tutup
                    </button>
                </div>
                <div data-ss-search-wrap class="relative mb-3 hidden">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>
                    </svg>
                    <input type="text" data-ss-search autocomplete="off"
                           class="w-full h-10 pl-9 pr-8 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white placeholder:text-slate-400 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15"
                           placeholder="Cari opsi..." />
                    <button type="button" data-ss-clear class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-slate-200 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 flex items-center justify-center text-[11px] font-bold">×</button>
                </div>
                <div data-ss-list class="space-y-1.5 max-h-[55vh] overflow-y-auto pr-0.5 overscroll-contain"></div>
            </div>
        `;

        document.body.appendChild(backdrop);
        return backdrop;
    }

    let activeSheetController = null;

    function closeActiveSheet() {
        if (typeof activeSheetController === 'function') {
            activeSheetController();
        }
    }

    function enhanceSelect(select) {
        if (!(select instanceof HTMLSelectElement) || select.dataset.ssInit === '1') return;
        if (select.multiple || select.hasAttribute('data-native-select') || select.closest('[data-native-selects]')) return;

        const mobileMode = isMobileShell();
        if (!mobileMode && !select.hasAttribute('data-searchable')) return;

        select.dataset.ssInit = '1';

        const rawTokens = (select.className || '').split(/\s+/).filter(Boolean);
        const layoutTokens = rawTokens.filter(t => LAYOUT_CLASS_RE.test(t));
        const hasWidthConstraint = layoutTokens.some(t => /(?:^|:)(?:w-|flex-1$|flex-auto$|grow$)/.test(t));

        const wrapper = document.createElement('div');
        wrapper.className = ['relative', hasWidthConstraint ? '' : 'w-full', ...layoutTokens]
            .filter(Boolean)
            .join(' ');
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        select.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;opacity:0;pointer-events:none;z-index:-1;';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        if (mobileMode) {
            trigger.className = buildMobileTriggerClass(select.className);
        } else {
            const desktopClasses = rawTokens.filter(t => !LAYOUT_CLASS_RE.test(t) || /^(?:^|:)w-full$/.test(t)).join(' ');
            trigger.className = (desktopClasses || 'h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold') +
                ' w-full flex items-center justify-between gap-2 text-left cursor-pointer select-none transition';
        }

        if (select.disabled) {
            trigger.disabled = true;
        }

        const labelSpan = document.createElement('span');
        labelSpan.className = 'truncate flex-1 min-w-0';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2.25');
        chevron.setAttribute('stroke-linecap', 'round');
        chevron.setAttribute('stroke-linejoin', 'round');
        chevron.setAttribute('class', 'w-4 h-4 shrink-0 text-slate-400 dark:text-zinc-500 transition-transform duration-150');
        chevron.innerHTML = '<polyline points="6 9 12 15 18 9"></polyline>';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);
        wrapper.appendChild(trigger);

        let isOpen = false;
        let desktopPanel = null;
        let desktopSearchInput = null;
        let desktopListBox = null;

        function getSelectedOption() {
            const idx = select.selectedIndex;
            if (idx >= 0 && select.options[idx] && isOptionVisible(select.options[idx])) {
                return select.options[idx];
            }
            const opts = Array.from(select.options).filter(isOptionVisible);
            return opts.find(o => o.value === select.value) || opts[0] || select.options[idx] || select.options[0] || null;
        }

        function syncLabel() {
            const selectedOpt = getSelectedOption();
            const text = selectedOpt ? selectedOpt.textContent.trim() : (select.dataset.placeholder || 'Pilih...');
            labelSpan.textContent = text;
            const isPlaceholder = !selectedOpt || selectedOpt.value === '' || selectedOpt.disabled;
            if (isPlaceholder) {
                labelSpan.classList.add('text-slate-400', 'dark:text-zinc-500');
                labelSpan.classList.remove('text-slate-800', 'dark:text-slate-100');
            } else {
                labelSpan.classList.remove('text-slate-400', 'dark:text-zinc-500');
                labelSpan.classList.add('text-slate-800', 'dark:text-slate-100');
            }
            trigger.disabled = !!select.disabled;
        }

        function commitSelection(value) {
            const changed = select.value !== value;
            const protoSetter = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value')?.set;
            if (protoSetter) {
                protoSetter.call(select, value);
            } else {
                select.value = value;
            }
            trigger.classList.remove('!border-rose-500', '!ring-2', '!ring-rose-500/20');
            syncLabel();
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        // --- Mobile Bottom Sheet UI ---
        function openMobileSheet() {
            closeActiveSheet();

            const backdrop = createSheetElement();
            const card = backdrop.querySelector('[data-ss-card]');
            const titleEl = backdrop.querySelector('[data-ss-title]');
            const subtitleEl = backdrop.querySelector('[data-ss-subtitle]');
            const closeBtn = backdrop.querySelector('[data-ss-close]');
            const searchWrap = backdrop.querySelector('[data-ss-search-wrap]');
            const searchInput = backdrop.querySelector('[data-ss-search]');
            const clearBtn = backdrop.querySelector('[data-ss-clear]');
            const listEl = backdrop.querySelector('[data-ss-list]');

            const visibleOpts = Array.from(select.options).filter(isOptionVisible);
            const forceNoSearch = select.dataset.searchable === 'false';
            const forceSearch = select.dataset.searchable === 'true';
            const showSearch = !forceNoSearch && (forceSearch || visibleOpts.length >= 7);

            titleEl.textContent = extractFieldTitle(select, wrapper);
            if (visibleOpts.length > 0) {
                subtitleEl.textContent = `${visibleOpts.length} pilihan tersedia`;
                subtitleEl.classList.remove('hidden');
            } else {
                subtitleEl.classList.add('hidden');
            }

            searchInput.value = '';
            searchInput.placeholder = select.dataset.searchPlaceholder || 'Cari pilihan...';
            clearBtn.classList.add('hidden');
            searchWrap.classList.toggle('hidden', !showSearch);

            function renderSheetOptions() {
                const q = searchInput.value.trim().toLowerCase();
                clearBtn.classList.toggle('hidden', q === '');
                listEl.innerHTML = '';

                const currentVisible = Array.from(select.options).filter(isOptionVisible);
                const filtered = currentVisible.filter(opt => q === '' || opt.textContent.toLowerCase().includes(q));

                if (filtered.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-4 py-6 text-center text-xs font-medium text-slate-400 dark:text-zinc-500';
                    empty.textContent = 'Tidak ada pilihan yang cocok';
                    listEl.appendChild(empty);
                    return;
                }

                let lastGroup = null;
                filtered.forEach(opt => {
                    const parentGroup = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP'
                        ? opt.parentElement.getAttribute('label')
                        : null;
                    if (parentGroup && parentGroup !== lastGroup) {
                        lastGroup = parentGroup;
                        const hdr = document.createElement('div');
                        hdr.className = 'px-2 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500';
                        hdr.textContent = parentGroup;
                        listEl.appendChild(hdr);
                    }

                    const isSelected = opt.value === select.value;
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.disabled = opt.disabled;
                    item.className = [
                        'w-full px-3.5 py-2.5 rounded-2xl text-left text-xs transition flex items-center justify-between gap-2.5 border',
                        opt.disabled ? 'opacity-45 cursor-not-allowed' : 'cursor-pointer active:scale-[0.99]',
                        isSelected
                            ? 'bg-[#009846]/12 dark:bg-emerald-500/15 border-[#009846]/35 text-[#007a38] dark:text-emerald-300 font-bold'
                            : 'bg-slate-50/75 dark:bg-zinc-800/55 border-transparent hover:bg-slate-100 dark:hover:bg-zinc-800 text-slate-800 dark:text-zinc-100 font-semibold',
                    ].join(' ');

                    const txtSpan = document.createElement('span');
                    txtSpan.className = 'truncate min-w-0';
                    txtSpan.textContent = opt.textContent.trim();
                    item.appendChild(txtSpan);

                    if (isSelected) {
                        const badge = document.createElement('span');
                        badge.className = 'px-2 py-0.5 rounded-full bg-[#009846] text-white text-[10px] font-bold shrink-0';
                        badge.textContent = 'Dipilih';
                        item.appendChild(badge);
                    }

                    if (!opt.disabled) {
                        item.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const pickedValue = opt.value;
                            closeSheet();
                            commitSelection(pickedValue);
                        });
                    }
                    listEl.appendChild(item);
                });
            }

            const onSearchInput = () => renderSheetOptions();
            const onClearClick = () => {
                searchInput.value = '';
                renderSheetOptions();
                searchInput.focus();
            };
            const onKeyDown = (e) => {
                if (e.key === 'Escape') closeSheet();
            };
            const onBackdropClick = (e) => {
                e.stopPropagation();
                if (e.target === backdrop) closeSheet();
            };

            function closeSheet() {
                if (!isOpen) return;
                isOpen = false;
                activeSheetController = null;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.classList.remove('!border-[#009846]', '!ring-2', '!ring-[#009846]/15');
                chevron.style.transform = '';

                searchInput.removeEventListener('input', onSearchInput);
                clearBtn.removeEventListener('click', onClearClick);
                closeBtn.removeEventListener('click', closeSheet);
                backdrop.removeEventListener('click', onBackdropClick);
                document.removeEventListener('keydown', onKeyDown);

                card.classList.add('translate-y-4', 'opacity-0');
                setTimeout(() => {
                    if (!activeSheetController) {
                        backdrop.classList.add('hidden');
                        backdrop.classList.remove('flex');
                    }
                }, 130);
            }

            activeSheetController = closeSheet;
            isOpen = true;
            trigger.setAttribute('aria-expanded', 'true');
            trigger.classList.add('!border-[#009846]', '!ring-2', '!ring-[#009846]/15');
            chevron.style.transform = 'rotate(180deg)';

            renderSheetOptions();

            searchInput.addEventListener('input', onSearchInput);
            clearBtn.addEventListener('click', onClearClick);
            closeBtn.addEventListener('click', closeSheet);
            backdrop.addEventListener('click', onBackdropClick);
            document.addEventListener('keydown', onKeyDown);

            backdrop.classList.remove('hidden');
            backdrop.classList.add('flex');
            requestAnimationFrame(() => {
                card.classList.remove('translate-y-4', 'opacity-0');
                const selectedBtn = listEl.querySelector('.bg-\\[\\#009846\\]\\/12');
                if (selectedBtn && selectedBtn.scrollIntoView) {
                    selectedBtn.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        // --- Desktop Popover UI ---
        function ensureDesktopPanel() {
            if (desktopPanel) return;

            desktopPanel = document.createElement('div');
            desktopPanel.className = 'hidden fixed z-[10060] bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 rounded-2xl shadow-xl overflow-hidden';
            desktopPanel.style.zIndex = '10060';

            const searchWrap = document.createElement('div');
            searchWrap.className = 'p-2 border-b border-slate-100 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/70';

            desktopSearchInput = document.createElement('input');
            desktopSearchInput.type = 'text';
            desktopSearchInput.placeholder = select.dataset.searchPlaceholder || 'Ketik untuk mencari...';
            desktopSearchInput.autocomplete = 'off';
            desktopSearchInput.className = 'w-full h-9 px-3 text-xs font-medium rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500';
            searchWrap.appendChild(desktopSearchInput);

            desktopListBox = document.createElement('div');
            desktopListBox.className = 'max-h-60 overflow-y-auto divide-y divide-slate-100/70 dark:divide-zinc-800/70';

            desktopPanel.appendChild(searchWrap);
            desktopPanel.appendChild(desktopListBox);
            document.body.appendChild(desktopPanel);

            desktopSearchInput.addEventListener('input', renderDesktopOptions);
            desktopSearchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeDesktopPopover();
                    trigger.focus();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const first = desktopListBox.querySelector('button[data-ss-value]:not(:disabled)');
                    if (first) first.click();
                }
            });

            document.addEventListener('click', (e) => {
                if (isOpen && !wrapper.contains(e.target) && !desktopPanel.contains(e.target)) {
                    closeDesktopPopover();
                }
            });
            window.addEventListener('resize', () => { if (isOpen) positionDesktopPanel(); });
            window.addEventListener('scroll', () => { if (isOpen) positionDesktopPanel(); }, true);
        }

        function renderDesktopOptions() {
            if (!desktopListBox || !desktopSearchInput) return;
            const q = desktopSearchInput.value.trim().toLowerCase();
            const opts = Array.from(select.options).filter(isOptionVisible);
            const filtered = opts.filter(opt => q === '' || opt.textContent.toLowerCase().includes(q));

            desktopListBox.innerHTML = '';

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-3 py-4 text-center text-xs text-slate-400 dark:text-zinc-500';
                empty.textContent = 'Tidak ditemukan';
                desktopListBox.appendChild(empty);
                return;
            }

            filtered.forEach(opt => {
                const isSelected = opt.value === select.value;
                const item = document.createElement('button');
                item.type = 'button';
                item.dataset.ssValue = opt.value;
                item.disabled = opt.disabled;
                item.className = [
                    'w-full px-3 py-2 text-left text-xs transition flex items-center justify-between gap-2',
                    opt.disabled ? 'opacity-40 cursor-not-allowed' : 'hover:bg-emerald-50 dark:hover:bg-emerald-950/40 cursor-pointer',
                    isSelected
                        ? 'bg-emerald-50/90 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold'
                        : 'text-slate-700 dark:text-slate-200 font-medium',
                ].join(' ');

                const span = document.createElement('span');
                span.className = 'truncate';
                span.textContent = opt.textContent.trim();
                item.appendChild(span);

                if (isSelected) {
                    const check = document.createElement('span');
                    check.className = 'text-emerald-600 dark:text-emerald-400 text-[11px] font-bold shrink-0';
                    check.textContent = '✓';
                    item.appendChild(check);
                }

                item.addEventListener('click', () => {
                    commitSelection(opt.value);
                    closeDesktopPopover();
                });

                desktopListBox.appendChild(item);
            });
        }

        function positionDesktopPanel() {
            if (!desktopPanel) return;
            const rect = trigger.getBoundingClientRect();
            const panelW = Math.max(rect.width, 220);
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < 260 && rect.top > spaceBelow;

            desktopPanel.style.width = `${Math.min(panelW, window.innerWidth - 16)}px`;
            let left = rect.left;
            if (left + panelW > window.innerWidth - 8) {
                left = Math.max(8, window.innerWidth - panelW - 8);
            }
            desktopPanel.style.left = `${left}px`;

            if (openUp) {
                desktopPanel.style.top = 'auto';
                desktopPanel.style.bottom = `${window.innerHeight - rect.top + 4}px`;
            } else {
                desktopPanel.style.bottom = 'auto';
                desktopPanel.style.top = `${rect.bottom + 4}px`;
            }
        }

        function openDesktopPopover() {
            ensureDesktopPanel();
            isOpen = true;
            trigger.setAttribute('aria-expanded', 'true');
            chevron.style.transform = 'rotate(180deg)';
            desktopSearchInput.value = '';
            renderDesktopOptions();
            desktopPanel.classList.remove('hidden');
            positionDesktopPanel();
            setTimeout(() => desktopSearchInput.focus(), 10);
        }

        function closeDesktopPopover() {
            if (!isOpen || !desktopPanel) return;
            isOpen = false;
            trigger.setAttribute('aria-expanded', 'false');
            chevron.style.transform = '';
            desktopPanel.classList.add('hidden');
        }

        function openPicker() {
            if (select.disabled) return;
            if (mobileMode || window.innerWidth < 640) {
                openMobileSheet();
            } else if (isOpen) {
                closeDesktopPopover();
            } else {
                openDesktopPopover();
            }
        }

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (isOpen) {
                if (mobileMode || window.innerWidth < 640) closeActiveSheet();
                else closeDesktopPopover();
            } else {
                openPicker();
            }
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!isOpen) openPicker();
            }
        });

        // Label click delegation
        if (select.id) {
            document.querySelectorAll(`label[for="${select.id}"]`).forEach(lbl => {
                if (lbl.dataset.ssLbl !== '1') {
                    lbl.dataset.ssLbl = '1';
                    lbl.addEventListener('click', (e) => {
                        e.preventDefault();
                        openPicker();
                    });
                }
            });
        }

        select.addEventListener('invalid', () => {
            trigger.classList.add('!border-rose-500', '!ring-2', '!ring-rose-500/20');
        });
        select.addEventListener('change', syncLabel);
        select.addEventListener('input', syncLabel);

        const valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        if (valueDesc && valueDesc.get && valueDesc.set) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get() {
                    return valueDesc.get.call(select);
                },
                set(v) {
                    valueDesc.set.call(select, v);
                    syncLabel();
                }
            });
        }

        const optObserver = new MutationObserver(() => {
            syncLabel();
            if (isOpen && !mobileMode && desktopPanel) {
                renderDesktopOptions();
            }
        });
        optObserver.observe(select, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['disabled', 'hidden', 'style', 'selected']
        });

        syncLabel();
    }

    function scanSearchableSelects(root = document) {
        if (!root || !root.querySelectorAll) return;
        const selector = isMobileShell() ? 'select' : 'select[data-searchable]';
        if (root instanceof HTMLSelectElement) {
            enhanceSelect(root);
            return;
        }
        root.querySelectorAll(selector).forEach(enhanceSelect);
    }

    window.scanSearchableSelects = scanSearchableSelects;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => scanSearchableSelects(document));
    } else {
        scanSearchableSelects(document);
    }

    document.addEventListener('alpine:initialized', () => scanSearchableSelects(document));

    const bodyObserver = new MutationObserver((mutations) => {
        for (const m of mutations) {
            m.addedNodes.forEach(node => {
                if (node.nodeType === 1) scanSearchableSelects(node);
            });
        }
    });

    if (document.body) {
        bodyObserver.observe(document.body, { childList: true, subtree: true });
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            bodyObserver.observe(document.body, { childList: true, subtree: true });
        });
    }
})();
</script>
@endonce
