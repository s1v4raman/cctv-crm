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
/* Scoped overrides to protect modal buttons & layout from global mobile CSS */
#{{ $modalId }} .hsm-icon-btn {
    width: 36px !important;
    height: 36px !important;
    min-width: 36px !important;
    min-height: 36px !important;
    padding: 0 !important;
    flex-shrink: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-shutter-btn {
    width: 72px !important;
    height: 72px !important;
    min-width: 72px !important;
    min-height: 72px !important;
    padding: 0 !important;
    border-radius: 9999px !important;
    flex-shrink: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: #ffffff !important;
}
#{{ $modalId }} .hsm-shutter-btn svg {
    color: #ffffff !important;
    stroke: #ffffff !important;
}
#{{ $modalId }} .hsm-flash-btn {
    width: auto !important;
    min-width: 72px !important;
    height: 36px !important;
    min-height: 36px !important;
    padding: 0 12px !important;
    flex-shrink: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-preset-btn {
    width: 100% !important;
    height: auto !important;
    min-height: 60px !important;
    padding: 8px 4px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-tab-btn {
    width: 100% !important;
    height: 40px !important;
    min-height: 40px !important;
    border-radius: 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-primary-btn {
    width: 100% !important;
    height: 48px !important;
    min-height: 48px !important;
    border-radius: 12px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-cancel-btn {
    width: auto !important;
    min-width: 132px !important;
    height: 42px !important;
    min-height: 42px !important;
    padding: 0 24px !important;
    border-radius: 10px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
#{{ $modalId }} .hsm-remove-btn {
    width: 28px !important;
    height: 28px !important;
    min-width: 28px !important;
    min-height: 28px !important;
    padding: 0 !important;
    flex-shrink: 0 !important;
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
     class="fixed inset-0 z-[100000] bg-slate-900/60 backdrop-blur-xs flex flex-col justify-end sm:justify-center items-center p-0 sm:p-4 overflow-hidden">

    <div class="crm-card bg-white dark:bg-slate-900 rounded-t-2xl sm:rounded-2xl max-w-xl w-full border border-slate-200 dark:border-slate-800 my-0 sm:my-auto flex flex-col max-h-[92dvh] sm:max-h-[88vh] shadow-2xl overflow-hidden">

        {{-- Modal Top Header Bar (Pinned) --}}
        <div class="px-4 py-3.5 bg-[#0F2952] flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div class="w-9 h-9 rounded-lg bg-white/10 border border-white/15 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m3-8v8m3-8v8m4-8v8"/></svg>
                </div>
                <div class="w-px h-5 bg-white/25 shrink-0"></div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-[15px] sm:text-base font-bold text-white truncate leading-tight">
                        <span>{{ __('Scan Device Serial / Barcode') }}</span>
                    </h3>
                </div>
            </div>
            <button type="button" @click="closeModal()" aria-label="{{ __('Close') }}"
                    class="hsm-icon-btn rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/15 text-sm font-bold cursor-pointer transition">
                ✕
            </button>
        </div>

        {{-- Desktop 4-Tab Strip (Hidden on Mobile so Mobile matches clean 2-tab layout) --}}
        <div x-show="!isMobile" class="px-3 sm:px-6 flex items-center border-b border-[#E2E8F0] dark:border-slate-800 text-xs sm:text-sm select-none overflow-x-auto no-scrollbar gap-1 sm:gap-2 shrink-0 bg-[#F3F5F9] dark:bg-slate-900/50">
            <button type="button" @click="switchTab('mobile')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'mobile' ? 'border-[#1453B8] text-[#1453B8] dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-[#0F2952] dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3h3"/></svg>
                <span>{{ __('Mobile Scan') }}</span>
            </button>
            <button type="button" @click="switchTab('scanner_gun')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'scanner_gun' ? 'border-[#1453B8] text-[#1453B8] dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-[#0F2952] dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                <span>{{ __('Barcode Machine') }}</span>
            </button>
            <button type="button" @click="switchTab('lookup')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'lookup' ? 'border-[#1453B8] text-[#1453B8] dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-[#0F2952] dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                <span>{{ __('Analysis & S/N') }}</span>
            </button>
            <button type="button" @click="switchTab('register')"
                    class="min-h-[44px] px-3.5 py-2.5 font-bold border-b-2 transition whitespace-nowrap cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    :class="activeTab === 'register' ? 'border-[#1453B8] text-[#1453B8] dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-[#0F2952] dark:hover:text-white'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>{{ __('Register Asset') }}</span>
                <span x-show="queuedItems.length > 0 || collectedCodes.length > 0"
                      class="px-1.5 py-0.5 rounded-full text-[10px] bg-[#1453B8] text-white font-bold"
                      x-text="queuedItems.length > 0 ? queuedItems.length : collectedCodes.length"></span>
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
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">
                            {{ __('Run local server with') }} <code class="font-mono bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded">php artisan serve --host=0.0.0.0 --port=8001</code> {{ __('on the same Wi-Fi so your phone can connect.') }}
                        </p>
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
            <div x-show="isMobile" x-data="{ mobileSubTab: 'scan' }" class="space-y-3.5">
                {{-- Segmented Tab Bar (Scan Barcode | Enter Manually) --}}
                <div class="grid grid-cols-2 gap-1 rounded-xl border border-[#E2E8F0] bg-[#F3F5F9] p-1">
                    <button type="button" @click="mobileSubTab = 'scan'"
                            :class="mobileSubTab === 'scan' ? 'bg-[#1453B8] text-white shadow-xs' : 'bg-transparent text-[#0F2952] hover:bg-white/70'"
                            class="hsm-tab-btn gap-2 px-3 text-xs font-bold cursor-pointer transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                        </svg>
                        <span>{{ __('Scan Barcode') }}</span>
                    </button>
                    <button type="button" @click="mobileSubTab = 'manual'"
                            :class="mobileSubTab === 'manual' ? 'bg-[#1453B8] text-white shadow-xs' : 'bg-transparent text-[#0F2952] hover:bg-white/70'"
                            class="hsm-tab-btn gap-2 px-3 text-xs font-bold cursor-pointer transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 014.5 3.75h15A2.25 2.25 0 0121.75 6v3.776"/>
                        </svg>
                        <span>{{ __('Enter Manually') }}</span>
                    </button>
                </div>

                {{-- Hidden Camera Capture Input --}}
                <input type="file" id="{{ $modalId }}-phone-snap-input" accept="image/*" class="hidden" @change="handleCropperUpload($event)">

                {{-- SUB-VIEW A: SCAN BARCODE (When no codes captured yet) --}}
                <div x-show="mobileSubTab === 'scan' && collectedCodes.length === 0" class="space-y-3.5">
                    {{-- Queued Items Banner (if user has items waiting to be saved) --}}
                    <div x-show="queuedItems.length > 0"
                         class="px-3.5 py-2.5 rounded-xl bg-[#E8F1FD] border border-[#CFE0FA] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-[#1453B8] text-white text-[11px] font-bold shrink-0" x-text="queuedItems.length"></span>
                            <span class="text-xs font-bold text-[#0F2952] truncate">{{ __('item(s) ready to save') }}</span>
                        </div>
                        <button type="button" @click="switchTab('register')"
                                style="height: auto !important; min-height: 0 !important;"
                                class="px-3 py-1.5 rounded-lg bg-[#0F2952] hover:bg-[#14376E] text-white text-[11px] font-bold cursor-pointer shrink-0">
                            {{ __('Preview & Save') }} &rarr;
                        </button>
                    </div>
                    {{-- Dark Camera Viewfinder Card --}}
                    <div @click="triggerMobileScan()"
                         class="relative w-full aspect-[4/3] rounded-xl bg-[#1D1B18] overflow-hidden border border-slate-300 shadow-sm flex items-center justify-center cursor-pointer select-none transition-all">
                        <div class="relative w-full h-full rounded-lg flex flex-col justify-between p-4 overflow-hidden">
                            <div class="flex justify-between w-full">
                                <div class="w-7 h-7 border-t-[3px] border-l-[3px] border-white rounded-tl-md"></div>
                                <div class="w-7 h-7 border-t-[3px] border-r-[3px] border-white rounded-tr-md"></div>
                            </div>

                            <div class="absolute left-4 right-4 top-1/2 -translate-y-1/2 h-[1.5px] bg-gradient-to-r from-transparent via-white/85 to-transparent shadow-[0_0_8px_rgba(255,255,255,0.65)] pointer-events-none"></div>

                            <div class="self-center flex flex-col items-center justify-center pointer-events-none text-center px-4">
                                <svg class="w-10 h-10 text-white/95 mb-2" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                                </svg>
                                <span class="text-xs font-medium text-white/95 leading-snug">
                                    {{ __('Point your camera at the') }}<br>{{ __('barcode or QR code') }}
                                </span>
                            </div>

                            <div class="flex justify-between w-full">
                                <div class="w-7 h-7 border-b-[3px] border-l-[3px] border-white rounded-bl-md"></div>
                                <div class="w-7 h-7 border-b-[3px] border-r-[3px] border-white rounded-br-md"></div>
                            </div>
                        </div>
                    </div>

                    <template x-if="cameraError">
                        <p class="text-xs font-semibold text-rose-600 px-1" x-text="cameraError"></p>
                    </template>

                    {{-- Primary Royal Blue Scan Button --}}
                    <button type="button" @click="triggerMobileScan()"
                            class="hsm-primary-btn px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white font-bold text-[15px] gap-2 cursor-pointer shadow-sm transition active:scale-[0.98]">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                        </svg>
                        <span>{{ __('Start Scanning') }}</span>
                    </button>

                    {{-- Soft Info Box --}}
                    <div class="px-3.5 py-2.5 rounded-xl bg-[#F3F5F9] border border-[#E2E8F0] flex items-center gap-3">
                        <div class="w-7 h-7 rounded-full bg-[#1453B8] text-white flex items-center justify-center text-xs font-bold shrink-0">i</div>
                        <div class="w-px h-6 bg-[#CBD5E1] shrink-0"></div>
                        <p class="text-xs text-[#0F2952] leading-snug">
                            {{ __('Make sure the barcode or QR code is clearly visible within the frame.') }}
                        </p>
                    </div>

                    {{-- Centered Cancel Button --}}
                    <div class="flex justify-center pt-1">
                        <button type="button" @click="closeModal()"
                                class="hsm-cancel-btn border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#0F2952] font-bold text-xs cursor-pointer transition active:scale-[0.98]">
                            <span>{{ __('Cancel') }}</span>
                        </button>
                    </div>
                </div>

                {{-- SUB-VIEW B: ENTER MANUALLY (Stays inside Mobile Modal, NO redirect to Barcode Machine Station) --}}
                <div x-show="mobileSubTab === 'manual'" class="space-y-3.5">
                    <div class="p-4 rounded-xl bg-[#F3F5F9] border border-[#E2E8F0] space-y-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-[#E8F1FD] text-[#1453B8] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 014.5 3.75h15A2.25 2.25 0 0121.75 6v3.776"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-[#0F2952]">{{ __('Enter Serial Number / MAC / Model') }}</h4>
                                <p class="text-[11px] text-slate-500">{{ __('Type the S/N, MAC address, or barcode value manually.') }}</p>
                            </div>
                        </div>

                        <input type="text"
                               x-model="gunInput"
                               @keydown.enter.prevent="if (gunInput && gunInput.trim()) { processGunScan(); mobileSubTab = 'scan'; }"
                               placeholder="{{ __('e.g. FW2596522 or F8:20:97:E3:33:91') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-mono text-slate-900 focus:outline-none focus:border-[#1453B8] uppercase">

                        <button type="button"
                                @click="if (gunInput && gunInput.trim()) { processGunScan(); mobileSubTab = 'scan'; }"
                                class="hsm-primary-btn px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white font-bold text-sm gap-2 cursor-pointer shadow-sm transition active:scale-[0.98]">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            <span>{{ __('Add Serial / Code') }}</span>
                        </button>
                    </div>

                    <div class="flex justify-center">
                        <button type="button" @click="mobileSubTab = 'scan'"
                                class="hsm-cancel-btn border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#0F2952] font-bold text-xs cursor-pointer transition active:scale-[0.98]">
                            <span>{{ __('Back to Scanner') }}</span>
                        </button>
                    </div>
                </div>

                <!-- In-App Interactive Label Cropper Screen for HTTP LAN -->
                <div x-show="cropperOpen" class="fixed inset-0 z-[100010] bg-[#F1F5F9] flex flex-col justify-between overflow-hidden select-none" style="display: none;">
                    <!-- Top Deep Navy Header -->
                    <div class="relative z-20 flex items-center justify-between px-4 py-3 bg-[#0F2952] shadow-sm">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-9 h-9 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center text-white shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[15px] font-bold text-white tracking-tight block leading-tight truncate">
                                    {{ __('Target Barcode / QR Code') }}
                                </span>
                                <p class="text-[11px] text-blue-100/80 truncate mt-0.5">{{ __('Tap anywhere or drag box over S/N, MAC, or QR code') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="closeCropper()" class="hsm-icon-btn rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/15 text-sm font-bold cursor-pointer transition">
                            ✕
                        </button>
                    </div>

                    <!-- Quick Target Presets Toolbar (4-column grid, fits cleanly without clipping) -->
                    <div class="relative z-20 grid grid-cols-4 gap-2 px-3 py-2.5 bg-white border-b border-[#E2E8F0]">
                        <button type="button" @click="rotateModalCropper(90)"
                                class="hsm-preset-btn rounded-xl bg-[#E8F1FD] hover:bg-[#D7E7FB] text-[#1453B8] border border-[#CFE0FA] font-bold text-[11px] gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                            <svg class="w-4 h-4 text-[#1453B8] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span class="leading-tight text-center">{{ __('Rotate 90°') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('barcode')"
                                class="hsm-preset-btn rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                            <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10M8 7v10M12 7v10M16 7v10M20 7v10"/></svg>
                            <span class="leading-tight text-center">{{ __('Barcode Box') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('qr')"
                                class="hsm-preset-btn rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                            <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                            <span class="leading-tight text-center">{{ __('QR Code Box') }}</span>
                        </button>
                        <button type="button" @click="setModalCropperPreset('reset')"
                                class="hsm-preset-btn rounded-xl bg-white hover:bg-slate-50 text-[#0F2952] border border-[#CBD5E1] font-bold text-[11px] gap-1 cursor-pointer active:scale-95 transition shadow-xs">
                            <svg class="w-4 h-4 text-[#0F2952] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
                            <span class="leading-tight text-center">{{ __('Center') }}</span>
                        </button>
                    </div>

                    <div id="{{ $modalId }}-cropper-stage" class="relative flex-1 w-full h-full overflow-hidden flex items-center justify-center p-2 select-none touch-none bg-[#1D1B18]">
                        <img id="{{ $modalId }}-cropper-img" :src="cropperSrc" class="max-w-full max-h-full object-contain pointer-events-auto" alt="Label Preview" @load="initModalCropper()">

                        <div id="{{ $modalId }}-cropper-reticle"
                             class="absolute z-10 rounded-xl border-2 border-white/85 shadow-[0_0_0_9999px_rgba(15,23,42,0.72)] flex flex-col justify-between p-1.5 cursor-move touch-none select-none transition-shadow"
                             style="width: 270px; height: 100px; left: 50%; top: 50%; transform: translate(-50%, -50%);">

                            <!-- Corner Resize Handles -->
                            <div class="cropper-handle tl absolute -top-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                                <div class="w-5 h-5 border-t-[3.5px] border-l-[3.5px] border-white rounded-tl-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                            </div>
                            <div class="cropper-handle tr absolute -top-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                                <div class="w-5 h-5 border-t-[3.5px] border-r-[3.5px] border-white rounded-tr-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                            </div>

                            <div class="laser-sweep-line absolute left-2 right-2 h-[1.5px] bg-gradient-to-r from-transparent via-white/90 to-transparent shadow-[0_0_8px_rgba(255,255,255,0.75)] pointer-events-none"></div>

                            <div class="self-center text-center pointer-events-none -mt-3">
                                <span class="px-3 py-1 rounded-full bg-[#1453B8] border border-white/25 text-[10px] font-bold text-white uppercase tracking-wider shadow-md inline-flex items-center gap-1 whitespace-nowrap">
                                    <span>{{ __('Move Box to S/N Barcode or QR') }}</span>
                                </span>
                            </div>

                            <div class="cropper-handle bl absolute -bottom-3 -left-3 w-8 h-8 flex items-center justify-center cursor-nesw-resize touch-none">
                                <div class="w-5 h-5 border-b-[3.5px] border-l-[3.5px] border-white rounded-bl-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                            </div>
                            <div class="cropper-handle br absolute -bottom-3 -right-3 w-8 h-8 flex items-center justify-center cursor-nwse-resize touch-none">
                                <div class="w-5 h-5 border-b-[3.5px] border-r-[3.5px] border-white rounded-br-md shadow-[0_0_6px_rgba(255,255,255,0.65)] pointer-events-none"></div>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-20 p-3.5 bg-white border-t border-[#E2E8F0] flex flex-col space-y-2.5">
                        <button type="button" @click="confirmCropperScan()"
                                class="hsm-primary-btn px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white text-sm font-bold shadow-sm gap-2 cursor-pointer active:scale-[0.98] transition">
                            <span>✓ {{ __('Scan Framed Barcode / QR') }}</span>
                        </button>
                        <div class="px-3 py-2 rounded-xl bg-[#E8F1FD] border border-[#CFE0FA] flex items-center gap-2.5">
                            <div class="w-5 h-5 rounded-full bg-[#1453B8] text-white flex items-center justify-center text-[11px] font-bold shrink-0">i</div>
                            <p class="text-[11px] text-[#0F2952] leading-snug">
                                {{ __('Move box over S/N barcode, MAC or QR code to read its exact value.') }}
                            </p>
                        </div>
                    </div>

                    <div class="bg-[#0F2952] px-4 py-2 text-center text-[11px] text-blue-100/90">
                        {{ __('Connected to CCTV CRM ERP • Instant Sync') }}
                    </div>
                </div>

                {{-- SUB-VIEW C: SCAN RESULT VIEW (When codes are captured, matching Image 4) --}}
                <div x-show="collectedCodes.length > 0 && mobileSubTab === 'scan'" class="space-y-3">
                    {{-- Green Success Banner --}}
                    <div class="px-3.5 py-2.5 rounded-xl bg-[#DCFCE7] border border-[#BBF7D0] flex items-center gap-3">
                        <div class="w-7 h-7 rounded-full bg-[#16A34A] text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-[#166534] leading-tight">{{ __('Scan Successful!') }}</h4>
                            <p class="text-[11px] text-[#15803D] mt-0.5">{{ __('Barcode data retrieved successfully.') }}</p>
                        </div>
                    </div>

                    {{-- Captured Label Photo Preview --}}
                    <div x-show="capturedPreviewUrl" class="rounded-xl overflow-hidden border border-[#E2E8F0] bg-[#1D1B18] max-h-40 flex items-center justify-center">
                        <img :src="capturedPreviewUrl" alt="Captured Hardware Label" class="max-h-40 w-full object-contain">
                    </div>

                    {{-- Navy-Headered Product Information Table --}}
                    <div class="rounded-xl border border-[#E2E8F0] bg-white overflow-hidden shadow-xs">
                        <div class="bg-[#0F2952] px-3.5 py-2.5 flex items-center justify-between text-white">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                                </svg>
                                <span class="text-xs font-bold tracking-wide">{{ __('Product Information') }}</span>
                            </div>
                            <span class="text-[11px] text-blue-100 font-semibold"><span x-text="collectedCodes.length"></span> {{ __('scanned') }}</span>
                        </div>

                        <div class="divide-y divide-[#E2E8F0] text-xs">
                            <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2">
                                <span class="text-slate-600 font-medium">{{ __('Product Name') }}</span>
                                <span class="font-bold text-slate-900 truncate" x-text="registerProductName || registerName || '---'"></span>
                            </div>
                            <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2">
                                <span class="text-slate-600 font-medium">{{ __('Model Number') }}</span>
                                <span class="font-mono font-bold text-slate-900 truncate" x-text="registerModel || '---'"></span>
                            </div>
                            <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2">
                                <span class="text-slate-600 font-medium">{{ __('Brand') }}</span>
                                <span class="font-bold text-slate-900 truncate" x-text="registerBrand || '---'"></span>
                            </div>
                            <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2">
                                <span class="text-slate-600 font-medium">{{ __('Serial Number (S/N)') }}</span>
                                <span class="font-mono font-bold text-slate-900 truncate" x-text="registerSerial || (collectedCodes[0] ? cleanBarcode(collectedCodes[0].raw) : '---')"></span>
                            </div>
                            <div class="grid grid-cols-[120px_1fr] items-center px-3.5 py-2">
                                <span class="text-slate-600 font-medium">{{ __('MAC Address') }}</span>
                                <span class="font-mono font-bold text-slate-900 truncate" x-text="registerMac || '---'"></span>
                            </div>
                        </div>

                        {{-- Captured Code Chips (for multi-scan review / removal) --}}
                        <div class="px-3.5 py-2 bg-[#F3F5F9] border-t border-[#E2E8F0] space-y-1.5">
                            <template x-for="(code, idx) in collectedCodes" :key="code.id">
                                <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-white border border-[#E2E8F0] text-[11px] font-mono text-slate-900">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <span class="font-bold text-[10px] px-1.5 py-0.5 rounded bg-[#E8F1FD] text-[#1453B8] shrink-0" x-text="getCodeTagType(code.raw)"></span>
                                        <span class="font-bold select-all truncate" x-text="cleanBarcode(code.raw)"></span>
                                    </div>
                                    <button type="button" @click="removeCollectedCode(idx)" class="hsm-remove-btn rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center cursor-pointer font-bold text-sm transition" title="{{ __('Remove code') }}">&times;</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Action Buttons: + Add & Scan Next, Preview & Save List, Back to Home --}}
                    <div class="space-y-2 pt-1">
                        <button type="button" @click="addCurrentScanToQueue(); triggerMobileScan()"
                                class="hsm-primary-btn px-4 bg-[#1453B8] hover:bg-[#0F4398] text-white font-bold text-sm gap-2 cursor-pointer shadow-sm transition active:scale-[0.98]">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                            </svg>
                            <span>{{ __('Add & Scan Next') }}</span>
                        </button>

                        <button type="button" @click="if (collectedCodes.length > 0) addCurrentScanToQueue(); switchTab('register')"
                                class="hsm-primary-btn px-4 bg-[#0F2952] hover:bg-[#14376E] text-white font-bold text-sm gap-2 cursor-pointer shadow-sm transition active:scale-[0.98]">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('Preview & Save List') }} (<span x-text="queuedItems.length + (collectedCodes.length > 0 ? 1 : 0)">1</span>)</span>
                        </button>

                        <div class="flex justify-center pt-0.5">
                            <button type="button" @click="closeModal()"
                                    class="hsm-cancel-btn border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#0F2952] font-bold text-xs cursor-pointer transition active:scale-[0.98]">
                                <span>{{ __('Back to Home') }}</span>
                            </button>
                        </div>
                    </div>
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

            {{-- MULTI-ITEM BATCH PREVIEW LIST --}}
            <div x-show="queuedItems.length > 0" class="rounded-xl border border-[#E2E8F0] bg-white overflow-hidden shadow-xs space-y-0">
                <div class="bg-[#0F2952] px-3.5 py-2.5 flex items-center justify-between text-white">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                        </svg>
                        <span class="text-xs font-bold tracking-wide">{{ __('Scanned Hardware List Preview') }}</span>
                    </div>
                    <span class="text-[11px] text-blue-100 font-semibold"><span x-text="queuedItems.length"></span> {{ __('items') }}</span>
                </div>

                <div class="divide-y divide-[#E2E8F0]">
                    <template x-for="(item, idx) in queuedItems" :key="item.id">
                        <div class="p-3 space-y-2.5 bg-white">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-[#E8F1FD] text-[#1453B8] text-[11px] font-bold shrink-0" x-text="'#' + (idx + 1)"></span>
                                    <img x-show="item.preview_url" :src="item.preview_url" class="w-8 h-8 rounded object-cover border border-[#E2E8F0] bg-[#1D1B18] shrink-0" alt="Label">
                                    <span x-show="item.status === 'saved'" class="px-2 py-0.5 rounded bg-[#DCFCE7] text-[#166534] text-[10px] font-bold">Saved</span>
                                    <span x-show="item.status === 'saving'" class="px-2 py-0.5 rounded bg-[#E8F1FD] text-[#1453B8] text-[10px] font-bold">Saving...</span>
                                    <span x-show="item.status === 'error'" class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Error</span>
                                </div>
                                <button type="button" @click="removeQueuedItem(idx)" x-show="item.status !== 'saved'"
                                        class="hsm-remove-btn rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center cursor-pointer font-bold text-base transition" title="{{ __('Remove item') }}">&times;</button>
                            </div>

                            <p x-show="item.error" class="text-[11px] text-rose-600 font-semibold" x-text="item.error"></p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('Product Name') }} <span class="text-rose-500">*</span></label>
                                    <input type="text" x-model="item.product_name" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. CP Plus 2.4MP Full HD Camera') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-white text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#1453B8] disabled:bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('Model Number') }}</label>
                                    <input type="text" x-model="item.model" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. CP-URC-TC24PL3C') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-white text-xs font-mono font-semibold text-slate-900 focus:outline-none focus:border-[#1453B8] uppercase disabled:bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('Brand') }}</label>
                                    <input type="text" x-model="item.brand" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. CP Plus / Hikvision') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-white text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#1453B8] disabled:bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('Serial Number (S/N)') }} <span class="text-rose-500">*</span></label>
                                    <input type="text" x-model="item.serial_number" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. 4CM1IJ8Q84H2QFDW') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-[#1453B8] uppercase disabled:bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('MAC Address') }}</label>
                                    <input type="text" x-model="item.mac_address" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. F8:20:97:E3:33:91') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-white text-xs font-mono text-slate-900 focus:outline-none focus:border-[#1453B8] uppercase disabled:bg-slate-50">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">{{ __('Location Tag') }}</label>
                                    <input type="text" x-model="item.location_tag" :disabled="item.status === 'saved'"
                                           placeholder="{{ __('e.g. Main Gate') }}"
                                           class="w-full h-9 px-2.5 rounded-lg border border-[#CBD5E1] bg-[#F3F5F9] text-xs text-slate-900 focus:outline-none focus:border-[#1453B8] disabled:bg-slate-50">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="p-3 bg-[#F3F5F9] border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" @click="switchTab(isMobile ? 'mobile' : 'scanner_gun')"
                                style="height: 36px !important; min-height: 36px !important;"
                                class="px-3 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#0F2952] text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                            <span>+ {{ __('Scan Another Item') }}</span>
                        </button>
                        <button type="button" @click="addEmptyQueuedItem()"
                                style="height: 36px !important; min-height: 36px !important;"
                                class="px-3 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#1453B8] text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                            <span>+ {{ __('Add Item Row') }}</span>
                        </button>
                    </div>
                    <button type="button" @click="saveAllQueuedItems()" :disabled="isSaving"
                            style="height: 36px !important; min-height: 36px !important;"
                            class="px-4 rounded-lg bg-[#1453B8] hover:bg-[#0F4398] text-white text-xs font-bold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5 shadow-xs">
                        <span x-text="isSaving ? '{{ __('Saving...') }}' : '{{ __('Save All Items') }} (' + queuedItems.length + ')'"></span>
                    </button>
                </div>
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
                    <div x-show="queuedItems.length === 0" class="sm:col-span-2 space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Model') }} <span class="text-rose-500">*</span></label>
                            <span x-show="rawScannedTextFor('model')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('model')"></span>
                        </div>
                        <input type="text" name="equipment_name" x-model="registerName" :required="queuedItems.length === 0"
                               placeholder="{{ __('Product name and brand') }}"
                               class="w-full h-[52px] sm:h-[38px] text-xs sm:text-sm rounded-lg sm:rounded-[4px] border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-slate-900 dark:text-white px-3">
                    </div>

                    {{-- Serial Number --}}
                    <div x-show="queuedItems.length === 0" class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('Serial Number') }} <span class="text-rose-500">*</span></label>
                            <span x-show="rawScannedTextFor('serial')" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="'Raw: ' + rawScannedTextFor('serial')"></span>
                        </div>
                        <input type="text" name="serial_number" x-model="registerSerial" :required="queuedItems.length === 0"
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
                    <div class="sm:col-span-2 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0F2952] dark:text-slate-200 whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 text-[#1453B8] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                <span>{{ __('Customer Site / Project') }}</span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <button type="button" onclick="triggerAddCustomerSiteFromScanner()"
                                    style="height: auto !important; min-height: 0 !important; padding: 2px 6px !important;"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#1453B8] dark:text-blue-400 hover:underline cursor-pointer shrink-0 whitespace-nowrap">
                                <span>+ {{ __('Add New Site') }}</span>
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

                    <div x-show="queuedItems.length === 0" class="order-1 sm:order-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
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
