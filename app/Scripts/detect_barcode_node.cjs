const fs = require('fs');
const path = require('path');
const { PNG } = require('pngjs');

// Load bundled ZXing library
const zxPath = path.resolve(__dirname, '../../public/vendor/zxing/zxing.min.js');
const zx = {};
(new Function('exports', 'module', fs.readFileSync(zxPath, 'utf8')))(zx, { exports: zx });

class CustomLuminanceSource extends zx.LuminanceSource {
    constructor(luminances, width, height) {
        super(width, height);
        this.luminances = luminances;
    }
    getRow(y, row) {
        const width = this.getWidth();
        if (!row || row.length < width) row = new Uint8ClampedArray(width);
        const offset = y * width;
        for (let i = 0; i < width; i++) row[i] = this.luminances[offset + i];
        return row;
    }
    getMatrix() {
        return this.luminances;
    }
}

function cleanBarcode(raw) {
    if (!raw) return '';
    let val = String(raw).replace(/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/g, '').trim();
    val = val.replace(/^[\]\[][a-zA-Z0-9]{2}[:\s=_-]*/i, '').trim();
    val = val.replace(/^\(21\)[:\s=_-]*/i, '').trim();
    return val;
}

function parseDeviceInfo(rawCodes) {
    let serial = '';
    let mac = '';
    let model = '';
    let ean = '';

    const cleaned = rawCodes.map(cleanBarcode).filter(Boolean);
    const combined = cleaned.join('\n');

    // 1. MAC address
    const macRegex = /(?:MAC(?:\s*[:=-]|\s+)?)?((?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2})\b/i;
    const macMatch = combined.match(macRegex);
    if (macMatch && macMatch[1]) {
        mac = macMatch[1].toUpperCase().replace(/-/g, ':');
    } else {
        const macHex = combined.match(/\b(?:MAC\s*[:=-]?\s*)([0-9A-Fa-f]{12})\b/i);
        if (macHex && macHex[1]) {
            const rawHex = macHex[1].toUpperCase();
            mac = rawHex.match(/.{1,2}/g).join(':');
        }
    }

    // 2. Explicit S/N
    const snMatch = combined.match(/(?:S\/N|SN|SERIAL(?:\s*NO)?|NO)[:\s=-]+([A-Za-z0-9\-_]+)/i);
    if (snMatch && snMatch[1]) serial = snMatch[1].trim();

    // 3. Explicit EAN
    const eanMatch = combined.match(/(?:EAN|UPC|BARCODE)[:\s=-]+(\d{12,14})\b/i);
    if (eanMatch && eanMatch[1]) ean = eanMatch[1].trim();

    // 4. Explicit Model
    const modelMatch = combined.match(/(?:MODEL|MDL|PROD|ITEM|PART)[:\s=-]+([A-Za-z0-9\-_\./]+)/i);
    if (modelMatch && modelMatch[1]) model = modelMatch[1].trim();

    // Fallbacks
    for (const c of cleaned) {
        if (!ean && /^\d{12,14}$/.test(c)) { ean = c; continue; }
        if (!mac && /^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/i.test(c)) { mac = c.toUpperCase().replace(/-/g, ':'); continue; }
        if (!model && /^(?:DS-|CP-|DH-|IPC-|HWI-|UNV-|NVR|DVR|DGS-|DES-|DIR-|DAP-)/i.test(c)) { model = c; continue; }
        if (!serial && !/^\d{12,14}$/.test(c) && !/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/i.test(c) && /^[A-Za-z0-9\-_]{6,26}$/.test(c)) {
            serial = c;
        }
    }

    if (!serial && cleaned.length > 0) {
        serial = cleaned.find(c => c !== mac && c !== ean) || cleaned[0];
    }

    return { serial, mac, model, ean };
}

function rotatePngLuminance(luminances, width, height, angle) {
    if (angle === 0) return { luminances, width, height };
    let newW = width;
    let newH = height;
    if (angle === 90 || angle === 270) {
        newW = height;
        newH = width;
    }
    const out = new Uint8ClampedArray(newW * newH);

    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const srcIdx = y * width + x;
            let destX = x, destY = y;
            if (angle === 90) {
                destX = height - 1 - y;
                destY = x;
            } else if (angle === 180) {
                destX = width - 1 - x;
                destY = height - 1 - y;
            } else if (angle === 270) {
                destX = y;
                destY = width - 1 - x;
            }
            out[destY * newW + destX] = luminances[srcIdx];
        }
    }
    return { luminances: out, width: newW, height: newH };
}

