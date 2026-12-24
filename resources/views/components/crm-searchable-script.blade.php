{{-- Universal CCTV CRM Searchable Combobox Engine --}}
<style>
    .crm-searchable-combobox {
        position: relative;
        width: 100%;
    }
    .crm-searchable-combobox select {
        position: absolute !important;
        opacity: 0 !important;
        pointer-events: none !important;
        width: 0 !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
    }
    .crm-combobox-trigger {
        width: 100%;
        height: 38px;
        min-height: 38px;
        padding: 0 0.625rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-align: left;
        font-size: 0.8125rem;
        border-radius: var(--radius-control, 4px);
        background-color: var(--card-bg, #ffffff);
        border: 1px solid var(--input-border, #cbd5e1);
        color: var(--text-main, #0f172a);
        cursor: pointer;
        transition: all 0.15s ease;
        outline: none;
        user-select: none;
    }
    html.dark .crm-combobox-trigger {
        background-color: #0f172a;
        border-color: #334155;
        color: #f8fafc;
    }
    .crm-combobox-trigger:hover {
        border-color: #94a3b8;
    }
    html.dark .crm-combobox-trigger:hover {
        border-color: #64748b;
    }
    .crm-searchable-combobox.is-open .crm-combobox-trigger,
    .crm-combobox-trigger:focus {
        border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
        box-shadow: 0 0 0 3px rgba(var(--crm-form-border-rgb, 37, 99, 235), 0.22) !important;
    }
    .crm-combobox-dropdown {
        position: absolute;
        left: 0;
        right: 0;
        z-index: 99999;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 0.75rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        animation: crmComboboxFade 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    }
    html.dark .crm-combobox-dropdown {
        background-color: #0b1329;
        border-color: #1e293b;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 8px 10px -6px rgba(0, 0, 0, 0.3);
    }
    @keyframes crmComboboxFade {
        from { opacity: 0; transform: translateY(-4px) scale(0.99); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .crm-combobox-list::-webkit-scrollbar {
        width: 6px;
    }
    .crm-combobox-list::-webkit-scrollbar-track {
        background: transparent;
    }
    .crm-combobox-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    html.dark .crm-combobox-list::-webkit-scrollbar-thumb {
        background: #334155;
    }
</style>

<script>
(function() {
    if (window.CrmSearchableSelectLoaded) return;
    window.CrmSearchableSelectLoaded = true;

    class CrmSearchableSelect {
        constructor(selectEl, customOptions = {}) {
            if (!selectEl || selectEl.dataset.crmSearchableInitialized) return;
            this.select = selectEl;
            this.options = customOptions;
            this.isOpen = false;
            this.highlightedIndex = -1;
            this.items = [];
            this.filteredItems = [];

            this.init();
        }

        init() {
            this.select.dataset.crmSearchableInitialized = 'true';

            // Contextual search placeholder
            const fieldName = (this.select.name || this.select.id || '').toLowerCase();
            let placeholder = 'Type to search options...';
            if (fieldName.includes('product')) {
                placeholder = 'Search product model, name, or stock...';
            } else if (fieldName.includes('lead') || fieldName.includes('customer')) {
                placeholder = 'Search customer name, phone, address...';
            } else if (fieldName.includes('job')) {
                placeholder = 'Search job no, client, or site...';
            } else if (fieldName.includes('supplier')) {
                placeholder = 'Search supplier name, vendor, company...';
            } else if (fieldName.includes('site')) {
                placeholder = 'Search site location, client, address...';
            } else if (fieldName.includes('project')) {
                placeholder = 'Search project code, title, site...';
            } else if (fieldName.includes('purchase') || fieldName.includes('po')) {
                placeholder = 'Search purchase order, supplier...';
            } else if (fieldName.includes('worker')) {
                placeholder = 'Search worker by name or phone...';
            } else if (fieldName.includes('assignee') || fieldName.includes('tech')) {
                placeholder = 'Search team member or role...';
            } else if (fieldName.includes('status')) {
                placeholder = 'Search status...';
            } else if (fieldName.includes('category')) {
                placeholder = 'Search category...';
            }
            this.searchPlaceholder = this.select.dataset.searchPlaceholder || this.options.placeholder || placeholder;

            this.parseOptions();
            this.buildUI();

            this.select.style.cssText = 'position: absolute !important; opacity: 0 !important; pointer-events: none !important; width: 0 !important; height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important;';
            this.select.tabIndex = -1;

            this.bindEvents();
            this.syncFromSelect();

            this.observer = new MutationObserver(() => {
                this.parseOptions();
                this.renderList();
                this.syncFromSelect();
            });
            this.observer.observe(this.select, { childList: true, subtree: true, attributes: true, attributeFilter: ['selected'] });
        }

        parseOptions() {
            this.items = [];
            const children = Array.from(this.select.children);

            let globalIndex = 0;
            children.forEach(child => {
                if (child.tagName === 'OPTGROUP') {
                    const groupLabel = child.label || '';
                    Array.from(child.children).forEach(opt => {
                        this.items.push(this.formatOptionData(opt, groupLabel, globalIndex++));
                    });
                } else if (child.tagName === 'OPTION') {
                    this.items.push(this.formatOptionData(child, null, globalIndex++));
                }
            });

            this.filteredItems = [...this.items];
        }

        formatOptionData(optionEl, groupLabel, index) {
            const rawText = (optionEl.textContent || '').trim();
            const value = optionEl.value;
            const isPlaceholder = value === '' || rawText.startsWith('--') || rawText.toLowerCase().includes('select');
            const isDefaultFilter = value === '' || value === 'all' || isPlaceholder;

            // Parse [Stock: X]
            let stockBadge = null;
            const stockMatch = rawText.match(/\[Stock:\s*(-?\d+)\]/i);
            if (stockMatch) {
                const stockVal = parseInt(stockMatch[1], 10);
                stockBadge = {
                    count: stockVal,
                    label: `Stock: ${stockVal}`,
                    isLow: stockVal <= 0,
                };
            }

            let cleanText = rawText.replace(/\[Stock:\s*-?\d+\]/gi, '').trim();

            let subtitle = null;
            let mainTitle = cleanText;

            const parenMatch = cleanText.match(/^(.*?)\s*\(([^)]+)\)\s*(.*)$/);
            if (parenMatch) {
                mainTitle = parenMatch[1].trim();
                const insideParen = parenMatch[2].trim();
                const rest = parenMatch[3].trim();
                subtitle = rest ? `${insideParen} • ${rest}` : insideParen;
            } else if (cleanText.includes('—')) {
                const parts = cleanText.split('—');
                mainTitle = parts[0].trim();
                subtitle = parts.slice(1).join('—').trim();
            } else if (cleanText.includes(' - ')) {
                const parts = cleanText.split(' - ');
                mainTitle = parts[0].trim();
                subtitle = parts.slice(1).join(' - ').trim();
            }

            return {
                index,
                value,
                rawText,
                mainTitle,
                subtitle,
                stockBadge,
                group: groupLabel,
                disabled: optionEl.disabled,
                selected: optionEl.selected,
                isPlaceholder,
                isDefaultFilter,
                searchText: `${rawText} ${groupLabel || ''}`.toLowerCase()
            };
        }

        hasClearableDefault() {
            return this.items.some(i => String(i.value) === '' || String(i.value) === 'all' || i.isPlaceholder);
        }

        getDefaultValue() {
            const emptyOpt = this.items.find(i => String(i.value) === '');
            if (emptyOpt) return '';
            const allOpt = this.items.find(i => String(i.value) === 'all');
            if (allOpt) return 'all';
            return this.items[0]?.value ?? '';
        }

        buildUI() {
            const isInlineToolbarSelect = !this.select.classList.contains('w-full') &&
                !this.select.classList.contains('qc-cell-select') &&
                !this.select.closest('td') && (
                this.select.classList.contains('crm-cal-select') ||
                this.select.classList.contains('crm-filter-select') ||
                Boolean(this.select.closest('.crm-filter-bar, .crm-cal-toolbar, form.flex, .flex:not(.flex-col), .inline-flex'))
            );

            this.wrapper = document.createElement('div');
            this.wrapper.className = isInlineToolbarSelect
                ? 'crm-searchable-combobox crm-searchable-combobox-inline relative w-full sm:w-auto min-w-[150px]'
                : 'crm-searchable-combobox relative w-full';
            this.isInlineToolbarSelect = isInlineToolbarSelect;

            // Trigger Button
            this.trigger = document.createElement('button');
            this.trigger.type = 'button';
            this.trigger.className = this.select.classList.contains('qc-cell-select')
                ? 'crm-combobox-trigger qc-cell-select-trigger'
                : 'crm-combobox-trigger';
            this.trigger.setAttribute('aria-haspopup', 'listbox');
            this.trigger.setAttribute('aria-expanded', 'false');

            // Trigger Left (Label & Badge)
            this.triggerLeft = document.createElement('div');
            this.triggerLeft.className = 'flex items-center gap-2 truncate pr-2 flex-1 min-w-0';

            this.labelSpan = document.createElement('span');
            this.labelSpan.className = 'crm-combobox-label truncate font-medium text-slate-900 dark:text-slate-100';
            this.triggerLeft.appendChild(this.labelSpan);

            this.badgeSpan = document.createElement('span');
            this.badgeSpan.className = 'crm-combobox-badge hidden shrink-0';
            this.triggerLeft.appendChild(this.badgeSpan);

            // Trigger Right (Clear & Chevron)
            this.triggerRight = document.createElement('div');
            this.triggerRight.className = 'flex items-center gap-1.5 shrink-0 ml-1 text-slate-400';

            this.clearBtn = document.createElement('span');
            this.clearBtn.className = 'crm-combobox-clear hidden p-1 rounded-md hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer';
            this.clearBtn.title = 'Clear selection';
            this.clearBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

            this.chevronIcon = document.createElement('span');
            this.chevronIcon.className = 'crm-combobox-chevron transition-transform duration-200 flex items-center';
            this.chevronIcon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>';

            this.triggerRight.appendChild(this.clearBtn);
            this.triggerRight.appendChild(this.chevronIcon);

            this.trigger.appendChild(this.triggerLeft);
            this.trigger.appendChild(this.triggerRight);

            // Dropdown Menu Panel
            this.dropdown = document.createElement('div');
            this.dropdown.className = 'crm-combobox-dropdown hidden';

            // Top Search Bar Section (auto-hidden for compact <= 6 option dropdowns or data-searchable="false")
            this.searchHeader = document.createElement('div');
            this.searchHeader.className = 'p-2.5 bg-slate-50 dark:bg-slate-850 border-b border-slate-200 dark:border-slate-800';
            if (this.select.dataset.searchable === 'false' || (this.items.length <= 6 && this.select.dataset.searchable !== 'true')) {
                this.searchHeader.classList.add('hidden');
            }

            const searchWrapper = document.createElement('div');
            searchWrapper.className = 'relative flex items-center';

            const searchIcon = document.createElement('div');
            searchIcon.className = 'crm-combobox-search-icon absolute left-3 text-[#64748B] dark:text-[#94A3B8] pointer-events-none flex items-center';
            searchIcon.innerHTML = '<svg class="crm-search-icon w-4 h-4 text-[#64748B] dark:text-[#94A3B8]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.3-4.3"/></svg>';

            this.searchInput = document.createElement('input');
            this.searchInput.type = 'text';
            this.searchInput.className = 'crm-combobox-search-input w-full h-[38px] pl-9 pr-8 text-xs sm:text-sm rounded-lg bg-white dark:bg-[#0F172A] border border-[#D1D5DB] dark:border-[#334155] text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] focus:outline-none font-medium';
            this.searchInput.placeholder = this.searchPlaceholder;
            this.searchInput.autocomplete = 'off';
            this.searchInput.spellcheck = false;

            this.searchClearBtn = document.createElement('button');
            this.searchClearBtn.type = 'button';
            this.searchClearBtn.className = 'crm-combobox-search-clear hidden absolute right-2.5 p-1 rounded-md text-slate-400 hover:text-slate-600 dark:hover:text-slate-200';
            this.searchClearBtn.title = 'Clear search';
            this.searchClearBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

            searchWrapper.appendChild(searchIcon);
            searchWrapper.appendChild(this.searchInput);
            searchWrapper.appendChild(this.searchClearBtn);

            // Counter & hint bar
            this.hintBar = document.createElement('div');
            this.hintBar.className = 'flex items-center justify-between text-[11px] text-slate-400 dark:text-slate-500 mt-1.5 px-1';
            this.countSpan = document.createElement('span');
            this.countSpan.className = 'crm-combobox-count font-medium';
            this.countSpan.textContent = `${this.items.length} options available`;

            const navHint = document.createElement('span');
            navHint.className = 'hidden sm:inline text-slate-400';
            navHint.textContent = '↑↓ navigate • ↵ select • esc';

            this.hintBar.appendChild(this.countSpan);
            this.hintBar.appendChild(navHint);

            this.searchHeader.appendChild(searchWrapper);
            this.searchHeader.appendChild(this.hintBar);

            // List of items
            this.listContainer = document.createElement('div');
            this.listContainer.className = 'crm-combobox-list max-h-[280px] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/40 py-1 text-xs sm:text-sm';
            this.listContainer.setAttribute('role', 'listbox');

            // Empty state
            this.emptyState = document.createElement('div');
            this.emptyState.className = 'crm-combobox-empty hidden p-6 text-center text-xs';
            this.emptyState.innerHTML = `
                <div class="w-8 h-8 mx-auto mb-2 text-slate-300 dark:text-slate-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.3-4.3"/></svg>
                </div>
                <p class="font-bold text-slate-700 dark:text-slate-300">No matching results found</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Try searching with a different name, keyword, or model number.</p>
            `;

            this.dropdown.appendChild(this.searchHeader);
            this.dropdown.appendChild(this.listContainer);
            this.dropdown.appendChild(this.emptyState);

            this.wrapper.appendChild(this.trigger);
            this.wrapper.appendChild(this.dropdown);

            this.select.parentNode.insertBefore(this.wrapper, this.select.nextSibling);
            this.renderList();
        }

        renderList() {
            this.listContainer.innerHTML = '';

            if (this.filteredItems.length === 0) {
                this.emptyState.classList.remove('hidden');
                this.countSpan.textContent = '0 results found';
                return;
            }

            this.emptyState.classList.add('hidden');
            this.countSpan.textContent = `${this.filteredItems.length} result${this.filteredItems.length === 1 ? '' : 's'}`;

            let currentGroup = null;

            this.filteredItems.forEach((item, fIndex) => {
                if (item.group && item.group !== currentGroup) {
                    currentGroup = item.group;
                    const groupHeader = document.createElement('div');
                    groupHeader.className = 'px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 bg-slate-100/90 dark:bg-slate-800/80 sticky top-0 z-10 border-y border-slate-200/60 dark:border-slate-700/60';
                    groupHeader.textContent = currentGroup;
                    this.listContainer.appendChild(groupHeader);
                }

                const itemEl = document.createElement('div');
                itemEl.className = 'crm-combobox-item px-3.5 py-2.5 cursor-pointer flex items-center justify-between gap-2.5 transition-colors select-none';
                itemEl.dataset.filteredIndex = fIndex;
                itemEl.dataset.value = item.value;
                itemEl.setAttribute('role', 'option');

                const isSelected = String(this.select.value) === String(item.value);
                if (isSelected) {
                    itemEl.classList.add('is-selected', 'font-semibold');
                    itemEl.setAttribute('aria-selected', 'true');
                } else {
                    itemEl.setAttribute('aria-selected', 'false');
                }

                const textWrap = document.createElement('div');
                textWrap.className = 'flex-1 min-w-0';

                const titleDiv = document.createElement('div');
                titleDiv.className = 'crm-item-primary font-medium text-slate-900 dark:text-slate-100 truncate';
                if (isSelected) {
                    titleDiv.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                }
                titleDiv.textContent = item.mainTitle || item.rawText;
                textWrap.appendChild(titleDiv);

                if (item.subtitle) {
                    const subDiv = document.createElement('div');
                    subDiv.className = 'crm-item-sub text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5';
                    subDiv.textContent = item.subtitle;
                    textWrap.appendChild(subDiv);
                }

                itemEl.appendChild(textWrap);

                const rightWrap = document.createElement('div');
                rightWrap.className = 'flex items-center gap-2 shrink-0';

                if (item.stockBadge) {
                    const badge = document.createElement('span');
                    if (item.stockBadge.count > 0) {
                        badge.className = 'px-2 py-0.5 text-[11px] font-bold rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60';
                    } else {
                        badge.className = 'px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60';
                    }
                    badge.textContent = item.stockBadge.label;
                    rightWrap.appendChild(badge);
                }

                if (isSelected) {
                    const check = document.createElement('span');
                    check.className = 'shrink-0';
                    check.style.color = 'var(--crm-accent, #2563eb)';
                    check.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>';
                    rightWrap.appendChild(check);
                }

                itemEl.appendChild(rightWrap);

                itemEl.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.selectItem(item);
                });

                this.listContainer.appendChild(itemEl);
            });
        }

        bindEvents() {
            this.trigger.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (this.isOpen) {
                    this.close();
                } else {
                    this.open();
                }
            });

            this.clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.selectValue(this.getDefaultValue());
            });

            this.select.addEventListener('change', () => {
                this.syncFromSelect();
            });

            this.searchInput.addEventListener('input', (e) => {
                const query = e.target.value.trim().toLowerCase();
                if (query) {
                    this.searchClearBtn.classList.remove('hidden');
                } else {
                    this.searchClearBtn.classList.add('hidden');
                }
                this.filter(query);
            });

            this.searchClearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.searchInput.value = '';
                this.searchClearBtn.classList.add('hidden');
                this.filter('');
                this.searchInput.focus();
            });

            this.searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.moveHighlight(1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.moveHighlight(-1);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (this.highlightedIndex >= 0 && this.highlightedIndex < this.filteredItems.length) {
                        this.selectItem(this.filteredItems[this.highlightedIndex]);
                    } else if (this.filteredItems.length === 1) {
                        this.selectItem(this.filteredItems[0]);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    this.close();
                    this.trigger.focus();
                }
            });

            this.select.addEventListener('change', () => {
                this.syncFromSelect();
            });

            document.addEventListener('click', (e) => {
                if (this.isOpen && !this.wrapper.contains(e.target) && !this.dropdown.contains(e.target)) {
                    this.close();
                }
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.close();
                }
            });
        }

        open() {
            document.querySelectorAll('.crm-searchable-combobox.is-open').forEach(cb => {
                if (cb !== this.wrapper && cb.__crmCombobox) {
                    cb.__crmCombobox.close();
                }
            });

            this.wrapper.__crmCombobox = this;
            this.wrapper.classList.add('is-open');
            document.body.appendChild(this.dropdown);
            const rect = this.trigger.getBoundingClientRect();
            this.dropdown.style.position = 'fixed';
            this.dropdown.style.left = rect.left + 'px';
            this.dropdown.style.top = (rect.bottom + 4) + 'px';
            this.dropdown.style.bottom = 'auto';
            this.dropdown.style.right = 'auto';
            this.dropdown.style.width = Math.max(rect.width, 110) + 'px';
            this.dropdown.style.zIndex = '999999';
            this.dropdown.classList.remove('hidden');
            this.trigger.setAttribute('aria-expanded', 'true');
            this.chevronIcon.classList.add('rotate-180');

            this.isOpen = true;
            this.highlightedIndex = -1;

            this.searchInput.value = '';
            this.searchClearBtn.classList.add('hidden');
            this.filter('');

            requestAnimationFrame(() => {
                if (!this.searchHeader.classList.contains('hidden')) {
                    this.searchInput.focus();
                }
                // Smoothly scroll window if dropdown bottom extends past viewport
                const dropRect = this.dropdown.getBoundingClientRect();
                if (dropRect.bottom > window.innerHeight) {
                    window.scrollBy({ top: dropRect.bottom - window.innerHeight + 24, behavior: 'smooth' });
                }
                const selectedEl = this.listContainer.querySelector('.is-selected');
                if (selectedEl) {
                    selectedEl.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        close() {
            this.wrapper.classList.remove('is-open');
            this.dropdown.classList.add('hidden');
            if (this.dropdown.parentNode !== this.wrapper) {
                this.wrapper.appendChild(this.dropdown);
            }
            this.trigger.setAttribute('aria-expanded', 'false');
            this.chevronIcon.classList.remove('rotate-180');
            this.isOpen = false;
            this.highlightedIndex = -1;
        }

        filter(query) {
            if (!query) {
                this.filteredItems = [...this.items];
            } else {
                const tokens = query.split(/\s+/).filter(Boolean);
                this.filteredItems = this.items.filter(item => {
                    if (item.isPlaceholder) return false;
                    return tokens.every(token => item.searchText.includes(token));
                });
            }
            this.renderList();
        }

        moveHighlight(direction) {
            const itemsCount = this.filteredItems.length;
            if (itemsCount === 0) return;

            this.highlightedIndex += direction;
            if (this.highlightedIndex < 0) this.highlightedIndex = itemsCount - 1;
            if (this.highlightedIndex >= itemsCount) this.highlightedIndex = 0;

            const renderedItems = this.listContainer.querySelectorAll('.crm-combobox-item');
            renderedItems.forEach((el, idx) => {
                if (idx === this.highlightedIndex) {
                    el.classList.add('is-highlighted');
                    el.scrollIntoView({ block: 'nearest' });
                } else {
                    el.classList.remove('is-highlighted');
                }
            });
        }

        selectItem(item) {
            this.selectValue(item.value);
            this.close();
            this.trigger.focus();
        }

        selectValue(value) {
            this.select.value = value;
            this.select.dispatchEvent(new Event('input', { bubbles: true }));
            this.select.dispatchEvent(new Event('change', { bubbles: true }));
            this.syncFromSelect();
        }

        syncFromSelect() {
            const val = this.select.value;
            const currentItem = this.items.find(i => String(i.value) === String(val));

            if (currentItem && !currentItem.isPlaceholder && currentItem.value !== '') {
                this.labelSpan.textContent = currentItem.mainTitle || currentItem.rawText;
                this.labelSpan.classList.remove('crm-combobox-placeholder', 'text-[#6B7280]', 'dark:text-[#94A3B8]', 'text-slate-400', 'dark:text-slate-500');
                this.labelSpan.classList.add('text-[#111827]', 'dark:text-[#F8FAFC]');

                if (currentItem.stockBadge) {
                    this.badgeSpan.className = currentItem.stockBadge.count > 0 
                        ? 'crm-combobox-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60'
                        : 'crm-combobox-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60';
                    this.badgeSpan.textContent = currentItem.stockBadge.label;
                    this.badgeSpan.classList.remove('hidden');
                } else {
                    this.badgeSpan.classList.add('hidden');
                }

                if (currentItem.isDefaultFilter || !this.hasClearableDefault()) {
                    this.clearBtn.classList.add('hidden');
                } else {
                    this.clearBtn.classList.remove('hidden');
                }
            } else {
                const firstOpt = this.items[0];
                const placeholder = (firstOpt && firstOpt.isPlaceholder) ? firstOpt.rawText : '-- Select Option --';
                this.labelSpan.textContent = placeholder;
                this.labelSpan.classList.add('crm-combobox-placeholder', 'text-[#6B7280]', 'dark:text-[#94A3B8]');
                this.labelSpan.classList.remove('text-[#111827]', 'dark:text-[#F8FAFC]', 'text-slate-900', 'dark:text-slate-100', 'text-slate-800', 'dark:text-slate-200', 'text-slate-400', 'dark:text-slate-500');
                this.badgeSpan.classList.add('hidden');
                this.clearBtn.classList.add('hidden');
            }

            this.renderList();
        }
    }

    window.CrmSearchableSelect = CrmSearchableSelect;
    window.initCrmSearchableSelect = function(element, options = {}) {
        if (!element) return null;
        return new CrmSearchableSelect(element, options);
    };

    window.initAllCrmSearchableSelects = function(root = document) {
        if (!root || !root.querySelectorAll) return;

        const selects = root.querySelectorAll('select:not([multiple]):not([size]):not(.no-custom-select)');
        selects.forEach(sel => {
            const onchangeAttr = sel.getAttribute('onchange') || '';
            if (
                sel.dataset.crmSearchableInitialized ||
                sel.closest('template') ||
                sel.closest('.ld-foot') ||
                sel.name === 'per_page' ||
                (onchangeAttr.includes('submit') && sel.dataset.searchable !== 'true')
            ) {
                return;
            }
            try {
                new CrmSearchableSelect(sel);
            } catch (err) {
                console.warn('CrmSearchableSelect skipped:', sel, err);
            }
        });
    };

    window.initSearchableSelect = window.initCrmSearchableSelect;
    window.initAllSearchableSelects = window.initAllCrmSearchableSelects;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            window.initAllCrmSearchableSelects();
        });
    } else {
        window.initAllCrmSearchableSelects();
    }
    window.addEventListener('load', () => window.initAllCrmSearchableSelects());
    document.addEventListener('alpine:initialized', () => window.initAllCrmSearchableSelects());

    // Dynamic Observer for injected elements / modals
    if (document.body) {
        const domObserver = new MutationObserver((mutations) => {
            let shouldScan = false;
            for (const m of mutations) {
                if (m.addedNodes && m.addedNodes.length > 0) {
                    for (const node of m.addedNodes) {
                        if (node.nodeType === 1) {
                            if (node.tagName === 'SELECT' || (node.querySelector && node.querySelector('select'))) {
                                shouldScan = true;
                                break;
                            }
                        }
                    }
                }
                if (shouldScan) break;
            }
            if (shouldScan) {
                window.initAllCrmSearchableSelects();
            }
        });
        domObserver.observe(document.body, { childList: true, subtree: true });
    }
})();
</script>
