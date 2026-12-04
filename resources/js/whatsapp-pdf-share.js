/**
 * Shared WhatsApp PDF Share Helper (matching Quotation PDF share format).
 * Default behavior: downloads & shares only the official PDF + short greeting (includeMessage = false).
 * When includeMessage = true, includes the full formatted data message.
 */

export function normalizeWhatsAppPhone(raw) {
    let phone = String(raw || '').replace(/[^0-9]/g, '');
    if (phone.startsWith('0') && phone.length === 11) {
        phone = '91' + phone.substring(1);
    } else if (phone.length === 10) {
        phone = '91' + phone;
    }
    return phone;
}

export function showWhatsAppPdfToast(filename, title = 'PDF Document Ready') {
    const existing = document.getElementById('wa-attachment-toast');
    if (existing) existing.remove();

    const safeTitle = String(title || 'PDF Document Ready').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const safeFile = String(filename || 'document.pdf').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    const toast = document.createElement('div');
    toast.id = 'wa-attachment-toast';
    toast.className = 'fixed bottom-6 right-6 z-[100] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl p-4 border border-slate-700 flex items-start gap-3 transition-all duration-300 transform translate-y-0 opacity-100';
    toast.innerHTML = `
        <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="flex-1 text-xs">
            <div class="font-bold text-sm text-white flex items-center gap-2">
                <span>${safeTitle}</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">Downloaded</span>
            </div>
            <p class="text-slate-300 mt-1 leading-relaxed">
                WhatsApp chat is open! The PDF <strong class="text-emerald-300">${safeFile}</strong> is downloaded in your browser tray. Drag the PDF file directly into chat (or click 📎 Document) and click <strong>Send</strong>.
            </p>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-white p-1 text-base leading-none cursor-pointer">&times;</button>
    `;
    document.body.appendChild(toast);
    setTimeout(() => {
        if (toast && toast.parentElement) {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(() => toast.remove(), 400);
        }
    }, 12000);
}

export async function crmSharePdfViaWhatsApp(opts = {}) {
    const {
        pdfUrl,
        filename = 'document.pdf',
        phone = '',
        shortCaption = '',
        fullMessage = '',
        includeMessage = false,
        title = 'PDF Document Ready',
        logUrl = null,
        logPayload = {},
    } = opts;

    const normalizedPhone = normalizeWhatsAppPhone(phone);

    // 1. Trigger direct PDF download immediately (synchronous user gesture)
    if (pdfUrl) {
        const link = document.createElement('a');
        link.href = pdfUrl;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        setTimeout(() => link.remove(), 800);
    }

    // 2. Open WhatsApp immediately in user gesture so popup blocker never blocks it
    const text = includeMessage ? (fullMessage || shortCaption || '') : (shortCaption || '');
    const waBase = normalizedPhone ? `https://wa.me/${normalizedPhone}` : 'https://wa.me/';
    const waUrl = text ? `${waBase}?text=${encodeURIComponent(text)}` : waBase;
    window.open(waUrl, '_blank', 'noopener');

    // 3. Show toast banner
    if (pdfUrl) {
        showWhatsAppPdfToast(filename, title);
    }

    // 4. Background: prime clipboard + audit log (non-blocking)
    if (pdfUrl && window.ClipboardItem && navigator.clipboard && navigator.clipboard.write) {
        fetch(pdfUrl, { credentials: 'same-origin' })
            .then((r) => (r.ok ? r.blob() : null))
            .then((blob) => blob ? navigator.clipboard.write([new ClipboardItem({ 'application/pdf': blob })]) : null)
            .catch(() => {});
    }

    if (logUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        fetch(logUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                ...logPayload,
                phone: normalizedPhone,
                include_message: Boolean(includeMessage),
            }),
        }).catch(() => {});
    }

    return waUrl;
}
