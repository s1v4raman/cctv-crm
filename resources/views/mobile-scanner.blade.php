<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F1F5F9] text-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ url('/manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    <meta name="theme-color" content="#0F2952">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PrecisionField">
    <title>Mobile Barcode & Asset Scanner | Precision CCTV CRM</title>

    <!-- Compiled Tailwind (standalone.css) -->
    @vite(['resources/css/standalone.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <!-- Local Offline Barcode Decoding Engine (ZXing MultiFormat) for Mobile Web -->
    <script src="{{ asset('vendor/zxing/zxing.min.js') }}"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        @keyframes laserSweep {
            0% { top: 15%; opacity: 0.35; }
            50% { top: 82%; opacity: 0.95; }
            100% { top: 15%; opacity: 0.35; }
        }
        .laser-sweep-line {
            animation: laserSweep 2s infinite ease-in-out;
        }
        /* Light-theme overrides for JS-rendered recent scan items */
        #recentScansList > div {
            background-color: #FFFFFF !important;
            border-color: #E2E8F0 !important;
        }
        #recentScansList > div span.text-cyan-400 {
            color: #0F2952 !important;
        }
        #recentScansList > div span.text-slate-400 {
            color: #64748B !important;
        }
        #recentScansList > div button {
            background-color: #E8F1FD !important;
            color: #1453B8 !important;
        }
        #recentScansList > div button:hover {
            background-color: #1453B8 !important;
            color: #FFFFFF !important;
        }
    </style>
