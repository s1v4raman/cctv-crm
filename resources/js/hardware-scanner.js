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
        if (/^(?:DS-|iDS-|IDS-|HWI-|HWD-|CP-|DH-|IPC-|UNV-|CS-|EZ-|VIGI|TAPO|TC-|NVR|DVR|XVR|DHI-)/i.test(s)) return true;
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

export default function hardwareScannerModalComponent(config = {}) {
    const detectIsMobile = () => (
        window.innerWidth < 768 ||
        /Android|iPhone|iPad|iPod|webOS|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)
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
        recentReadMap: {},
        scanSource: 'manual',
        useDirectCamera: detectIsMobile(),
        facingMode: 'environment',
        videoDevices: [],
        selectedCameraId: '',
        singleScanAutoStop: false,
        mobileStream: null,
        videoTrack: null,
        torchSupported: false,
        torchOn: false,
        cameraError: '',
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
        registerMac: '',
        possibleMacs: [],
        registerProductId: '',
        registerEan: '',
        registerRawScan: '',
        installationJobId: '',
        learnAliasToken: '',
        learnAliasType: 'model_code',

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

        openModal(tab = 'auto', context = {}) {
            this.isOpen = true;
            this.saveError = '';
            this.saveSuccess = '';
            this.checkDevice();
            this.useDirectCamera = this.isMobile;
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
                    if (this.isMobile || this.useDirectCamera) {
                        this.startMobileCamera(false);
                    } else {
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
            if (detected.length === 0 && typeof ZXing !== 'undefined') {
                try {
                    const reader = new ZXing.BrowserMultiFormatReader();
                    const result = await reader.decodeFromCanvas(this.decodeCanvas);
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
            this.useDirectCamera = true;
            this.singleScanAutoStop = false;
            this.$nextTick(() => this.startMobileCamera(true));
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
            this.registerSerial = cleanBarcode(data.serial || data.serial_number || this.serialCandidates[0] || '');
            this.registerMac = data.mac || data.mac_address || '';
            this.possibleMacs = Array.isArray(data.possible_mac) ? data.possible_mac : [];
            this.registerEan = data.ean || '';
            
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
                this.registerName = data.equipment_name || '';
                this.registerProductId = data.product_id ? String(data.product_id) : '';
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
            if (this.registerSerial && this.registerMac) {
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
                        }
                        await this.resolveSessionCodes();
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
            this.registerProductId = '';
            this.registerRawScan = '';
            this.learnAliasToken = '';
            this.lookupInput = '';
            this.gunInput = '';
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

        async uploadImage(event) {
            const file = event.target.files[0];
            if (!file) return;
            event.target.value = '';

            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
            img.onload = async () => {
                try {
                    const detector = await this.getDetector();
                    const barcodes = await detector.detect(img);
                    if (barcodes && barcodes.length > 0) {
                        for (const b of barcodes) {
                            if (b.rawValue) {
                                this.recordSessionCode(b.rawValue, b.format || null, 'camera');
                            }
                        }
                        await this.resolveSessionCodes();
                    } else {
                        this.cameraError = 'Could not detect barcode clearly. Try again.';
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
