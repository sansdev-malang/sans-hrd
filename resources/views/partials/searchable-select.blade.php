@once
<script>
(function () {
    if (window.__saansSearchableSelectLoaded) return;
    window.__saansSearchableSelectLoaded = true;

    let activeClose = null;

    function enhanceSelect(select) {
        if (!(select instanceof HTMLSelectElement) || select.dataset.ssInit === '1') return;
        select.dataset.ssInit = '1';

        const placeholderText = select.getAttribute('data-search-placeholder') || 'Ketik nama untuk mencari...';

        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        // Keep select in layout box (0 opacity, pointer-events none) so HTML5 `required` popup anchors properly
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.style.position = 'absolute';
        select.style.inset = '0';
        select.style.width = '100%';
        select.style.height = '100%';
        select.style.opacity = '0';
        select.style.pointerEvents = 'none';
        select.style.zIndex = '-1';
        select.style.margin = '0';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = (select.className || 'w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-xs')
            + ' flex items-center justify-between gap-2 text-left cursor-pointer select-none';

        const labelSpan = document.createElement('span');
        labelSpan.className = 'truncate flex-1';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);
        wrapper.appendChild(trigger);

        const panel = document.createElement('div');
        panel.className = 'fixed z-[99995] hidden flex-col bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 rounded-2xl shadow-2xl overflow-hidden text-xs';
        panel.style.maxHeight = '280px';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'p-2 border-b border-slate-100 dark:border-zinc-800 bg-slate-50/80 dark:bg-zinc-950/60 flex items-center gap-1.5';

        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.autocomplete = 'off';
        searchInput.placeholder = placeholderText;
        searchInput.className = 'w-full h-9 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-[#009846]';
        searchInput.style.fontSize = '13px';

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'hidden w-7 h-7 rounded-lg bg-slate-100 dark:bg-zinc-800 text-slate-500 hover:text-slate-800 dark:hover:text-zinc-200 items-center justify-center shrink-0 font-bold';
        clearBtn.textContent = '×';
        clearBtn.title = 'Hapus pencarian';

        searchWrap.appendChild(searchInput);
        searchWrap.appendChild(clearBtn);

        const listWrap = document.createElement('div');
        listWrap.className = 'overflow-y-auto flex-1 py-1';

        panel.appendChild(searchWrap);
        panel.appendChild(listWrap);

        let isOpen = false;
        let currentMatchFirstVal = null;

        function getSelectedOption() {
            const opts = Array.from(select.options);
            return opts.find(o => String(o.value) === String(select.value)) || opts[select.selectedIndex] || opts[0] || null;
        }

        function syncLabel() {
            const selected = getSelectedOption();
            const hasVal = selected && String(selected.value) !== '';
            labelSpan.textContent = selected ? selected.textContent.trim() : placeholderText;
            labelSpan.classList.toggle('text-slate-400', !hasVal);
            labelSpan.classList.toggle('dark:text-zinc-500', !hasVal);
            trigger.disabled = !!select.disabled;
            trigger.classList.toggle('opacity-55', !!select.disabled);
            trigger.classList.toggle('cursor-not-allowed', !!select.disabled);
        }

        function renderOptions() {
            const q = searchInput.value.trim().toLowerCase();
            clearBtn.classList.toggle('hidden', q === '');
            clearBtn.classList.toggle('flex', q !== '');
            listWrap.innerHTML = '';
            currentMatchFirstVal = null;

            const opts = Array.from(select.options);
            const filtered = opts.filter(opt => {
                if (q === '') return true;
                return opt.textContent.toLowerCase().includes(q);
            });

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-3.5 py-4 text-center text-[11px] text-slate-400 dark:text-zinc-500';
                empty.textContent = 'Data tidak ditemukan';
                listWrap.appendChild(empty);
                return;
            }

            filtered.forEach(opt => {
                if (opt.disabled && String(opt.value) === '' && q !== '') return;
                const isSel = String(opt.value) === String(select.value);
                if (currentMatchFirstVal === null && String(opt.value) !== '' && !opt.disabled) {
                    currentMatchFirstVal = opt.value;
                }
                const item = document.createElement('button');
                item.type = 'button';
                item.disabled = !!opt.disabled;
                item.className = 'w-full text-left px-3.5 py-2.5 text-xs flex items-center justify-between gap-2 transition-colors '
                    + (opt.disabled ? 'opacity-45 cursor-not-allowed text-slate-400 ' : 'hover:bg-emerald-50/80 dark:hover:bg-zinc-800 cursor-pointer ')
                    + (isSel ? 'font-extrabold text-[#009846] dark:text-emerald-400 bg-emerald-50/50 dark:bg-emerald-950/30' : 'text-slate-700 dark:text-zinc-200');

                const txt = document.createElement('span');
                txt.className = 'truncate';
                txt.textContent = opt.textContent.trim();
                item.appendChild(txt);

                if (isSel) {
                    const chk = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    chk.setAttribute('class', 'w-4 h-4 shrink-0 text-[#009846] dark:text-emerald-400');
                    chk.setAttribute('viewBox', '0 0 24 24');
                    chk.setAttribute('fill', 'none');
                    chk.setAttribute('stroke', 'currentColor');
                    chk.setAttribute('stroke-width', '2.5');
                    chk.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>';
                    item.appendChild(chk);
                }

                item.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (opt.disabled) return;
                    selectValue(opt.value);
                    closePanel();
                });

                listWrap.appendChild(item);
            });
        }

        function selectValue(val) {
            const changed = String(select.value) !== String(val);
            select.value = val;
            syncLabel();
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function positionPanel() {
            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const spaceAbove = rect.top - 12;
            const panelHeight = Math.min(280, Math.max(160, Math.max(spaceBelow, spaceAbove)));

            panel.style.width = Math.max(rect.width, 200) + 'px';
            panel.style.left = Math.min(Math.max(8, rect.left), window.innerWidth - Math.max(rect.width, 200) - 8) + 'px';
            panel.style.maxHeight = panelHeight + 'px';

            if (spaceBelow < 210 && spaceAbove > spaceBelow) {
                panel.style.top = 'auto';
                panel.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
            } else {
                panel.style.bottom = 'auto';
                panel.style.top = (rect.bottom + 6) + 'px';
            }
        }

        function openPanel() {
            if (select.disabled) return;
            if (activeClose && activeClose !== closePanel) activeClose();
            if (!panel.parentNode) document.body.appendChild(panel);
            searchInput.value = '';
            renderOptions();
            positionPanel();
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            chevron.classList.add('rotate-180');
            isOpen = true;
            activeClose = closePanel;
            setTimeout(() => { try { searchInput.focus({ preventScroll: true }); } catch (_) { searchInput.focus(); } }, 20);
        }

        function closePanel() {
            if (!isOpen) return;
            panel.classList.add('hidden');
            panel.classList.remove('flex');
            chevron.classList.remove('rotate-180');
            isOpen = false;
            if (activeClose === closePanel) activeClose = null;
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (isOpen) closePanel();
            else openPanel();
        });

        searchInput.addEventListener('input', renderOptions);
        searchInput.addEventListener('click', (e) => e.stopPropagation());
        clearBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            searchInput.value = '';
            renderOptions();
            searchInput.focus();
        });
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                closePanel();
                trigger.focus();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (currentMatchFirstVal !== null) {
                    selectValue(currentMatchFirstVal);
                    closePanel();
                }
            }
        });

        document.addEventListener('click', (e) => {
            if (isOpen && !wrapper.contains(e.target) && !panel.contains(e.target)) {
                closePanel();
            }
        });

        window.addEventListener('resize', () => { if (isOpen) positionPanel(); });
        window.addEventListener('scroll', (e) => {
            if (isOpen && panel && !panel.contains(e.target)) positionPanel();
        }, true);

        // Keep trigger label in sync when Alpine x-model or scripts set select.value programmatically
        const protoDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        if (protoDesc && protoDesc.get && protoDesc.set) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get() { return protoDesc.get.call(this); },
                set(v) {
                    protoDesc.set.call(this, v == null ? '' : String(v));
                    syncLabel();
                }
            });
        }

        select.addEventListener('change', syncLabel);

        const obs = new MutationObserver(() => {
            syncLabel();
            if (isOpen) renderOptions();
        });
        obs.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        syncLabel();
    }

    function scanSearchableSelects(root = document) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('select[data-searchable]').forEach(enhanceSelect);
    }

    window.scanSearchableSelects = scanSearchableSelects;

    document.addEventListener('DOMContentLoaded', () => {
        scanSearchableSelects(document);
        const bodyObs = new MutationObserver((mutations) => {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType === 1) {
                        if (node.matches && node.matches('select[data-searchable]')) enhanceSelect(node);
                        else scanSearchableSelects(node);
                    }
                }
            }
        });
        bodyObs.observe(document.body, { childList: true, subtree: true });
    });
})();
</script>
@endonce