</head>
<body class="min-h-full flex flex-col bg-[#F1F5F9] text-slate-900 overflow-x-hidden select-none">

    <!-- Hidden Fallback Camera File Input (Used strictly inside In-App Label Cropper when getUserMedia is unavailable on plain HTTP) -->
    <input type="file" id="mobileCameraInput" accept="image/*" class="hidden" onchange="handleInAppCropperUpload(event)">

    <!-- Full-Screen In-App Hardware Label Camera Viewfinder (Never Leaves Web App) -->
    <div id="inAppViewfinder" class="fixed inset-0 z-50 bg-black hidden flex-col justify-between overflow-hidden select-none">
        <!-- Top Bar Overlay -->
        <div class="relative z-20 flex items-center justify-between p-4 bg-gradient-to-b from-black/90 via-black/50 to-transparent">
            <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-xs font-bold text-white tracking-wide uppercase">CCTV Label Scanner</span>
            </div>
            <div class="flex items-center space-x-2">
                <!-- Torch Button -->
                <button type="button" id="viewfinderTorchBtn" onclick="toggleViewfinderTorch()" class="p-2 rounded-xl bg-slate-800/80 text-yellow-400 border border-slate-700 text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg> <span id="torchLabel">Flash</span>
                </button>
                <!-- Close Button -->
                <button type="button" onclick="closeInAppViewfinder()" class="p-2 rounded-xl bg-slate-800/80 text-slate-300 border border-slate-700 text-sm font-bold w-9 h-9 flex items-center justify-center cursor-pointer">
                    ✕
                </button>
            </div>
        </div>

        <!-- Center Framing Area with Label Mask -->
        <div class="relative flex-1 flex items-center justify-center overflow-hidden">
            <!-- Live Video Feed -->
            <video id="viewfinderVideo" playsinline autoplay muted class="absolute inset-0 w-full h-full object-cover"></video>

            <!-- Framing Reticle Box: Strictly Hardware Barcode Label Aspect Ratio (2.8:1) -->
            <div id="viewfinderReticle" class="relative z-10 w-[88vw] max-w-[360px] h-[130px] rounded-xl border border-emerald-400/80 shadow-[0_0_0_9999px_rgba(3,7,18,0.78)] flex flex-col justify-between p-2.5 pointer-events-none">
                <!-- Top Corners -->
                <div class="flex justify-between w-full">
                    <div class="w-6 h-6 border-t-4 border-l-4 border-emerald-400 rounded-tl-lg shadow-[0_0_8px_#10b981]"></div>
                    <div class="w-6 h-6 border-t-4 border-r-4 border-emerald-400 rounded-tr-lg shadow-[0_0_8px_#10b981]"></div>
                </div>

                <!-- Active Laser Sweep Line -->
                <div class="laser-sweep-line absolute left-2 right-2 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_12px_#34d399]"></div>

                <!-- Guidance Label -->
                <div class="self-center text-center">
                    <span class="px-3 py-1 rounded-full bg-emerald-950/90 border border-emerald-500/70 text-[11px] font-bold text-emerald-300 uppercase tracking-wider shadow-md inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                        Align Hardware Barcode Label Inside Box
                    </span>
                </div>

                <!-- Bottom Corners -->
                <div class="flex justify-between w-full">
                    <div class="w-6 h-6 border-b-4 border-l-4 border-emerald-400 rounded-bl-lg shadow-[0_0_8px_#10b981]"></div>
                    <div class="w-6 h-6 border-b-4 border-r-4 border-emerald-400 rounded-br-lg shadow-[0_0_8px_#10b981]"></div>
                </div>
            </div>
        </div>

        <!-- Bottom Controls Bar -->
        <div class="relative z-20 p-5 bg-gradient-to-t from-black/95 via-black/70 to-transparent flex flex-col items-center space-y-2">
            <div id="viewfinderStatusText" class="text-xs font-semibold text-emerald-400 text-center">
                Center barcode sticker inside frame
            </div>

            <!-- Shutter Button: Snaps Strictly the Label Area -->
            <button type="button" onclick="snapLabelFromViewfinder()"
                    class="w-20 h-20 rounded-full border-4 border-emerald-400 bg-white/20 active:bg-emerald-500 flex items-center justify-center shadow-[0_0_20px_rgba(16,185,129,0.5)] active:scale-95 transition-all cursor-pointer"
                    aria-label="Capture Label Photo">
                <div class="w-14 h-14 rounded-full bg-emerald-500 flex items-center justify-center text-white shadow-inner">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </button>
            <span class="text-[11px] text-slate-300 font-semibold">Tap to Snap Label Size Only</span>
        </div>
    </div>

    <!-- In-App Interactive Label & Barcode Cropper (Select particular place, drag to S/N, MAC or QR code) -->
    <div id="inAppCropperModal" class="fixed inset-0 z-50 bg-[#F1F5F9] hidden flex-col justify-between overflow-hidden select-none">
        <!-- Top Deep Navy Header -->
        <div class="relative z-20 flex items-center justify-between px-4 py-3 bg-[#0F2952] shadow-sm">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center text-white shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[15px] font-bold text-white tracking-tight block leading-tight">
                        Target Barcode / QR Code
                    </span>
                    <p class="text-[11px] text-blue-100/80 truncate mt-0.5">Tap anywhere or drag box over S/N, MAC, or QR code</p>
                </div>
            </div>
            <button type="button" onclick="closeInAppCropper()" class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/15 text-sm font-bold w-9 h-9 flex items-center justify-center cursor-pointer transition shrink-0">
                ✕
            </button>
        </div>

        <!-- Quick Target Presets Toolbar (4-column grid, fits cleanly without horizontal clipping) -->
        <div class="relative z-20 grid grid-cols-2 sm:grid-cols-4 gap-2 px-3 py-2.5 bg-white border-b border-[#E2E8F0]">
            <button type="button" onclick="rotateCropperImage(90)"
                    class="py-2 px-1.5 rounded-xl bg-[#E8F1FD] hover:bg-[#D7E7FB] text-[#1453B8] border border-[#CFE0FA] font-bold text-[11px] flex flex-col items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                <svg class="w-4 h-4 text-[#1453B8] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span class="leading-tight text-center">Rotate 90°</span>
            </button>
            <button type="button" onclick="setCropperPreset('barcode')"
                    class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] flex flex-col items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10M8 7v10M12 7v10M16 7v10M20 7v10"/></svg>
                <span class="leading-tight text-center">Barcode Box</span>
            </button>
            <button type="button" onclick="setCropperPreset('qr')"
                    class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] flex flex-col items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span class="leading-tight text-center">QR Code Box</span>
            </button>
            <button type="button" onclick="setCropperPreset('reset')"
                    class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] flex flex-col items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                <span class="leading-tight text-center">Center</span>
            </button>
        </div>

        <!-- Draggable Interactive Stage -->
        <div id="cropperStage" class="relative flex-1 w-full h-full overflow-hidden flex items-center justify-center p-2 select-none touch-none bg-[#1D1B18]">
            <img id="cropperSourceImg" class="max-w-full max-h-full object-contain pointer-events-auto" alt="Label Preview" onload="initInteractiveCropper()">

            <!-- Draggable & Resizable Target Frame Box -->
            <div id="cropperReticle"
                 class="absolute z-10 rounded-xl border-2 border-white/85 shadow-[0_0_0_9999px_rgba(15,23,42,0.72)] flex flex-col justify-between p-1.5 cursor-move touch-none select-none transition-shadow"
                 style="width: 270px; height: 100px; left: 50%; top: 50%; transform: translate(-50%, -50%);">

                <!-- Corner Resize Handles (Top-Left, Top-Right) -->
                <div class="cropper-handle tl absolute -top-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                    <div class="w-5 h-5 border-t-[3.5px] border-l-[3.5px] border-white rounded-tl-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                </div>
                <div class="cropper-handle tr absolute -top-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                    <div class="w-5 h-5 border-t-[3.5px] border-r-[3.5px] border-white rounded-tr-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                </div>

                <!-- Laser Guide Line -->
                <div class="laser-sweep-line absolute left-2 right-2 h-[1.5px] bg-gradient-to-r from-transparent via-white/90 to-transparent shadow-[0_0_8px_rgba(255,255,255,0.75)] pointer-events-none"></div>

                <!-- Guidance Badge inside Reticle -->
                <div class="self-center text-center pointer-events-none -mt-3">
                    <span class="px-3 py-1 rounded-full bg-[#1453B8] border border-white/25 text-[10px] font-bold text-white uppercase tracking-wider shadow-md inline-flex items-center gap-1.5">
                        <svg class="w-3 h-3 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"/></svg>
                        <span>Move Box to S/N Barcode or QR</span>
                    </span>
                </div>

                <!-- Corner Resize Handles (Bottom-Left, Bottom-Right) -->
                <div class="cropper-handle bl absolute -bottom-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                    <div class="w-5 h-5 border-b-[3.5px] border-l-[3.5px] border-white rounded-bl-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                </div>
                <div class="cropper-handle br absolute -bottom-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                    <div class="w-5 h-5 border-b-[3.5px] border-r-[3.5px] border-white rounded-br-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                </div>
            </div>
        </div>

        <!-- Bottom Scan Trigger Bar -->
        <div class="relative z-20 p-3.5 bg-white border-t border-[#E2E8F0] flex flex-col space-y-2.5">
            <button type="button" onclick="confirmCroppedLabelScan()"
                    class="w-full min-h-[48px] py-3 px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white rounded-xl text-sm font-bold shadow-sm flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98] transition">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Scan Framed Barcode / QR</span>
            </button>
            <div class="px-3 py-2 rounded-xl bg-[#E8F1FD] border border-[#CFE0FA] flex items-center gap-2.5">
                <div class="w-5 h-5 rounded-full bg-[#1453B8] text-white flex items-center justify-center text-[11px] font-bold shrink-0">i</div>
                <p class="text-[11px] text-[#0F2952] leading-snug">
                    Move box over the S/N barcode, MAC or QR code to read its exact value.
                </p>
            </div>
        </div>

        <!-- Bottom Navy Footer -->
        <div class="bg-[#0F2952] px-4 py-2 text-center text-[11px] text-blue-100/90">
            Connected to CCTV CRM ERP • Instant Sync
        </div>
    </div>

    <!-- Top App Bar -->
    <header class="bg-[#0F2952] px-4 py-3 sticky top-0 z-40 flex items-center justify-between shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-9 h-9 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center text-white shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m3-8v8m3-8v8m4-8v8"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h1 class="text-[15px] font-bold tracking-tight text-white leading-tight flex items-center gap-1.5">
                    <span>Mobile Barcode Scanner</span>
                </h1>
                <p class="text-[11px] text-blue-100/80 font-mono truncate max-w-[195px] flex items-center gap-1.5 mt-0.5">
                    <span>Session: <span class="text-white font-semibold">{{ $token }}</span></span>
                </p>
            </div>
        </div>

        <div class="flex items-center space-x-2 shrink-0">
            <span id="connectionBadge" class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span>Laptop Linked</span>
            </span>
        </div>
    </header>

    <!-- Main Scanner Interface -->
    <main class="flex-grow flex flex-col p-3.5 max-w-md mx-auto w-full bg-white shadow-sm">

        @if(!empty($pairingError))
            <div class="my-6 p-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-center space-y-2.5">
                <div class="text-2xl">🔒</div>
                <h2 class="text-sm font-bold text-rose-950">Pairing Session Unavailable</h2>
                <p class="text-xs text-rose-700">{{ $pairingError }}</p>
            </div>
        @else

        <!-- Segmented Tab Bar (Scan Barcode | Enter Manually) -->
        <div class="grid grid-cols-2 rounded-xl overflow-hidden border border-[#E2E8F0] bg-[#F3F5F9] p-0.5 mb-3.5">
            <button type="button" onclick="triggerMobileCameraSnap()"
                    class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg bg-[#1453B8] text-white text-xs font-bold shadow-xs cursor-pointer active:scale-[0.99] transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                </svg>
                <span>Scan Barcode</span>
            </button>
            <button type="button" onclick="openManualEntryPrompt()"
                    class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg text-[#0F2952] hover:bg-white/70 text-xs font-bold cursor-pointer active:scale-[0.99] transition">
                <svg class="w-4 h-4 shrink-0 text-[#0F2952]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 014.5 3.75h15A2.25 2.25 0 0121.75 6v3.776"/>
                </svg>
                <span>Enter Manually</span>
            </button>
        </div>

        <!-- Camera Viewport Card -->
        <div id="scannerViewportCard" onclick="triggerMobileCameraSnap()"
             class="relative w-full aspect-[4/3] rounded-xl bg-[#1D1B18] overflow-hidden border border-slate-300 shadow-sm flex items-center justify-center cursor-pointer select-none transition-all">

            <!-- Snapshot Preview Image (shows photo immediately upon capture) -->
            <img id="scannerImagePreview" class="hidden w-full h-full object-contain bg-black" alt="Captured Barcode">

            <!-- Framing Reticle Overlay with Subtle Laser Line -->
            <div id="reticleOverlay" class="absolute inset-0 pointer-events-none flex items-center justify-center p-5">
                <div class="relative w-full h-full rounded-lg flex flex-col justify-between p-2 overflow-hidden">

                    <!-- Top Corners -->
                    <div class="flex justify-between w-full">
                        <div class="w-7 h-7 border-t-[3px] border-l-[3px] border-white rounded-tl-md"></div>
                        <div class="w-7 h-7 border-t-[3px] border-r-[3px] border-white rounded-tr-md"></div>
                    </div>

                    <!-- Scanning Laser Sweep Line -->
                    <div class="laser-sweep-line absolute left-3 right-3 h-[1.5px] bg-gradient-to-r from-transparent via-white/85 to-transparent shadow-[0_0_8px_rgba(255,255,255,0.65)]"></div>

                    <!-- Center Prompt Icon -->
                    <div id="centerTapIcon" class="self-center flex flex-col items-center justify-center pointer-events-none text-center px-4">
                        <svg class="w-10 h-10 text-white/95 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                        </svg>
                        <span class="text-xs font-medium text-white/95 leading-snug">Point your camera at the<br>barcode label</span>
                    </div>

                    <!-- Bottom Corners -->
                    <div class="flex justify-between w-full">
                        <div class="w-7 h-7 border-b-[3px] border-l-[3px] border-white rounded-bl-md"></div>
                        <div class="w-7 h-7 border-b-[3px] border-r-[3px] border-white rounded-br-md"></div>
                    </div>
                </div>
            </div>

            <!-- Live Status Ribbon in Camera Viewport -->
            <div id="scannerStatusPill" class="absolute bottom-2.5 left-3 right-3 text-center text-[11px] font-medium px-3 py-1 rounded-full bg-black/65 backdrop-blur-sm text-white/95 z-20 truncate">
                Tap box or button below to snap CCTV Barcode / S/N sticker...
            </div>
        </div>

        <!-- Soft Blue Info Banner -->
        <div class="mt-3 px-3.5 py-2.5 rounded-xl bg-[#E8F1FD] border border-[#CFE0FA] flex items-center gap-3">
            <div class="w-6 h-6 rounded-full bg-[#1453B8] text-white flex items-center justify-center text-xs font-bold shrink-0">i</div>
            <div class="text-xs text-[#0F2952] leading-snug">
                <span class="font-bold">Scanning for: {{ $label }}.</span>
                <span class="text-slate-600"> Make sure the barcode is clearly visible within the frame.</span>
            </div>
        </div>

        <!-- Verified Structured Scan Result Card (S/N, MAC, Model, Product Name) -->
        <div id="scanResultCard" class="hidden my-3.5 space-y-3 text-left">
            <!-- Green Success Banner -->
            <div class="px-3.5 py-2.5 rounded-xl bg-[#DCFCE7] border border-[#BBF7D0] flex items-center gap-3">
                <div class="w-7 h-7 rounded-full bg-[#16A34A] text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-[#166534] leading-tight">Transmitted to Laptop!</h3>
                    <p class="text-[11px] text-[#15803D] mt-0.5">Barcode data retrieved &amp; synced successfully.</p>
                </div>
            </div>

            <!-- Product Information Table Card -->
            <div class="rounded-xl border border-[#E2E8F0] bg-white overflow-hidden shadow-xs">
                <div class="bg-[#0F2952] px-3.5 py-2.5 flex items-center gap-2 text-white">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                    </svg>
                    <h4 class="text-xs font-bold tracking-wide">Product Information</h4>
                </div>

                <div class="divide-y divide-[#E2E8F0] text-xs">
                    <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2.5">
                        <span class="text-slate-600 font-medium">Product Name</span>
                        <span id="resProductName" class="font-bold text-slate-900 truncate">---</span>
                    </div>
                    <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2.5">
                        <span class="text-slate-600 font-medium">Model Number</span>
                        <span id="resModel" class="font-mono font-bold text-slate-900 truncate">---</span>
                    </div>
                    <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2.5">
                        <span class="text-slate-600 font-medium">Brand</span>
                        <span id="resBrand" class="font-bold text-slate-900 truncate">---</span>
                    </div>
                    <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2.5">
                        <span class="text-slate-600 font-medium">Serial Number (S/N)</span>
                        <span id="resSerial" class="font-mono font-bold text-slate-900 truncate">---</span>
                    </div>
                    <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2.5">
                        <span class="text-slate-600 font-medium">MAC Address</span>
                        <span id="resMac" class="font-mono font-bold text-slate-900 truncate">---</span>
                    </div>
                </div>
            </div>

            <button type="button" onclick="resumeScanning()"
                    class="w-full min-h-[48px] py-2.5 px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white rounded-xl text-sm font-bold shadow-sm cursor-pointer active:scale-[0.98] transition flex items-center justify-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2"/>
                </svg>
                <span>Scan Next</span>
            </button>
        </div>

        <!-- In-App Manual Entry & Scanner Assistant Card -->
        <div id="manualAssistantCard" class="hidden my-3 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-left space-y-2.5 shadow-xs">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span class="text-amber-500 text-sm">⚠️</span>
                    <span class="text-xs font-bold text-slate-900">Barcode not detected clearly</span>
                </div>
                <button type="button" onclick="triggerMobileCameraSnap()" class="text-[11px] text-[#1453B8] font-bold hover:underline cursor-pointer">
                    Re-take Photo
                </button>
            </div>
            <p class="text-[11px] text-slate-600">
                You can re-take closer to the barcode sticker, or type the S/N or MAC below to transmit instantly:
            </p>
            <div class="flex items-center gap-1.5">
                <input type="text" id="manualSnInput" placeholder="Enter S/N, MAC, or Model"
                       onkeydown="if(event.key === 'Enter') submitManualCodeFromCard()"
                       class="flex-1 text-xs rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-slate-900 focus:outline-none focus:border-[#1453B8] uppercase">
                <button type="button" onclick="submitManualCodeFromCard()"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold bg-[#1453B8] hover:bg-[#0F4398] text-white shadow-xs cursor-pointer transition shrink-0">
                    Send
                </button>
            </div>
        </div>

        <!-- Primary Camera Control Bar -->
        <div class="space-y-2 mt-3">
            <!-- Big Snapshot Trigger Button -->
            <button type="button" onclick="triggerMobileCameraSnap()"
                    class="btn-touch-primary w-full flex items-center justify-center space-x-2 min-h-[52px] py-3 px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white rounded-xl text-[15px] font-bold shadow-sm cursor-pointer active:scale-[0.98] transition-all">
                <svg class="w-5 h-5 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z"/></svg>
                <span>Scan Label</span>
            </button>

            <div class="grid grid-cols-2 gap-2">
                <!-- Label Viewfinder -->
                <button type="button" onclick="triggerMobileCameraSnap()"
                        class="btn-touch-outline flex items-center justify-center space-x-1.5 min-h-[44px] py-2 px-3 bg-white hover:bg-slate-50 text-[#0F2952] rounded-xl text-xs font-bold border border-[#CBD5E1] cursor-pointer active:scale-[0.98] transition-all">
                    <svg class="w-4 h-4 text-[#1453B8] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                    <span>Label Viewfinder</span>
                </button>

                <!-- Type serial number -->
                <button type="button" onclick="openManualEntryPrompt()"
                        class="btn-touch-outline flex items-center justify-center space-x-1.5 min-h-[44px] py-2 px-3 bg-white hover:bg-slate-50 text-[#0F2952] rounded-xl text-xs font-bold border border-[#CBD5E1] cursor-pointer active:scale-[0.98] transition-all">
                    <svg class="w-4 h-4 text-[#1453B8] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 014.5 3.75h15A2.25 2.25 0 0121.75 6v3.776"/></svg>
                    <span>Type serial number</span>
                </button>
            </div>
        </div>

        <!-- Recent Scans & Supported Card -->
        <div class="mt-3.5 p-3 rounded-xl bg-[#F3F5F9] border border-[#E2E8F0] flex-grow flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-[11px] font-bold text-[#0F2952] uppercase tracking-wider">Recent Scans This Session</h3>
                    <span class="text-[11px] text-slate-500 font-mono font-semibold" id="scanCountBadge">0 items</span>
                </div>

                <div id="recentScansList" class="space-y-2 max-h-44 overflow-y-auto pr-1">
                    <div id="emptyScansNotice" class="text-center py-3 text-xs text-slate-500">
                        No barcodes scanned yet. Tap button above to snap photo of barcode sticker.
                    </div>
                </div>
            </div>

            <div class="mt-3 pt-2.5 border-t border-[#E2E8F0] flex items-center justify-center gap-4 text-[10px] font-semibold text-slate-500">
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#0F2952]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/></svg>
                    Mobile
                </span>
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#0F2952]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
                    Desktop
                </span>
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#0F2952]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7v10M8 7v10M12 7v10M16 7v10M20 7v10"/></svg>
                    1D / 2D Barcode
                </span>
            </div>
        </div>

        @endif

    </main>

    <!-- Bottom Instructions Footer -->
    <footer class="bg-[#0F2952] px-4 py-2.5 text-center text-[11px] text-blue-100/90 max-w-md mx-auto w-full">
        Connected to CCTV CRM ERP • Scanning automatically fills your workstation screen.
    </footer>

    <!-- Interactive Script for Camera & Sync -->
    <script>
        const SESSION_TOKEN = @json($token);
        const TARGET_NAME = @json($target);
        let recentScans = [];

        document.addEventListener('DOMContentLoaded', () => {
            sendHeartbeat();
            setInterval(sendHeartbeat, 15000);
        });

        function playBeep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1760, ctx.currentTime);
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.15);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.15);
            } catch (e) {}
        }

        let activeMediaStream = null;
        let activeVideoTrack = null;
        let isTorchOn = false;
        let currentCropperImage = null;

        async function triggerMobileCameraSnap() {
            // Open native "Select an image" (Camera | Browse) picker -> Target Barcode / QR Code cropper
            const input = document.getElementById('mobileCameraInput');
            if (input) {
                input.value = '';
                input.click();
            }
        }

        async function startInAppViewfinder() {
            const modal = document.getElementById('inAppViewfinder');
            const video = document.getElementById('viewfinderVideo');
            if (!modal || !video) return;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 }
                    },
                    audio: false
                });
                activeMediaStream = stream;
                video.srcObject = stream;
                await video.play();

                const tracks = stream.getVideoTracks();
                if (tracks.length > 0) {
                    activeVideoTrack = tracks[0];
                    const capabilities = activeVideoTrack.getCapabilities ? activeVideoTrack.getCapabilities() : {};
                    const torchBtn = document.getElementById('viewfinderTorchBtn');
                    if (torchBtn) {
                        if (capabilities.torch) {
                            torchBtn.classList.remove('hidden');
                        } else {
                            torchBtn.classList.add('hidden');
                        }
                    }
                }
            } catch (err) {
                closeInAppViewfinder();
                alert('Could not open in-app camera: ' + (err.message || 'Permission denied. Opening label cropper.'));
                const input = document.getElementById('mobileCameraInput');
                if (input) {
                    input.value = '';
                    input.click();
                }
            }
        }

        async function toggleViewfinderTorch() {
            if (!activeVideoTrack) return;
            try {
                isTorchOn = !isTorchOn;
                await activeVideoTrack.applyConstraints({
                    advanced: [{ torch: isTorchOn }]
                });
                const lbl = document.getElementById('torchLabel');
                if (lbl) lbl.innerText = isTorchOn ? 'Torch On' : 'Flash';
            } catch (e) {
                console.warn('Torch toggle error:', e);
            }
        }

        function closeInAppViewfinder() {
            const modal = document.getElementById('inAppViewfinder');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            if (activeMediaStream) {
                activeMediaStream.getTracks().forEach(t => t.stop());
                activeMediaStream = null;
                activeVideoTrack = null;
            }
            isTorchOn = false;
        }

        async function snapLabelFromViewfinder() {
            const video = document.getElementById('viewfinderVideo');
            const reticle = document.getElementById('viewfinderReticle');
            const statusText = document.getElementById('viewfinderStatusText');
            if (!video || !reticle) return;

            if (statusText) statusText.innerText = 'Extracting label pixels...';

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

            closeInAppViewfinder();

            await processCroppedLabelCanvas(canvas);
        }

        let cropperState = {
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
            initialized: false
        };

        function initInteractiveCropper() {
            const img = document.getElementById('cropperSourceImg');
            const reticle = document.getElementById('cropperReticle');
            const stage = document.getElementById('cropperStage');
            if (!img || !reticle || !stage) return;

            setTimeout(() => {
                const stageRect = stage.getBoundingClientRect();
                const imgRect = img.getBoundingClientRect();

                const defaultW = Math.min(imgRect.width * 0.85, 290);
                const defaultH = Math.min(imgRect.height * 0.35, 110);

                cropperState.boxWidth = Math.max(100, defaultW);
                cropperState.boxHeight = Math.max(45, defaultH);

                cropperState.boxLeft = (imgRect.left - stageRect.left) + (imgRect.width - cropperState.boxWidth) / 2;
                cropperState.boxTop = (imgRect.top - stageRect.top) + (imgRect.height - cropperState.boxHeight) / 2;

                reticle.style.width = cropperState.boxWidth + 'px';
                reticle.style.height = cropperState.boxHeight + 'px';
                reticle.style.left = cropperState.boxLeft + 'px';
                reticle.style.top = cropperState.boxTop + 'px';
                reticle.style.transform = 'none';

                if (!cropperState.initialized) {
                    setupCropperEventListeners();
                    cropperState.initialized = true;
                }
            }, 60);
        }

        function setupCropperEventListeners() {
            const stage = document.getElementById('cropperStage');
            const reticle = document.getElementById('cropperReticle');
            if (!stage || !reticle) return;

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
                    cropperState.isResizing = true;
                    if (handle.classList.contains('tl')) cropperState.resizeHandle = 'tl';
                    else if (handle.classList.contains('tr')) cropperState.resizeHandle = 'tr';
                    else if (handle.classList.contains('bl')) cropperState.resizeHandle = 'bl';
                    else if (handle.classList.contains('br')) cropperState.resizeHandle = 'br';

                    cropperState.startX = pos.x;
                    cropperState.startY = pos.y;
                    cropperState.startW = cropperState.boxWidth;
                    cropperState.startH = cropperState.boxHeight;
                    cropperState.startLeft = cropperState.boxLeft;
                    cropperState.startTop = cropperState.boxTop;
                    return;
                }

                if (e.target.closest('#cropperReticle')) {
                    e.preventDefault();
                    e.stopPropagation();
                    cropperState.isDragging = true;
                    cropperState.startX = pos.x;
                    cropperState.startY = pos.y;
                    cropperState.startLeft = cropperState.boxLeft;
                    cropperState.startTop = cropperState.boxTop;
                    return;
                }

                // Tapped on the image outside reticle: center the reticle on the tap point and start dragging immediately!
                const stageRect = stage.getBoundingClientRect();
                const clickX = pos.x - stageRect.left;
                const clickY = pos.y - stageRect.top;

                cropperState.boxLeft = Math.max(5, Math.min(stageRect.width - cropperState.boxWidth - 5, clickX - cropperState.boxWidth / 2));
                cropperState.boxTop = Math.max(5, Math.min(stageRect.height - cropperState.boxHeight - 5, clickY - cropperState.boxHeight / 2));

                reticle.style.left = cropperState.boxLeft + 'px';
                reticle.style.top = cropperState.boxTop + 'px';

                cropperState.isDragging = true;
                cropperState.startX = pos.x;
                cropperState.startY = pos.y;
                cropperState.startLeft = cropperState.boxLeft;
                cropperState.startTop = cropperState.boxTop;
            }

            function onPointerMove(e) {
                if (!cropperState.isDragging && !cropperState.isResizing) return;
                e.preventDefault();
                const pos = getClientPos(e);
                const dx = pos.x - cropperState.startX;
                const dy = pos.y - cropperState.startY;
                const stageRect = stage.getBoundingClientRect();

                if (cropperState.isDragging) {
                    let nextLeft = cropperState.startLeft + dx;
                    let nextTop = cropperState.startTop + dy;

                    nextLeft = Math.max(0, Math.min(stageRect.width - cropperState.boxWidth, nextLeft));
                    nextTop = Math.max(0, Math.min(stageRect.height - cropperState.boxHeight, nextTop));

                    cropperState.boxLeft = nextLeft;
                    cropperState.boxTop = nextTop;
                    reticle.style.left = nextLeft + 'px';
                    reticle.style.top = nextTop + 'px';
                } else if (cropperState.isResizing) {
                    const handle = cropperState.resizeHandle;
                    let newW = cropperState.startW;
                    let newH = cropperState.startH;
                    let newL = cropperState.startLeft;
                    let newT = cropperState.startTop;

                    if (handle === 'br') {
                        newW = Math.max(80, cropperState.startW + dx);
                        newH = Math.max(40, cropperState.startH + dy);
                    } else if (handle === 'bl') {
                        const maxDx = cropperState.startW - 80;
                        const appliedDx = Math.min(maxDx, dx);
                        newW = cropperState.startW - appliedDx;
                        newH = Math.max(40, cropperState.startH + dy);
                        newL = cropperState.startLeft + appliedDx;
                    } else if (handle === 'tr') {
                        const maxDy = cropperState.startH - 40;
                        const appliedDy = Math.min(maxDy, dy);
                        newW = Math.max(80, cropperState.startW + dx);
                        newH = cropperState.startH - appliedDy;
                        newT = cropperState.startTop + appliedDy;
                    } else if (handle === 'tl') {
                        const maxDx = cropperState.startW - 80;
                        const maxDy = cropperState.startH - 40;
                        const appliedDx = Math.min(maxDx, dx);
                        const appliedDy = Math.min(maxDy, dy);
                        newW = cropperState.startW - appliedDx;
                        newH = cropperState.startH - appliedDy;
                        newL = cropperState.startLeft + appliedDx;
                        newT = cropperState.startTop + appliedDy;
                    }

                    cropperState.boxWidth = newW;
                    cropperState.boxHeight = newH;
                    cropperState.boxLeft = newL;
                    cropperState.boxTop = newT;

                    reticle.style.width = newW + 'px';
                    reticle.style.height = newH + 'px';
                    reticle.style.left = newL + 'px';
                    reticle.style.top = newT + 'px';
                }
            }

            function onPointerUp() {
                cropperState.isDragging = false;
                cropperState.isResizing = false;
                cropperState.resizeHandle = null;
            }

            stage.addEventListener('mousedown', onPointerDown);
            window.addEventListener('mousemove', onPointerMove);
            window.addEventListener('mouseup', onPointerUp);

            stage.addEventListener('touchstart', onPointerDown, { passive: false });
            window.addEventListener('touchmove', onPointerMove, { passive: false });
            window.addEventListener('touchend', onPointerUp);
            window.addEventListener('touchcancel', onPointerUp);
        }

        function setCropperPreset(type) {
            const stage = document.getElementById('cropperStage');
            const reticle = document.getElementById('cropperReticle');
            const img = document.getElementById('cropperSourceImg');
            if (!stage || !reticle) return;
            const stageRect = stage.getBoundingClientRect();
            const imgRect = img ? img.getBoundingClientRect() : stageRect;

            if (type === 'barcode') {
                cropperState.boxWidth = Math.min(stageRect.width * 0.88, 285);
                cropperState.boxHeight = Math.min(stageRect.height * 0.25, 80);
            } else if (type === 'qr') {
                const sq = Math.min(stageRect.width * 0.62, stageRect.height * 0.5, 175);
                cropperState.boxWidth = Math.max(100, Math.round(sq));
                cropperState.boxHeight = Math.max(100, Math.round(sq));
            } else if (type === 'reset') {
                cropperState.boxWidth = Math.min(imgRect.width * 0.85, 270);
                cropperState.boxHeight = Math.min(imgRect.height * 0.35, 100);
                cropperState.boxLeft = (imgRect.left - stageRect.left) + (imgRect.width - cropperState.boxWidth) / 2;
                cropperState.boxTop = (imgRect.top - stageRect.top) + (imgRect.height - cropperState.boxHeight) / 2;
                reticle.style.width = cropperState.boxWidth + 'px';
                reticle.style.height = cropperState.boxHeight + 'px';
                reticle.style.left = cropperState.boxLeft + 'px';
                reticle.style.top = cropperState.boxTop + 'px';
                return;
            }

            cropperState.boxLeft = Math.max(5, Math.min(stageRect.width - cropperState.boxWidth - 5, cropperState.boxLeft));
            cropperState.boxTop = Math.max(5, Math.min(stageRect.height - cropperState.boxHeight - 5, cropperState.boxTop));
            reticle.style.width = cropperState.boxWidth + 'px';
            reticle.style.height = cropperState.boxHeight + 'px';
            reticle.style.left = cropperState.boxLeft + 'px';
            reticle.style.top = cropperState.boxTop + 'px';
        }

        function rotateCropperImage(degrees = 90) {
            const cropperImg = document.getElementById('cropperSourceImg');
            if (!cropperImg) return;

            const nw = cropperImg.naturalWidth || cropperImg.width;
            const nh = cropperImg.naturalHeight || cropperImg.height;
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
            ctx.drawImage(cropperImg, -nw / 2, -nh / 2);

            cropperImg.src = canvas.toDataURL('image/jpeg', 0.95);
            setTimeout(() => initInteractiveCropper(), 80);
        }

        function handleInAppCropperUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            event.target.value = '';

            const cropperModal = document.getElementById('inAppCropperModal');
            const cropperImg = document.getElementById('cropperSourceImg');
            if (!cropperModal || !cropperImg) return;

            const objectUrl = URL.createObjectURL(file);
            cropperImg.src = objectUrl;
            currentCropperImage = cropperImg;

            cropperModal.classList.remove('hidden');
            cropperModal.classList.add('flex');
        }

        function closeInAppCropper() {
            const cropperModal = document.getElementById('inAppCropperModal');
            if (cropperModal) {
                cropperModal.classList.add('hidden');
                cropperModal.classList.remove('flex');
            }
            currentCropperImage = null;
        }

        async function confirmCroppedLabelScan() {
            const cropperImg = document.getElementById('cropperSourceImg');
            const reticle = document.getElementById('cropperReticle');
            if (!cropperImg || !reticle) return;

            const imgRect = cropperImg.getBoundingClientRect();
            const rRect = reticle.getBoundingClientRect();

            const nw = cropperImg.naturalWidth || cropperImg.width;
            const nh = cropperImg.naturalHeight || cropperImg.height;

            const scaleX = nw / imgRect.width;
            const scaleY = nh / imgRect.height;

            const cropX = Math.max(0, (rRect.left - imgRect.left) * scaleX);
            const cropY = Math.max(0, (rRect.top - imgRect.top) * scaleY);
            const cropW = Math.min(nw - cropX, rRect.width * scaleX);
            const cropH = Math.min(nh - cropY, rRect.height * scaleY);

            const canvas = document.createElement('canvas');
            canvas.width = Math.max(80, Math.round(cropW));
            canvas.height = Math.max(40, Math.round(cropH));
            const ctx = canvas.getContext('2d');
            ctx.drawImage(cropperImg, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

            const fullImgEl = document.getElementById('cropperSourceImg');
            const ocrPromise = (window.LabelOcrHelper && fullImgEl)
                ? window.LabelOcrHelper.recognizeLabelImage(fullImgEl)
                : Promise.resolve(null);

            closeInAppCropper();
            await processCroppedLabelCanvas(canvas, ocrPromise);
        }

        // Process strictly the cropped label (purely in memory, no personal photos stored)
        async function processCroppedLabelCanvas(canvas, ocrPromise = null) {
            const status = document.getElementById('scannerStatusPill');
            const previewImg = document.getElementById('scannerImagePreview');
            const reticle = document.getElementById('reticleOverlay');

            if (status) status.innerText = 'Scanning hardware label...';

            if (previewImg) {
                previewImg.src = canvas.toDataURL('image/jpeg', 0.9);
                previewImg.classList.remove('hidden');
            }
            if (reticle) reticle.classList.add('hidden');

            const [detectedCodeInit, ocrMeta] = await Promise.all([
                decodeBarcodeFromSource(canvas),
                ocrPromise || Promise.resolve(null),
            ]);
            let detectedCode = detectedCodeInit;
            let structuredData = null;

            if (!detectedCode) {
                if (status) status.innerText = 'Analyzing with high-precision OCR...';
                try {
                    const blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', 0.95));
                    if (blob) {
                        const formData = new FormData();
                        formData.append('token', SESSION_TOKEN);
                        formData.append('image', blob, 'hardware_label.jpg');
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const serverRes = await fetch('/api/mobile-scanner/analyze-image', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf
                            },
                            body: formData
                        });
                        const serverData = await serverRes.json();
                        if (serverData && serverData.success) {
                            detectedCode = serverData.code;
                            structuredData = serverData;
                        }
                    }
                } catch (err) {
                    console.warn('Server label analysis error:', err);
                }
            }

            if (detectedCode) {
                hideManualAssistantCard();
                onBarcodeScanned(detectedCode, structuredData, ocrMeta);
            } else {
                if (status) status.innerText = 'Could not detect barcode clearly. Check assistant below.';
                showManualAssistantCard();
            }
        }

        function getZXingReader() {
            if (!window.ZXing || !window.ZXing.BrowserMultiFormatReader) return null;
            try {
                const hints = new Map();
                if (window.ZXing.DecodeHintType) {
                    hints.set(window.ZXing.DecodeHintType.TRY_HARDER, true);
                    if (window.ZXing.BarcodeFormat) {
                        hints.set(window.ZXing.DecodeHintType.POSSIBLE_FORMATS, [
                            window.ZXing.BarcodeFormat.CODE_128,
                            window.ZXing.BarcodeFormat.CODE_39,
                            window.ZXing.BarcodeFormat.CODE_93,
                            window.ZXing.BarcodeFormat.EAN_13,
                            window.ZXing.BarcodeFormat.EAN_8,
                            window.ZXing.BarcodeFormat.UPC_A,
                            window.ZXing.BarcodeFormat.UPC_E,
                            window.ZXing.BarcodeFormat.QR_CODE,
                            window.ZXing.BarcodeFormat.DATA_MATRIX,
                            window.ZXing.BarcodeFormat.ITF
                        ]);
                    }
                }
                return new window.ZXing.BrowserMultiFormatReader(hints);
            } catch (e) {
                return new window.ZXing.BrowserMultiFormatReader();
            }
        }

        function createRotatedCanvas(sourceCanvas, angle) {
            const w = sourceCanvas.width;
            const h = sourceCanvas.height;
            const rot = document.createElement('canvas');
            if (angle === 90 || angle === 270) {
                rot.width = h;
                rot.height = w;
            } else {
                rot.width = w;
                rot.height = h;
            }
            const ctx = rot.getContext('2d');
            ctx.translate(rot.width / 2, rot.height / 2);
            ctx.rotate((angle * Math.PI) / 180);
            ctx.drawImage(sourceCanvas, -w / 2, -h / 2);
            return rot;
        }

        async function decodeZxingCanvas(canvas) {
            if (!window.ZXing) return null;
            // 1. Direct synchronous bitmap decode via HTMLCanvasElementLuminanceSource
            try {
                if (window.ZXing.HTMLCanvasElementLuminanceSource && window.ZXing.HybridBinarizer && window.ZXing.BinaryBitmap && window.ZXing.MultiFormatReader) {
                    const hints = new Map();
                    if (window.ZXing.DecodeHintType) {
                        hints.set(window.ZXing.DecodeHintType.TRY_HARDER, true);
                        hints.set(window.ZXing.DecodeHintType.POSSIBLE_FORMATS, [
                            window.ZXing.BarcodeFormat.CODE_128,
                            window.ZXing.BarcodeFormat.CODE_39,
                            window.ZXing.BarcodeFormat.CODE_93,
                            window.ZXing.BarcodeFormat.EAN_13,
                            window.ZXing.BarcodeFormat.EAN_8,
                            window.ZXing.BarcodeFormat.UPC_A,
                            window.ZXing.BarcodeFormat.UPC_E,
                            window.ZXing.BarcodeFormat.QR_CODE,
                            window.ZXing.BarcodeFormat.DATA_MATRIX,
                            window.ZXing.BarcodeFormat.ITF
                        ]);
                    }
                    const lum = new window.ZXing.HTMLCanvasElementLuminanceSource(canvas);
                    const bin = new window.ZXing.HybridBinarizer(lum);
                    const bmp = new window.ZXing.BinaryBitmap(bin);
                    const mReader = new window.ZXing.MultiFormatReader();
                    mReader.setHints(hints);
                    const res = mReader.decode(bmp);
                    if (res && res.getText()) return res.getText();
                }
            } catch (e) {}

            // 2. Fallback via decodeFromImageUrl (works in BrowserMultiFormatReader)
            try {
                const reader = getZXingReader();
                if (reader && typeof reader.decodeFromImageUrl === 'function') {
                    const dataUrl = canvas.toDataURL('image/jpeg', 0.95);
                    const res = await reader.decodeFromImageUrl(dataUrl);
                    if (res && res.getText()) return res.getText();
                }
            } catch (e) {}

            return null;
        }

        // Multi-engine Barcode Decoder: BarcodeDetector + Multi-scale / Multi-angle ZXing JS
        async function decodeBarcodeFromSource(sourceElement) {
            // 1. Native BarcodeDetector (Chrome Android where available)
            if ('BarcodeDetector' in window) {
                try {
                    const detector = new BarcodeDetector({
                        formats: ['code_128', 'code_39', 'code_93', 'ean_13', 'ean_8', 'qr_code', 'upc_a', 'upc_e', 'data_matrix']
                    });
                    const barcodes = await detector.detect(sourceElement);
                    if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                        return barcodes[0].rawValue;
                    }
                } catch (e) {}
            }

            // 2. If it is an HTMLCanvasElement
            if (sourceElement instanceof HTMLCanvasElement) {
                const angles = [0, 90, 270, 180];
                for (const angle of angles) {
                    const testCanvas = (angle === 0) ? sourceElement : createRotatedCanvas(sourceElement, angle);
                    const code = await decodeZxingCanvas(testCanvas);
                    if (code) return code;
                }

                // If small or low-contrast, upscale 2x and test
                const sw = sourceElement.width;
                const sh = sourceElement.height;
                if (sw < 600 || sh < 200) {
                    const scale = Math.max(600 / sw, 200 / sh);
                    const upCanvas = document.createElement('canvas');
                    upCanvas.width = Math.round(sw * scale);
                    upCanvas.height = Math.round(sh * scale);
                    const uCtx = upCanvas.getContext('2d');
                    uCtx.imageSmoothingEnabled = true;
                    uCtx.imageSmoothingQuality = 'high';
                    uCtx.drawImage(sourceElement, 0, 0, upCanvas.width, upCanvas.height);

                    for (const angle of angles) {
                        const testCanvas = (angle === 0) ? upCanvas : createRotatedCanvas(upCanvas, angle);
                        const code = await decodeZxingCanvas(testCanvas);
                        if (code) return code;
                    }
                }

                return null;
            }

            // 3. If Image element
            if (sourceElement instanceof HTMLImageElement) {
                const reader = getZXingReader();
                if (reader) {
                    try {
                        const res = await reader.decodeFromImageElement(sourceElement);
                        if (res && res.getText()) return res.getText();
                    } catch (e) {}
                }
            }

            return null;
        }

        function cleanBarcode(rawCode) {
            if (!rawCode) return '';
            let val = String(rawCode).trim();
            val = val.replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim();
            val = val.replace(/^[\]\[][a-zA-Z0-9]{2}[:\s=_-]*/i, '').trim();
            val = val.replace(/^\(21\)[:\s=_-]*/i, '').trim();
            return val.trim();
        }

        function showManualAssistantCard() {
            const card = document.getElementById('manualAssistantCard');
            if (card) {
                card.classList.remove('hidden');
                card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                const input = document.getElementById('manualSnInput');
                if (input) input.focus();
            }
        }

        function hideManualAssistantCard() {
            const card = document.getElementById('manualAssistantCard');
            if (card) card.classList.add('hidden');
        }

        function submitManualCodeFromCard() {
            const input = document.getElementById('manualSnInput');
            if (!input || !input.value.trim()) return;
            const code = cleanBarcode(input.value);
            hideManualAssistantCard();
            onBarcodeScanned(code);
        }



        async function onBarcodeScanned(rawCode, initialData = null, ocrMeta = null) {
            if (!rawCode) return;
            const cleanCode = cleanBarcode(rawCode);
            if (!cleanCode) return;

            if (navigator.vibrate) {
                navigator.vibrate([120, 60, 120]);
            }
            playBeep();

            const status = document.getElementById('scannerStatusPill');
            if (status) status.innerText = `Syncing data with laptop...`;

            // Push to laptop server session to get full resolved product & hardware details
            let data = initialData;
            if (!data || !data.product_name) {
                data = await pushCodeToLaptop(cleanCode, ocrMeta);
            }

            // Display exact structured data on mobile card
            const resultCard = document.getElementById('scanResultCard');
            if (resultCard) {
                resultCard.classList.remove('hidden');

                const pModel = (data && data.model) ? data.model : ((ocrMeta && ocrMeta.model) ? ocrMeta.model : '---');
                const pBrand = (data && data.brand) ? data.brand : ((ocrMeta && ocrMeta.brand) ? ocrMeta.brand : '---');
                const pName = (data && data.product_name)
                    ? data.product_name
                    : ((ocrMeta && ocrMeta.product_name) ? ocrMeta.product_name : (pModel !== '---' ? pModel : cleanCode));
                const pSerial = (data && data.serial) ? data.serial : cleanCode;
                const pMac = (data && data.mac) ? data.mac : '---';

                document.getElementById('resProductName').innerText = pName;
                document.getElementById('resModel').innerText = pModel;
                document.getElementById('resBrand').innerText = pBrand;
                document.getElementById('resSerial').innerText = pSerial;
                document.getElementById('resMac').innerText = pMac;

                resultCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            if (status) status.innerText = `✓ Scanned & Transmitted!`;

            // Add to recent list
            addToRecentScans(cleanCode, data);
        }

        async function pushCodeToLaptop(code, ocrMeta = null) {
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/api/mobile-scanner/push', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({
                        token: SESSION_TOKEN,
                        code: code,
                        label: TARGET_NAME,
                        ocr_model: ocrMeta?.model || '',
                        ocr_brand: ocrMeta?.brand || '',
                        ocr_product_name: ocrMeta?.product_name || ''
                    })
                });
                const res = await response.json();
                return res;
            } catch (err) {
                console.error('Failed to push code:', err);
                return null;
            }
        }

        function resumeScanning() {
            const resultCard = document.getElementById('scanResultCard');
            if (resultCard) resultCard.classList.add('hidden');
            
            const previewImg = document.getElementById('scannerImagePreview');
            if (previewImg) previewImg.classList.add('hidden');

            const reticle = document.getElementById('reticleOverlay');
            if (reticle) reticle.classList.remove('hidden', 'opacity-40');

            const status = document.getElementById('scannerStatusPill');
            if (status) status.innerText = 'Tap box or button below to snap photo of barcode sticker...';

            triggerMobileCameraSnap();
        }

        function addToRecentScans(code, data = null) {
            const displayTitle = (data && data.product_name) ? `${data.product_name} (${code})` : code;
            if (!recentScans.some(s => s.code === code)) {
                recentScans.unshift({ code: code, title: displayTitle });
                if (recentScans.length > 5) recentScans.pop();
            }

            const list = document.getElementById('recentScansList');
            const notice = document.getElementById('emptyScansNotice');
            const badge = document.getElementById('scanCountBadge');
            if (notice) notice.remove();

            if (badge) badge.innerText = `${recentScans.length} item(s)`;

            list.innerHTML = recentScans.map(item => `
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                    <div class="flex flex-col min-w-0 pr-2">
                        <span class="text-cyan-400 font-mono text-xs font-bold truncate">${escapeHtml(item.code)}</span>
                        ${item.title !== item.code ? `<span class="text-[10px] text-slate-400 truncate">${escapeHtml(item.title)}</span>` : ''}
                    </div>
                    <button type="button" onclick="pushCodeToLaptop('${escapeHtml(item.code)}'); alert('Re-sent to laptop!');"
                        class="px-2.5 py-1 rounded bg-blue-600/30 hover:bg-blue-600 text-blue-300 hover:text-white text-[11px] font-bold transition-colors cursor-pointer shrink-0">
                        Re-Send
                    </button>
                </div>
            `).join('');
        }

        function escapeHtml(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function openManualEntryPrompt() {
            const manual = prompt('Enter Hardware Serial Number, MAC, or Model manually:');
            if (manual && manual.trim()) {
                onBarcodeScanned(manual.trim());
            }
        }

        async function sendHeartbeat() {
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                await fetch(`/api/mobile-scanner/heartbeat/${SESSION_TOKEN}`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
            } catch (e) {}
        }
    </script>
</body>
</html>