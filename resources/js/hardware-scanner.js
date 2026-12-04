import { BarcodeDetector as BarcodeDetectorPolyfill } from 'barcode-detector';

if (typeof window !== 'undefined' && !window.BarcodeDetectorPolyfill) {
    window.BarcodeDetectorPolyfill = BarcodeDetectorPolyfill;
}

export const SCAN_FORMATS_DEFAULT = ['code_128', 'code_39', 'ean_13', 'qr_code', 'data_matrix'];

/**
 * Validates EAN-8, EAN-13, EAN-14 modulo 10 check digit.
 */
export function isValidEanChecksum(str) {
    if (!str) return false;
    const clean = String(str).trim();
    if (!/^(?:\d{8}|\d{12,14})$/.test(clean)) return false;
    const digits = clean.split('').map(Number);
    const checkDigit = digits[digits.length - 1];
    let sum = 0;
    let weight = 3;
    for (let i = digits.length - 2; i >= 0; i--) {
        sum += digits[i] * weight;
        weight = weight === 3 ? 1 : 3;
    }
    const calculated = (10 - (sum % 10)) % 10;
    return calculated === checkDigit;
}

if (typeof window !== 'undefined') {
    window.isValidEanChecksum = isValidEanChecksum;
}

/**
 * Universal Barcode Sanitizer for Hardware Scanners & Mobile Cameras:
 * Strips non-printable ASCII control characters, ISO/IEC 15424 AIM symbology identifiers
 * (e.g. ]C1, ]c1, ]C0, ]e0, ]d1, ]Q3, etc.), GS1 AIs (like (21) for S/N), and common text prefixes.
 */
export function cleanBarcode(rawCode) {
    if (!rawCode) return '';
    let val = String(rawCode).trim();
    // 1. Strip non-printable ASCII control characters (FNC1, GS, RS, etc.) while preserving newlines/tabs
    val = val.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim();
    // 2. Strip ISO/IEC 15424 AIM Symbology Identifier (e.g. ]C1, ]c1, ]C0, ]e0, ]d1, ]Q3, etc.)
    val = val.replace(/^[\]\[][a-zA-Z0-9]{2}[:\s=_-]*/i, '').trim();
    // 3. Strip GS1 Application Identifier (21) for serial number if present
    val = val.replace(/^\(21\)[:\s=_-]*/i, '').trim();
    return val.trim();
}

if (typeof window !== 'undefined') {
    window.cleanBarcode = cleanBarcode;
}

/**
 * Thin forwarding helper (JS strict validation without model guessing from serial).
 */
export function parseDeviceBarcode(rawCode) {
    if (!rawCode) return { serial: '', mac: '', model: '', ean: '', isMacOnly: false, isSerialOnly: false, isComposite: false, isPossibleMac: false, raw: '' };
    const raw = cleanBarcode(rawCode);
    let serial = '';
    let mac = '';
    let model = '';
    let ean = '';
    let isPossibleMac = false;

    function isStrictMac(str) {
        if (!str) return false;
        const s = String(str).replace(/^MAC[:\s=-]*/i, '').trim();
        return /^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$/.test(s);
    }

    function isBare12Hex(str) {
        if (!str) return false;
        const s = String(str).replace(/^MAC[:\s=-]*/i, '').trim();
        return /^[0-9A-Fa-f]{12}$/.test(s);
    }

    function normalizeMac(str) {
        if (!str) return '';
        const clean = String(str).replace(/^MAC[:\s=-]*/i, '').replace(/[^0-9A-Fa-f]/g, '').toUpperCase();
        if (clean.length === 12) {
            return clean.match(/.{1,2}/g).join(':');
        }
        return str.toUpperCase();
    }

    function isCctvModel(str) {
        if (!str) return false;
        const s = String(str).trim();
        if (/^(?:MODEL|MDL|PROD|ITEM|PART|P\/N|PN)[:\s=-]+/i.test(s)) return true;
        if (/^(?:DS-|iDS-|IDS-|HWI-|HWD-|CP-|DH-|IPC-|UNV-|CS-|EZ-|VIGI|TAPO|TC-|NVR|DVR|XVR|DHI-|DGS-|DES-|DIR-|DAP-)/i.test(s)) return true;
        if (/^(?:2CD|2CE|7204|7208|7216|7604|7608|7616|UNC-|UVR-|HFW|HDW|HDBW)/i.test(s)) return true;
        return false;
    }

    function cleanModel(str) {
        if (!str) return '';
        return String(str).trim().replace(/^(?:MODEL|MDL|PROD|ITEM|PART|P\/N|PN)[:\s=-]*/i, '').trim();
    }

    function normalizeSerial(str) {
        if (!str) return '';
        return cleanBarcode(String(str).trim().replace(/^(?:S\/N|SN|SERIAL(?:\s*NO)?|NO)[:\s=_-]*/i, '').trim());
    }

    // 1. JSON parsing for modern smart QR codes
    if ((raw.startsWith('{') && raw.endsWith('}')) || (raw.startsWith('[') && raw.endsWith(']'))) {
        try {
            const data = JSON.parse(raw);
            const item = Array.isArray(data) ? data[0] : data;
            if (item && typeof item === 'object') {
                serial = normalizeSerial(item.serial || item.sn || item.s_n || item.serialNumber || item.serial_number || item.no || '');
                const rawMac = item.mac || item.macAddress || item.mac_address || '';
                if (isStrictMac(rawMac)) {
                    mac = normalizeMac(rawMac);
                } else if (isBare12Hex(rawMac)) {
                    mac = normalizeMac(rawMac);
                    isPossibleMac = true;
                }
                model = cleanModel(item.model || item.modelNo || item.model_no || item.prod || item.item || '');
                const rawEan = item.ean || item.upc || item.barcode || '';
                if (isValidEanChecksum(rawEan)) {
                    ean = rawEan;
                }
            }
        } catch (e) {}
    }

    // 2. Query String / URL Parameter parsing
    if (!serial && !mac && (raw.includes('?') || (raw.includes('=') && (raw.includes('&') || raw.includes(';'))))) {
        try {
            const qs = raw.replace(/^.*\?/, '');
            const params = new URLSearchParams(qs.replace(/;/g, '&'));
            if (params.has('sn')) serial = normalizeSerial(params.get('sn'));
            else if (params.has('serial')) serial = normalizeSerial(params.get('serial'));
            else if (params.has('s_n')) serial = normalizeSerial(params.get('s_n'));

            const rawMac = params.get('mac') || params.get('mac_address');
            if (rawMac) {
                if (isStrictMac(rawMac)) mac = normalizeMac(rawMac);
                else if (isBare12Hex(rawMac)) { mac = normalizeMac(rawMac); isPossibleMac = true; }
            }

            if (params.has('model')) model = cleanModel(params.get('model'));
            else if (params.has('mdl')) model = cleanModel(params.get('mdl'));

            const rawEan = params.get('ean') || params.get('upc') || params.get('barcode');
            if (rawEan && isValidEanChecksum(rawEan)) {
                ean = rawEan;
            }
        } catch (e) {}
    }

    // 3. Explicit Multi-Attribute Regex Detection across raw text
    if (!mac) {
        const explicitMacRegex = /(?:MAC[:\s=-]*)?((?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2})\b/i;
        const macMatch = raw.match(explicitMacRegex);
        if (macMatch && macMatch[1]) {
            mac = normalizeMac(macMatch[1]);
        } else {
            const plainMacWithPrefix = /(?:MAC[:\s=-]+)([0-9A-Fa-f]{12})\b/i;
            const plainMatch = raw.match(plainMacWithPrefix);
            if (plainMatch && plainMatch[1]) {
                mac = normalizeMac(plainMatch[1]);
                isPossibleMac = true;
            }
        }
    }

    if (!serial) {
        const explicitSnRegex = /(?:S\/N|SN|SERIAL(?:\s*NO)?|NO)[:\s=-]+([A-Za-z0-9\-_]+)/i;
        const snMatch = raw.match(explicitSnRegex);
        if (snMatch && snMatch[1]) {
            serial = normalizeSerial(snMatch[1]);
        }
    }

    if (!ean) {
        const explicitEanRegex = /(?:EAN|UPC|BARCODE)[:\s=-]+(\d{8}|\d{12,14})\b/i;
        const eanMatch = raw.match(explicitEanRegex);
        if (eanMatch && eanMatch[1] && isValidEanChecksum(eanMatch[1])) {
            ean = eanMatch[1].trim();
        }
    }

    if (!model) {
        const explicitModelRegex = /(?:MODEL|MDL|PROD|ITEM|PART)[:\s=-]+([A-Za-z0-9\-_\.\/]+)/i;
        const modelMatch = raw.match(explicitModelRegex);
        if (modelMatch && modelMatch[1]) {
            model = cleanModel(modelMatch[1]);
        }
    }

    // 4. Multiline or Delimited Chunking
    const chunks = (raw.includes('\n') || raw.includes(';') || raw.includes(',') || raw.includes('|') || raw.includes('\t') || raw.includes(' '))
        ? raw.split(/[\r\n,;|/\t\s]+/).map(c => c.trim()).filter(Boolean)
        : [raw];

    for (const chunk of chunks) {
        if (!mac && isStrictMac(chunk)) {
            mac = normalizeMac(chunk);
            continue;
        }
        if (!mac && isBare12Hex(chunk) && /MAC/i.test(raw)) {
            mac = normalizeMac(chunk);
            isPossibleMac = true;
            continue;
        }
        if (!model && isCctvModel(chunk)) {
            model = cleanModel(chunk);
            continue;
        }
        if (!ean && isValidEanChecksum(chunk)) {
            ean = chunk;
            continue;
        }
        if (!serial && /^(?:S\/N|SN|SERIAL)[:\s=_-]*/i.test(chunk)) {
            serial = normalizeSerial(chunk);
            continue;
        }
        // Non-check-digit 12-14 digits offered as serial candidate
        if (!serial && !ean && /^\d{12,14}$/.test(chunk) && !isValidEanChecksum(chunk)) {
            serial = normalizeSerial(chunk);
            continue;
        }
        if (!serial && !isStrictMac(chunk) && !isCctvModel(chunk) && !isValidEanChecksum(chunk) && /^[A-Za-z0-9\-_]{6,26}$/.test(chunk)) {
            serial = normalizeSerial(chunk);
            continue;
        }
    }

    // 5. Standalone Identification Fallback (without model guessing)
    if (!serial && !mac && !model && !ean) {
        if (isStrictMac(raw)) {
            mac = normalizeMac(raw);
        } else if (isBare12Hex(raw)) {
            mac = normalizeMac(raw);
            isPossibleMac = true;
        } else if (isCctvModel(raw)) {
            model = cleanModel(raw);
        } else if (isValidEanChecksum(raw)) {
            ean = raw;
        } else {
            serial = normalizeSerial(raw);
        }
    }

    // Strict safety: model is never assigned to serial
    if (serial && isCctvModel(serial)) {
        if (!model) model = cleanModel(serial);
        serial = '';
    }

    // Strict safety: MAC is never assigned to serial
    if (serial && isStrictMac(serial)) {
        if (!mac) mac = normalizeMac(serial);
        serial = '';
    }

    const isMacOnly = Boolean(mac && !serial && !model && !ean);
    const isSerialOnly = Boolean(serial && !mac && !model && !ean);
    const isComposite = Boolean((serial ? 1 : 0) + (mac ? 1 : 0) + (model ? 1 : 0) + (ean ? 1 : 0) > 1);

    return {
        serial,
        mac,
        model,
        ean,
        isMacOnly,
        isSerialOnly,
        isComposite,
        isPossibleMac,
        raw
    };
}

