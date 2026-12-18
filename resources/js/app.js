import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import * as XLSX from 'xlsx';
import './a11y';
import './responsive-tables';
import './filters';
import formSteps from './form-steps';
import hardwareScannerModalComponent, { parseDeviceBarcode } from './hardware-scanner';
import { recognizeLabelImage, extractLabelMetadataFromOcr } from './label-ocr';
import { crmSharePdfViaWhatsApp, showWhatsAppPdfToast, normalizeWhatsAppPhone } from './whatsapp-pdf-share';
import './crm-searchable-select';
import './crm-date-picker';

window.Alpine = Alpine;
window.QRCode = QRCode;
window.XLSX = XLSX;
window.parseDeviceBarcode = parseDeviceBarcode;
window.LabelOcrHelper = { recognizeLabelImage, extractLabelMetadataFromOcr };
window.crmSharePdfViaWhatsApp = crmSharePdfViaWhatsApp;
window.showWhatsAppPdfToast = showWhatsAppPdfToast;
window.normalizeWhatsAppPhone = normalizeWhatsAppPhone;

// Replay the Bow & Arrow logo animation once whenever the logo is clicked
document.addEventListener('click', (e) => {
    const logo = e.target?.closest?.('.crm-brand-logo-animated');
    if (!logo) return;
    logo.classList.add('crm-logo-replay');
    void logo.offsetWidth;
    logo.classList.remove('crm-logo-replay');
});
Alpine.data('formSteps', formSteps);
Alpine.data('hardwareScannerModalComponent', hardwareScannerModalComponent);

// Enforce integer-only values (1, 2, 3...) on all Quantity inputs across all modules & users
function enforceIntegerQtyInputs(root = document) {
    if (!root || !root.querySelectorAll) return;
    const selector = 'input[type="number"].quantity, input[type="number"].item-qty, input[type="number"][name*="quantity" i], input[type="number"][name*="qty" i]';
    root.querySelectorAll(selector).forEach((el) => {
        if (el.dataset.intQtyInit) return;
        el.dataset.intQtyInit = 'true';
        el.setAttribute('step', '1');
        if (!el.getAttribute('min') || parseFloat(el.getAttribute('min')) < 1) {
            el.setAttribute('min', '1');
        }
        el.setAttribute('inputmode', 'numeric');
        if (el.value !== '') {
            const parsed = parseInt(Math.round(parseFloat(el.value)), 10);
            if (!isNaN(parsed)) {
                el.value = String(Math.max(1, parsed));
            }
        }
        if (!el.getAttribute('title')) {
            el.setAttribute('title', 'Drag up/down or type integer quantity');
        }
        el.style.cursor = 'ns-resize';

        el.addEventListener('mousedown', (e) => {
            if (e.button !== 0 || el.disabled || el.readOnly) return;
            const startY = e.clientY;
            const minAttr = parseInt(el.getAttribute('min'), 10);
            const minVal = !isNaN(minAttr) && minAttr >= 1 ? minAttr : 1;
            const maxAttr = el.getAttribute('max') !== null && el.getAttribute('max') !== '' ? parseInt(el.getAttribute('max'), 10) : NaN;
            const parsedStart = parseInt(Math.round(parseFloat(el.value)), 10);
            const startVal = !isNaN(parsedStart) ? Math.max(minVal, parsedStart) : minVal;
            let isDragging = false;
            const prevUserSelect = document.body.style.userSelect;
            const prevCursor = document.body.style.cursor;

            const onMouseMove = (ev) => {
                const dy = startY - ev.clientY;
                if (!isDragging && Math.abs(dy) < 4) return;
                if (!isDragging) {
                    isDragging = true;
                    document.body.style.userSelect = 'none';
                    document.body.style.cursor = 'ns-resize';
                }
                const stepDelta = Math.trunc(dy / 10);
                let nextVal = Math.max(minVal, startVal + stepDelta);
                if (!isNaN(maxAttr)) {
                    nextVal = Math.min(maxAttr, nextVal);
                }
                if (String(nextVal) !== el.value) {
                    el.value = String(nextVal);
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            };

            const onMouseUp = () => {
                window.removeEventListener('mousemove', onMouseMove);
                window.removeEventListener('mouseup', onMouseUp);
                if (isDragging) {
                    document.body.style.userSelect = prevUserSelect;
                    document.body.style.cursor = prevCursor;
                }
            };

            window.addEventListener('mousemove', onMouseMove);
            window.addEventListener('mouseup', onMouseUp);
        });
    });
}
document.addEventListener('DOMContentLoaded', () => enforceIntegerQtyInputs());
window.addEventListener('load', () => enforceIntegerQtyInputs());
document.addEventListener('input', (e) => {
    const el = e.target;
    if (!el || el.tagName !== 'INPUT' || el.type !== 'number') return;
    const name = (el.name || '').toLowerCase();
    const isQty = el.classList.contains('quantity') || el.classList.contains('item-qty') || name.includes('quantity') || name.includes('qty');
    if (!isQty) return;
    const cleaned = el.value.replace(/[^0-9]/g, '');
    if (cleaned !== el.value) {
        el.value = cleaned;
    }
}, true);
if (typeof MutationObserver !== 'undefined' && document.body) {
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const n of m.addedNodes) {
                if (n.nodeType === 1) enforceIntegerQtyInputs(n);
            }
        }
    }).observe(document.body, { childList: true, subtree: true });
}

if (!window.AlpineStarted) {
    window.AlpineStarted = true;
    try {
        if (!Alpine.store('sidebar')) {
            Alpine.store('sidebar', {
                collapsed: localStorage.getItem('crm_sidebar_collapsed') === 'true',
                toggle() {
                    this.collapsed = !this.collapsed;
                    localStorage.setItem('crm_sidebar_collapsed', this.collapsed ? 'true' : 'false');
                    window.dispatchEvent(new CustomEvent('sidebar-collapsed-changed', { detail: { collapsed: this.collapsed } }));
                }
            });
        }
        if (!Alpine.store('shortcuts')) {
            Alpine.store('shortcuts', {
                open: false,
                toggle() {
                    this.open = !this.open;
                    window.dispatchEvent(new CustomEvent('shortcuts-toggle', { detail: { open: this.open } }));
                }
            });
        }
        Alpine.start();
    } catch (e) {
        // Alpine already initialized or started
    }
}
