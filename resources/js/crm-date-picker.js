/**
 * Precision CCTV CRM - Universal Theme-Adaptive Date Picker
 * Features:
 * 1. Clickable & keyboard-editable DD - MM - YYYY segments with light-tinted theme highlight.
 * 2. Clean square-grid calendar popover with clickable Month, Year switcher (Jan-Dec & Year selector).
 * 3. Full theme-adaptive colors (--crm-accent-soft / --crm-accent / --link-color) across all pages & users.
 */
class CrmDatePicker {
    constructor(inputEl) {
        if (!inputEl || inputEl.dataset.crmDateInitialized) return;
        this.input = inputEl;
        this.isOpen = false;
        this.viewMode = 'days'; // 'days' | 'months'
        this.activeSeg = null;  // 'day' | 'month' | 'year' | null
        this.digitBuffer = '';
        this.viewYear = new Date().getFullYear();
        this.viewMonth = new Date().getMonth();
        this.init();
    }

    init() {
        this.input.dataset.crmDateInitialized = 'true';
        this.buildUI();

        this.input.style.cssText = 'position: absolute !important; opacity: 0 !important; pointer-events: none !important; width: 0 !important; height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important;';
        this.input.tabIndex = -1;

        this.syncFromInput();
        this.bindEvents();
    }

    buildUI() {
        this.wrapper = document.createElement('div');
        this.wrapper.className = 'crm-date-picker relative w-full';

        this.trigger = document.createElement('div');
        this.trigger.tabIndex = 0;
        this.trigger.className = 'crm-date-trigger crm-combobox-trigger w-full h-[44px] sm:h-[42px] px-3.5 flex items-center justify-between text-left text-xs sm:text-sm rounded-lg bg-[var(--card-bg,#fff)] dark:bg-slate-900 border border-[var(--input-border,#cbd5e1)] dark:border-slate-700 text-[var(--text-main,#0f172a)] dark:text-slate-100 hover:border-slate-400 dark:hover:border-slate-500 focus:outline-none transition-all cursor-text';
        this.trigger.setAttribute('role', 'group');
        this.trigger.setAttribute('aria-label', 'Date input');

        // Segmented DD-MM-YYYY display
        this.segWrap = document.createElement('div');
        this.segWrap.className = 'flex items-center font-medium select-none tracking-tight';

        const mkSeg = (segName, placeholder) => {
            const s = document.createElement('span');
            s.dataset.seg = segName;
            s.textContent = placeholder;
            s.style.cssText = 'padding: 2px 3px; border-radius: 3px; cursor: pointer; transition: background-color 0.1s ease, color 0.1s ease;';
            s.addEventListener('mousedown', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (this.input.disabled || this.input.readOnly) return;
                this.focusSegment(segName);
            });
            return s;
        };

        const mkDash = () => {
            const d = document.createElement('span');
            d.textContent = '-';
            d.className = 'text-slate-400 dark:text-slate-500 px-0.5 select-none';
            return d;
        };

        this.daySeg = mkSeg('day', 'dd');
        this.monthSeg = mkSeg('month', 'mm');
        this.yearSeg = mkSeg('year', 'yyyy');

        this.segWrap.appendChild(this.daySeg);
        this.segWrap.appendChild(mkDash());
        this.segWrap.appendChild(this.monthSeg);
        this.segWrap.appendChild(mkDash());
        this.segWrap.appendChild(this.yearSeg);

        this.calBtn = document.createElement('button');
        this.calBtn.type = 'button';
        this.calBtn.ariaLabel = 'Open calendar';
        this.calBtn.style.cssText = 'border: none !important; background: transparent !important; box-shadow: none !important; padding: 4px; margin-right: -4px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;';
        this.calBtn.className = 'shrink-0 ml-2 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200';
        this.calBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>';

        this.trigger.appendChild(this.segWrap);
        this.trigger.appendChild(this.calBtn);

        this.popover = document.createElement('div');
        this.popover.className = 'crm-date-popover hidden absolute left-0 z-[9999] mt-1.5 w-[268px] rounded-md bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-700 shadow-xl p-3 select-none';