/**
 * Robust ZXing Canvas Decoder: supports MultiFormatReader with HTMLCanvasElementLuminanceSource
 * and decodeFromImageUrl fallback, testing multiple rotation angles (0, 90, 270, 180).
 */
export async function decodeZxingCanvas(canvas) {
    if (!canvas || typeof window === 'undefined' || !window.ZXing) return null;
    const angles = [0, 90, 270, 180];
    for (const angle of angles) {
        let testCanvas = canvas;
        if (angle !== 0) {
            const rot = document.createElement('canvas');
            if (angle === 90 || angle === 270) {
                rot.width = canvas.height;
                rot.height = canvas.width;
            } else {
                rot.width = canvas.width;
                rot.height = canvas.height;
            }
            const rx = rot.getContext('2d');
            rx.translate(rot.width / 2, rot.height / 2);
            rx.rotate((angle * Math.PI) / 180);
            rx.drawImage(canvas, -canvas.width / 2, -canvas.height / 2);
            testCanvas = rot;
        }

        try {
            if (window.ZXing.HTMLCanvasElementLuminanceSource && window.ZXing.HybridBinarizer && window.ZXing.BinaryBitmap && window.ZXing.MultiFormatReader) {
                const lum = new window.ZXing.HTMLCanvasElementLuminanceSource(testCanvas);
                const reader = new window.ZXing.MultiFormatReader();
                const hints = new Map();
                if (window.ZXing.BarcodeFormat) {
                    hints.set(window.ZXing.DecodeHintType.POSSIBLE_FORMATS, [
                        window.ZXing.BarcodeFormat.CODE_128,
                        window.ZXing.BarcodeFormat.CODE_39,
                        window.ZXing.BarcodeFormat.CODE_93,
                        window.ZXing.BarcodeFormat.EAN_13,
                        window.ZXing.BarcodeFormat.EAN_8,
                        window.ZXing.BarcodeFormat.QR_CODE,
                        window.ZXing.BarcodeFormat.DATA_MATRIX,
                        window.ZXing.BarcodeFormat.ITF,
                        window.ZXing.BarcodeFormat.UPC_A,
                        window.ZXing.BarcodeFormat.UPC_E
                    ]);
                }
                hints.set(window.ZXing.DecodeHintType.TRY_HARDER, true);
                reader.setHints(hints);

                // Pass A: HybridBinarizer
                try {
                    const bin = new window.ZXing.HybridBinarizer(lum);
                    const bmp = new window.ZXing.BinaryBitmap(bin);
                    const res = reader.decode(bmp);
                    if (res && res.getText()) return res;
                } catch (e1) {}

                // Pass B: GlobalHistogramBinarizer
                if (window.ZXing.GlobalHistogramBinarizer) {
                    try {
                        const binG = new window.ZXing.GlobalHistogramBinarizer(lum);
                        const bmpG = new window.ZXing.BinaryBitmap(binG);
                        const resG = reader.decode(bmpG);
                        if (resG && resG.getText()) return resG;
                    } catch (e2) {}
                }
            }
        } catch (e) {}

        try {
            if (window.ZXing.BrowserMultiFormatReader) {
                const r = new window.ZXing.BrowserMultiFormatReader();
                const dataUrl = testCanvas.toDataURL('image/png');
                const res = await r.decodeFromImageUrl(dataUrl);
                if (res && res.getText()) return res;
            }
        } catch (e) {}
    }
    return null;
}

