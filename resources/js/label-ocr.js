import Tesseract from 'tesseract.js';

const KNOWN_BRANDS = [
    { pattern: /\bCP\s*PLUS\b/i, name: 'CP Plus' },
    { pattern: /\bHIKVISION\b/i, name: 'Hikvision' },
    { pattern: /\bDAHUA\b/i, name: 'Dahua' },
    { pattern: /\bUNIVIEW\b/i, name: 'Uniview' },
    { pattern: /\bEZVIZ\b/i, name: 'Ezviz' },
    { pattern: /\bIMOU\b/i, name: 'Imou' },
    { pattern: /\bTP-?LINK\b/i, name: 'TP-Link' },
    { pattern: /\bD-?LINK\b/i, name: 'D-Link' },
    { pattern: /\bPRAMA\b/i, name: 'Prama' },
    { pattern: /\bGODREJ\b/i, name: 'Godrej' },
    { pattern: /\bHONEYWELL\b/i, name: 'Honeywell' },
    { pattern: /\bSEAGATE\b/i, name: 'Seagate' },
    { pattern: /\bWESTERN\s*DIGITAL\b/i, name: 'Western Digital' },
    { pattern: /\bTOSHIBA\b/i, name: 'Toshiba' },
    { pattern: /\bSANDISK\b/i, name: 'SanDisk' },
    { pattern: /\bTENDA\b/i, name: 'Tenda' },
    { pattern: /\bAXIS\b/i, name: 'Axis' },
    { pattern: /\bBOSCH\b/i, name: 'Bosch' },
];

const MODEL_PREFIX_BRANDS = [
    { pattern: /^(?:DS-|iDS-|IDS-|HWI-|HWD-)/i, brand: 'Hikvision' },
    { pattern: /^(?:CP-|CP-URC|CP-UNC|CP-UVR|CP-UNR)/i, brand: 'CP Plus' },
    { pattern: /^(?:DH-|IPC-|DHI-|HFW|HDW|HDBW)/i, brand: 'Dahua' },
    { pattern: /^UNV-/i, brand: 'Uniview' },
    { pattern: /^(?:CS-|EZ-)/i, brand: 'Ezviz' },
    { pattern: /^(?:VIGI|TAPO)/i, brand: 'TP-Link' },
    { pattern: /^(?:DGS-|DES-|DIR-|DAP-)/i, brand: 'D-Link' },
];

const PRODUCT_DESC_REGEX = /\b(?:\d+(?:\.\d+)?\s*MP|Full\s*HD|HD\s*Camera|Network\s*Camera|IP\s*Camera|Dome\s*Camera|Bullet\s*Camera|PTZ\s*Camera|Face\s*Recognition\s*Terminal|Access\s*Control|Video\s*Recorder|Digital\s*Video\s*Recorder|Network\s*Video\s*Recorder|PoE\s*Switch|Surveillance\s*HDD|Hard\s*Drive)\b/i;

/**
 * Extract structured Brand, alphanumeric Model Number, and Product Name from raw OCR text.
 */
export function extractLabelMetadataFromOcr(rawText = '') {
    const text = String(rawText || '').replace(/\r/g, '\n');
    const lines = text.split('\n').map(l => l.trim()).filter(Boolean);

    let model = '';
    let brand = '';
    let productName = '';

    // 1. Explicit Model: / Model No: pattern (supports alphanumeric + -, /, .)
    const explicitModel = text.match(/(?:Model(?:\s*No\.?)?|Mdl|Part\s*No\.?)[:\s=\-]+([A-Z0-9][A-Z0-9\-\/\.]{2,32})/i);
    if (explicitModel && explicitModel[1]) {
        model = explicitModel[1].trim().replace(/[.,;:\)]+$/, '');
    }

    // 2. Fallback: CCTV alphanumeric model prefix token anywhere in OCR text
    if (!model) {
        const prefixToken = text.match(/\b((?:DS-|iDS-|IDS-|HWI-|HWD-|CP-|DH-|IPC-|DHI-|UNV-|CS-|EZ-|VIGI|TAPO|NVR|DVR|XVR)[A-Z0-9\-\/\.]{2,28})\b/i);
        if (prefixToken && prefixToken[1]) {
            model = prefixToken[1].trim().replace(/[.,;:\)]+$/, '');
        }
    }

    // 3. Brand detection from printed text, or infer from model prefix
    for (const entry of KNOWN_BRANDS) {
        if (entry.pattern.test(text)) {
            brand = entry.name;
            break;
        }
    }
    if (!brand && model) {
        for (const entry of MODEL_PREFIX_BRANDS) {
            if (entry.pattern.test(model)) {
                brand = entry.brand;
                break;
            }
        }
    }

    // 4. Product description line (e.g. "2.4MP Full HD Camera, 3.6mm Lens")
    const descLine = lines.find(line =>
        PRODUCT_DESC_REGEX.test(line) &&
        !/^(?:Model|Mdl|S\/N|SN|EAN|MAC|Date|MADE\s+IN)/i.test(line)
    );
    if (descLine) {
        const cleanedDesc = descLine.replace(/[|_~]+/g, ' ').replace(/\s{2,}/g, ' ').trim();
        productName = brand && !cleanedDesc.toUpperCase().includes(brand.toUpperCase())
            ? `${brand} ${cleanedDesc}`
            : cleanedDesc;
    } else if (brand && model) {
        productName = `${brand} ${model}`;
    } else if (model) {
        productName = model;
    }

    return {
        brand: brand.trim(),
        model: model.trim(),
        product_name: productName.trim(),
        raw_text: text,
    };
}

/**
 * Run browser-side Tesseract OCR on an HTMLImageElement or HTMLCanvasElement.
 * Scales down huge phone photos to max 1100px for fast recognition and guards with a 9s timeout.
 */
export async function recognizeLabelImage(sourceEl) {
    if (!sourceEl) return { brand: '', model: '', product_name: '', raw_text: '' };

    try {
        const w = sourceEl.naturalWidth || sourceEl.videoWidth || sourceEl.width || 0;
        const h = sourceEl.naturalHeight || sourceEl.videoHeight || sourceEl.height || 0;
        if (!w || !h) return { brand: '', model: '', product_name: '', raw_text: '' };

        const maxDim = 1100;
        const scale = Math.min(1, maxDim / Math.max(w, h));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(100, Math.round(w * scale));
        canvas.height = Math.max(100, Math.round(h * scale));
        const ctx = canvas.getContext('2d');
        ctx.filter = 'contrast(1.2) grayscale(1)';
        ctx.drawImage(sourceEl, 0, 0, canvas.width, canvas.height);

        const ocrPromise = Tesseract.recognize(canvas, 'eng');
        const timeoutPromise = new Promise((_, reject) =>
            setTimeout(() => reject(new Error('OCR timeout')), 9000)
        );

        const result = await Promise.race([ocrPromise, timeoutPromise]);
        const text = result?.data?.text || '';
        return extractLabelMetadataFromOcr(text);
    } catch (err) {
        console.warn('Label OCR skipped:', err?.message || err);
        return { brand: '', model: '', product_name: '', raw_text: '' };
    }
}
