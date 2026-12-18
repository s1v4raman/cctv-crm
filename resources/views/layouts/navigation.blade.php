{{-- SecureVision Modern SaaS Sidebar Navigation Component --}}
<aside class="w-full h-full flex flex-col justify-between shrink-0 bg-[var(--card-bg)] text-[var(--text-main)] select-none overflow-hidden transition-colors duration-200">
    
    {{-- Sidebar Top: Brand Logo matching 56px fixed frame --}}
    <div class="crm-sidebar-header h-[56px] min-h-[56px] max-h-[56px] shrink-0 flex items-center justify-between gap-2 px-3 border-b border-[var(--card-border)] bg-[var(--card-bg)] text-[var(--text-main)] transition-colors duration-200">
        <a href="{{ auth()->user()->homeUrl() }}" class="flex-1 flex items-center justify-center group overflow-hidden min-w-0" title="Precision IT Systems">
            {{-- EXPANDED STATE: Full horizontal brand logo with balanced breathing room — "Precision" recolours with theme accent --}}
            <div :class="{ 'lg:hidden': sidebarCollapsed }" class="flex items-center justify-center w-full h-[42px] max-h-[42px] min-w-0">
                <x-brand-logo class="h-[42px] max-h-[42px] w-auto max-w-full shrink-0" />
            </div>

            {{-- COLLAPSED STATE (Desktop lg:w-20): Centered square brand mark --}}
            <div x-show="sidebarCollapsed" x-cloak class="hidden lg:flex lg:items-center lg:justify-center w-full">
                <x-brand-logo :mark="true" class="h-9 w-9 shrink-0" />
            </div>
        </a>
        
        {{-- Close mobile drawer button (strictly hidden on desktop webpage >= 1024px) --}}
        <div class="lg:hidden crm-sidebar-close-mobile">
            <x-close-button label="Close menu" @click="sidebarOpen = false" />
        </div>
    </div>

    {{-- Navigation Menu Items: Scrollable flex-1 container for all modules --}}
    <nav class="flex-1 min-h-0 overflow-y-auto px-3.5 py-3.5 space-y-4 custom-sidebar-scroll">
        
        {{-- Technician Navigation --}}
        @if(auth()->user()->role === 'technician')
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 flex items-center justify-between">
                    <span class="text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">{{ __('Technician Portal') }}</span>
                    <button type="button" 
                            onclick="window.techVoice ? window.techVoice.handleFabClick() : null" 
                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/60 dark:hover:bg-blue-900/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800 transition cursor-pointer"
                            title="{{ __('Instant Voice Dictation / Speech Recognition') }}">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                        <span>{{ __('Voice') }}</span>
                    </button>
                </div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Field Work Orders (Wrench icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('technician.dashboard') }}"
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('technician.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('technician.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Field Work Orders') }}</span>
                    </a>

                    {{-- Calendar & Tasks Module (Calendar icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('calendar.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('calendar.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('calendar.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="18" height="18" x="3" y="4" rx="3" ry="3"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="16" x2="16" y1="2" y2="6"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="8" x2="8" y1="2" y2="6"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="3" x2="21" y1="10" y2="10"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01M16 17h.01"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Calendar & Tasks') }}</span>
                    </a>

                    {{-- Projects & Sites (Briefcase icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('projects.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('projects.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('projects.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="20" height="14" x="2" y="7" rx="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="2" x2="22" y1="13" y2="13"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Projects & Sites') }}</span>
                    </a>

                    {{-- Installation Sites (Location pin icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('sites.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('sites.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('sites.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-5.5-7-9.5-7-13a7 7 0 0 1 14 0c0 3.5-2.5 7.5-7 13z"/>
                            <circle cx="12" cy="8" r="2.5"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Installation Sites') }}</span>
                    </a>

                    {{-- Daily Wage Workers (Team/Users icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('workers.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ (request()->routeIs('workers.*') && !request()->routeIs('workers.attendance.*')) ? 'crm-active-link' : '' }}" @if((request()->routeIs('workers.*') && !request()->routeIs('workers.attendance.*'))) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ auth()->user()->isAdmin() ? __('Daily Wage Workers') : __('Field Workers') }}</span>
                    </a>

                    {{-- Worker Attendance Maintenance (Calendar/Check icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('workers.attendance.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('workers.attendance.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('workers.attendance.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Worker Attendance') }}</span>
                    </a>
                </div>
            </div>

        {{-- Admin & Staff Comprehensive Navigation --}}
        @elseif(auth()->user()->isOffice())
            
            {{-- 1. Main Overview --}}
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Overview</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Dashboard (Home icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('dashboard') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('dashboard') ? 'crm-active-link' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-9.5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 22V12h6v10"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Dashboard</span>
                    </a>

                    {{-- Calendar & Dispatch (Calendar with dots icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('calendar.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('calendar.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('calendar.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="18" height="18" x="3" y="4" rx="3" ry="3"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="16" x2="16" y1="2" y2="6"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="8" x2="8" y1="2" y2="6"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="3" x2="21" y1="10" y2="10"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01M16 17h.01"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Calendar & Dispatch</span>
                    </a>
                </div>
            </div>

            {{-- 2. Deals & Quotation --}}
            @php
                $isQuotationRoute = request()->routeIs('quotations.*');
                $navDocType = request()->query('doc_type', 'quotation');
                $isQuotationActive = $isQuotationRoute && $navDocType === 'quotation';
                $isSalesPipelineActive = request()->routeIs('goods-receipts.*')
                    || ($isQuotationRoute && in_array($navDocType, ['challan', 'invoice'], true));
            @endphp
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Deals &amp; Quotation</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Leads & Inquiries (User outline icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('leads.index') }}"
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('leads.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('leads.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="7" r="4.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Leads &amp; Inquiries</span>
                    </a>

                    {{-- Site Surveys (Location pin icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('site-surveys.index') }}"
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('site-surveys.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('site-surveys.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-5.5-7-9.5-7-13a7 7 0 0 1 14 0c0 3.5-2.5 7.5-7 13z"/>
                            <circle cx="12" cy="8" r="2.5"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Site Surveys</span>
                    </a>

                    {{-- Quotation (Direct Link) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('quotations.index', ['doc_type' => 'quotation']) }}"
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ $isQuotationActive ? 'crm-active-link' : '' }}" @if($isQuotationActive) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-6"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Quotation</span>
                    </a>

                    {{-- Sales & Pipeline (Expandable Group: GRN, Delivery Challan, Tax Invoice) --}}
                    <div x-data="{ salesOpen: {{ $isSalesPipelineActive ? 'true' : 'false' }} }">
                        <button type="button"
                                @click="if (sidebarCollapsed) { window.location.href = '{{ route('goods-receipts.index') }}'; } else { salesOpen = !salesOpen; }"
                                :title="sidebarCollapsed ? 'Sales & Pipeline' : null"
                                :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'justify-between'"
                                class="w-full group flex items-center gap-3 px-3 py-2 text-sm font-medium transition-colors rounded-lg cursor-pointer {{ $isSalesPipelineActive ? 'crm-active-link' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                                style="{{ $isSalesPipelineActive ? '' : 'background: transparent !important;' }} border: 0 !important; box-shadow: none !important; text-align: left !important;">
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18l-6.75 7.75V18.5l-4.5 2V12.25L3 4.5z"/>
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:sr-only' : ''" class="truncate">Sales &amp; Pipeline</span>
                            </span>
                            <svg :class="[sidebarCollapsed ? 'lg:hidden' : '', salesOpen ? 'rotate-180' : '']"
                                 class="w-4 h-4 shrink-0 transition-transform duration-150 opacity-70"
                                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="salesOpen" x-cloak :class="sidebarCollapsed ? 'lg:hidden' : ''"
                             style="margin-top: 6px; margin-left: 20px; padding-left: 12px; border: 0 !important; border-left: 1.5px solid var(--card-border, #e2e8f0) !important; display: flex; flex-direction: column; gap: 4px;">
                            <a href="{{ route('goods-receipts.index') }}"
                               class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ request()->routeIs('goods-receipts.*') ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                               style="{{ request()->routeIs('goods-receipts.*') ? '' : 'color: var(--text-muted, #64748b);' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.5V16a2 2 0 01-1.1 1.79l-7 3.5a2 2 0 01-1.8 0l-7-3.5A2 2 0 013 16V8.5M21 8.5l-9-4.5-9 4.5M21 8.5l-9 4.5m0 0l-9-4.5m9 4.5v8.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 14.5l1.5 1.5 3-3"/>
                                </svg>
                                <span>GRN</span>
                            </a>
                            <a href="{{ route('quotations.index', ['doc_type' => 'challan']) }}"
                               class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isQuotationRoute && $navDocType === 'challan' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                               style="{{ $isQuotationRoute && $navDocType === 'challan' ? '' : 'color: var(--text-muted, #64748b);' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h11v9H3V6zm11 3h4l3 3v3h-7V9z"/>
                                    <circle cx="7.5" cy="17.5" r="1.75"/>
                                    <circle cx="17.5" cy="17.5" r="1.75"/>
                                </svg>
                                <span>Delivery Challan</span>
                            </a>
                            <a href="{{ route('quotations.index', ['doc_type' => 'invoice']) }}"
                               class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isQuotationRoute && $navDocType === 'invoice' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                               style="{{ $isQuotationRoute && $navDocType === 'invoice' ? '' : 'color: var(--text-muted, #64748b);' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12a1 1 0 011 1v17l-2.5-1.5L14 21l-2-1.5L10 21l-2.5-1.5L5 21V4a1 1 0 011-1z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 8h6M9 12h6M9 16h4"/>
                                </svg>
                                <span>Tax Invoice</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Field Operations & Support --}}
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Field Operations</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Projects & Sites (Briefcase icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('projects.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('projects.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('projects.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="20" height="14" x="2" y="7" rx="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="2" x2="22" y1="13" y2="13"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Projects & Sites') }}</span>
                    </a>

                    {{-- Installation Sites (Location pin icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('sites.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('sites.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('sites.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-5.5-7-9.5-7-13a7 7 0 0 1 14 0c0 3.5-2.5 7.5-7 13z"/>
                            <circle cx="12" cy="8" r="2.5"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Installation Sites') }}</span>
                    </a>

                    @if(auth()->user()->isAdmin())
                    {{-- Sunday Payday Hub (Download icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('wages.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('wages.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('wages.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline stroke-linecap="round" stroke-linejoin="round" points="7 10 12 15 17 10"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="12" x2="12" y1="15" y2="3"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Weekly wages</span>
                    </a>
                    @endif

                    {{-- Ready to Invoice (DCs) (Document icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('documents.to-invoice') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('documents.to-invoice') ? 'crm-active-link' : '' }}" @if(request()->routeIs('documents.to-invoice')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline stroke-linecap="round" stroke-linejoin="round" points="14 2 14 8 20 8"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="16" x2="8" y1="13" y2="13"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="16" x2="8" y1="17" y2="17"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Ready to Invoice (DCs)</span>
                    </a>

                    {{-- Tasks & Field Jobs (Clipboard-check icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('jobs.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('jobs.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('jobs.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Tasks & Field Jobs</span>
                    </a>

                    {{-- Cameras & Assets (Eye icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('equipment.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('equipment.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('equipment.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3.2"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Cameras & Assets</span>
                    </a>
                </div>
            </div>

            {{-- 4. Inventory & Procurement --}}
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Inventory & Procurement</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    @if(auth()->user()->isOffice())
                    {{-- Products & Pricing (Bento 4-squares icon) --}}
                    <a :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('products.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('products.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('products.*')) aria-current="page" @endif
                       title="Product Catalogue & Pricing">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="7" height="7" x="3" y="3" rx="2"/>
                            <rect width="7" height="7" x="14" y="3" rx="2"/>
                            <rect width="7" height="7" x="14" y="14" rx="2"/>
                            <rect width="7" height="7" x="3" y="14" rx="2"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Products &amp; Pricing</span>
                    </a>

                    {{-- Inventory & Stock --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('inventory.index') }}"
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('inventory.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('inventory.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Inventory</span>
                    </a>
                    @endif

                    {{-- Purchase Orders (PO) (Download icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('purchase-orders.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('purchase-orders.*') && !request()->routeIs('purchase-orders.supplierPayments') ? 'crm-active-link' : '' }}" @if(request()->routeIs('purchase-orders.*') && !request()->routeIs('purchase-orders.supplierPayments')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline stroke-linecap="round" stroke-linejoin="round" points="7 10 12 15 17 10"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="12" x2="12" y1="15" y2="3"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Purchase Orders (PO)</span>
                    </a>

                    {{-- Supplier PO Payments --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('purchase-orders.supplierPayments') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('purchase-orders.supplierPayments') ? 'crm-active-link' : '' }}" @if(request()->routeIs('purchase-orders.supplierPayments')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="20" height="14" x="2" y="5" rx="2"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="2" x2="22" y1="10" y2="10"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Supplier PO Payments</span>
                    </a>

                    {{-- Suppliers & Vendors (Globe icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('suppliers.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('suppliers.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('suppliers.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="2" x2="22" y1="12" y2="12"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Suppliers & Vendors</span>
                    </a>

                    {{-- Purchase Returns & Debit Notes --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('purchase-returns.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('purchase-returns.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('purchase-returns.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Purchase Returns</span>
                    </a>
                </div>
            </div>

            {{-- 4b. Reports Module (Expandable Group: GRN Report, PO Report, DC Report, Tax Invoice Report, Transaction Report) --}}
            @php
                $isProcurementReports = request()->routeIs('reports.procurement.*');
                $isTransactionReports = request()->routeIs('reports.transactions.*');
                $isReportsGroupActive = $isProcurementReports || $isTransactionReports;
                $rawReportTab = request()->query('tab', 'grn');
                $activeReportTab = match ($rawReportTab) {
                    'stock', 'grn' => 'grn',
                    'purchases', 'po' => 'po',
                    'projects', 'dc' => 'dc',
                    'payables', 'invoice' => 'invoice',
                    default => 'grn',
                };
            @endphp
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Reports</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div x-data="{ reportsOpen: {{ $isReportsGroupActive ? 'true' : 'false' }} }">
                <button type="button"
                        @click="if (sidebarCollapsed) { window.location.href = '{{ route('reports.procurement.index', ['tab' => 'grn']) }}'; } else { reportsOpen = !reportsOpen; }"
                        :title="sidebarCollapsed ? 'Reports' : null"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'justify-between'"
                        class="w-full group flex items-center gap-3 px-3 py-2 text-sm font-medium transition-colors rounded-lg cursor-pointer {{ $isReportsGroupActive ? 'crm-active-link' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                        style="{{ $isReportsGroupActive ? '' : 'background: transparent !important;' }} border: 0 !important; box-shadow: none !important; text-align: left !important;">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''" class="truncate">Reports</span>
                    </span>
                    <svg :class="[sidebarCollapsed ? 'lg:hidden' : '', reportsOpen ? 'rotate-180' : '']"
                         class="w-4 h-4 shrink-0 transition-transform duration-150 opacity-70"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="reportsOpen" x-cloak :class="sidebarCollapsed ? 'lg:hidden' : ''"
                     style="margin-top: 6px; margin-left: 20px; padding-left: 12px; border: 0 !important; border-left: 1.5px solid var(--card-border, #e2e8f0) !important; display: flex; flex-direction: column; gap: 4px;">
                    {{-- GRN Report --}}
                    <a href="{{ route('reports.procurement.index', ['tab' => 'grn']) }}"
                       class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isProcurementReports && $activeReportTab === 'grn' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                       style="{{ $isProcurementReports && $activeReportTab === 'grn' ? '' : 'color: var(--text-muted, #64748b);' }}"
                       @if($isProcurementReports && $activeReportTab === 'grn') aria-current="page" @endif>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.5V16a2 2 0 01-1.1 1.79l-7 3.5a2 2 0 01-1.8 0l-7-3.5A2 2 0 013 16V8.5M21 8.5l-9-4.5-9 4.5M21 8.5l-9 4.5m0 0l-9-4.5m9 4.5v8.5"/>
                        </svg>
                        <span>GRN Report</span>
                    </a>

                    {{-- PO Report --}}
                    <a href="{{ route('reports.procurement.index', ['tab' => 'po']) }}"
                       class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isProcurementReports && $activeReportTab === 'po' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                       style="{{ $isProcurementReports && $activeReportTab === 'po' ? '' : 'color: var(--text-muted, #64748b);' }}"
                       @if($isProcurementReports && $activeReportTab === 'po') aria-current="page" @endif>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>PO Report</span>
                    </a>

                    {{-- DC Report --}}
                    <a href="{{ route('reports.procurement.index', ['tab' => 'dc']) }}"
                       class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isProcurementReports && $activeReportTab === 'dc' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                       style="{{ $isProcurementReports && $activeReportTab === 'dc' ? '' : 'color: var(--text-muted, #64748b);' }}"
                       @if($isProcurementReports && $activeReportTab === 'dc') aria-current="page" @endif>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h11v9H3V6zm11 3h4l3 3v3h-7V9z"/>
                            <circle cx="7.5" cy="17.5" r="1.75"/>
                            <circle cx="17.5" cy="17.5" r="1.75"/>
                        </svg>
                        <span>DC Report</span>
                    </a>

                    {{-- Tax Invoice Report --}}
                    <a href="{{ route('reports.procurement.index', ['tab' => 'invoice']) }}"
                       class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isProcurementReports && $activeReportTab === 'invoice' ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                       style="{{ $isProcurementReports && $activeReportTab === 'invoice' ? '' : 'color: var(--text-muted, #64748b);' }}"
                       @if($isProcurementReports && $activeReportTab === 'invoice') aria-current="page" @endif>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12a1 1 0 011 1v17l-2.5-1.5L14 21l-2-1.5L10 21l-2.5-1.5L5 21V4a1 1 0 011-1z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 8h6M9 12h6M9 16h4"/>
                        </svg>
                        <span>Tax Invoice Report</span>
                    </a>

                    {{-- Transaction Report --}}
                    <a href="{{ route('reports.transactions.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2 text-[13px] rounded-lg transition-colors {{ $isTransactionReports ? 'crm-active-link font-semibold' : 'hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                       style="{{ $isTransactionReports ? '' : 'color: var(--text-muted, #64748b);' }}"
                       @if($isTransactionReports) aria-current="page" @endif>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                        </svg>
                        <span>Transaction Report</span>
                    </a>
                </div>
                </div>
            </div>

            {{-- 5. Employee & Workforce (Clean Single Link) --}}
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Workspace</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Employee & Workspace (User outline icon) --}}
                    <a :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('employee.hub') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('employee.*') || request()->routeIs('attendance.*') || request()->routeIs('leaves.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('employee.*') || request()->routeIs('attendance.*') || request()->routeIs('leaves.*')) aria-current="page" @endif
                       title="Employees">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Employees</span>
                    </a>

                    {{-- Workers & Daily Wages / Field Workers (Team/Users icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('workers.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ (request()->routeIs('workers.*') && !request()->routeIs('workers.attendance.*')) ? 'crm-active-link' : '' }}" @if((request()->routeIs('workers.*') && !request()->routeIs('workers.attendance.*'))) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ auth()->user()->isAdmin() ? 'Workers & Daily Wages' : 'Field Workers' }}</span>
                    </a>

                    {{-- Worker Attendance Maintenance (Calendar/Check icon) --}}
                    <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('workers.attendance.index') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('workers.attendance.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('workers.attendance.*')) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('Worker Attendance') }}</span>
                    </a>
                </div>
            </div>

            {{-- 6. Finance & Accounting (Clean Single Link) --}}
            <div>
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Finance</div>
                <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                <div class="space-y-1">
                    {{-- Finance & Accounting (Briefcase icon) --}}
                    <a :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('finance.hub') }}" 
                       class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('finance.*') || request()->routeIs('invoices.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('finance.*') || request()->routeIs('invoices.*')) aria-current="page" @endif
                       title="Finance">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect width="20" height="14" x="2" y="7" rx="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                            <line stroke-linecap="round" stroke-linejoin="round" x1="2" x2="22" y1="13" y2="13"/>
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Finance</span>
                    </a>
                </div>
            </div>

            {{-- 7. Analytics & Automation (analytics for office users; alerts and user accounts admin-only) --}}
            @if(auth()->user()->isOffice())
                <div>
                    <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="px-3 mb-1.5 text-[11px] font-bold tracking-wider uppercase text-slate-500 dark:text-slate-400">Analytics & Automation</div>
                    <div :class="sidebarCollapsed ? 'hidden lg:block' : 'hidden'" class="my-2 border-t border-slate-100 dark:border-slate-800"></div>
                    <div class="space-y-1">
                        @if(auth()->user()->isAdmin())
                        {{-- Automated Alerts & SMS (Megaphone icon) --}}
                        <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('alerts.index') }}" 
                           class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('alerts.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('alerts.*')) aria-current="page" @endif>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 11 18-5v12L3 14v-3z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Alerts</span>
                        </a>
                        @endif

                        {{-- Executive Analytics (Sliders/Controls icon) --}}
                        <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('analytics.index') }}" 
                           class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('analytics.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('analytics.*')) aria-current="page" @endif>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="6" y2="6"/>
                                <circle cx="8" cy="6" r="2.5"/>
                                <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="12" y2="12"/>
                                <circle cx="16" cy="12" r="2.5"/>
                                <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="18" y2="18"/>
                                <circle cx="10" cy="18" r="2.5"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">Analytics</span>
                        </a>

                        @if(auth()->user()->isAdmin())
                        {{-- User Accounts & Settings (Two-person team icon) --}}
                        <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('admin.users.index') }}" 
                           class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('admin.users.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">User Accounts &amp; Settings</span>
                        </a>
                        @endif
                    </div>
                </div>
            @endif

        {{-- Any other account: only its profile --}}
        @else
            <div class="space-y-1">
                <a :title="sidebarCollapsed ? $el.textContent.trim() : null" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" href="{{ route('profile.edit') }}"
                   class="group flex items-center gap-3 px-3 py-2 text-sm transition-colors rounded-lg {{ request()->routeIs('profile.*') ? 'crm-active-link' : '' }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ __('My Profile') }}</span>
                </a>
            </div>
        @endif

    </nav>

    {{-- Sidebar Bottom: Comfortable User Profile & Quick Logout (Unified App Design matching Image 3) --}}
    <div class="crm-sidebar-footer sticky bottom-0 z-20 shrink-0 p-3.5 pb-8 sm:pb-6 lg:pb-3.5 border-t border-[var(--card-border)] bg-[var(--card-bg)] text-[var(--text-main)] transition-colors shadow-xs space-y-2.5" style="padding-bottom: max(1.75rem, env(safe-area-inset-bottom, 1.75rem));">
        @if(auth()->user()->role === 'technician')
            <div class="lg:hidden flex items-center justify-between px-2.5 py-2 rounded-xl border border-[var(--card-border)] bg-black/5 dark:bg-white/[0.03]">
                <span class="text-xs font-semibold text-[var(--text-main)] flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#0891B2] dark:text-[#06B6D4]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 3a9 9 0 0 0 0 18V3z" fill="currentColor" stroke="none" />
                    </svg>
                    <span>{{ __('Theme Mode') }}</span>
                </span>
                <button type="button"
                        @click="toggleTheme()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#0891B2]/10 dark:bg-[#06B6D4]/15 text-[#0891B2] dark:text-[#06B6D4] border border-[#0891B2]/25 dark:border-[#06B6D4]/35 cursor-pointer">
                    <span x-text="isDark ? '{{ __('Dark') }}' : '{{ __('Light') }}'"></span>
                </button>
            </div>
        @endif
        <div class="flex items-center justify-between gap-2" :class="sidebarCollapsed ? 'lg:flex-col lg:justify-center lg:gap-2' : ''">
            <div class="flex items-center gap-2.5 min-w-0 flex-1" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                @if(Auth::user()->avatar_url)
                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}" class="w-9 h-9 rounded-full object-cover shrink-0 shadow-xs ring-2 ring-emerald-500/40 dark:ring-emerald-400/40" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                    <div class="hidden w-9 h-9 rounded-full text-white items-center justify-center font-bold text-xs shrink-0 shadow-xs ring-2 ring-emerald-500/40 crm-user-avatar bg-emerald-600 dark:bg-emerald-600">
                        {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                    </div>
                @else
                    <div class="w-9 h-9 rounded-full text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs ring-2 ring-emerald-500/40 crm-user-avatar bg-emerald-600 dark:bg-emerald-600">
                        {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1 truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                    <span class="block text-xs font-bold text-[var(--text-main)] truncate leading-tight">{{ Auth::user()->name }}</span>
                    <span class="block text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold truncate leading-tight">{{ __(Auth::user()->role_title) }}</span>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0" :class="sidebarCollapsed ? 'lg:flex-col' : ''">
                <a aria-label="{{ __('Profile Settings') }}" href="{{ route('profile.edit') }}" title="{{ __('Profile Settings') }}" class="btn-icon w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition !bg-transparent !border-0 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="6" y2="6"/>
                        <circle cx="8" cy="6" r="2"/>
                        <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="12" y2="12"/>
                        <circle cx="16" cy="12" r="2"/>
                        <line stroke-linecap="round" stroke-linejoin="round" x1="4" x2="20" y1="18" y2="18"/>
                        <circle cx="10" cy="18" r="2"/>
                    </svg>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline-flex shrink-0">
                    @csrf
                    <button type="submit"
                            id="sidebar-logout-btn"
                            aria-label="{{ __('Log Out') }}"
                            title="{{ __('Log Out') }}"
                            class="btn-icon sidebar-logout-btn w-8 h-8 rounded-lg text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition cursor-pointer !bg-transparent !border-0 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

</aside>