        this.wrapper.appendChild(this.trigger);
        this.wrapper.appendChild(this.popover);

        this.input.parentNode.insertBefore(this.wrapper, this.input.nextSibling);
    }

    focusSegment(seg) {
        this.activeSeg = seg;
        this.digitBuffer = '';
        this.trigger.focus({ preventScroll: true });
        this.updateSegmentHighlight();
    }

    clearSegmentFocus() {
        this.activeSeg = null;
        this.digitBuffer = '';
        this.updateSegmentHighlight();
    }

    updateSegmentHighlight() {
        const map = { day: this.daySeg, month: this.monthSeg, year: this.yearSeg };
        Object.entries(map).forEach(([k, el]) => {
            if (this.activeSeg === k) {
                el.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.16))';
                el.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                el.style.fontWeight = '700';
            } else {
                el.style.backgroundColor = 'transparent';
                el.style.color = '';
                el.style.fontWeight = '';
            }
        });
    }

    bindEvents() {
        this.calBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (this.input.disabled || this.input.readOnly) return;
            this.isOpen ? this.close() : this.open();
        });

        this.trigger.addEventListener('click', (e) => {
            if (e.target === this.trigger || e.target === this.segWrap) {
                if (this.input.disabled || this.input.readOnly) return;
                this.isOpen ? this.close() : this.open();
            }
        });

        this.trigger.addEventListener('focus', () => {
            if (!this.activeSeg) this.focusSegment('day');
        });

        this.trigger.addEventListener('blur', (e) => {
            if (!this.wrapper.contains(e.relatedTarget)) {
                this.clearSegmentFocus();
            }
        });

        this.trigger.addEventListener('keydown', (e) => this.handleKeydown(e));

        this.input.addEventListener('change', () => this.syncFromInput());
        this.input.addEventListener('input', () => this.syncFromInput());

        document.addEventListener('click', (e) => {
            if (this.isOpen && !this.wrapper.contains(e.target)) {
                this.close();
            }
            if (!this.wrapper.contains(e.target)) {
                this.clearSegmentFocus();
            }
        });

        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
                this.trigger.focus();
            }
        });
    }

    getEditableParts() {
        const parsed = this.parseYmd(this.input.value);
        if (parsed) {
            return { y: parsed.y, m: parsed.m + 1, d: parsed.d };
        }
        const now = new Date();
        return { y: now.getFullYear(), m: now.getMonth() + 1, d: now.getDate() };
    }

    commitParts(y, m, d) {
        const clampedM = Math.max(1, Math.min(12, m));
        const maxD = new Date(y, clampedM, 0).getDate();
        const clampedD = Math.max(1, Math.min(maxD, d));
        const ymd = `${String(y).padStart(4, '0')}-${String(clampedM).padStart(2, '0')}-${String(clampedD).padStart(2, '0')}`;
        this.input.value = ymd;
        this.input.dispatchEvent(new Event('input', { bubbles: true }));
        this.input.dispatchEvent(new Event('change', { bubbles: true }));
        this.syncFromInput();
    }

    handleKeydown(e) {
        if (this.input.disabled || this.input.readOnly) return;
        const order = ['day', 'month', 'year'];

        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            const idx = order.indexOf(this.activeSeg || 'day');
            this.focusSegment(order[Math.max(0, idx - 1)]);
            return;
        }
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            const idx = order.indexOf(this.activeSeg || 'day');
            this.focusSegment(order[Math.min(2, idx + 1)]);
            return;
        }
        if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
            e.preventDefault();
            const delta = e.key === 'ArrowUp' ? 1 : -1;
            const seg = this.activeSeg || 'day';
            let { y, m, d } = this.getEditableParts();
            if (seg === 'day') {
                const maxD = new Date(y, m, 0).getDate();
                d = d + delta;
                if (d > maxD) d = 1;
                if (d < 1) d = maxD;
            } else if (seg === 'month') {
                m = m + delta;
                if (m > 12) m = 1;
                if (m < 1) m = 12;
            } else if (seg === 'year') {
                y = Math.max(1900, Math.min(2100, y + delta));
            }
            this.commitParts(y, m, d);
            return;
        }
        if (e.key === 'Backspace' || e.key === 'Delete') {
            e.preventDefault();
            this.digitBuffer = '';
            this.setDate('', false);
            return;
        }
        if (/^\d$/.test(e.key)) {
            e.preventDefault();
            const seg = this.activeSeg || 'day';
            let { y, m, d } = this.getEditableParts();
            this.digitBuffer += e.key;

            if (seg === 'day') {
                const num = parseInt(this.digitBuffer, 10);
                if (this.digitBuffer.length === 1) {
                    if (num >= 4) {
                        this.commitParts(y, m, num);
                        this.focusSegment('month');
                    } else if (num > 0) {
                        this.commitParts(y, m, num);
                    }
                } else {
                    const maxD = new Date(y, m, 0).getDate();
                    this.commitParts(y, m, Math.max(1, Math.min(maxD, num)));
                    this.focusSegment('month');
                }
            } else if (seg === 'month') {
                const num = parseInt(this.digitBuffer, 10);
                if (this.digitBuffer.length === 1) {
                    if (num >= 2) {
                        this.commitParts(y, num, d);
                        this.focusSegment('year');
                    } else if (num > 0) {
                        this.commitParts(y, num, d);
                    }
                } else {
                    this.commitParts(y, Math.max(1, Math.min(12, num)), d);
                    this.focusSegment('year');
                }
            } else if (seg === 'year') {
                if (this.digitBuffer.length >= 4) {
                    const yr = parseInt(this.digitBuffer.slice(-4), 10);
                    this.commitParts(Math.max(1900, Math.min(2100, yr)), m, d);
                    this.digitBuffer = '';
                } else {
                    this.yearSeg.textContent = this.digitBuffer.padStart(4, '0');
                }
            }
        }
    }

    parseYmd(val) {
        if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(val)) return null;
        const [y, m, d] = val.split('-').map(Number);
        return { y, m: m - 1, d };
    }

    formatYmd(y, m, d) {
        return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    syncFromInput() {
        const val = this.input.value;
        const parsed = this.parseYmd(val);
        if (parsed) {
            this.viewYear = parsed.y;
            this.viewMonth = parsed.m;
            this.daySeg.textContent = String(parsed.d).padStart(2, '0');
            this.monthSeg.textContent = String(parsed.m + 1).padStart(2, '0');
            this.yearSeg.textContent = String(parsed.y);
            this.segWrap.classList.remove('text-slate-400', 'dark:text-slate-500');
            this.segWrap.classList.add('text-slate-900', 'dark:text-slate-100');
        } else {
            this.daySeg.textContent = 'dd';
            this.monthSeg.textContent = 'mm';
            this.yearSeg.textContent = 'yyyy';
            this.segWrap.classList.add('text-slate-400', 'dark:text-slate-500');
            this.segWrap.classList.remove('text-slate-900', 'dark:text-slate-100');
        }
        this.updateSegmentHighlight();
        if (this.isOpen) this.renderCalendar();
    }

    open() {
        document.querySelectorAll('.crm-date-picker.is-open').forEach((el) => {
            if (el !== this.wrapper && el.__crmDatePicker) el.__crmDatePicker.close();
        });
        this.wrapper.__crmDatePicker = this;
        this.wrapper.classList.add('is-open');
        this.popover.classList.remove('hidden');
        this.isOpen = true;
        this.viewMode = 'days';

        const parsed = this.parseYmd(this.input.value);
        if (parsed) {
            this.viewYear = parsed.y;
            this.viewMonth = parsed.m;
        }
        this.renderCalendar();

        requestAnimationFrame(() => {
            const rect = this.popover.getBoundingClientRect();
            if (rect.right > window.innerWidth - 8) {
                this.popover.style.left = 'auto';
                this.popover.style.right = '0';
            } else {
                this.popover.style.left = '0';
                this.popover.style.right = 'auto';
            }
            if (rect.bottom > window.innerHeight - 8) {
                this.popover.style.top = 'auto';
                this.popover.style.bottom = 'calc(100% + 6px)';
            } else {
                this.popover.style.top = 'calc(100% + 6px)';
                this.popover.style.bottom = 'auto';
            }
        });
    }

    close() {
        this.wrapper.classList.remove('is-open');
        this.popover.classList.add('hidden');
        this.isOpen = false;
        this.viewMode = 'days';
    }

    setDate(ymd, shouldClose = true) {
        this.input.value = ymd;
        this.input.dispatchEvent(new Event('input', { bubbles: true }));
        this.input.dispatchEvent(new Event('change', { bubbles: true }));
        this.syncFromInput();
        if (shouldClose) this.close();
    }

    renderCalendar() {
        const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const days = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
        const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
        const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
        const prevMonthDays = new Date(this.viewYear, this.viewMonth, 0).getDate();

        const today = new Date();
        const todayYmd = this.formatYmd(today.getFullYear(), today.getMonth(), today.getDate());
        const selectedYmd = this.input.value;
        const minYmd = this.input.min || '';
        const maxYmd = this.input.max || '';

        this.popover.innerHTML = '';

        // Header: Clickable "December, 2026 ▾" + Up/Down arrows
        const header = document.createElement('div');
        header.className = 'flex items-center justify-between mb-3 px-1';

        const titleBtn = document.createElement('button');
        titleBtn.type = 'button';
        titleBtn.style.cssText = 'border: none !important; background: transparent; box-shadow: none !important; padding: 3px 6px; margin-left: -4px; border-radius: 4px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; cursor: pointer;';
        titleBtn.className = 'text-slate-900 dark:text-slate-100';
        titleBtn.innerHTML = `<span>${this.viewMode === 'months' ? this.viewYear : `${months[this.viewMonth]}, ${this.viewYear}`}</span><svg class="w-3 h-3 transition-transform ${this.viewMode === 'months' ? 'rotate-180' : ''}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>`;
        titleBtn.addEventListener('mouseenter', () => {
            titleBtn.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.12))';
            titleBtn.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
        });
        titleBtn.addEventListener('mouseleave', () => {
            titleBtn.style.backgroundColor = 'transparent';
            titleBtn.style.color = '';
        });
        titleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.viewMode = this.viewMode === 'days' ? 'months' : 'days';
            this.renderCalendar();
        });

        const nav = document.createElement('div');
        nav.className = 'flex items-center gap-1';

        const mkNavBtn = (svg, onClick, label) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.ariaLabel = label;
            b.style.cssText = 'border: none !important; background: transparent; box-shadow: none !important; width: 28px; height: 28px; padding: 0; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;';
            b.className = 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition';
            b.innerHTML = svg;
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                onClick();
            });
            return b;
        };

        nav.appendChild(mkNavBtn(
            '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5"/></svg>',
            () => {
                if (this.viewMode === 'months') {
                    this.viewYear--;
                } else {
                    this.viewMonth--;
                    if (this.viewMonth < 0) { this.viewMonth = 11; this.viewYear--; }
                }
                this.renderCalendar();
            },
            this.viewMode === 'months' ? 'Previous year' : 'Previous month'
        ));
        nav.appendChild(mkNavBtn(
            '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l-5-5m5 5l5-5"/></svg>',
            () => {
                if (this.viewMode === 'months') {
                    this.viewYear++;
                } else {
                    this.viewMonth++;
                    if (this.viewMonth > 11) { this.viewMonth = 0; this.viewYear++; }
                }
                this.renderCalendar();
            },
            this.viewMode === 'months' ? 'Next year' : 'Next month'
        ));

        header.appendChild(titleBtn);
        header.appendChild(nav);
        this.popover.appendChild(header);

        // MONTH & YEAR SWITCHER VIEW
        if (this.viewMode === 'months') {
            const mGrid = document.createElement('div');
            mGrid.style.cssText = 'display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; padding: 4px 0 8px 0;';
            shortMonths.forEach((mName, idx) => {
                const isCur = idx === this.viewMonth;
                const mb = document.createElement('button');
                mb.type = 'button';
                mb.textContent = mName;
                mb.style.cssText = 'height: 36px; border-radius: 6px; font-size: 12px; cursor: pointer; box-shadow: none !important; transition: background-color 0.12s ease, color 0.12s ease;';
                if (isCur) {
                    mb.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.14))';
                    mb.style.border = '1.5px solid var(--crm-accent, #2563eb)';
                    mb.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                    mb.style.fontWeight = '800';
                } else {
                    mb.style.backgroundColor = 'transparent';
                    mb.style.border = '1px solid transparent';
                    mb.style.fontWeight = '500';
                    mb.className = 'text-slate-800 dark:text-slate-200';
                    mb.addEventListener('mouseenter', () => {
                        mb.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.12))';
                        mb.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                    });
                    mb.addEventListener('mouseleave', () => {
                        mb.style.backgroundColor = 'transparent';
                        mb.style.color = '';
                    });
                }
                mb.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.viewMonth = idx;
                    this.viewMode = 'days';
                    this.renderCalendar();
                });
                mGrid.appendChild(mb);
            });
            this.popover.appendChild(mGrid);

            // Quick year strip (-2 to +2)
            const yStrip = document.createElement('div');
            yStrip.style.cssText = 'display: grid; grid-template-columns: repeat(5, 1fr); gap: 4px; padding-top: 6px; border-top: 1px solid rgba(148, 163, 184, 0.25);';
            for (let y = this.viewYear - 2; y <= this.viewYear + 2; y++) {
                const isY = y === this.viewYear;
                const yb = document.createElement('button');
                yb.type = 'button';
                yb.textContent = y;
                yb.style.cssText = 'height: 28px; border-radius: 4px; font-size: 11px; cursor: pointer; box-shadow: none !important;';
                if (isY) {
                    yb.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.14))';
                    yb.style.border = '1px solid var(--crm-accent, #2563eb)';
                    yb.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                    yb.style.fontWeight = '700';
                } else {
                    yb.style.backgroundColor = 'transparent';
                    yb.style.border = '1px solid transparent';
                    yb.className = 'text-slate-600 dark:text-slate-400';
                }
                yb.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.viewYear = y;
                    this.renderCalendar();
                });
                yStrip.appendChild(yb);
            }
            this.popover.appendChild(yStrip);
            return;
        }

        // Weekdays (Su Mo Tu We Th Fr Sa)
        const wkRow = document.createElement('div');
        wkRow.style.cssText = 'display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; margin-bottom: 4px;';
        days.forEach((d) => {
            const s = document.createElement('div');
            s.className = 'text-[12px] font-medium text-slate-800 dark:text-slate-200 py-1';
            s.textContent = d;
            wkRow.appendChild(s);
        });
        this.popover.appendChild(wkRow);

        // Day Grid (clean square cells, no borders on normal days)
        const grid = document.createElement('div');
        grid.style.cssText = 'display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center;';

        for (let i = firstDay - 1; i >= 0; i--) {
            const cell = document.createElement('div');
            cell.style.cssText = 'height: 32px; display: flex; align-items: center; justify-content: center; font-size: 12px;';
            cell.className = 'text-slate-400 dark:text-slate-600';
            cell.textContent = prevMonthDays - i;
            grid.appendChild(cell);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const ymd = this.formatYmd(this.viewYear, this.viewMonth, d);
            const isSelected = ymd === selectedYmd;
            const isToday = ymd === todayYmd;
            const isDisabled = (minYmd && ymd < minYmd) || (maxYmd && ymd > maxYmd);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = d;
            btn.disabled = isDisabled;
            btn.style.cssText = 'height: 32px; width: 32px; margin: 0 auto; padding: 0; border-radius: 4px; font-size: 12px; display: flex; align-items: center; justify-content: center; box-shadow: none !important; transition: background-color 0.12s ease, color 0.12s ease;';

            if (isDisabled) {
                btn.style.border = 'none';
                btn.style.background = 'transparent';
                btn.className = 'text-slate-300 dark:text-slate-600 cursor-not-allowed';
            } else if (isSelected) {
                btn.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.14))';
                btn.style.border = '1.5px solid var(--crm-accent, #2563eb)';
                btn.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                btn.style.fontWeight = '800';
                btn.style.cursor = 'pointer';
            } else {
                btn.style.backgroundColor = 'transparent';
                btn.style.border = isToday ? '1px solid #64748b' : '1px solid transparent';
                btn.style.fontWeight = isToday ? '600' : '400';
                btn.style.cursor = 'pointer';
                btn.className = 'text-slate-900 dark:text-slate-100';
                btn.addEventListener('mouseenter', () => {
                    btn.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.12))';
                    btn.style.borderColor = 'var(--crm-accent, #2563eb)';
                    btn.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
                });
                btn.addEventListener('mouseleave', () => {
                    btn.style.backgroundColor = 'transparent';
                    btn.style.borderColor = isToday ? '#64748b' : 'transparent';
                    btn.style.color = '';
                });
            }

            if (!isDisabled) {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.setDate(ymd);
                });
            }
            grid.appendChild(btn);
        }

        const totalCells = firstDay + daysInMonth;
        const trailing = (7 - (totalCells % 7)) % 7;
        for (let i = 1; i <= trailing; i++) {
            const cell = document.createElement('div');
            cell.style.cssText = 'height: 32px; display: flex; align-items: center; justify-content: center; font-size: 12px;';
            cell.className = 'text-slate-400 dark:text-slate-600';
            cell.textContent = i;
            grid.appendChild(cell);
        }
        this.popover.appendChild(grid);

        // Footer (Clear on left, Today on right)
        const footer = document.createElement('div');
        footer.className = 'flex items-center justify-between mt-3 pt-1 px-2';

        const mkFootBtn = (text, onClick) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = text;
            b.style.cssText = 'border: none !important; background: transparent; box-shadow: none !important; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer;';
            b.style.color = 'var(--link-color, var(--crm-accent, #2563eb))';
            b.addEventListener('mouseenter', () => {
                b.style.backgroundColor = 'var(--crm-accent-soft, rgba(37, 99, 235, 0.12))';
            });
            b.addEventListener('mouseleave', () => {
                b.style.backgroundColor = 'transparent';
            });
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                onClick();
            });
            return b;
        };

        footer.appendChild(mkFootBtn('Clear', () => this.setDate('')));
        footer.appendChild(mkFootBtn('Today', () => this.setDate(todayYmd)));
        this.popover.appendChild(footer);
    }
}

