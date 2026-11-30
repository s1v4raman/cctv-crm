@props([
    'modalId' => 'hardwareScannerModal',
    'projects' => collect(),
    'leads' => collect(),
])
@php
    $isLocalEnv = app()->environment('local');
    $lanIp = $isLocalEnv ? \App\Http\Controllers\MobileScannerSyncController::detectLanIp() : (request()?->getHost() ?? 'localhost');
    $scannerConfig = [
        'modalId' => $modalId,
        'isLocalEnv' => $isLocalEnv,
        'routes' => [
            'lookup' => route('equipment.lookup'),
            'lookupPost' => route('equipment.lookup.post'),
            'createPairing' => route('scanner.pairings.store'),
            'targets' => route('scanner.targets'),
            'store' => route('equipment.store'),
            'sitesCreate' => route('sites.create'),
        ],
    ];
@endphp

{{-- Local Offline Barcode & QR Decoding Engine (ZXing MultiFormat) --}}
<script src="{{ asset('vendor/zxing/zxing.min.js') }}"></script>

<style>
@keyframes scanLaserSweep {
    0% { top: 12%; opacity: 0.25; }
    50% { top: 88%; opacity: 1; }
    100% { top: 12%; opacity: 0.25; }
}
</style>

<script>
    // Cleanup candidate: thin helper kept for backward compatibility
    window.triggerAddCustomerSiteFromScanner = function() {
        if (typeof openQuickAddSiteModal === 'function') {
            openQuickAddSiteModal();
        } else {
            window.open("{{ route('sites.create') }}", '_blank');
        }
    };
</script>