export default function hardwareScannerModalComponent(config = {}) {
    const detectIsMobile = () => (
        /Android|iPhone|iPad|iPod|webOS|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) ||
        (typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(max-width: 768px)').matches) ||
        (typeof navigator !== 'undefined' && navigator.maxTouchPoints > 0 && typeof window !== 'undefined' && window.innerWidth < 1024)
    );

    return {
        modalId: config.modalId || 'hardwareScannerModal',
        routes: config.routes || {},
        isLocalEnv: !!config.isLocalEnv,

        isOpen: false,
        isMobile: detectIsMobile(),
        activeTab: 'mobile',
        gunInput: '',
        lookupInput: '',
        isLoading: false,
        hasResult: false,
        resultData: null,
        lastQueriedCode: '',
        lastScanMethod: 'mobile',
        lastScannedViaMobile: false,

        // Speed & Format config
        enableEan8: false,
        sessionDetector: null,
        isNativeDetector: false,
        decodeCanvas: null,
        animFrameId: null,
        videoCallbackId: null,
        lastDecodeMs: 0,

        // Accuracy & Stable Read State
        pendingReads: {},
        sessionStartTime: null,
        msToFirstRead: null,
        retriesCount: 0,
        activeTargetField: null,
        rawFieldMap: { serial: '', mac: '', ean: '', model: '' },

        // Multi-code session & camera state
        collectedCodes: [],
        queuedItems: [],
        recentReadMap: {},
        scanSource: 'manual',
        useDirectCamera: false,
        facingMode: 'environment',
        videoDevices: [],
        selectedCameraId: '',
        singleScanAutoStop: false,
        mobileStream: null,
        videoTrack: null,
        torchSupported: false,
        torchOn: false,
        cameraError: '',
        inAppViewfinderOpen: false,
        isTorchOn: false,
        cropperOpen: false,
        cropperSrc: '',
        capturedPreviewUrl: '',
        registerBrand: '',
        registerModel: '',
        registerProductName: '',
        currentCropperFile: null,
        cropperState: {
            isDragging: false,
            isResizing: false,
            resizeHandle: null,
            startX: 0,
            startY: 0,
            boxLeft: 0,
            boxTop: 0,
            boxWidth: 270,
            boxHeight: 100,
            startW: 270,
            startH: 100,
            startLeft: 0,
            startTop: 0,
            eventsAttached: false
        },
        cameraStatus: 'Point camera at barcode or S/N sticker...',

        // Watchdog & Diagnostics state
        isBlackStream: false,
        watchdogTimer: null,
        blackStreamInterval: null,
        avgBrightness: 0,
        showDiagnostics: false,
        diagnostics: {
            deviceLabel: '',
            resolution: '',
            trackState: '',
            muted: false,
            fps: 0,
            brightness: 0,
            detectorType: '',
            lastDecodeMs: 0,
        },

        // Mobile Phone Remote Scanner State (QR Sync)
        sessionToken: '',
        mobileUrl: '',
        mobileQrUrl: '',
        mobileStatus: 'waiting',
        pollInterval: null,
        customHostAndPort: '',

        // Review / Register form state
        registerSerial: '',
        serialCandidates: [],
        registerName: '',
        registerProductName: '',
        registerModel: '',
        registerMac: '',
        possibleMacs: [],
        registerProductId: '',
        registerEan: '',
        registerRawScan: '',
        installationJobId: '',
        learnAliasToken: '',
        learnAliasType: 'model_code',
        activeTargetField: null,
        activeInputId: null,
        activeContext: null,

        // Customer / Project searchable select state
        targetQuery: '',
        targetResults: [],
        targetLoading: false,
        selectedTargetId: '',
        selectedTargetLabel: '',
        targetDropdownOpen: false,
        searchTargetTimeout: null,

        // Save status feedback
        saveError: '',
        saveSuccess: '',
        isSaving: false,

        initModal() {
            this.checkDevice();
            window.__hardwareScannerInstance = this;

            // Automatically clean AIM symbology identifiers (]C1, ]c1, etc.) on any input/paste
            this.$watch('lookupInput', (val) => {
                const c = cleanBarcode(val);
                if (c !== val) this.lookupInput = c;
            });
            this.$watch('registerSerial', (val) => {
                const c = cleanBarcode(val);
                if (c !== val) this.registerSerial = c;
            });
            this.$watch('gunInput', (val) => {
                const c = cleanBarcode(val);
                if (c !== val) this.gunInput = c;
            });

            window.addEventListener('open-hardware-scanner', (e) => {
                const detail = e.detail || {};
                this.openModal(detail.tab || 'auto', detail);
            });
        },

        cleanBarcode(str) {
            return cleanBarcode(str);
        },

        checkDevice() {
            this.isMobile = detectIsMobile();
        },

        playBeep() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1760, ctx.currentTime);
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.16);
            } catch (e) {}
        },

        populateTargetFields(payload) {
            if (!payload) return;
            if (this.activeInputId) {
                const el = document.getElementById(this.activeInputId);
                if (el) {
                    el.value = payload.serial || payload.code || '';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        },

        openModal(tab = 'auto', context = {}) {
            this.isOpen = true;
            this.saveError = '';
            this.saveSuccess = '';
            this.checkDevice();
            this.useDirectCamera = false;
            document.body.classList.add('overflow-hidden');

            if (context && typeof context === 'object') {
                if (context.lead_id) {
                    this.selectedTargetId = String(context.lead_id);
                    if (context.site_label) {
                        this.selectedTargetLabel = context.site_label;
                        this.targetQuery = context.site_label;
                    }
                }
                if (context.work_order_id) {
                    this.installationJobId = String(context.work_order_id);
                }
                this.activeContext = context;
                this.activeTargetField = context.target_field || context.field || null;
                this.activeInputId = context.input_id || null;
            } else {
                this.activeContext = null;
                this.activeTargetField = null;
                this.activeInputId = null;
            }

            const targetTab = (tab && ['mobile', 'scanner_gun', 'lookup', 'register'].includes(tab)) ? tab : 'mobile';
            this.switchTab(targetTab);
        },

        closeModal() {
            this.isOpen = false;
            document.body.classList.remove('overflow-hidden');
            this.stopCamera();
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },

        switchTab(t) {
            if (this.activeTab === 'mobile' && t !== 'mobile') {
                this.stopCamera();
            }
            this.activeTab = t;

            if (t === 'mobile') {
                this.$nextTick(() => {
                    this.stopCamera();
                    if (!this.isMobile) {
                        this.initMobileCam();
                    }
                });
            } else if (t === 'scanner_gun') {
                this.$nextTick(() => {
                    if (this.$refs.gunInput) this.$refs.gunInput.focus();
                });
            }
        },

        async getDetector() {
            if (this.sessionDetector) return this.sessionDetector;
            const requestedFormats = this.enableEan8
                ? ['code_128', 'code_39', 'ean_13', 'qr_code', 'data_matrix', 'ean_8']
                : ['code_128', 'code_39', 'ean_13', 'qr_code', 'data_matrix'];

            let useNative = false;
            if (typeof window !== 'undefined' && 'BarcodeDetector' in window) {
                try {
                    if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
                        const supported = await window.BarcodeDetector.getSupportedFormats();
                        useNative = requestedFormats.every(f => supported.includes(f));
                    } else {
                        useNative = true;
                    }
                } catch (e) {
                    useNative = false;
                }
            }

            this.isNativeDetector = useNative;
            const DetectorClass = useNative ? window.BarcodeDetector : BarcodeDetectorPolyfill;
            this.sessionDetector = new DetectorClass({ formats: requestedFormats });
            this.diagnostics.detectorType = useNative ? 'Native BarcodeDetector' : 'Polyfill (barcode-detector)';
            return this.sessionDetector;
        },

        // Cleanup candidate: Legacy per-frame ZXing reader preserved for API compatibility
        _getZxingReaderLegacy() {
            if (!this._zxingReader && window.ZXing && window.ZXing.BrowserMultiFormatReader) {
                try {
                    this._zxingReader = new window.ZXing.BrowserMultiFormatReader();
                } catch (e) {}
            }
            return this._zxingReader;
        },

        async openCamera(chosenDeviceId) {
            this.stopCamera();
            this.isBlackStream = false;
            this.cameraError = '';

            const video = document.getElementById(`${this.modalId}-phone-video`);
            if (!video) return null;

            if (navigator.mediaDevices.enumerateDevices) {
                try {
                    const devs = await navigator.mediaDevices.enumerateDevices();
                    this.videoDevices = devs.filter(d => d.kind === 'videoinput').map(d => {
                        const isIR = /ir\b|infrared|hello|depth|face/i.test(d.label || '');
                        return {
                            deviceId: d.deviceId,
                            label: (d.label || 'Camera') + (isIR ? ' (Infrared / Depth)' : ''),
                            isIR,
                            rawLabel: d.label || ''
                        };
                    });

                    const lastSaved = localStorage.getItem('crm_last_scanner_device_id');
                    const nonIR = this.videoDevices.filter(d => !d.isIR);
                    const usable = nonIR.length > 0 ? nonIR : this.videoDevices;

                    if (!chosenDeviceId) {
                        if (lastSaved && usable.some(d => d.deviceId === lastSaved)) {
                            chosenDeviceId = lastSaved;
                        } else {
                            const preferred = this.facingMode === 'environment'
                                ? usable.find(d => /back|rear|environment/i.test(d.rawLabel))
                                : usable.find(d => /webcam|integrated|rgb|color|hd|usb/i.test(d.rawLabel));
                            chosenDeviceId = (preferred || usable[0])?.deviceId || '';
                        }
                    }
                } catch (e) {}
            }

            this.selectedCameraId = chosenDeviceId || '';

            // Order of attempts: (a) ideal 1280x720, (b) deviceId alone, (c) any camera
            const attempts = [];
            if (this.selectedCameraId) {
                attempts.push({
                    video: { deviceId: { exact: this.selectedCameraId }, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
                attempts.push({
                    video: { deviceId: this.selectedCameraId },
                    audio: false
                });
            } else {
                attempts.push({
                    video: { facingMode: { ideal: this.facingMode || 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
            }
            attempts.push({ video: true, audio: false });

            let stream = null;
            let lastErr = null;
            for (const constraint of attempts) {
                try {
                    stream = await navigator.mediaDevices.getUserMedia(constraint);
                    if (stream) break;
                } catch (err) {
                    lastErr = err;
                }
            }

            if (!stream) {
                throw lastErr || new Error('Could not access camera');
            }

            // Inspect track: if IR detected, swap to first usable non-IR
            const activeTrack = stream.getVideoTracks()[0];
            const activeLabel = activeTrack ? (activeTrack.label || '') : '';
            if (/ir\b|infrared|hello|depth|face/i.test(activeLabel)) {
                const nonIRDev = this.videoDevices.find(d => !d.isIR);
                if (nonIRDev && nonIRDev.deviceId && nonIRDev.deviceId !== this.selectedCameraId) {
                    try {
                        const colorStream = await navigator.mediaDevices.getUserMedia({
                            video: { deviceId: { exact: nonIRDev.deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } },
                            audio: false
                        });
                        if (colorStream) {
                            stream.getTracks().forEach(t => t.stop());
                            stream = colorStream;
                            this.selectedCameraId = nonIRDev.deviceId;
                        }
                    } catch (e) {}
                }
            }

            if (this.selectedCameraId) {
                try {
                    localStorage.setItem('crm_last_scanner_device_id', this.selectedCameraId);
                } catch (e) {}
            }

            return stream;
        },

        async startMobileCamera(isUserGesture = true) {
            // Live webcam is disabled on desktop/laptop — only mobile snapshot or QR pairing is allowed
            if (!this.isMobile) {
                this.stopCamera();
                return;
            }
            const video = document.getElementById(`${this.modalId}-phone-video`);
            this.cameraError = '';
            this.isBlackStream = false;
            if (!video) return;

            if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                this.cameraError = 'Live camera requires HTTPS or localhost. Please allow camera permissions or use Scanner Gun.';
                return;
            }

            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
                this.cameraError = 'Camera API unavailable in this browser. Please use Scanner Gun.';
                return;
            }

            try {
                const stream = await this.openCamera(this.selectedCameraId);
                if (!stream) return;

                this.mobileStream = stream;
                this.videoTrack = stream.getVideoTracks()[0] || null;
                this.torchSupported = !!(this.videoTrack && typeof this.videoTrack.getCapabilities === 'function' && this.videoTrack.getCapabilities().torch);
                this.torchOn = false;

                // Ensure video is visible and sized before setting srcObject
                video.muted = true;
                video.defaultMuted = true;
                video.playsInline = true;
                video.setAttribute('playsinline', '');
                video.setAttribute('webkit-playsinline', '');
                video.setAttribute('autoplay', '');
                video.classList.remove('hidden');

                video.srcObject = stream;

                // Wait for video frame or loadeddata
                await new Promise((resolve) => {
                    if (video.readyState >= 2 && video.videoWidth > 0) {
                        resolve();
                    } else {
                        const onReady = () => {
                            video.removeEventListener('loadeddata', onReady);
                            video.removeEventListener('canplay', onReady);
                            resolve();
                        };
                        video.addEventListener('loadeddata', onReady);
                        video.addEventListener('canplay', onReady);
                        setTimeout(resolve, 1000);
                    }
                });

                // Await play() and handle rejection explicitly
                try {
                    await video.play();
                } catch (playErr) {
                    this.cameraError = 'The browser blocked video playback: ' + (playErr?.message || 'Tap Restart Camera to retry.');
                    this.cameraStatus = 'Playback blocked';
                    return;
                }

                this.cameraStatus = 'Point camera at barcode or S/N sticker...';
                this.sessionStartTime = Date.now();

                // Initialize diagnostics
                const trackSettings = this.videoTrack?.getSettings ? this.videoTrack.getSettings() : {};
                this.diagnostics.deviceLabel = this.videoTrack?.label || 'Camera';
                this.diagnostics.trackState = this.videoTrack?.readyState || 'live';
                this.diagnostics.muted = !!this.videoTrack?.muted;
                this.diagnostics.resolution = `${video.videoWidth || trackSettings.width || 0}x${video.videoHeight || trackSettings.height || 0}`;

                // Watchdog: Monitor frames & luminance
                this.startCameraWatchdog(video);

                // Picture snapshot mode: camera preview is active and ready for user picture snap
                this.cameraStatus = 'Point camera at barcode and tap Take Picture';
                this.diagnostics.fps = 'Ready';

            } catch (err) {
                const name = err?.name || '';
                if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                    this.cameraError = 'Camera access denied. Please click the permissions icon in your address bar to allow camera access.';
                } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                    this.cameraError = 'No camera found on this device. Use "Pair a phone with QR" or Scanner Gun.';
                } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                    this.cameraError = 'The camera is currently in use by another application. Close other apps and try again.';
                } else if (name === 'OverconstrainedError') {
                    this.cameraError = 'Camera does not support requested settings. Trying fallback camera...';
                    this.selectedCameraId = '';
                    setTimeout(() => this.startMobileCamera(false), 500);
                } else {
                    this.cameraError = 'Unable to start camera: ' + (err?.message || 'Unknown error');
                }
            }
        },

        startCameraWatchdog(video) {
            if (this.watchdogTimer) clearTimeout(this.watchdogTimer);
            if (this.blackStreamInterval) clearInterval(this.blackStreamInterval);

            let lowLumaConsecutiveSeconds = 0;
            const scratch = document.createElement('canvas');
            scratch.width = 32;
            scratch.height = 32;
            const sCtx = scratch.getContext('2d', { willReadFrequently: true });

            // 3-second watchdog for initial video dimensions
            this.watchdogTimer = setTimeout(() => {
                if (video.videoWidth === 0 || video.readyState < 2) {
                    this.isBlackStream = true;
                    this.cameraError = 'The camera is not sending a picture. Close other apps that use the camera, or choose another camera.';
                }
            }, 3000);

            // 1-second luminance check
            this.blackStreamInterval = setInterval(() => {
                if (!this.mobileStream || !this.isOpen || this.activeTab !== 'mobile') return;
                if (video.readyState >= 2 && video.videoWidth > 0 && sCtx) {
                    try {
                        sCtx.drawImage(video, 0, 0, 32, 32);
                        const data = sCtx.getImageData(0, 0, 32, 32).data;
                        let totalLuma = 0;
                        const pixelCount = 32 * 32;
                        for (let i = 0; i < data.length; i += 4) {
                            totalLuma += (0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
                        }
                        const avgLuma = Math.round(totalLuma / pixelCount);
                        this.avgBrightness = avgLuma;
                        this.diagnostics.brightness = avgLuma;

                        if (avgLuma < 8) {
                            lowLumaConsecutiveSeconds++;
                            if (lowLumaConsecutiveSeconds >= 2) {
                                this.isBlackStream = true;
                            }
                        } else {
                            lowLumaConsecutiveSeconds = 0;
                            this.isBlackStream = false;
                        }
                    } catch (e) {}
                }
            }, 1000);
        },

        async startDecodingLoop(video) {
            const detector = await this.getDetector();
            if (!this.decodeCanvas) {
                this.decodeCanvas = document.createElement('canvas');
            }
            const dCtx = this.decodeCanvas.getContext('2d', { willReadFrequently: true, alpha: false });

            let lastFrameTime = 0;
            let frameCount = 0;
            let lastFpsCalc = performance.now();

            const decodeFrame = async () => {
                if (!this.isOpen || this.activeTab !== 'mobile' || !this.mobileStream) {
                    return;
                }

                const now = performance.now();
                // 130ms throttle ≈ 7.5 decodes per second (6 to 8 fps)
                if (now - lastFrameTime >= 130 && !document.hidden && video.readyState >= 2 && video.videoWidth > 0) {
                    lastFrameTime = now;
                    frameCount++;
                    if (now - lastFpsCalc >= 1000) {
                        this.diagnostics.fps = Math.round((frameCount * 1000) / (now - lastFpsCalc));
                        this.diagnostics.resolution = `${video.videoWidth}x${video.videoHeight}`;
                        frameCount = 0;
                        lastFpsCalc = now;
                    }

                    try {
                        const vw = video.videoWidth;
                        const vh = video.videoHeight;
                        // Central region: 80% width, 50% height
                        const sx = Math.floor(vw * 0.1);
                        const sy = Math.floor(vh * 0.25);
                        const sw = Math.floor(vw * 0.8);
                        const sh = Math.floor(vh * 0.5);

                        let dw = sw;
                        let dh = sh;
                        const maxSide = 1280;
                        if (dw > maxSide || dh > maxSide) {
                            const scale = Math.min(maxSide / dw, maxSide / dh);
                            dw = Math.floor(dw * scale);
                            dh = Math.floor(dh * scale);
                        }

                        if (this.decodeCanvas.width !== dw || this.decodeCanvas.height !== dh) {
                            this.decodeCanvas.width = dw;
                            this.decodeCanvas.height = dh;
                        }

                        dCtx.drawImage(video, sx, sy, sw, sh, 0, 0, dw, dh);

                        const t0 = performance.now();
                        const barcodes = await detector.detect(this.decodeCanvas);
                        this.diagnostics.lastDecodeMs = Math.round(performance.now() - t0);

                        if (barcodes && barcodes.length > 0) {
                            for (const b of barcodes) {
                                if (b.rawValue) {
                                    this.processReadCandidate(b.rawValue, b.format || null);
                                }
                            }
                        }
                    } catch (e) {
                        this.retriesCount++;
                    }
                }

                if (this.mobileStream && this.isOpen && this.activeTab === 'mobile') {
                    if ('requestVideoFrameCallback' in video) {
                        this.videoCallbackId = video.requestVideoFrameCallback(decodeFrame);
                    } else {
                        this.animFrameId = requestAnimationFrame(decodeFrame);
                    }
                }
            };

            if ('requestVideoFrameCallback' in video) {
                this.videoCallbackId = video.requestVideoFrameCallback(decodeFrame);
            } else {
                this.animFrameId = requestAnimationFrame(decodeFrame);
            }
        },

        async snapPictureAndScan() {
            const video = document.getElementById(`${this.modalId}-phone-video`);
            if (!video || !this.mobileStream) {
                await this.startMobileCamera(true);
                return;
            }

            if (video.videoWidth === 0 || video.readyState < 2) {
                this.cameraStatus = 'Waiting for camera picture frame...';
                await new Promise(r => setTimeout(r, 350));
            }

            this.cameraStatus = 'Snapping picture & scanning barcode...';

            if (!this.decodeCanvas) {
                this.decodeCanvas = document.createElement('canvas');
            }

            const vw = video.videoWidth || 1280;
            const vh = video.videoHeight || 720;
            // Center crop: 85% width, 55% height
            const sx = Math.floor(vw * 0.075);
            const sy = Math.floor(vh * 0.225);
            const sw = Math.floor(vw * 0.85);
            const sh = Math.floor(vh * 0.55);

            let dw = sw;
            let dh = sh;
            const maxSide = 1280;
            if (dw > maxSide || dh > maxSide) {
                const scale = Math.min(maxSide / dw, maxSide / dh);
                dw = Math.floor(dw * scale);
                dh = Math.floor(dh * scale);
            }

            this.decodeCanvas.width = dw;
            this.decodeCanvas.height = dh;
            const ctx = this.decodeCanvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(video, sx, sy, sw, sh, 0, 0, dw, dh);

            const t0 = performance.now();
            let detected = [];

            // 1. BarcodeDetector detection (native or polyfill)
            try {
                const detector = await this.getDetector();
                if (detector) {
                    const barcodes = await detector.detect(this.decodeCanvas);
                    if (barcodes && barcodes.length > 0) {
                        detected = barcodes.map(b => ({ rawValue: b.rawValue, format: b.format || null }));
                    }
                }
            } catch (e) {
                console.warn('BarcodeDetector error on snap:', e);
            }

            // 2. ZXing fallback if nothing detected yet
            if (detected.length === 0) {
                try {
                    const result = await decodeZxingCanvas(this.decodeCanvas);
                    if (result && result.getText()) {
                        detected.push({ rawValue: result.getText(), format: result.getBarcodeFormat ? String(result.getBarcodeFormat()) : null });
                    }
                } catch (e) {}
            }

            this.diagnostics.lastDecodeMs = Math.round(performance.now() - t0);

            if (detected.length > 0) {
                for (const item of detected) {
                    if (item.rawValue) {
                        this.processReadCandidate(item.rawValue, item.format, true);
                    }
                }
                this.cameraStatus = '✓ Barcode captured! Tap Done or snap next';
            } else {
                this.retriesCount++;
                this.cameraStatus = 'Could not read barcode from picture. Center barcode and tap Take Picture again.';
            }
        },

        processReadCandidate(rawValue, format = null, isDirectSnap = false) {
            const clean = cleanBarcode(rawValue);
            if (!clean) return false;

            if (isDirectSnap) {
                this.handleStableRead(clean, format);
                return true;
            }

            const now = Date.now();
            const existing = this.pendingReads[clean];

            if (existing) {
                const elapsed = now - existing.firstSeen;
                if (elapsed <= 1200) {
                    // STABLE READ CONFIRMED (seen twice within 1.2 seconds)
                    delete this.pendingReads[clean];
                    this.handleStableRead(clean, format || existing.format);
                    return true;
                } else {
                    this.pendingReads[clean] = { firstSeen: now, format };
                }
            } else {
                // First single-frame read: record pending, do not accept yet
                this.pendingReads[clean] = { firstSeen: now, format };
            }

            // Prune pending reads older than 2000ms
            for (const key in this.pendingReads) {
                if (now - this.pendingReads[key].firstSeen > 2000) {
                    delete this.pendingReads[key];
                    this.retriesCount++;
                }
            }
            return false;
        },

        handleStableRead(val, format = null) {
            if (!this.msToFirstRead && this.sessionStartTime) {
                this.msToFirstRead = Date.now() - this.sessionStartTime;
            }

            this.beep();
            if (navigator.vibrate) {
                navigator.vibrate([100, 40, 100]);
            }

            if (this.activeTargetField) {
                this.assignValueToField(val, this.activeTargetField);
                this.activeTargetField = null;
            }

            this.recordSessionCode(val, format, 'camera');
        },

        stopCamera() {
            if (this.watchdogTimer) {
                clearTimeout(this.watchdogTimer);
                this.watchdogTimer = null;
            }
            if (this.blackStreamInterval) {
                clearInterval(this.blackStreamInterval);
                this.blackStreamInterval = null;
            }
            if (this.animFrameId) {
                cancelAnimationFrame(this.animFrameId);
                this.animFrameId = null;
            }
            if (this.videoCallbackId && typeof HTMLVideoElement !== 'undefined' && 'cancelVideoFrameCallback' in HTMLVideoElement.prototype) {
                const video = document.getElementById(`${this.modalId}-phone-video`);
                if (video && typeof video.cancelVideoFrameCallback === 'function') {
                    video.cancelVideoFrameCallback(this.videoCallbackId);
                }
                this.videoCallbackId = null;
            }
            if (this.mobileStream) {
                this.mobileStream.getTracks().forEach(t => t.stop());
                this.mobileStream = null;
            }
            this.videoTrack = null;
            this.torchSupported = false;
            this.torchOn = false;
            this.diagnostics.trackState = 'ended';
            this.diagnostics.fps = 0;
        },

        async toggleTorch() {
            if (!this.videoTrack || !this.torchSupported) return;
            try {
                const next = !this.torchOn;
                await this.videoTrack.applyConstraints({ advanced: [{ torch: next }] });
                this.torchOn = next;
            } catch (e) {}
        },

        async switchCameraFacing() {
            this.selectedCameraId = '';
            this.facingMode = this.facingMode === 'environment' ? 'user' : 'environment';
            await this.startMobileCamera(true);
        },

        async switchCameraDevice(deviceId) {
            this.selectedCameraId = deviceId;
            await this.startMobileCamera(true);
        },

        cycleCameraDevice() {
            const usable = this.videoDevices.filter(d => !d.isIR);
            const list = usable.length > 0 ? usable : this.videoDevices;
            if (list.length <= 1) {
                this.startMobileCamera(true);
                return;
            }
            const curIdx = list.findIndex(d => d.deviceId === this.selectedCameraId);
            const nextIdx = (curIdx + 1) % list.length;
            this.switchCameraDevice(list[nextIdx].deviceId);
        },

        enableDirectCamera() {
            if (!this.isMobile) return;
            this.useDirectCamera = true;
            this.singleScanAutoStop = false;
        },

        disableDirectCamera() {
            this.useDirectCamera = false;
            this.stopCamera();
            this.$nextTick(() => this.initMobileCam());
        },

        getCodeTagType(rawCode) {
            if (!rawCode) return 'TAG';
            const parsed = parseDeviceBarcode(rawCode);
            if (parsed.isMacOnly || (parsed.mac && !parsed.serial && !parsed.model)) return 'MAC';
            if (parsed.model && !parsed.serial && !parsed.mac) return 'MODEL';
            if (parsed.ean && !parsed.serial && !parsed.model && !parsed.mac) return 'EAN';
            if (parsed.isSerialOnly || parsed.serial) return 'S/N';
            return 'S/N';
        },

        addCollectedItem(raw, format = null, source = 'camera') {
            const clean = cleanBarcode(raw);
            if (!clean) return;
            const alreadyExists = this.collectedCodes.some(c => c.raw === clean);
            if (!alreadyExists) {
                const parsed = parseDeviceBarcode(clean);
                this.collectedCodes.push({
                    id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                    raw: clean,
                    format: format || null,
                    source,
                    assignedField: null,
                    isPossibleMac: parsed.isPossibleMac
                });
            }
        },

        assignChipToField(codeObj, targetField) {
            if (!codeObj || !targetField) return;
            const val = codeObj.raw;
            this.assignValueToField(val, targetField);
            codeObj.assignedField = targetField;
        },

        assignValueToField(val, targetField) {
            const parsed = parseDeviceBarcode(val);
            if (targetField === 'serial') {
                this.registerSerial = parsed.serial || val;
                this.rawFieldMap.serial = val;
            } else if (targetField === 'mac') {
                this.registerMac = parsed.mac || val;
                this.rawFieldMap.mac = val;
            } else if (targetField === 'ean') {
                this.registerEan = parsed.ean || val;
                this.rawFieldMap.ean = val;
            } else if (targetField === 'model') {
                this.registerName = parsed.model || val;
                this.rawFieldMap.model = val;
            }
        },

        rawScannedTextFor(field) {
            return this.rawFieldMap[field] || '';
        },

        recordSessionCode(rawValue, format = null, source = 'camera') {
            const raw = cleanBarcode(rawValue);
            if (!raw) return false;

            const key = `${format || 'unknown'}::${raw}`;
            const now = Date.now();
            if (this.recentReadMap[key] && (now - this.recentReadMap[key]) < 1200) {
                return false;
            }
            this.recentReadMap[key] = now;

            const parsed = parseDeviceBarcode(raw);
            if (parsed.isComposite) {
                if (parsed.model) this.addCollectedItem(parsed.model, 'model', source);
                if (parsed.serial) this.addCollectedItem(parsed.serial, 'serial', source);
                if (parsed.mac) this.addCollectedItem(parsed.mac, 'mac', source);
                if (parsed.ean) this.addCollectedItem(parsed.ean, 'ean', source);
            } else {
                this.addCollectedItem(raw, format, source);
            }

            this.scanSource = source;
            this.lastScanMethod = source === 'scanner_gun' ? 'scanner_gun' : 'mobile';
            this.lastScannedViaMobile = source !== 'scanner_gun';
            return true;
        },

        removeCollectedCode(idx) {
            this.collectedCodes.splice(idx, 1);
        },

        async finishCameraSession() {
            this.stopCamera();
            if (this.collectedCodes.length === 0) {
                this.switchTab('register');
                return;
            }
            await this.resolveSessionCodes();
            this.switchTab('register');
        },

        async resolveSessionCodes() {
            if (this.collectedCodes.length === 0) return;

            this.isLoading = true;
            this.saveError = '';
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const url = this.routes.lookupPost || '/api/equipment/lookup-serial';
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        scans: this.collectedCodes.map(c => ({ raw: c.raw, format: c.format })),
                    }),
                });
                const data = await res.json();
                this.applyLookupResult(data);
            } catch (e) {
                this.resultData = { found: false, error: e.message };
                this.hasResult = true;
            } finally {
                this.isLoading = false;
            }
        },

        applyLookupResult(data) {
            this.resultData = data;
            this.hasResult = true;
            if (!data) return;

            this.serialCandidates = (Array.isArray(data.serial_candidates) ? data.serial_candidates : []).map(cleanBarcode).filter(Boolean);
            this.registerSerial = cleanBarcode(data.serial || data.serial_number || this.registerSerial || this.serialCandidates[0] || '');
            this.registerMac = data.mac || data.mac_address || this.registerMac || '';
            this.possibleMacs = Array.isArray(data.possible_mac) ? data.possible_mac : (this.possibleMacs || []);
            this.registerEan = data.ean || this.registerEan || '';
            
            // Build raw_scan jsonb payload containing metadata
            this.registerRawScan = JSON.stringify({
                method: this.lastScanMethod,
                raw_values: this.collectedCodes.map(c => c.raw),
                formats: this.collectedCodes.map(c => c.format),
                ms_to_first_read: this.msToFirstRead || 0,
                retries: this.retriesCount || 0,
                detector_type: this.isNativeDetector ? 'native_barcode_detector' : 'barcode_detector_polyfill',
                codes: this.collectedCodes
            });

            if (data.product) {
                const brandPrefix = data.product.brand ? `${data.product.brand} ` : '';
                const mdlSuffix = data.product.model_no ? ` (${data.product.model_no})` : '';
                this.registerName = `${brandPrefix}${data.product.name}${mdlSuffix}`.trim();
                this.registerProductName = data.product.name || this.registerName;
                this.registerBrand = data.product.brand || this.registerBrand || '';
                this.registerModel = data.product.model_no || this.registerModel || '';
                this.registerProductId = String(data.product.id);
                this.learnAliasToken = '';

                // Ensure product model or sku is never treated as hardware serial
                const pMdl = (data.product.model_no || '').toUpperCase().trim();
                const pSku = (data.product.sku || '').toUpperCase().trim();
                const pName = (data.product.name || '').toUpperCase().trim();
                if ([pMdl, pSku, pName].includes(this.registerSerial.toUpperCase().trim())) {
                    this.registerSerial = '';
                }
            } else {
                this.registerName = data.equipment_name || data.product_name || this.registerName || this.registerProductName || this.registerModel || '';
                this.registerProductId = data.product_id ? String(data.product_id) : (this.registerProductId || '');
            }

            // Fallback: If no catalog product matched, auto-extract model from collected codes
            if (!this.registerName) {
                for (const item of this.collectedCodes) {
                    const parsed = parseDeviceBarcode(item.raw);
                    if (parsed.model) {
                        this.registerName = parsed.model;
                        break;
                    }
                }
            }

            // Sync rawFieldMap
            if (this.registerSerial) this.rawFieldMap.serial = this.rawFieldMap.serial || this.registerSerial;
            if (this.registerMac) this.rawFieldMap.mac = this.rawFieldMap.mac || this.registerMac;
            if (this.registerEan) this.rawFieldMap.ean = this.rawFieldMap.ean || this.registerEan;
            if (this.registerName) this.rawFieldMap.model = this.rawFieldMap.model || this.registerName;
        },

        confirmPossibleMac(macValue) {
            this.registerMac = macValue;
            this.rawFieldMap.mac = macValue;
            this.possibleMacs = this.possibleMacs.filter(m => m !== macValue);
        },

        selectSerialCandidate(sn) {
            this.registerSerial = cleanBarcode(sn);
            this.rawFieldMap.serial = sn;
        },

        selectCandidate(cand) {
            if (!cand) return;
            const brandPrefix = cand.brand ? `${cand.brand} ` : '';
            const mdlSuffix = cand.model_no ? ` (${cand.model_no})` : '';
            this.registerProductId = String(cand.id || '');
            this.registerName = `${brandPrefix}${cand.name}${mdlSuffix}`.trim();

            if (this.registerEan) {
                this.learnAliasToken = this.registerEan;
                this.learnAliasType = 'ean';
            } else if (this.resultData && Array.isArray(this.resultData.unknown_tokens) && this.resultData.unknown_tokens.length > 0) {
                this.learnAliasToken = this.resultData.unknown_tokens[0];
                this.learnAliasType = 'model_code';
            }
        },

        async processGunScan() {
            const code = cleanBarcode(this.gunInput);
            if (!code) {
                if (this.$refs.gunInput) this.$refs.gunInput.focus();
                return;
            }
            this.recordSessionCode(code, null, 'scanner_gun');
            this.lastQueriedCode = code;
            this.lookupInput = code;
            this.gunInput = '';
            await this.resolveSessionCodes();
            if (!this.isMobile && this.registerSerial && this.registerMac) {
                this.switchTab('register');
            }
        },

        async executeLookup() {
            const code = cleanBarcode(this.lookupInput);
            if (!code) return;
            this.lookupInput = code;
            this.lastQueriedCode = code;
            this.recordSessionCode(code, null, this.scanSource || 'manual');
            await this.resolveSessionCodes();
        },

        async renderQrDataUrl(url) {
            if (!url) return;
            try {
                if (window.QRCode && typeof window.QRCode.toDataURL === 'function') {
                    this.mobileQrUrl = await window.QRCode.toDataURL(url, { width: 240, margin: 1 });
                }
            } catch (e) {}
        },

        async initMobileCam() {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }

            // Reuse active pairing if already created in this session
            if (!this.sessionToken) {
                this.mobileStatus = 'waiting';
                this.mobileQrUrl = '';
                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const pairUrl = this.routes.createPairing || '/scanner/pairings';
                    const pairRes = await fetch(pairUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({}),
                    });
                    if (!pairRes.ok) return;
                    const pairing = await pairRes.json();
                    this.sessionToken = pairing.token;
                    const baseUrl = pairing.url || `${window.location.origin}/mobile-scanner/${this.sessionToken}`;
                    if (!this.customHostAndPort) {
                        try {
                            this.customHostAndPort = new URL(baseUrl).host;
                        } catch (e) {
                            this.customHostAndPort = window.location.host;
                        }
                    }
                    const sep = baseUrl.includes('?') ? '&' : '?';
                    this.mobileUrl = `${baseUrl}${sep}target=hardware&label=Hardware+Barcode`;
                    await this.renderQrDataUrl(this.mobileUrl);
                } catch (err) {
                    return;
                }
            }

            const token = this.sessionToken;
            this.pollInterval = setInterval(async () => {
                if (!this.isOpen) return;
                try {
                    const res = await fetch(`/api/mobile-scanner/poll/${token}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.status === 'scanned') {
                        const items = Array.isArray(data.codes) && data.codes.length > 0
                            ? data.codes
                            : (data.code ? [{ code: data.code }] : []);
                        if (items.length === 0) return;

                        this.mobileStatus = 'scanned';
                        for (const item of items) {
                            const scannedCode = cleanBarcode(item.code);
                            if (scannedCode) {
                                this.recordSessionCode(scannedCode, item.format || null, 'phone_pairing');
                            }
                            if (item.serial) this.registerSerial = cleanBarcode(item.serial);
                            if (item.mac) this.registerMac = item.mac;
                            if (item.model) this.registerModel = item.model;
                            if (item.brand) this.registerBrand = item.brand;
                            if (item.product_name) {
                                this.registerProductName = item.product_name;
                                this.registerName = item.product_name;
                            } else if (item.model && !this.registerName) {
                                this.registerName = item.model;
                            }
                            if (item.product_id) this.registerProductId = String(item.product_id);

                            await this.resolveSessionCodes();

                            const qSerial = cleanBarcode(item.serial || this.registerSerial || scannedCode);
                            const qModel = (item.model || this.registerModel || '').trim();
                            const qBrand = (item.brand || this.registerBrand || '').trim();
                            const qName = (item.product_name || this.registerProductName || this.registerName || qModel || qSerial).trim();
                            const qMac = (item.mac || this.registerMac || '').trim();
                            const qProdId = item.product_id ? String(item.product_id) : (this.registerProductId || '');

                            const alreadyQueued = qSerial && this.queuedItems.some(
                                q => q.serial_number && q.serial_number.toUpperCase() === qSerial.toUpperCase()
                            );
                            if (!alreadyQueued && (qSerial || qName)) {
                                this.queuedItems.push({
                                    id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                                    product_id: qProdId,
                                    equipment_name: qName,
                                    product_name: qName,
                                    model: qModel,
                                    brand: qBrand,
                                    serial_number: qSerial,
                                    mac_address: qMac,
                                    ean: (this.registerEan || '').trim(),
                                    location_tag: '',
                                    scan_source: 'phone_pairing',
                                    raw_scan: JSON.stringify([{ raw: scannedCode || qSerial }]),
                                    preview_url: '',
                                    status: 'pending',
                                    error: ''
                                });
                            }
                        }
                        this.playBeep();
                        this.switchTab('register');

                        const scannedPayload = {
                            code: items[0]?.code || this.registerSerial,
                            serial: this.registerSerial,
                            mac: this.registerMac,
                            model: this.registerModel || this.registerName,
                            product_name: this.registerProductName || this.registerName,
                            product_id: this.registerProductId,
                            brand: items[0]?.brand || '',
                            target_field: this.activeTargetField || null,
                            input_id: this.activeInputId || null,
                        };
                        this.populateTargetFields(scannedPayload);
                        window.dispatchEvent(new CustomEvent('hardware-scanned', { detail: scannedPayload }));
                        window.dispatchEvent(new CustomEvent('barcode-scanned', { detail: scannedPayload }));
                    } else if (data && data.status === 'connected') {
                        this.mobileStatus = 'connected';
                    }
                } catch (e) {}
            }, 1000);
        },

        async updateQrUrl() {
            const host = (this.customHostAndPort || '').trim().replace(/^https?:\/\//i, '');
            if (!host || !this.sessionToken) return;
            this.customHostAndPort = host;
            this.mobileUrl = `${window.location.protocol}//${host}/mobile-scanner/${this.sessionToken}?target=hardware&label=Hardware+Barcode`;
            await this.renderQrDataUrl(this.mobileUrl);
        },

        prefillAndRegister() {
            this.switchTab('register');
        },

        async searchTargets(q = '') {
            this.targetLoading = true;
            try {
                const params = new URLSearchParams();
                if (q && q.trim() !== '') params.set('q', q.trim());
                const url = this.routes.targets || '/scanner/targets';
                const res = await fetch(`${url}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.targetResults = Array.isArray(data.items) ? data.items : [];
                    this.$nextTick(() => {
                        const sel = document.getElementById(`hw_scanner_lead_id_${this.modalId}`);
                        if (sel && sel._crmSearchable && typeof sel._crmSearchable.syncOptions === 'function') {
                            sel._crmSearchable.syncOptions();
                        }
                    });
                }
            } catch (e) {
                this.targetResults = [];
            } finally {
                this.targetLoading = false;
            }
        },

        onTargetSearchInput() {
            this.targetDropdownOpen = true;
            clearTimeout(this.searchTargetTimeout);
            this.searchTargetTimeout = setTimeout(() => {
                this.searchTargets(this.targetQuery);
            }, 200);
        },

        selectTarget(item) {
            if (!item) return;
            this.selectedTargetId = String(item.id);
            this.selectedTargetLabel = item.label;
            this.targetQuery = item.label;
            this.targetDropdownOpen = false;
        },

        async saveAndScanNext() {
            this.saveError = '';
            this.saveSuccess = '';
            if (!this.selectedTargetId || !this.registerSerial || !this.registerName) {
                this.saveError = 'Please complete Serial Number, Model, and Customer Site before saving.';
                return;
            }

            this.isSaving = true;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const form = document.getElementById(`${this.modalId}-register-form`);
                const formData = form ? new FormData(form) : new FormData();
                formData.set('serial_number', this.registerSerial);
                formData.set('mac_address', this.registerMac || '');
                formData.set('equipment_name', this.registerName);
                formData.set('product_id', this.registerProductId || '');
                formData.set('ean', this.registerEan || '');
                formData.set('scan_source', this.scanSource || 'manual');
                formData.set('raw_scan', JSON.stringify(this.collectedCodes));
                formData.set('lead_id', this.selectedTargetId);
                if (this.installationJobId) {
                    formData.set('installation_job_id', this.installationJobId);
                }
                if (this.learnAliasToken) {
                    formData.set('learn_alias_token', this.learnAliasToken);
                    formData.set('learn_alias_type', this.learnAliasType);
                }

                const storeUrl = this.routes.store || '/equipment';
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: formData,
                });

                const data = await res.json();
                if (!res.ok) {
                    const errs = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation failed.');
                    this.saveError = errs;
                    return;
                }

                this.saveSuccess = `Saved ${this.registerSerial}. Ready for next device!`;
                this.resetDeviceFieldsForNextScan();
                this.switchTab(this.lastScanMethod === 'scanner_gun' ? 'scanner_gun' : 'mobile');
            } catch (e) {
                this.saveError = e.message || 'Unable to save device.';
            } finally {
                this.isSaving = false;
            }
        },

        resetDeviceFieldsForNextScan() {
            this.collectedCodes = [];
            this.recentReadMap = {};
            this.hasResult = false;
            this.resultData = null;
            this.registerSerial = '';
            this.serialCandidates = [];
            this.registerMac = '';
            this.possibleMacs = [];
            this.registerEan = '';
            this.registerName = '';
            this.registerProductName = '';
            this.registerBrand = '';
            this.registerModel = '';
            this.capturedPreviewUrl = '';
            this.registerProductId = '';
            this.registerRawScan = '';
            this.learnAliasToken = '';
            this.lookupInput = '';
            this.gunInput = '';
        },

        addCurrentScanToQueue() {
            this.saveError = '';
            const serial = cleanBarcode(this.registerSerial || (this.collectedCodes[0] ? this.collectedCodes[0].raw : ''));
            const equipName = (this.registerName || this.registerProductName || this.registerModel || serial || '').trim();
            if (!serial && !equipName) return false;

            const duplicate = serial && this.queuedItems.some(i => i.serial_number && i.serial_number.toUpperCase() === serial.toUpperCase());
            if (duplicate) {
                this.saveError = `Serial ${serial} is already in your scanned list.`;
                this.resetDeviceFieldsForNextScan();
                return false;
            }

            this.queuedItems.push({
                id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                product_id: this.registerProductId || '',
                equipment_name: equipName,
                product_name: this.registerProductName || equipName,
                model: this.registerModel || '',
                brand: this.registerBrand || '',
                serial_number: serial,
                mac_address: (this.registerMac || '').trim(),
                ean: (this.registerEan || '').trim(),
                location_tag: '',
                scan_source: this.scanSource || 'camera',
                raw_scan: JSON.stringify(this.collectedCodes),
                preview_url: this.capturedPreviewUrl || '',
                status: 'pending',
                error: ''
            });

            this.resetDeviceFieldsForNextScan();
            return true;
        },

        removeQueuedItem(idx) {
            this.queuedItems.splice(idx, 1);
        },

        addEmptyQueuedItem() {
            this.queuedItems.push({
                id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                product_id: '',
                equipment_name: '',
                product_name: '',
                model: '',
                brand: '',
                serial_number: '',
                mac_address: '',
                ean: '',
                location_tag: '',
                scan_source: 'manual',
                raw_scan: '[]',
                preview_url: '',
                status: 'pending',
                error: ''
            });
        },

        async saveAllQueuedItems() {
            this.saveError = '';
            this.saveSuccess = '';
            if (!this.selectedTargetId) {
                this.saveError = 'Please select a Customer Site / Project before saving.';
                return;
            }
            if (this.queuedItems.length === 0) return;

            this.isSaving = true;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const form = document.getElementById(`${this.modalId}-register-form`);
            const storeUrl = this.routes.store || '/equipment';
            let savedCount = 0;
            let hasFailure = false;

            for (const item of this.queuedItems) {
                if (item.status === 'saved') {
                    savedCount++;
                    continue;
                }

                const itemSerial = cleanBarcode(item.serial_number || '');
                const itemName = (item.product_name || item.equipment_name || item.model || '').trim();
                const itemModel = (item.model || '').trim();
                const itemMac = (item.mac_address || '').trim();
                item.serial_number = itemSerial;
                item.equipment_name = itemName;

                if (!itemSerial || !itemName) {
                    item.status = 'error';
                    item.error = 'Product Name and Serial Number (S/N) are required.';
                    hasFailure = true;
                    continue;
                }

                item.status = 'saving';
                item.error = '';

                try {
                    const formData = form ? new FormData(form) : new FormData();
                    formData.set('serial_number', itemSerial);
                    formData.set('mac_address', itemMac);
                    formData.set('equipment_name', itemModel && !itemName.includes(itemModel) ? `${itemName} (${itemModel})` : itemName);
                    formData.set('product_id', item.product_id || '');
                    formData.set('ean', item.ean || '');
                    formData.set('location_tag', (item.location_tag || '').trim());
                    formData.set('scan_source', item.scan_source || 'camera');
                    formData.set('raw_scan', item.raw_scan || '[]');
                    formData.set('lead_id', this.selectedTargetId);
                    if (this.installationJobId) {
                        formData.set('installation_job_id', this.installationJobId);
                    }

                    const res = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: formData,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        item.status = 'error';
                        item.error = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation failed.');
                        hasFailure = true;
                    } else {
                        item.status = 'saved';
                        savedCount++;
                    }
                } catch (e) {
                    item.status = 'error';
                    item.error = e.message || 'Network error.';
                    hasFailure = true;
                }
            }

            this.isSaving = false;
            if (!hasFailure) {
                this.saveSuccess = `Saved ${savedCount} hardware item(s) to site!`;
                this.queuedItems = [];
                setTimeout(() => {
                    window.location.reload();
                }, 900);
            } else {
                this.saveError = `Saved ${savedCount} item(s). Please review items marked with errors.`;
            }
        },

        beep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.frequency.value = 880;
                gain.gain.value = 0.15;
                osc.start();
                setTimeout(() => { osc.stop(); ctx.close(); }, 140);
            } catch (e) {}
        },

        async triggerMobileScan() {
            const input = document.getElementById(`${this.modalId}-phone-snap-input`);
            if (input) {
                input.value = '';
                input.click();
            }
        },

        async openInAppViewfinder() {
            this.inAppViewfinderOpen = true;
            this.$nextTick(async () => {
                const video = document.getElementById(`${this.modalId}-inapp-video`);
                if (!video) return;
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: { ideal: 'environment' },
                            width: { ideal: 1920 },
                            height: { ideal: 1080 }
                        },
                        audio: false
                    });
                    this.activeMediaStream = stream;
                    video.srcObject = stream;
                    await video.play();

                    const tracks = stream.getVideoTracks();
                    if (tracks.length > 0) {
                        this.activeVideoTrack = tracks[0];
                        const cap = this.activeVideoTrack.getCapabilities ? this.activeVideoTrack.getCapabilities() : {};
                        this.torchSupported = !!cap.torch;
                    }
                } catch (err) {
                    this.closeInAppViewfinder();
                    this.cameraError = 'Could not open live camera: ' + (err.message || 'Permission denied.');
                    const input = document.getElementById(`${this.modalId}-phone-snap-input`);
                    if (input) {
                        input.value = '';
                        input.click();
                    }
                }
            });
        },

        async toggleTorch() {
            if (!this.activeVideoTrack) return;
            try {
                this.isTorchOn = !this.isTorchOn;
                await this.activeVideoTrack.applyConstraints({
                    advanced: [{ torch: this.isTorchOn }]
                });
            } catch (e) {
                console.warn('Torch error:', e);
            }
        },

        closeInAppViewfinder() {
            this.inAppViewfinderOpen = false;
            if (this.activeMediaStream) {
                this.activeMediaStream.getTracks().forEach(t => t.stop());
                this.activeMediaStream = null;
                this.activeVideoTrack = null;
            }
            this.isTorchOn = false;
        },

        async snapLabelFromViewfinder() {
            const video = document.getElementById(`${this.modalId}-inapp-video`);
            const reticle = document.getElementById(`${this.modalId}-inapp-reticle`);
            if (!video || !reticle) return;

            const vRect = video.getBoundingClientRect();
            const rRect = reticle.getBoundingClientRect();

            const scaleX = video.videoWidth / vRect.width;
            const scaleY = video.videoHeight / vRect.height;

            const cropX = Math.max(0, (rRect.left - vRect.left) * scaleX);
            const cropY = Math.max(0, (rRect.top - vRect.top) * scaleY);
            const cropW = Math.min(video.videoWidth - cropX, rRect.width * scaleX);
            const cropH = Math.min(video.videoHeight - cropY, rRect.height * scaleY);

            const canvas = document.createElement('canvas');
            canvas.width = Math.round(cropW);
            canvas.height = Math.round(cropH);
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

            this.closeInAppViewfinder();
            await this.processCroppedCanvas(canvas);
        },

        handleCropperUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            event.target.value = '';
            this.currentCropperFile = file;

            const url = URL.createObjectURL(file);
            this.cropperSrc = url;
            this.cropperOpen = true;
        },

        closeCropper() {
            this.cropperOpen = false;
            if (this.cropperSrc) {
                URL.revokeObjectURL(this.cropperSrc);
                this.cropperSrc = '';
            }
            this.currentCropperFile = null;
        },

        initModalCropper() {
            const img = document.getElementById(`${this.modalId}-cropper-img`);
            const reticle = document.getElementById(`${this.modalId}-cropper-reticle`);
            const stage = document.getElementById(`${this.modalId}-cropper-stage`);
            if (!img || !reticle || !stage) return;

            setTimeout(() => {
                const stageRect = stage.getBoundingClientRect();
                const imgRect = img.getBoundingClientRect();

                const defaultW = Math.min(imgRect.width * 0.85, 290);
                const defaultH = Math.min(imgRect.height * 0.35, 110);

                this.cropperState.boxWidth = Math.max(100, defaultW);
                this.cropperState.boxHeight = Math.max(45, defaultH);

                this.cropperState.boxLeft = (imgRect.left - stageRect.left) + (imgRect.width - this.cropperState.boxWidth) / 2;
                this.cropperState.boxTop = (imgRect.top - stageRect.top) + (imgRect.height - this.cropperState.boxHeight) / 2;

                reticle.style.width = this.cropperState.boxWidth + 'px';
                reticle.style.height = this.cropperState.boxHeight + 'px';
                reticle.style.left = this.cropperState.boxLeft + 'px';
                reticle.style.top = this.cropperState.boxTop + 'px';
                reticle.style.transform = 'none';

                if (!this.cropperState.eventsAttached) {
                    this.setupModalCropperEvents();
                    this.cropperState.eventsAttached = true;
                }
            }, 60);
        },

        setupModalCropperEvents() {
            const stage = document.getElementById(`${this.modalId}-cropper-stage`);
            const reticle = document.getElementById(`${this.modalId}-cropper-reticle`);
            if (!stage || !reticle) return;

            const state = this.cropperState;

            function getClientPos(e) {
                if (e.touches && e.touches.length > 0) {
                    return { x: e.touches[0].clientX, y: e.touches[0].clientY };
                }
                return { x: e.clientX, y: e.clientY };
            }

            function onPointerDown(e) {
                const handle = e.target.closest('.cropper-handle');
                const pos = getClientPos(e);

                if (handle) {
                    e.preventDefault();
                    e.stopPropagation();
                    state.isResizing = true;
                    if (handle.classList.contains('tl')) state.resizeHandle = 'tl';
                    else if (handle.classList.contains('tr')) state.resizeHandle = 'tr';
                    else if (handle.classList.contains('bl')) state.resizeHandle = 'bl';
                    else if (handle.classList.contains('br')) state.resizeHandle = 'br';

                    state.startX = pos.x;
                    state.startY = pos.y;
                    state.startW = state.boxWidth;
                    state.startH = state.boxHeight;
                    state.startLeft = state.boxLeft;
                    state.startTop = state.boxTop;
                    return;
                }

                if (e.target.closest(`#${reticle.id}`)) {
                    e.preventDefault();
                    e.stopPropagation();
                    state.isDragging = true;
                    state.startX = pos.x;
                    state.startY = pos.y;
                    state.startLeft = state.boxLeft;
                    state.startTop = state.boxTop;
                    return;
                }

                // Tapped on the image outside reticle: center reticle and start dragging immediately
                const stageRect = stage.getBoundingClientRect();
                const clickX = pos.x - stageRect.left;
                const clickY = pos.y - stageRect.top;

                state.boxLeft = Math.max(5, Math.min(stageRect.width - state.boxWidth - 5, clickX - state.boxWidth / 2));
                state.boxTop = Math.max(5, Math.min(stageRect.height - state.boxHeight - 5, clickY - state.boxHeight / 2));

                reticle.style.left = state.boxLeft + 'px';
                reticle.style.top = state.boxTop + 'px';

                state.isDragging = true;
                state.startX = pos.x;
                state.startY = pos.y;
                state.startLeft = state.boxLeft;
                state.startTop = state.boxTop;
            }

            function onPointerMove(e) {
                if (!state.isDragging && !state.isResizing) return;
                e.preventDefault();
                const pos = getClientPos(e);
                const dx = pos.x - state.startX;
                const dy = pos.y - state.startY;
                const stageRect = stage.getBoundingClientRect();

                if (state.isDragging) {
                    let nextLeft = state.startLeft + dx;
                    let nextTop = state.startTop + dy;

                    nextLeft = Math.max(0, Math.min(stageRect.width - state.boxWidth, nextLeft));
                    nextTop = Math.max(0, Math.min(stageRect.height - state.boxHeight, nextTop));

                    state.boxLeft = nextLeft;
                    state.boxTop = nextTop;
                    reticle.style.left = nextLeft + 'px';
                    reticle.style.top = nextTop + 'px';
                } else if (state.isResizing) {
                    const handle = state.resizeHandle;
                    let newW = state.startW;
                    let newH = state.startH;
                    let newL = state.startLeft;
                    let newT = state.startTop;

                    if (handle === 'br') {
                        newW = Math.max(80, state.startW + dx);
                        newH = Math.max(40, state.startH + dy);
                    } else if (handle === 'bl') {
                        const maxDx = state.startW - 80;
                        const appliedDx = Math.min(maxDx, dx);
                        newW = state.startW - appliedDx;
                        newH = Math.max(40, state.startH + dy);
                        newL = state.startLeft + appliedDx;
                    } else if (handle === 'tr') {
                        const maxDy = state.startH - 40;
                        const appliedDy = Math.min(maxDy, dy);
                        newW = Math.max(80, state.startW + dx);
                        newH = state.startH - appliedDy;
                        newT = state.startTop + appliedDy;
                    } else if (handle === 'tl') {
                        const maxDx = state.startW - 80;
                        const maxDy = state.startH - 40;
                        const appliedDx = Math.min(maxDx, dx);
                        const appliedDy = Math.min(maxDy, dy);
                        newW = state.startW - appliedDx;
                        newH = state.startH - appliedDy;
                        newL = state.startLeft + appliedDx;
                        newT = state.startTop + appliedDy;
                    }

                    state.boxWidth = newW;
                    state.boxHeight = newH;
                    state.boxLeft = newL;
                    state.boxTop = newT;

                    reticle.style.width = newW + 'px';
                    reticle.style.height = newH + 'px';
                    reticle.style.left = newL + 'px';
                    reticle.style.top = newT + 'px';
                }
            }

            function onPointerUp() {
                state.isDragging = false;
                state.isResizing = false;
                state.resizeHandle = null;
            }

            stage.addEventListener('mousedown', onPointerDown);
            window.addEventListener('mousemove', onPointerMove);
            window.addEventListener('mouseup', onPointerUp);

            stage.addEventListener('touchstart', onPointerDown, { passive: false });
            window.addEventListener('touchmove', onPointerMove, { passive: false });
            window.addEventListener('touchend', onPointerUp);
            window.addEventListener('touchcancel', onPointerUp);
        },

        setModalCropperPreset(type) {
            const stage = document.getElementById(`${this.modalId}-cropper-stage`);
            const reticle = document.getElementById(`${this.modalId}-cropper-reticle`);
            const img = document.getElementById(`${this.modalId}-cropper-img`);
            if (!stage || !reticle) return;
            const stageRect = stage.getBoundingClientRect();
            const imgRect = img ? img.getBoundingClientRect() : stageRect;

            if (type === 'barcode') {
                this.cropperState.boxWidth = Math.min(stageRect.width * 0.88, 285);
                this.cropperState.boxHeight = Math.min(stageRect.height * 0.25, 80);
            } else if (type === 'qr') {
                const sq = Math.min(stageRect.width * 0.62, stageRect.height * 0.5, 175);
                this.cropperState.boxWidth = Math.max(100, Math.round(sq));
                this.cropperState.boxHeight = Math.max(100, Math.round(sq));
            } else if (type === 'reset') {
                this.cropperState.boxWidth = Math.min(imgRect.width * 0.85, 270);
                this.cropperState.boxHeight = Math.min(imgRect.height * 0.35, 100);
                this.cropperState.boxLeft = (imgRect.left - stageRect.left) + (imgRect.width - this.cropperState.boxWidth) / 2;
                this.cropperState.boxTop = (imgRect.top - stageRect.top) + (imgRect.height - this.cropperState.boxHeight) / 2;
                reticle.style.width = this.cropperState.boxWidth + 'px';
                reticle.style.height = this.cropperState.boxHeight + 'px';
                reticle.style.left = this.cropperState.boxLeft + 'px';
                reticle.style.top = this.cropperState.boxTop + 'px';
                return;
            }

            this.cropperState.boxLeft = Math.max(5, Math.min(stageRect.width - this.cropperState.boxWidth - 5, this.cropperState.boxLeft));
            this.cropperState.boxTop = Math.max(5, Math.min(stageRect.height - this.cropperState.boxHeight - 5, this.cropperState.boxTop));
            reticle.style.width = this.cropperState.boxWidth + 'px';
            reticle.style.height = this.cropperState.boxHeight + 'px';
            reticle.style.left = this.cropperState.boxLeft + 'px';
            reticle.style.top = this.cropperState.boxTop + 'px';
        },

        rotateModalCropper(degrees = 90) {
            const img = document.getElementById(`${this.modalId}-cropper-img`);
            if (!img) return;

            const nw = img.naturalWidth || img.width;
            const nh = img.naturalHeight || img.height;
            if (!nw || !nh) return;

            const canvas = document.createElement('canvas');
            if (degrees === 90 || degrees === 270) {
                canvas.width = nh;
                canvas.height = nw;
            } else {
                canvas.width = nw;
                canvas.height = nh;
            }

            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width / 2, canvas.height / 2);
            ctx.rotate((degrees * Math.PI) / 180);
            ctx.drawImage(img, -nw / 2, -nh / 2);

            this.cropperSrc = canvas.toDataURL('image/jpeg', 0.95);
            setTimeout(() => this.initModalCropper(), 80);
        },

        async confirmCropperScan() {
            const img = document.getElementById(`${this.modalId}-cropper-img`);
            const reticle = document.getElementById(`${this.modalId}-cropper-reticle`);
            if (!img || !reticle) return;

            const imgRect = img.getBoundingClientRect();
            const rRect = reticle.getBoundingClientRect();

            const nw = img.naturalWidth || img.width;
            const nh = img.naturalHeight || img.height;

            const scaleX = nw / imgRect.width;
            const scaleY = nh / imgRect.height;

            const cropX = Math.max(0, (rRect.left - imgRect.left) * scaleX);
            const cropY = Math.max(0, (rRect.top - imgRect.top) * scaleY);
            const cropW = Math.min(nw - cropX, rRect.width * scaleX);
            const cropH = Math.min(nh - cropY, rRect.height * scaleY);

            const canvas = document.createElement('canvas');
            canvas.width = Math.max(100, Math.round(cropW));
            canvas.height = Math.max(50, Math.round(cropH));
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

            const ocrPromise = window.LabelOcrHelper
                ? window.LabelOcrHelper.recognizeLabelImage(img)
                : Promise.resolve(null);

            this.closeCropper();
            await this.processCroppedCanvas(canvas, ocrPromise);
        },

        async processCroppedCanvas(canvas, ocrPromise = null) {
            try {
                try {
                    this.capturedPreviewUrl = canvas.toDataURL('image/jpeg', 0.85);
                } catch (e) {}
                let detected = false;
                // 1. BarcodeDetector
                try {
                    const detector = await this.getDetector();
                    const barcodes = await detector.detect(canvas);
                    if (barcodes && barcodes.length > 0) {
                        for (const b of barcodes) {
                            if (b.rawValue) {
                                this.recordSessionCode(b.rawValue, b.format || null, 'camera');
                                detected = true;
                            }
                        }
                    }
                } catch (e) {}

                // 2. ZXing fallback
                if (!detected) {
                    try {
                        const res = await decodeZxingCanvas(canvas);
                        if (res && res.getText()) {
                            this.recordSessionCode(res.getText(), null, 'camera');
                            detected = true;
                        }
                    } catch (e) {}
                }

                // 3. Server-side OpenCV OCR fallback
                if (!detected) {
                    try {
                        const blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', 0.95));
                        if (blob) {
                            const formData = new FormData();
                            formData.append('token', this.sessionToken || 'direct_upload');
                            formData.append('image', blob, 'hardware_label.jpg');
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const serverRes = await fetch('/api/mobile-scanner/analyze-image', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: formData,
                            });
                            const serverData = await serverRes.json();
                            if (serverData && serverData.success) {
                                if (serverData.serial) this.registerSerial = cleanBarcode(serverData.serial);
                                if (serverData.mac) this.registerMac = serverData.mac;
                                if (serverData.model) this.registerModel = serverData.model;
                                if (serverData.product_name) {
                                    this.registerProductName = serverData.product_name;
                                    this.registerName = serverData.product_name;
                                } else if (serverData.model && !this.registerName) {
                                    this.registerName = serverData.model;
                                }
                                if (serverData.product_id) this.registerProductId = String(serverData.product_id);

                                const codeToRecord = serverData.code || serverData.serial;
                                if (codeToRecord) {
                                    this.recordSessionCode(codeToRecord, null, 'camera');
                                    detected = true;
                                }
                            }
                        }
                    } catch (e) {}
                }

                if (detected) {
                    if (navigator.vibrate) navigator.vibrate([120, 60, 120]);
                    this.playBeep();
                    const ocrMeta = ocrPromise ? await ocrPromise : null;
                    await this.resolveSessionCodes();
                    if (ocrMeta) {
                        if (!this.registerModel && ocrMeta.model) this.registerModel = ocrMeta.model;
                        if (!this.registerBrand && ocrMeta.brand) this.registerBrand = ocrMeta.brand;
                        if ((!this.registerProductName || this.registerProductName === this.registerSerial) && ocrMeta.product_name) {
                            this.registerProductName = ocrMeta.product_name;
                        }
                        if ((!this.registerName || this.registerName === this.registerSerial) && (ocrMeta.product_name || ocrMeta.model)) {
                            this.registerName = ocrMeta.product_name || ((ocrMeta.brand ? ocrMeta.brand + ' ' : '') + ocrMeta.model);
                        }
                    }
                    if (!this.isMobile) {
                        this.switchTab('register');
                    }
                } else {
                    this.cameraError = 'Could not detect barcode on label. Try framing closer or type S/N.';
                }
            } catch (err) {
                this.cameraError = 'Failed to analyze label.';
            }
        },

        async uploadImage(event) {
            const file = event.target.files[0];
            if (!file) return;
            event.target.value = '';

            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
            img.onload = async () => {
                try {
                    let detected = false;
                    // 1. Native / Polyfill BarcodeDetector
                    try {
                        const detector = await this.getDetector();
                        const barcodes = await detector.detect(img);
                        if (barcodes && barcodes.length > 0) {
                            for (const b of barcodes) {
                                if (b.rawValue) {
                                    this.recordSessionCode(b.rawValue, b.format || null, 'camera');
                                    detected = true;
                                }
                            }
                        }
                    } catch (e) {}

                    // 2. ZXing MultiFormat Decoder fallback
                    if (!detected && typeof window !== 'undefined' && window.ZXing && window.ZXing.BrowserMultiFormatReader) {
                        try {
                            const reader = new window.ZXing.BrowserMultiFormatReader();
                            const res = await reader.decodeFromImageElement(img);
                            if (res && res.getText()) {
                                this.recordSessionCode(res.getText(), null, 'camera');
                                detected = true;
                            }
                        } catch (e) {}
                    }

                    // 3. High-precision server OpenCV fallback
                    if (!detected) {
                        try {
                            const formData = new FormData();
                            formData.append('token', this.sessionToken || 'direct_upload');
                            formData.append('image', file);
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const serverRes = await fetch('/api/mobile-scanner/analyze-image', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: formData,
                            });
                            const serverData = await serverRes.json();
                            if (serverData && serverData.success) {
                                if (serverData.serial) this.registerSerial = cleanBarcode(serverData.serial);
                                if (serverData.mac) this.registerMac = serverData.mac;
                                if (serverData.model) this.registerModel = serverData.model;
                                if (serverData.product_name) {
                                    this.registerProductName = serverData.product_name;
                                    this.registerName = serverData.product_name;
                                } else if (serverData.model && !this.registerName) {
                                    this.registerName = serverData.model;
                                }
                                if (serverData.product_id) this.registerProductId = String(serverData.product_id);

                                const codeToRecord = serverData.code || serverData.serial;
                                if (codeToRecord) {
                                    this.recordSessionCode(codeToRecord, null, 'camera');
                                    detected = true;
                                }
                            }
                        } catch (e) {}
                    }

                    if (detected) {
                        this.playBeep();
                        await this.resolveSessionCodes();
                        this.switchTab('register');
                    } else {
                        this.cameraError = 'Could not detect barcode clearly. Check sticker or enter S/N manually.';
                    }
                } catch (e) {
                    this.cameraError = 'Failed to decode image.';
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }
            };
            img.src = objectUrl;
        },

        /**
         * Cleanup candidate: kept unused so legacy callers do not error.
         */
        inferEquipmentName() {
            return '';
        },
    };
}
