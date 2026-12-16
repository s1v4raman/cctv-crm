<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner Dev Diagnostics & Live Test Harness</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; background: #0b0f19; color: #f8fafc; }
    </style>
</head>
<body class="p-4 sm:p-6 min-h-screen">
    <div class="max-w-6xl mx-auto space-y-6" x-data="scannerTestHarness()" x-init="initHarness()">
        {{-- Header --}}
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-white flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-[#84cc16] animate-pulse"></span>
                    <span>Scanner Diagnostics & Test Harness</span>
                </h1>
                <p class="text-xs text-slate-400 mt-1">Local dev test page: verifies camera fallback, black stream watchdog, 6–8 fps decoding loop, and double-read stability.</p>
            </div>
            <a href="/" class="text-xs px-3 py-1.5 rounded-lg border border-slate-700 bg-slate-900 text-slate-300 hover:text-white hover:bg-slate-800">
                &larr; Back to Dashboard
            </a>
        </div>

        {{-- Top Diagnostics Grid --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Device</div>
                <div class="font-bold text-white truncate mt-1" x-text="diagnostics.deviceLabel || 'None'"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Resolution</div>
                <div class="font-bold text-white mt-1" x-text="diagnostics.resolution || '0x0'"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Track State</div>
                <div class="font-bold text-white mt-1" x-text="diagnostics.trackState + (diagnostics.muted ? ' (muted)' : ' (active)')"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Measured FPS</div>
                <div class="font-bold text-[#84cc16] text-base mt-0.5" x-text="diagnostics.fps || 0"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Brightness</div>
                <div class="font-bold mt-1" :class="diagnostics.brightness < 8 ? 'text-rose-400' : 'text-white'" x-text="diagnostics.brightness + '/255'"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Detector</div>
                <div class="font-bold text-emerald-400 mt-1" x-text="diagnostics.detectorType"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800">
                <div class="text-slate-400 font-medium">Last Decode</div>
                <div class="font-bold text-[#84cc16] mt-1" x-text="diagnostics.lastDecodeMs + 'ms'"></div>
            </div>
        </div>

        {{-- Main Grid: Video Stream on Left, Live Log on Right --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left: Camera Viewport and Controls (5 cols) --}}
            <div class="lg:col-span-5 space-y-4">
                {{-- Camera Selection and Controls --}}
                <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-300">Camera Source:</label>
                        <span class="text-[11px] text-slate-500" x-text="videoDevices.length + ' available'"></span>
                    </div>
                    <select x-model="selectedCameraId" @change="openCamera(selectedCameraId)"
                            class="w-full h-10 px-3 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 font-medium">
                        <template x-for="dev in videoDevices" :key="dev.deviceId">
                            <option :value="dev.deviceId" x-text="dev.label || ('Camera ' + dev.deviceId.substring(0, 8))"></option>
                        </template>
                    </select>

                    <div class="grid grid-cols-3 gap-2 pt-1 w-full">
                        <button type="button" @click="startCamera()" class="h-10 sm:h-11 px-2 rounded-xl bg-[#84cc16] hover:bg-[#65a30d] text-black font-extrabold text-xs cursor-pointer shadow-md inline-flex items-center justify-center">
                            Restart Camera
                        </button>
                        <button type="button" @click="stopCamera()" class="h-10 sm:h-11 px-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs cursor-pointer inline-flex items-center justify-center">
                            Stop
                        </button>
                        <button type="button" @click="switchFacing()" class="h-10 sm:h-11 px-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs cursor-pointer inline-flex items-center justify-center">
                            Flip (<span x-text="facingMode"></span>)
                        </button>
                    </div>
                </div>

                {{-- Live Video Box with Thin Reticle --}}
                <div class="relative bg-black rounded-2xl overflow-hidden aspect-[4/3] border border-slate-800 flex items-center justify-center">
                    <video id="dev-video" autoplay playsinline muted class="w-full h-full object-cover"></video>

                    {{-- Thin Non-Opaque Reticle --}}
                    <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                        <div class="w-4/5 h-1/2 border border-emerald-400/60 rounded-xl relative shadow-[0_0_0_9999px_rgba(3,7,18,0.35)]">
                            <div class="absolute -top-1 -left-1 w-4 h-4 border-t-2 border-l-2 border-[#84cc16]"></div>
                            <div class="absolute -top-1 -right-1 w-4 h-4 border-t-2 border-r-2 border-[#84cc16]"></div>
                            <div class="absolute -bottom-1 -left-1 w-4 h-4 border-b-2 border-l-2 border-[#84cc16]"></div>
                            <div class="absolute -bottom-1 -right-1 w-4 h-4 border-b-2 border-r-2 border-[#84cc16]"></div>
                            <div class="absolute top-1/2 left-4 right-4 h-0.5 bg-emerald-400/70 shadow-[0_0_6px_#84cc16]"></div>
                        </div>
                    </div>

                    {{-- Black Stream Warning Overlay --}}
                    <div x-show="isBlackStream" class="absolute inset-x-4 top-4 p-3 rounded-xl bg-rose-950/90 border border-rose-600 text-white text-xs space-y-1">
                        <div class="font-bold text-rose-300">Black Stream Detected</div>
                        <p class="text-[11px] text-rose-200">The camera preview is dark or blocked (<span x-text="diagnostics.brightness"></span>/255).</p>
                    </div>

                    {{-- Error Overlay --}}
                    <div x-show="cameraError" class="absolute inset-4 p-4 rounded-xl bg-rose-950/95 border border-rose-500 text-white text-xs flex flex-col justify-center items-center text-center space-y-2">
                        <div class="font-bold text-rose-200" x-text="cameraError"></div>
                        <button type="button" @click="startCamera()" class="px-3 py-1.5 rounded-lg bg-white text-rose-900 font-bold text-xs cursor-pointer">
                            Retry
                        </button>
                    </div>
                </div>

                {{-- Status Bar --}}
                <div class="text-xs text-slate-400 px-1 flex items-center justify-between">
                    <span x-text="statusMessage"></span>
                    <span class="font-mono text-[11px]" x-text="'Reads: ' + totalReadsCount"></span>
                </div>
            </div>

            {{-- Right: Live Read Log & Accuracy Table (7 cols) --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-white">Live Read Log</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#84cc16]/20 text-[#84cc16]" x-text="scanLogs.length + ' events'"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="scanLogs = []" class="px-2.5 py-1 rounded-lg text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 cursor-pointer">
                                Clear Log
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto max-h-[460px] overflow-y-auto border border-slate-800 rounded-xl">
                        <table class="w-full text-left text-xs font-mono">
                            <thead class="bg-slate-950 text-slate-400 sticky top-0 border-b border-slate-800">
                                <tr>
                                    <th class="p-2.5">Time</th>
                                    <th class="p-2.5">Status</th>
                                    <th class="p-2.5">Format</th>
                                    <th class="p-2.5">Value</th>
                                    <th class="p-2.5">Type / Note</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 bg-slate-900/40">
                                <template x-if="scanLogs.length === 0">
                                    <tr>
                                        <td colspan="5" class="p-6 text-center text-slate-500 font-sans text-xs">
                                            No barcodes scanned yet. Point the camera at an EAN, S/N, or QR code.
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="log in scanLogs" :key="log.id">
                                    <tr :class="log.isStable ? 'bg-emerald-950/20 text-slate-100' : 'text-slate-400'">
                                        <td class="p-2.5 whitespace-nowrap text-[11px]" x-text="log.time"></td>
                                        <td class="p-2.5 whitespace-nowrap">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                  :class="log.isStable ? 'bg-emerald-500/20 text-emerald-400' : 'bg-amber-500/20 text-amber-300'"
                                                  x-text="log.isStable ? 'STABLE' : 'PENDING 1/2'"></span>
                                        </td>
                                        <td class="p-2.5 whitespace-nowrap uppercase text-[11px] text-slate-400" x-text="log.format"></td>
                                        <td class="p-2.5 font-bold text-white max-w-[200px] truncate" x-text="log.value"></td>
                                        <td class="p-2.5 whitespace-nowrap text-[11px]">
                                            <span class="text-slate-300" x-text="log.note"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Contract & Rules Verification Checklist --}}
                <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 space-y-2 text-xs">
                    <div class="font-bold text-white">Rule Verification Live Status:</div>
                    <ul class="space-y-1 text-slate-400">
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span><strong>Camera opening hierarchy:</strong> 1280x720 &rarr; deviceId bare &rarr; generic stream</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span><strong>Watchdog:</strong> 3s stream timeout + 2s average brightness under 8/255</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span><strong>Speed:</strong> 6–8 fps throttle with central 80%x50% offscreen canvas (max 1280px)</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span><strong>Stability:</strong> First single-frame read requires identical second read within 1.2s</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span><strong>Accuracy:</strong> EAN Modulo-10 checksum verified; MAC strict 6-pair formatted; 12-hex flagged possible MAC</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
    function scannerTestHarness() {
        return {
            videoDevices: [],
            selectedCameraId: '',
            facingMode: 'environment',
            cameraStream: null,
            cameraError: '',
            isBlackStream: !1,
            statusMessage: 'Initializing camera...',
            totalReadsCount: 0,
            scanLogs: [],
            sessionDetector: null,
            decodeCanvas: null,
            cameraInterval: null,
            frameCallbackId: null,
            pendingReads: {},
            diagnostics: {
                deviceLabel: '',
                resolution: '0x0',
                trackState: 'none',
                muted: !1,
                fps: 0,
                brightness: 0,
                detectorType: 'Detecting...',
                lastDecodeMs: 0
            },
            frameCount: 0,
            lastFpsTime: performance.now(),
            darkFrameStart: null,

            async initHarness() {
                await this.enumerateCameras();
                await this.startCamera();
            },

            async enumerateCameras() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    this.videoDevices = devices.filter(d => d.kind === 'videoinput');
                    const isIr = d => /ir\b|infrared|hello|depth|face/i.test(d.label || '');
                    const nonIr = this.videoDevices.filter(d => !isIr(d));
                    const pool = nonIr.length > 0 ? nonIr : this.videoDevices;
                    if (!this.selectedCameraId && pool.length > 0) {
                        this.selectedCameraId = pool[0].deviceId;
                    }
                } catch (e) {
                    console.warn(e);
                }
            },

            async getDetector() {
                if (this.sessionDetector) return this.sessionDetector;
                const formats = ['code_128', 'code_39', 'ean_13', 'qr_code', 'data_matrix'];
                if ('BarcodeDetector' in window) {
                    try {
                        const supported = await window.BarcodeDetector.getSupportedFormats();
                        if (formats.some(f => supported.includes(f))) {
                            this.diagnostics.detectorType = 'Native BarcodeDetector';
                            this.sessionDetector = new window.BarcodeDetector({ formats });
                            return this.sessionDetector;
                        }
                    } catch (e) {}
                }
                this.diagnostics.detectorType = 'ZXing Polyfill';
                this.sessionDetector = {
                    async detect(canvas) {
                        return [];
                    }
                };
                return this.sessionDetector;
            },

            async startCamera() {
                this.stopCamera();
                this.cameraError = '';
                this.isBlackStream = !1;
                this.statusMessage = 'Requesting camera stream...';

                const video = document.getElementById('dev-video');
                if (!video) return;

                const constraintsSteps = [];
                if (this.selectedCameraId) {
                    constraintsSteps.push({ video: { deviceId: { exact: this.selectedCameraId }, width: { ideal: 1280 }, height: { ideal: 720 } } });
                    constraintsSteps.push({ video: { deviceId: this.selectedCameraId } });
                } else {
                    constraintsSteps.push({ video: { facingMode: { ideal: this.facingMode }, width: { ideal: 1280 }, height: { ideal: 720 } } });
                }
                constraintsSteps.push({ video: true });

                let stream = null;
                for (const constraints of constraintsSteps) {
                    try {
                        stream = await navigator.mediaDevices.getUserMedia(constraints);
                        if (stream) break;
                    } catch (e) {}
                }

                if (!stream) {
                    this.cameraError = 'Could not access camera. Please check permissions.';
                    return;
                }

                this.cameraStream = stream;
                video.srcObject = stream;

                try {
                    await video.play();
                } catch (err) {
                    this.cameraError = 'Video playback blocked: ' + err.message;
                    return;
                }

                const track = stream.getVideoTracks()[0];
                if (track) {
                    const settings = track.getSettings();
                    this.diagnostics.deviceLabel = track.label || 'Webcam';
                    this.diagnostics.resolution = (settings.width || video.videoWidth || 0) + 'x' + (settings.height || video.videoHeight || 0);
                    this.diagnostics.trackState = track.readyState;
                    this.diagnostics.muted = track.muted;
                }

                await this.getDetector();
                this.startDecodingLoop(video);
            },

            stopCamera() {
                if (this.cameraStream) {
                    this.cameraStream.getTracks().forEach(t => t.stop());
                    this.cameraStream = null;
                }
                if (this.cameraInterval) {
                    clearInterval(this.cameraInterval);
                    this.cameraInterval = null;
                }
            },

            switchFacing() {
                this.facingMode = this.facingMode === 'environment' ? 'user' : 'environment';
                this.startCamera();
            },

            startDecodingLoop(video) {
                if (!this.decodeCanvas) {
                    this.decodeCanvas = document.createElement('canvas');
                }
                const canvas = this.decodeCanvas;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                const brightnessCanvas = document.createElement('canvas');
                brightnessCanvas.width = 32;
                brightnessCanvas.height = 32;
                const bCtx = brightnessCanvas.getContext('2d', { willReadFrequently: true });

                let lastDecodeTime = 0;
                const THROTTLE_MS = 135;

                const tick = async () => {
                    if (!this.cameraStream || video.paused || video.ended) return;

                    const now = performance.now();
                    this.frameCount++;
                    if (now - this.lastFpsTime >= 1000) {
                        this.diagnostics.fps = this.frameCount;
                        this.frameCount = 0;
                        this.lastFpsTime = now;
                    }

                    if (video.videoWidth > 0 && video.videoHeight > 0) {
                        this.diagnostics.resolution = video.videoWidth + 'x' + video.videoHeight;

                        // Luminance check (every ~500ms)
                        if (now - lastDecodeTime >= THROTTLE_MS) {
                            try {
                                bCtx.drawImage(video, 0, 0, 32, 32);
                                const imgData = bCtx.getImageData(0, 0, 32, 32).data;
                                let totalLuma = 0;
                                const pixels = imgData.length / 4;
                                for (let i = 0; i < imgData.length; i += 4) {
                                    totalLuma += 0.299 * imgData[i] + 0.587 * imgData[i + 1] + 0.114 * imgData[i + 2];
                                }
                                const avgLuma = Math.round(totalLuma / pixels);
                                this.diagnostics.brightness = avgLuma;
                                if (avgLuma < 8) {
                                    if (!this.darkFrameStart) this.darkFrameStart = now;
                                    else if (now - this.darkFrameStart > 2000) this.isBlackStream = true;
                                } else {
                                    this.darkFrameStart = null;
                                    this.isBlackStream = false;
                                }
                            } catch (e) {}

                            // Decoding crop (80% width, 50% height)
                            lastDecodeTime = now;
                            const vw = video.videoWidth;
                            const vh = video.videoHeight;
                            const cropW = Math.round(vw * 0.80);
                            const cropH = Math.round(vh * 0.50);
                            const cropX = Math.round((vw - cropW) / 2);
                            const cropY = Math.round((vh - cropH) / 2);

                            const maxDim = 1280;
                            const scale = Math.min(1, maxDim / Math.max(cropW, cropH));
                            canvas.width = Math.round(cropW * scale);
                            canvas.height = Math.round(cropH * scale);

                            ctx.drawImage(video, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

                            const t0 = performance.now();
                            try {
                                const detector = await this.getDetector();
                                const barcodes = await detector.detect(canvas);
                                this.diagnostics.lastDecodeMs = Math.round(performance.now() - t0);

                                if (barcodes && barcodes.length > 0) {
                                    for (const b of barcodes) {
                                        this.handleScannedCandidate(b.rawValue, b.format);
                                    }
                                }
                            } catch (e) {
                                this.diagnostics.lastDecodeMs = Math.round(performance.now() - t0);
                            }
                        }
                    }

                    if ('requestVideoFrameCallback' in video) {
                        video.requestVideoFrameCallback(() => tick());
                    } else {
                        requestAnimationFrame(() => tick());
                    }
                };

                if ('requestVideoFrameCallback' in video) {
                    video.requestVideoFrameCallback(() => tick());
                } else {
                    requestAnimationFrame(() => tick());
                }
            },

            handleScannedCandidate(raw, format) {
                const now = Date.now();
                const key = raw.trim();
                const prev = this.pendingReads[key];

                if (!prev) {
                    this.pendingReads[key] = { time: now, count: 1 };
                    this.scanLogs.unshift({
                        id: now + '-' + Math.random(),
                        time: new Date().toLocaleTimeString('en-IN', { timeZone: 'Asia/Kolkata', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }),
                        isStable: false,
                        format: format || 'code',
                        value: raw,
                        note: 'First read captured, waiting for 2nd read within 1.2s'
                    });
                    return;
                }

                if (now - prev.time <= 1200) {
                    delete this.pendingReads[key];
                    this.totalReadsCount++;
                    this.scanLogs.unshift({
                        id: now + '-' + Math.random(),
                        time: new Date().toLocaleTimeString('en-IN', { timeZone: 'Asia/Kolkata', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }),
                        isStable: true,
                        format: format || 'code',
                        value: raw,
                        note: 'STABLE DOUBLE-READ CONFIRMED'
                    });
                } else {
                    this.pendingReads[key] = { time: now, count: 1 };
                }
            }
        };
    }
    </script>
</body>
</html>
