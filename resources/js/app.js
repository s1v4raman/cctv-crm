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