function decodePng(pngPath) {
    if (!fs.existsSync(pngPath)) {
        return { success: false, message: 'File not found' };
    }

    const fileBuffer = fs.readFileSync(pngPath);
    const png = PNG.sync.read(fileBuffer);

    const baseLuminances = new Uint8ClampedArray(png.width * png.height);
    for (let i = 0; i < png.width * png.height; i++) {
        const r = png.data[i * 4];
        const g = png.data[i * 4 + 1];
        const b = png.data[i * 4 + 2];
        baseLuminances[i] = Math.round(0.299 * r + 0.587 * g + 0.114 * b);
    }

    const hints = new Map();
    hints.set(zx.DecodeHintType.TRY_HARDER, true);
    hints.set(zx.DecodeHintType.POSSIBLE_FORMATS, [
        zx.BarcodeFormat.CODE_128,
        zx.BarcodeFormat.CODE_39,
        zx.BarcodeFormat.CODE_93,
        zx.BarcodeFormat.EAN_13,
        zx.BarcodeFormat.EAN_8,
        zx.BarcodeFormat.UPC_A,
        zx.BarcodeFormat.UPC_E,
        zx.BarcodeFormat.QR_CODE,
        zx.BarcodeFormat.DATA_MATRIX,
        zx.BarcodeFormat.ITF
    ]);

    const reader = new zx.MultiFormatReader();
    reader.setHints(hints);

    const angles = [0, 90, 270, 180];
    const detected = new Set();

    // Helper to run decoding on a luminance buffer
    function tryDecode(lumSource) {
        // Pass 1: HybridBinarizer
        try {
            const bin = new zx.HybridBinarizer(lumSource);
            const bitmap = new zx.BinaryBitmap(bin);
            const res = reader.decode(bitmap);
            if (res && res.getText()) {
                const cleaned = cleanBarcode(res.getText());
                if (cleaned) detected.add(cleaned);
            }
        } catch (e) {}

        // Pass 2: GlobalHistogramBinarizer (better for low contrast & sticker barcodes)
        if (detected.size === 0 && zx.GlobalHistogramBinarizer) {
            try {
                const binG = new zx.GlobalHistogramBinarizer(lumSource);
                const bitmapG = new zx.BinaryBitmap(binG);
                const resG = reader.decode(bitmapG);
                if (resG && resG.getText()) {
                    const cleanedG = cleanBarcode(resG.getText());
                    if (cleanedG) detected.add(cleanedG);
                }
            } catch (e) {}
        }
    }

    // Decode with full image at 4 angles
    for (const angle of angles) {
        const rot = rotatePngLuminance(baseLuminances, png.width, png.height, angle);
        const lum = new CustomLuminanceSource(rot.luminances, rot.width, rot.height);
        tryDecode(lum);
        if (detected.size >= 2) break;
    }

    // If not detected, test 2x upscaled (ideal for small barcode stickers)
    if (detected.size === 0 && (png.width < 900 || png.height < 900)) {
        const upW = png.width * 2;
        const upH = png.height * 2;
        const upLum = new Uint8ClampedArray(upW * upH);
        for (let y = 0; y < upH; y++) {
            const srcY = Math.floor(y / 2);
            for (let x = 0; x < upW; x++) {
                const srcX = Math.floor(x / 2);
                upLum[y * upW + x] = baseLuminances[srcY * png.width + srcX];
            }
        }
        for (const angle of angles) {
            const rot = rotatePngLuminance(upLum, upW, upH, angle);
            const lum = new CustomLuminanceSource(rot.luminances, rot.width, rot.height);
            tryDecode(lum);
            if (detected.size >= 2) break;
        }
    }

    const codesList = Array.from(detected).filter(Boolean);
    if (codesList.length === 0) {
        return { success: false, message: 'No barcode detected' };
    }

    const parsed = parseDeviceInfo(codesList);
    const parts = [];
    if (parsed.serial) parts.push(`S/N: ${parsed.serial}`);
    if (parsed.mac) parts.push(`MAC: ${parsed.mac}`);
    if (parsed.ean) parts.push(`EAN: ${parsed.ean}`);
    if (parsed.model) parts.push(`MODEL: ${parsed.model}`);

    const composite_code = parts.length > 0 ? parts.join(' | ') : codesList[0];

    return {
        success: true,
        raw_codes: codesList,
        composite_code,
        parsed
    };
}

if (process.argv.length < 3) {
    console.log(JSON.stringify({ success: false, error: 'No image path provided' }));
    process.exit(1);
}

const res = decodePng(process.argv[2]);
console.log(JSON.stringify(res));