window.CrmDatePicker = CrmDatePicker;
window.initAllCrmDatePickers = function(root = document) {
    if (!root || !root.querySelectorAll) return;
    const inputs = root.querySelectorAll('input[type="date"]:not([data-native-date="true"]):not(.no-custom-date)');
    inputs.forEach((inp) => {
        if (inp.dataset.crmDateInitialized || inp.closest('template')) return;
        try {
            new CrmDatePicker(inp);
        } catch (err) {
            console.warn('CrmDatePicker skipped:', inp, err);
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.initAllCrmDatePickers());
} else {
    window.initAllCrmDatePickers();
}
window.addEventListener('load', () => window.initAllCrmDatePickers());
document.addEventListener('alpine:initialized', () => window.initAllCrmDatePickers());

if (document.body) {
    const dateObserver = new MutationObserver((mutations) => {
        for (const m of mutations) {
            if (m.addedNodes && m.addedNodes.length > 0) {
                for (const node of m.addedNodes) {
                    if (node.nodeType === 1 && (node.tagName === 'INPUT' || (node.querySelector && node.querySelector('input[type="date"]')))) {
                        window.initAllCrmDatePickers();
                        return;
                    }
                }
            }
        }
    });
    dateObserver.observe(document.body, { childList: true, subtree: true });
}