{{-- HARDWARE BARCODE SCANNER & MULTI-CODE REVIEW MODAL --}}
<div id="{{ $modalId }}"
     x-data="hardwareScannerModalComponent(@js($scannerConfig))"
     x-init="initModal(); $watch('isOpen', value => { if (value && targetResults.length === 0) searchTargets(''); });"
     x-show="isOpen"
     x-cloak
     data-lan-ip="{{ $lanIp }}"
     @keydown.escape.window="if (isOpen) closeModal()"
     class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex flex-col justify-end sm:justify-center items-center p-0 sm:p-4 overflow-hidden">

    <div class="crm-card bg-white dark:bg-slate-900 rounded-t-2xl sm:rounded-2xl max-w-xl w-full border border-slate-200 dark:border-slate-800 my-0 sm:my-auto flex flex-col max-h-[92dvh] sm:max-h-[88vh] shadow-2xl overflow-hidden">

        {{-- Modal Top Header Bar (Pinned) --}}
        <div class="p-4 sm:p-5 pb-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate">
                        <span>{{ __('Scan Device Serial / Barcode') }}</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ __('Scan Barcode, Serial Number (S/N), or MAC Address tag') }}</p>
                </div>
            </div>
            <x-close-button @click="closeModal()" :label="__('Close')" class="shrink-0" />
        </div>

        {{-- Plain Text Tabs with 2px Underline (Pinned) --}}
        <div class="px-3 sm:px-6 flex items-center border-b border-slate-200 dark:border-slate-800 text-xs sm:text-sm select-none overflow-x-auto no-scrollbar gap-1 sm:gap-2 shrink-0 bg-slate-50/50 dark:bg-slate-900/50">
            <button type="button" @click="switchTab('mobile')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'mobile' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3h3"/></svg>
                <span>{{ __('Mobile Scan') }}</span>
            </button>
            <button type="button" @click="switchTab('scanner_gun')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'scanner_gun' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                <span>{{ __('Barcode Machine') }}</span>
            </button>
            <button type="button" @click="switchTab('lookup')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'lookup' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                <span>{{ __('Analysis & S/N') }}</span>
            </button>
            <button type="button" @click="switchTab('register')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'register' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>{{ __('Register Asset') }}</span>
                <span x-show="collectedCodes.length > 0" class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-500 text-white font-bold" x-text="collectedCodes.length"></span>
            </button>
        </div>

        {{-- Scrollable Modal Body Container --}}
        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 sm:p-6 space-y-4" style="-webkit-overflow-scrolling: touch;">

        {{-- Save Feedback Status Text --}}
        <template x-if="saveSuccess">
            <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400" x-text="saveSuccess"></p>
        </template>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- SECTION 0: MOBILE SCAN (DESKTOP QR SYNC OR MOBILE SNAPSHOT) --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'mobile'" class="space-y-4">

            {{-- 1. Desktop Webpage View: ONLY QR code for phone pairing (NO WEBCAM / NO LIVE VIDEO) --}}
            <div x-show="!isMobile" class="p-4 sm:p-5 rounded-lg sm:rounded-[4px] bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-center space-y-3">
                <div>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Scan Hardware with Smartphone Camera') }}</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                        {{ __('Scan this QR code with your phone camera. Scanned EAN, S/N, and MAC codes stream live into this webpage.') }}
                    </p>
                </div>

                <div class="flex flex-col items-center justify-center py-1">
                    <div class="p-2.5 bg-white rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 inline-block shadow-xs">
                        <img id="{{ $modalId }}-qr-img" :src="mobileQrUrl" alt="Mobile Scanner QR Code" class="w-44 h-44 object-contain">
                    </div>

                    <div class="mt-2.5 text-xs font-semibold">
                        <template x-if="mobileStatus === 'waiting'">
                            <span class="text-slate-600 dark:text-slate-400">{{ __('Waiting for phone connection...') }}</span>
                        </template>
                        <template x-if="mobileStatus === 'connected'">
                            <span class="text-emerald-700 dark:text-emerald-400">{{ __('Phone linked. Snap pictures of barcode on device box.') }}</span>
                        </template>
                        <template x-if="mobileStatus === 'scanned'">
                            <span class="text-emerald-700 dark:text-emerald-400">{{ __('Receiving live scans into session.') }}</span>
                        </template>
                    </div>
                </div>

                @if($isLocalEnv)
                    <div class="p-3 bg-white dark:bg-slate-900/80 rounded-lg sm:rounded-[4px] text-left space-y-2 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold text-slate-700 dark:text-slate-300">{{ __('Server Wi-Fi Address / Host:') }}</label>
                            <span class="text-[11px] text-slate-500">{{ __('Local dev only') }}</span>
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <input type="text" x-model="customHostAndPort"
                                   class="min-w-0 flex-1 w-full h-10 sm:h-[38px] text-xs rounded-xl sm:rounded-[4px] border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 px-3 font-mono text-slate-900 dark:text-slate-100">
                            <button type="button" @click="updateQrUrl()"
                                    class="btn-primary h-10 sm:h-[38px] px-4 rounded-xl sm:rounded-[4px] text-xs font-bold cursor-pointer shrink-0 w-full sm:w-auto inline-flex items-center justify-center">
                                <span>{{ __('Update QR') }}</span>
                            </button>
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs flex-wrap gap-2">
                    <button type="button" @click="switchTab('scanner_gun')" class="btn-primary h-[38px] px-4 rounded-lg sm:rounded-[4px] font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
                        <span>{{ __('Using a Barcode Scanner Gun?') }} &rarr;</span>
                    </button>
                    <a :href="mobileUrl" target="_blank" class="text-[var(--crm-accent,#2563eb)] font-semibold hover:underline">
                        <span>{{ __('Open in New Tab') }}</span>
                    </a>
                </div>
            </div>

            {{-- 2. Desktop Scanned Codes Stream Display --}}
            <div x-show="!isMobile && collectedCodes.length > 0" class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60 space-y-2">
                <div class="flex items-center justify-between text-xs font-bold text-slate-800 dark:text-slate-200">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ __('Live Scans Received from Phone:') }}</span>
                    </span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400 font-normal"><span x-text="collectedCodes.length"></span> {{ __('scanned') }}</span>
                </div>
                <div class="flex flex-col gap-1.5">
                    <template x-for="(code, idx) in collectedCodes" :key="code.id">
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-mono bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 shadow-xs">
                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                <span class="font-bold text-[11px] px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 shrink-0" x-text="getCodeTagType(code.raw)"></span>
                                <span class="font-semibold select-all break-all" x-text="cleanBarcode(code.raw)"></span>
                            </div>
                            <button type="button" @click="removeCollectedCode(idx)" class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/50 flex items-center justify-center cursor-pointer font-bold shrink-0 transition" title="{{ __('Remove code') }}">&times;</button>
                        </div>
                    </template>
                </div>
                <div class="pt-1">
                    <button type="button" @click="switchTab('register')" class="btn-primary h-9 px-4 rounded-lg text-xs font-bold cursor-pointer">
                        {{ __('Review & Register Asset') }} &rarr;
                    </button>
                </div>
            </div>

            {{-- 3. Mobile Phone View: Snapshot Photo Scanner (NO QR CODE, NO CONTINUOUS VIDEO STREAM) --}}
            <div x-show="isMobile" class="space-y-4">
                <div class="p-5 sm:p-6 rounded-2xl bg-gradient-to-b from-slate-50 to-slate-100/70 dark:from-slate-800/80 dark:to-slate-900/90 border border-slate-200 dark:border-slate-700/80 text-center space-y-4 shadow-xs">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-200/80 dark:border-emerald-800 shadow-xs">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z"/></svg>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-base sm:text-lg font-black text-slate-900 dark:text-white tracking-tight">{{ __('Click Picture to Scan Barcode') }}</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto leading-relaxed">
                            {{ __('Tap below to take a photo of the product barcode or S/N sticker. The serial number will be scanned and extracted automatically.') }}
                        </p>
                    </div>

                    {{-- Hidden Camera Capture Input --}}
                    <input type="file" id="{{ $modalId }}-phone-snap-input" accept="image/*" class="hidden" @change="handleCropperUpload($event)">

                    <div class="pt-2 flex justify-center">
                        <button type="button" @click="triggerMobileScan()"
                                :class="collectedCodes.length > 0 ? 'border-2 border-emerald-500 bg-transparent text-emerald-500 hover:bg-emerald-500/10' : 'bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white shadow-md shadow-emerald-600/20'"
                                class="btn-touch-primary h-14 sm:h-11 px-6 w-full sm:w-auto rounded-xl font-bold text-base sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer transition active:scale-[0.98]">
                            <svg class="w-5 h-5 sm:w-4 sm:h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 14.5h2m2 0h2m-6 3h4m-4 3h6"/></svg>
                            <span x-text="collectedCodes.length > 0 ? '{{ __('Scan next') }}' : '{{ __('Scan label') }}'"></span>
                        </button>
                    </div>

                    <template x-if="cameraError">
                        <p class="text-xs font-semibold text-rose-500 pt-1" x-text="cameraError"></p>
                    </template>
                </div>

                <!-- In-App Full-Screen Hardware Label Camera Viewfinder for Mobile -->
                <div x-show="inAppViewfinderOpen" class="fixed inset-0 z-[60] bg-black flex flex-col justify-between overflow-hidden select-none" style="display: none;">
                    <div class="relative z-20 flex items-center justify-between p-4 bg-gradient-to-b from-black/90 via-black/50 to-transparent">
                        <div class="flex items-center space-x-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="text-xs font-bold text-white tracking-wide uppercase">{{ __('Hardware Label Viewfinder') }}</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button type="button" x-show="torchSupported" @click="toggleTorch()" class="p-2 rounded-xl bg-slate-800/80 text-yellow-400 border border-slate-700 text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                                <span>🔦</span> <span x-text="isTorchOn ? 'Torch On' : 'Flash'"></span>
                            </button>
                            <button type="button" @click="closeInAppViewfinder()" class="p-2 rounded-xl bg-slate-800/80 text-slate-300 border border-slate-700 text-sm font-bold w-9 h-9 flex items-center justify-center cursor-pointer">
                                ✕
                            </button>
                        </div>
                    </div>

                    <div class="relative flex-1 flex items-center justify-center overflow-hidden">
                        <video id="{{ $modalId }}-inapp-video" playsinline autoplay muted class="absolute inset-0 w-full h-full object-cover"></video>

                        <div id="{{ $modalId }}-inapp-reticle" class="relative z-10 w-[88vw] max-w-[360px] h-[130px] rounded-xl border border-emerald-400/80 shadow-[0_0_0_9999px_rgba(3,7,18,0.78)] flex flex-col justify-between p-2.5 pointer-events-none">
                            <div class="flex justify-between w-full">
                                <div class="w-6 h-6 border-t-4 border-l-4 border-emerald-400 rounded-tl-lg shadow-[0_0_8px_#10b981]"></div>
                                <div class="w-6 h-6 border-t-4 border-r-4 border-emerald-400 rounded-tr-lg shadow-[0_0_8px_#10b981]"></div>
                            </div>
                            <div class="laser-sweep-line absolute left-2 right-2 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_12px_#34d399]"></div>
                            <div class="self-center text-center">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-950/90 border border-emerald-500/70 text-[10px] font-bold text-emerald-300 uppercase tracking-wider shadow-md">
                                    📐 {{ __('Align Hardware Barcode Label Inside Box') }}
                                </span>
                            </div>
                            <div class="flex justify-between w-full">
                                <div class="w-6 h-6 border-b-4 border-l-4 border-emerald-400 rounded-bl-lg shadow-[0_0_8px_#10b981]"></div>
                                <div class="w-6 h-6 border-b-4 border-r-4 border-emerald-400 rounded-br-lg shadow-[0_0_8px_#10b981]"></div>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-20 p-5 bg-gradient-to-t from-black/95 via-black/70 to-transparent flex flex-col items-center space-y-2">
                        <div class="text-xs font-semibold text-emerald-400 text-center">
                            {{ __('Only label inside frame will be captured') }}
                        </div>
                        <button type="button" @click="snapLabelFromViewfinder()"
                                class="w-20 h-20 rounded-full border-4 border-emerald-400 bg-white/20 active:bg-emerald-500 flex items-center justify-center shadow-[0_0_20px_rgba(16,185,129,0.5)] active:scale-95 transition-all cursor-pointer">
                            <div class="w-14 h-14 rounded-full bg-emerald-500 flex items-center justify-center text-2xl text-white shadow-inner">
                                📸
                            </div>
                        </button>
                        <span class="text-[11px] text-slate-300 font-semibold">{{ __('Tap to Snap Label Size Only') }}</span>
                    </div>
                </div>

                <!-- In-App Interactive Label Cropper Screen for HTTP LAN -->
                <div x-show="cropperOpen" class="fixed inset-0 z-[60] bg-slate-950 flex flex-col justify-between overflow-hidden select-none" style="display: none;">
                    <div class="relative z-20 flex items-center justify-between p-3.5 bg-gradient-to-b from-slate-950 via-slate-950/80 to-transparent">
                        <div>
                            <span class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                                <span>🎯</span> <span>{{ __('Target Barcode / QR Code') }}</span>
                            </span>
                            <p class="text-[10px] text-slate-300">{{ __('Tap anywhere or drag box over S/N, MAC, or QR code') }}</p>
                        </div>
                        <button type="button" @click="closeCropper()" class="p-2 rounded-xl bg-slate-800 text-slate-300 text-sm font-bold w-9 h-9 flex items-center justify-center cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Quick Target Presets Toolbar -->
                    <div class="relative z-20 flex items-center justify-center gap-2 px-3 py-2 bg-slate-900/90 border-b border-slate-800 text-xs overflow-x-auto">
                        <button type="button" @click="rotateModalCropper(90)" 
                                class="h-10 px-3.5 rounded-xl bg-blue-600/30 hover:bg-blue-600 text-blue-200 hover:text-white border border-blue-500/40 font-bold text-xs flex items-center gap-1.5 cursor-pointer active:scale-95 transition shrink-0 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>{{ __('Rotate 90°') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('barcode')" 
                                class="h-10 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 cursor-pointer active:scale-95 transition shrink-0 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                            <span>{{ __('Barcode Box') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('qr')" 
                                class="h-10 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 cursor-pointer active:scale-95 transition shrink-0 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                            <span>{{ __('QR Code Box') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('reset')" 
                                class="h-10 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 font-bold text-xs flex items-center gap-1.5 cursor-pointer active:scale-95 transition shrink-0 shadow-xs">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 8l2-2m0 0l2 2m-2-2v6a4 4 0 01-4 4H8m-2-2l-2 2m0 0l-2-2m2 2V8a4 4 0 014-4h8"/></svg>
                            <span>{{ __('Center') }}</span>
                        </button>
                    </div>

                    <div id="{{ $modalId }}-cropper-stage" class="relative flex-1 w-full h-full overflow-hidden flex items-center justify-center p-2 select-none touch-none bg-slate-950">
                        <img id="{{ $modalId }}-cropper-img" :src="cropperSrc" class="max-w-full max-h-full object-contain pointer-events-auto" alt="Label Preview" @load="initModalCropper()">
                        
                        <div id="{{ $modalId }}-cropper-reticle" 
                             class="absolute z-10 rounded-xl border-2 border-emerald-400 shadow-[0_0_0_9999px_rgba(3,7,18,0.78)] flex flex-col justify-between p-1.5 cursor-move touch-none select-none transition-shadow"
                             style="width: 270px; height: 100px; left: 50%; top: 50%; transform: translate(-50%, -50%);">
                            
                            <!-- Corner Resize Handles -->
                            <div class="cropper-handle tl absolute -top-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                                <div class="w-5 h-5 border-t-4 border-l-4 border-emerald-400 rounded-tl shadow-[0_0_8px_#10b981] pointer-events-none"></div>
                            </div>
                            <div class="cropper-handle tr absolute -top-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                                <div class="w-5 h-5 border-t-4 border-r-4 border-emerald-400 rounded-tr shadow-[0_0_8px_#10b981] pointer-events-none"></div>
                            </div>

                            <div class="laser-sweep-line absolute left-2 right-2 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_10px_#34d399] pointer-events-none"></div>

                            <div class="self-center text-center pointer-events-none mt-0.5">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-950/90 border border-emerald-500/70 text-[9px] font-bold text-emerald-300 uppercase tracking-wider shadow-md inline-flex items-center gap-1">
                                    <span>✋ {{ __('Drag Box to S/N or QR') }}</span>
                                </span>
                            </div>

                            <div class="cropper-handle bl absolute -bottom-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                                <div class="w-5 h-5 border-b-4 border-l-4 border-emerald-400 rounded-bl shadow-[0_0_8px_#10b981] pointer-events-none"></div>
                            </div>
                            <div class="cropper-handle br absolute -bottom-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                                <div class="w-5 h-5 border-b-4 border-r-4 border-emerald-400 rounded-br shadow-[0_0_8px_#10b981] pointer-events-none"></div>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-20 p-4 bg-gradient-to-t from-slate-950 via-slate-950/80 to-transparent flex flex-col space-y-2">
                        <button type="button" @click="confirmCropperScan()"
                                class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-bold shadow-lg shadow-emerald-950/50 flex items-center justify-center gap-2 cursor-pointer active:scale-98 transition">
                            <span>✓ {{ __('Scan Framed Barcode / QR') }}</span>
                        </button>
                        <p class="text-[10px] text-slate-400 text-center">
                            {{ __('Move box over S/N barcode, MAC or QR code to read its exact value.') }}
                        </p>
                    </div>
                </div>

                {{-- Live Multi-Scan Captured Badges on Mobile (Full Visible S/N, MAC, EAN without Truncation) --}}
                <div x-show="collectedCodes.length > 0" class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-800 dark:text-slate-200">
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>{{ __('Captured Device Codes:') }}</span>
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-medium"><span class="font-bold text-slate-700 dark:text-slate-300" x-text="collectedCodes.length"></span> {{ __('scanned') }}</span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <template x-for="(code, idx) in collectedCodes" :key="code.id">
                            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-xs font-mono bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 shadow-xs">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <span class="font-bold text-[11px] px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 shrink-0" x-text="getCodeTagType(code.raw)"></span>
                                    <span class="font-semibold select-all break-all tracking-wide text-xs sm:text-sm" x-text="cleanBarcode(code.raw)"></span>
                                </div>
                                <button type="button" @click="removeCollectedCode(idx)" class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/50 flex items-center justify-center cursor-pointer font-bold text-base shrink-0 transition" title="{{ __('Remove code') }}">&times;</button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Mobile Action Buttons Stack (Compliant with Mobile Touch Target Rules: 56px / 52px / 48px) --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2 sm:gap-2 pt-2">
                    {{-- Done (n) Button: 52px high, disabled while n=0, becomes primary once n > 0 --}}
                    <button type="button" @click="if (collectedCodes.length > 0) finishCameraSession()"
                            :disabled="collectedCodes.length === 0"
                            :class="collectedCodes.length > 0 ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20' : 'bg-slate-200 dark:bg-slate-800 text-slate-400 dark:text-slate-600 cursor-not-allowed border border-transparent'"
                            class="btn-touch-secondary h-[52px] sm:h-9 px-4 rounded-xl font-bold text-base sm:text-xs inline-flex items-center justify-center gap-2 transition active:scale-[0.98]">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ __('Done') }} (<span x-text="collectedCodes.length">0</span>)</span>
                    </button>

                    {{-- Type serial number Button: 48px outline on mobile --}}
                    <button type="button" @click="switchTab('scanner_gun')"
                            class="btn-touch-outline h-12 sm:h-9 px-4 rounded-xl border border-slate-300 dark:border-slate-700 bg-transparent hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 font-bold text-base sm:text-xs inline-flex items-center justify-center gap-2 cursor-pointer shadow-xs transition active:scale-[0.98]">
                        <svg class="w-4 h-4 shrink-0 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                        <span>{{ __('Type serial number') }}</span>
                    </button>

                    {{-- Cancel Button: 48px text button on mobile --}}
                    <button type="button" @click="closeModal()"
                            class="btn-touch-text h-12 sm:h-9 px-4 rounded-xl text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 font-bold text-base sm:text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer transition active:scale-[0.98]">
                        <span>{{ __('Cancel') }}</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- SECTION 1: HARDWARE ANALYSIS & SERIAL NUMBER LOOKUP         --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'lookup'" class="space-y-4">
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-slate-700 dark:text-slate-300 block">
                    {{ __('Hardware Serial Number, Barcode, or MAC Address') }} <span class="text-rose-500">*</span>
                </label>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <input type="text" x-model="lookupInput"
                           placeholder="{{ __('Type or scan barcode (e.g. SN-88412)...') }}"
                           @keydown.enter.prevent="executeLookup()"
                           class="flex-1 h-11 sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3 font-mono">
                    <button type="button" @click="executeLookup()" :disabled="isLoading"
                            class="btn-primary h-11 sm:h-[38px] px-5 rounded-lg sm:rounded-[4px] text-xs sm:text-sm font-bold cursor-pointer shrink-0 disabled:opacity-50 justify-center">
                        <span x-show="!isLoading">{{ __('Analyze') }}</span>
                        <span x-show="isLoading">{{ __('Searching...') }}</span>
                    </button>
                </div>
            </div>

            <template x-if="hasResult && resultData">
                <div class="p-4 rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs sm:text-sm space-y-3">
                    <div class="flex items-center justify-between font-bold">
                        <span class="text-slate-900 dark:text-white" x-text="resultData.equipment_name || resultData.product_name || 'Hardware Analysis'"></span>
                        <span class="text-xs font-semibold"
                              :class="resultData.is_duplicate ? 'text-rose-700 dark:text-rose-400' : (resultData.found ? 'text-emerald-700 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400')"
                              x-text="resultData.is_duplicate ? 'Duplicate S/N' : (resultData.found ? 'Matched' : 'Pick Model')"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                        <div>S/N: <strong x-text="resultData.serial || lastQueriedCode || '—'"></strong></div>
                        <div x-show="resultData.mac">MAC: <strong x-text="resultData.mac"></strong></div>
                        <div x-show="resultData.ean">EAN: <strong x-text="resultData.ean"></strong></div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" @click="prefillAndRegister()"
                                class="btn-primary h-[52px] sm:h-[38px] px-3.5 rounded-lg sm:rounded-[4px] text-xs font-bold cursor-pointer">
                            <span>{{ __('Review & Register') }}</span>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- SECTION 2: BARCODE MACHINE SCAN (SCANNER GUN INPUT)         --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'scanner_gun'" class="space-y-4">
            <div class="p-4 rounded-lg sm:rounded-[4px] bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-center space-y-3">
                <div class="w-9 h-9 mx-auto rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 text-[var(--crm-accent,#2563eb)] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                </div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Barcode Machine Scanner Station') }}</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
                    {{ __('Pull the trigger on your USB or Bluetooth scanner gun for EAN, S/N, and MAC. Tap Review when finished.') }}
                </p>
                <div class="max-w-md mx-auto pt-2 flex flex-col sm:flex-row gap-2">
                    <input type="text" x-ref="gunInput" x-model="gunInput"
                           @keydown.enter.prevent="processGunScan()"
                           placeholder="{{ __('Pull scanner gun trigger or type S/N...') }}"
                           class="min-w-0 flex-1 h-11 sm:h-[38px] text-center text-xs sm:text-sm font-mono rounded-xl sm:rounded-[4px] border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white px-3">
                    <button type="button" @click="switchTab('register')"
                            class="btn-primary h-11 sm:h-[38px] px-4 rounded-xl sm:rounded-[4px] text-xs font-bold cursor-pointer shrink-0 inline-flex items-center justify-center gap-1.5">
                        <span>{{ __('Review') }} (<span x-text="collectedCodes.length"></span>)</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- SECTION 3: REVIEW CARD & REGISTER NEW HARDWARE ASSET        --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div x-show="activeTab === 'register'" class="space-y-4">

            @if($errors->any())
                <div class="text-xs text-rose-700 dark:text-rose-400 space-y-1">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <template x-if="saveError">
                <p class="text-xs font-semibold text-rose-700 dark:text-rose-400" x-text="saveError"></p>
            </template>

            {{-- Duplicate Warning --}}
            <div x-show="resultData?.is_duplicate" class="p-3 rounded-lg sm:rounded-[4px] border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-400 text-xs font-semibold space-y-0.5">
                <div class="font-bold uppercase tracking-wide">{{ __('Duplicate device detected') }}</div>
                <p x-text="resultData?.duplicate_warning || 'Serial or MAC is already registered.'"></p>
            </div>

            {{-- Model Candidates (Never auto-selected, up to 3 candidates) --}}
            <div x-show="resultData?.model_not_found" class="p-3 rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs space-y-2">
                <div class="flex items-center justify-between">
                    <strong class="text-slate-800 dark:text-slate-200">{{ __('Model not found — pick a candidate (up to 3) or enter model:') }}</strong>
                </div>
                <template x-if="resultData?.candidates && resultData.candidates.length > 0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <template x-for="cand in resultData.candidates.slice(0, 3)" :key="cand.id">
                            <button type="button" @click="selectCandidate(cand)"
                                    class="h-[38px] px-2.5 rounded-lg sm:rounded-[4px] text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-blue-700 dark:text-blue-300 cursor-pointer transition">
                                <span x-text="(cand.brand ? cand.brand + ' ' : '') + cand.name + (cand.model_no ? ' (' + cand.model_no + ')' : '')"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <form id="{{ $modalId }}-register-form" method="POST" action="{{ route('equipment.store') }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="status" value="active">
                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                <input type="hidden" name="product_id" x-model="registerProductId">
                <input type="hidden" name="scan_source" x-model="scanSource">
                <input type="hidden" name="raw_scan" x-model="registerRawScan">
                <input type="hidden" name="installation_job_id" x-model="installationJobId">
                <input type="hidden" name="learn_alias_token" x-model="learnAliasToken">
                <input type="hidden" name="learn_alias_type" x-model="learnAliasType">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- Model --}}
                    <div class="sm:col-span-2 space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Model') }} <span class="text-rose-500">*</span></label>
                            <span x-show="rawScannedTextFor('model')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('model')"></span>
                        </div>
                        <input type="text" name="equipment_name" x-model="registerName" required
                               placeholder="{{ __('Product name and brand') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3">
                    </div>

                    {{-- Serial Number --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Serial Number') }} <span class="text-rose-500">*</span></label>
                            <span x-show="rawScannedTextFor('serial')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('serial')"></span>
                        </div>
                        <input type="text" name="serial_number" x-model="registerSerial" required
                               placeholder="{{ __('e.g. SN-9842183') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3 font-mono">
                        <template x-if="serialCandidates.length > 1">
                            <div class="flex flex-wrap gap-1 pt-1">
                                <template x-for="sn in serialCandidates" :key="sn">
                                    <button type="button" @click="selectSerialCandidate(sn)"
                                            class="px-2 py-1 rounded-[4px] text-[11px] font-mono border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 cursor-pointer"
                                            x-text="sn"></button>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- MAC Address --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('MAC Address') }}</label>
                            <span x-show="rawScannedTextFor('mac')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('mac')"></span>
                        </div>
                        <input type="text" name="mac_address" x-model="registerMac"
                               placeholder="{{ __('e.g. BC:A8:A6:11:22:33') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3 font-mono">
                        <template x-if="possibleMacs.length > 0">
                            <div class="flex flex-wrap gap-1 pt-1">
                                <template x-for="pm in possibleMacs" :key="pm">
                                    <button type="button" @click="confirmPossibleMac(pm)"
                                            class="px-2 py-1 rounded-[4px] text-[11px] font-mono border border-orange-400 text-orange-600 dark:text-orange-400 cursor-pointer">
                                        Confirm MAC: <span x-text="pm"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- EAN --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('EAN') }}</label>
                            <span x-show="rawScannedTextFor('ean')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('ean')"></span>
                        </div>
                        <input type="text" name="ean" x-model="registerEan"
                               placeholder="{{ __('EAN-8 / EAN-13') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3 font-mono">
                    </div>

                    {{-- Location Tag --}}
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Location Tag') }}</label>
                        <input type="text" name="location_tag" placeholder="{{ __('e.g. Main Gate') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3">
                    </div>

                    {{-- Customer Site / Project (Standard Searchable Select backed by /scanner/targets) --}}
                    <div class="sm:col-span-2 space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Customer Site / Project') }} <span class="text-rose-500">*</span></label>
                            <button type="button" onclick="triggerAddCustomerSiteFromScanner()" class="text-xs font-semibold text-[var(--crm-accent,#2563eb)] hover:underline cursor-pointer">
                                {{ __('Add New Site') }}
                            </button>
                        </div>
                        <select id="hw_scanner_lead_id_{{ $modalId }}"
                                name="lead_id"
                                x-model="selectedTargetId"
                                data-searchable="true"
                                data-search-placeholder="{{ __('Search customer name, phone, address...') }}"
                                class="crm-select crm-searchable-select w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px]"
                                required>
                            <option value="">{{ __('-- Select Customer Site or Active Project --') }}</option>
                            <template x-if="selectedTargetId && selectedTargetLabel && !targetResults.some(i => String(i.id) === String(selectedTargetId))">
                                <option :value="selectedTargetId" x-text="selectedTargetLabel" selected></option>
                            </template>
                            <template x-for="item in targetResults" :key="item.id + '-' + item.label">
                                <option :value="item.id" x-text="item.label + (item.detail ? ' — ' + item.detail : '')" :selected="String(item.id) === String(selectedTargetId)"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Action Buttons: Cancel | Save and scan next | Save device --}}
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <button type="button" @click="closeModal()"
                            class="order-3 sm:order-1 w-full sm:w-auto min-h-[46px] sm:min-h-[40px] px-5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-sm font-bold cursor-pointer inline-flex items-center justify-center transition">
                        <span>{{ __('Cancel') }}</span>
                    </button>

                    <div class="order-1 sm:order-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <button type="button" @click="saveAndScanNext()" :disabled="isSaving"
                                class="w-full sm:w-auto min-h-[46px] sm:min-h-[40px] px-5 rounded-xl border border-blue-500/50 text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-blue-950/40 hover:bg-blue-100 dark:hover:bg-blue-900/60 text-sm font-bold cursor-pointer disabled:opacity-50 inline-flex items-center justify-center transition">
                            <span>{{ __('Save and scan next') }}</span>
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto min-h-[46px] sm:min-h-[40px] px-6 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-98 text-white text-sm font-bold cursor-pointer inline-flex items-center justify-center shadow-md transition">
                            <span>{{ __('Save device') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>{{-- End Scrollable Modal Body Container --}}

    </div>{{-- End Modal Card --}}
</div>{{-- End Outer Modal Backdrop --}}
