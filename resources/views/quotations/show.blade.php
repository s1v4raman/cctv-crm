<x-app-layout>
    @php
        $isTechnician = auth()->user()?->isTechnician();
        $isTechnicianRequest = $quotation->status === 'pending_approval' && ($quotation->creator?->isTechnician() || ($quotation->created_by && $quotation->created_by !== auth()->id()));
        $statusColors = [
            'draft'            => ['badge' => 'border-slate-600 bg-slate-800/80 text-slate-300', 'bar' => '#64748b', 'glow' => 'rgba(100,116,139,0.3)'],
            'pending_approval' => ['badge' => 'border-amber-500/30 bg-amber-500/10 text-amber-500', 'bar' => '#f59e0b', 'glow' => 'rgba(245,158,11,0.3)'],
            'approved'         => ['badge' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-400', 'bar' => '#10b981', 'glow' => 'rgba(16,185,129,0.3)'],
            'sent'             => ['badge' => 'border-sky-500/30 bg-sky-500/10 text-sky-400', 'bar' => 'var(--crm-accent, #2563eb)', 'glow' => 'rgba(var(--crm-accent-rgb, 37, 99, 235), 0.3)'],
            'accepted'         => ['badge' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-400', 'bar' => '#34d399', 'glow' => 'rgba(52,211,153,0.3)'],
            'rejected'         => ['badge' => 'border-rose-500/30 bg-rose-500/10 text-rose-400', 'bar' => '#f43f5e', 'glow' => 'rgba(244,63,94,0.3)'],
            'expired'          => ['badge' => 'border-amber-500/30 bg-amber-500/10 text-amber-400', 'bar' => '#f59e0b', 'glow' => 'rgba(245,158,11,0.3)'],
        ];
        $sc = $statusColors[$quotation->status] ?? $statusColors['draft'];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="{{ $isTechnician ? route('technician.dashboard') : route('quotations.index') }}" class="back-link">
                    &larr; Back
                </a>
                <div class="flex items-center gap-3 mt-1">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                        {{ ($quotation->doc_type ?? 'quotation') === 'challan' ? 'Delivery Challan' : (($quotation->doc_type ?? 'quotation') === 'invoice' ? 'Tax Invoice' : 'Quotation') }} {{ $quotation->display_no }}
                    </h2>
                    @php
                        $qStatusColor = 'var(--text-muted)';
                        if ($quotation->status === 'pending_approval') $qStatusColor = '#d97706';
                        elseif ($quotation->status === 'approved') $qStatusColor = '#059669';
                        elseif ($quotation->status === 'sent') $qStatusColor = 'var(--link-color)';
                        elseif ($quotation->status === 'accepted') $qStatusColor = 'var(--status-success-fg)';
                        elseif ($quotation->status === 'rejected') $qStatusColor = 'var(--status-danger-fg)';
                        elseif ($quotation->status === 'expired') $qStatusColor = 'var(--status-warning-fg)';
                    @endphp
                    <span class="text-sm font-bold" style="color: {{ $qStatusColor }};">
                        @if($quotation->status === 'pending_approval')
                            Pending Admin Approval
                        @elseif($quotation->status === 'approved')
                            Approved by Management
                        @elseif($quotation->status === 'sent')
                            Sent to Customer
                        @elseif($quotation->status === 'accepted')
                            Customer Approved
                        @elseif($quotation->status === 'rejected')
                            Customer Rejected
                        @else
                            {{ ucfirst($quotation->status) }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @php
                    $linkedProject = $quotation->project();
                @endphp

                    {{-- Next Work Action: Convert to Project or View Existing Project --}}
                    @if($linkedProject)
                        <a href="{{ route('projects.show', $linkedProject) }}" 
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95" 
                           style="background-color: #059669 !important; color: #ffffff !important;" 
                           title="Open Project Execution Workspace">
                            <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                            <span style="color: #ffffff !important; font-weight: 700;">View Project #{{ $linkedProject->project_code }} &rarr;</span>
                        </a>
                    @else
                        <a href="{{ route('projects.create', ['quotation_id' => $quotation->id, 'lead_id' => $quotation->lead_id]) }}" 
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95" 
                           style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;" 
                           title="Convert this quotation directly into a Project and begin execution">
                            <span style="color: #ffffff !important; font-weight: 700;">Add Project</span>
                        </a>
                    @endif

                    {{-- Action Modals & Links --}}
                    @php
                        $headerDocLabel = ($quotation->doc_type ?? 'quotation') === 'challan'
                            ? 'Delivery Challan'
                            : (($quotation->doc_type ?? 'quotation') === 'invoice' ? 'Tax Invoice' : 'Quotation');
                    @endphp
                    <button type="button" id="btn-header-whatsapp-share" onclick="openWhatsAppModal()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95"
                            style="background-color: #059669 !important; color: #ffffff !important;"
                            title="Share {{ $headerDocLabel }} PDF via WhatsApp">
                        <svg class="w-4 h-4 shrink-0 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.344-1.766-.656-3.094-1.344-5.109-4.484-5.266-4.688-.156-.203-1.266-1.688-1.266-3.219s.797-2.281 1.078-2.594c.281-.313.609-.391.813-.391.203 0 .406.016.578.016.188 0 .438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.109.203-.156.328-.313.516-.156.188-.328.406-.469.547-.156.156-.313.328-.141.641.172.313.781 1.281 1.672 2.078 1.156 1.031 2.125 1.344 2.438 1.5.313.156.484.125.672-.078.188-.203.766-.891.969-1.203.203-.313.406-.266.688-.156.281.109 1.797.844 2.109 1 .313.156.516.234.594.359.078.125.078.734-.172 1.438z"/></svg>
                        <span id="header-wa-btn-label" style="color: #ffffff !important; font-weight: 700;">WhatsApp PDF</span>
                    </button>
                    <button type="button" id="btn-header-email-share" onclick="openEmailModal()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95"
                            style="background-color: #0284c7 !important; color: #ffffff !important;"
                            title="Email {{ $headerDocLabel }} with Attached PDF">
                        <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span id="header-email-btn-label" style="color: #ffffff !important; font-weight: 700;">Email PDF</span>
                    </button>

                {{-- Save Contact to Phone (Google Contacts Web Auto-Sync) --}}
                <button type="button"
                   onclick="openCustomerGoogleContacts()"
                   class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs font-semibold"
                   title="Save contact directly to Google Contacts to auto-sync with Phone & WhatsApp">
                    <span>Save Contact to Phone</span>
                </button>

                {{-- Admin & Staff Approval Action: Only visible when a field technician submitted a quotation request awaiting approval --}}
                @if($isTechnicianRequest && auth()->user()->isOffice())
                    <form method="POST" action="{{ route('quotations.approve', $quotation) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn-primary text-xs cursor-pointer inline-flex items-center gap-1.5 !bg-emerald-600 hover:!bg-emerald-700 !text-white shadow-xs" style="background-color: #059669 !important; color: #ffffff !important;">
                            <svg class="w-3.5 h-3.5 !text-white shrink-0" fill="none" stroke="#ffffff" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Approve Quotation') }}</span>
                        </button>
                    </form>
                @endif

                {{-- Mark as Sent Action: Visible for all users (Admin, Employee, Technician) when quotation is in draft or approved --}}
                @if(in_array($quotation->status, ['draft', 'approved']))
                    <form method="POST" action="{{ route('quotations.markSent', $quotation) }}" class="inline">
                        @csrf
                        <button type="submit" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95 text-white" 
                                style="background-color: #4f46e5 !important; color: #ffffff !important;" 
                                title="Mark quotation as sent to customer">
                            <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                            </svg>
                            <span style="color: #ffffff !important; font-weight: 700;">Mark as Sent</span>
                        </button>
                    </form>
                @endif

                {{-- Customer Response Actions: Approve & Reject (Shown once Quotation has been sent) --}}
                @if(in_array($quotation->status, ['sent', 'approved']))
                    <form method="POST" action="{{ route('quotations.accept', $quotation) }}" class="inline">
                        @csrf
                        <button type="submit" data-confirm="Confirm customer approved this quotation?" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95 text-white" 
                                style="background-color: #059669 !important; color: #ffffff !important;" 
                                title="Customer Approved Quotation">
                            <svg class="w-3.5 h-3.5 !text-white shrink-0" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="!text-white font-bold" style="color: #ffffff !important;">Approve</span>
                        </button>
                    </form>
                    <button type="button" 
                            onclick="document.getElementById('reject-modal').classList.add('open')" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95 text-white" 
                            style="background-color: #e11d48 !important; color: #ffffff !important;" 
                            title="Customer Rejected Quotation">
                        <svg class="w-3.5 h-3.5 text-white shrink-0" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span class="!text-white font-bold" style="color: #ffffff !important;">Reject</span>
                    </button>
                @endif

                @if(in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent']) && (auth()->user()->isOffice() || auth()->id() === $quotation->created_by))
                    <a href="{{ route('quotations.edit', $quotation) }}" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs font-semibold">
                        <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        <span>Edit Scope</span>
                    </a>
                    @if(!in_array($quotation->status, ['accepted', 'paid'], true))
                    <form method="POST" action="{{ route('quotations.clear-data', $quotation) }}"
                          data-confirm="Clear all items &amp; totals inside {{ $quotation->display_no }}? The document format and number will be preserved." class="inline">
                        @csrf
                        <button type="submit" class="btn-secondary text-xs cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 text-amber-700 hover:text-amber-800 hover:border-amber-300 dark:text-amber-400 dark:hover:border-amber-700 shadow-2xs transition" title="Clear items and totals while keeping document number &amp; format">
                            <span>Clear Data</span>
                        </button>
                    </form>
                    @endif
                @endif

                @if(($quotation->status === 'accepted' || (isset($quotedShortageItems) && $quotedShortageItems->isNotEmpty())) && auth()->user()->isOffice())
                    <a href="{{ route('quotations.procurement-check', $quotation) }}" 
                       class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs font-bold text-amber-700 dark:text-amber-400 border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/40"
                       title="{{ __('Inspect Zero & Low Stock Deficit for this Quotation') }}">
                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>{{ __('Stock & Procurement Shortage') }}</span>
                    </a>
                @endif

                @if($quotation->status === 'accepted')

                    @if($quotation->installationJob)
                        <a href="{{ route('jobs.show', $quotation->installationJob) }}" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>View Job</span>
                        </a>
                    @else
                        @if(auth()->user()->isOffice())
                        <form method="POST" action="{{ route('jobs.store', $quotation) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-primary text-xs cursor-pointer inline-flex items-center gap-1.5 shadow-2xs">
                                <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                <span>Create Job</span>
                            </button>
                        </form>
                        @endif
                    @endif
                @endif

                @if(($quotation->doc_type ?? 'quotation') === 'invoice' && auth()->user()->isOffice())
                    @php
                        $qtPaidTotal = (float) $quotation->payments()->sum('amount');
                        $qtBalanceDue = max(0.0, (float) $quotation->total - $qtPaidTotal);
                    @endphp
                    @if($qtBalanceDue > 0.01 && in_array($quotation->status, ['accepted', 'approved', 'partially_paid', 'paid'], true))
                        <button type="button"
                                onclick="document.getElementById('record-payment-modal').classList.add('open')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95"
                                style="background-color: #059669 !important; color: #ffffff !important;"
                                title="Record Full or Partial Payment for this Tax Invoice">
                            <span style="color: #ffffff !important; font-weight: 700;">Record Payment</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </x-slot>

    <style>
        #reject-modal.open, #email-pdf-modal.open, #whatsapp-share-modal.open, #record-payment-modal.open {
            display: flex !important;
        }
        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 11pt; }
            nav, header, .btn, .btn-remove, #reject-modal, #email-pdf-modal, #whatsapp-share-modal, #record-payment-modal, a[href*="quotations"], a[href*="leads"] {
                display: none !important;
            }
            .crm-section { border: none !important; }
        }
    </style>

    <div class="pg-wrap py-6">
        <div class="pg-inner space-y-6">
            {{-- Guided Workflow Pipeline: Direct Next Step Action Banner --}}
            <x-workflow-stage-banner stage="quotation" :model="$quotation" />

            {{-- Post-Save Quoted Low-Stock & Deficit Summary for Customer Quotation --}}
            @if(auth()->user()->isOffice() && isset($quotedShortageItems) && $quotedShortageItems->isNotEmpty())
                <div class="rounded-2xl border border-rose-200 dark:border-rose-800/70 bg-white dark:bg-[#0f172a] p-4 sm:p-5 shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 mb-1">
                                {{ __('Low Stock Alert for :customer', ['customer' => $quotation->lead?->customer_name ?? __('Customer')]) }}
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">
                                {{ __('Quoted Items Below Required Stock (:count)', ['count' => $quotedShortageItems->count()]) }}
                            </h3>
                        </div>
                        <a href="{{ route('quotations.procurement-check', $quotation) }}"
                           class="btn-primary text-xs px-4 py-2 rounded-xl inline-flex items-center justify-center gap-1.5 shrink-0 font-bold">
                            <span>{{ __('Order Shortage (PO)') }}</span>
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <th class="py-2 pr-3">{{ __('Product') }}</th>
                                    <th class="py-2 px-2 text-right">{{ __('In Stock') }}</th>
                                    <th class="py-2 px-2 text-right">{{ __('Quoted Qty') }}</th>
                                    <th class="py-2 px-2 text-right">{{ __('Min / Net Deficit') }}</th>
                                    <th class="py-2 pl-2 text-right">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($quotedShortageItems as $sItem)
                                    <tr>
                                        <td class="py-2 pr-3 font-semibold text-slate-800 dark:text-slate-100">{{ $sItem['item_name'] }}</td>
                                        <td class="py-2 px-2 text-right font-mono font-bold {{ $sItem['is_out'] ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }}">
                                            {{ rtrim(rtrim(number_format($sItem['in_stock'], 2, '.', ''), '0'), '.') }} {{ $sItem['unit'] }}
                                        </td>
                                        <td class="py-2 px-2 text-right font-mono font-bold text-slate-800 dark:text-slate-200">
                                            {{ rtrim(rtrim(number_format($sItem['quoted_qty'], 2, '.', ''), '0'), '.') }} {{ $sItem['unit'] }}
                                        </td>
                                        <td class="py-2 px-2 text-right font-mono font-extrabold text-rose-600 dark:text-rose-400">
                                            {{ rtrim(rtrim(number_format($sItem['net_diff'], 2, '.', ''), '0'), '.') }} {{ $sItem['unit'] }} ({{ __('Need') }} {{ rtrim(rtrim(number_format($sItem['shortfall'], 2, '.', ''), '0'), '.') }})
                                        </td>
                                        <td class="py-2 pl-2 text-right">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sItem['is_out'] ? 'bg-rose-100 dark:bg-rose-950 text-rose-800 dark:text-rose-300' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' }}">
                                                {{ $sItem['is_out'] ? __('Out of Stock') : __('Low Stock') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Admin Preview Banner for Field Quotation Created by Technician / Employee --}}
            @if((auth()->user()->isAdmin() || auth()->user()->isStaff() || auth()->id() === $quotation->created_by) && ($quotation->creator?->isTechnician() || $quotation->creator?->isStaff()))
                <div class="p-4 sm:p-5 rounded-2xl border border-blue-200 dark:border-blue-800 bg-blue-50/90 dark:bg-blue-950/40 text-blue-900 dark:text-blue-100 text-xs shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-200 dark:border-blue-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                        </div>
                        <div>
                            <div class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                <span>{{ __('Field Quotation Format Preview') }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 uppercase">
                                    {{ $quotation->creator->isTechnician() ? __('Technician Created') : __('Employee Created') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                {{ __('Created by :name for :customer (:count items, Grand Total: :total). Direct sharing is unblocked. Tap Preview to review and customize layouts.', [
                                    'name' => $quotation->creator->name,
                                    'customer' => $quotation->lead?->customer_name ?? 'Client',
                                    'count' => $quotation->items->count(),
                                    'total' => \App\Support\Inr::money($quotation->total)
                                ]) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('quotations.preview', $quotation) }}" 
                           class="h-10 sm:h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.98] text-white font-bold text-xs inline-flex items-center gap-2 shadow-xs transition cursor-pointer"
                           title="{{ __('Preview Quotation in Document Formats') }}">
                            <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>{{ __('Preview') }}</span>
                        </a>
                    </div>
                </div>
            @endif

            @php
                $isTechnician = auth()->user()?->isTechnician();
                $isTechnicianRequest = $quotation->status === 'pending_approval' && ($quotation->creator?->isTechnician() || ($quotation->created_by && $quotation->created_by !== auth()->id()));
            @endphp

            @if (session('status'))
                <div class="p-3 rounded border border-emerald-300 bg-emerald-50 text-emerald-800 text-xs">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-3 rounded border border-rose-300 bg-rose-50 text-rose-800 text-xs">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Pending Approval Alert Banner: ONLY displayed when a field technician submitted a quotation request awaiting Admin review & approval --}}
            @if($isTechnicianRequest)
                @if(!$isTechnician)
                    <div class="p-4 sm:p-5 rounded-2xl border border-amber-300 dark:border-amber-800 bg-amber-50/90 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 text-xs shadow-xs space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="font-bold text-sm text-slate-900 dark:text-white">{{ __('Field Quotation Awaiting Admin Review & Approval') }}</strong>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/80 dark:bg-amber-900/80 text-amber-900 dark:text-amber-200">
                                        {{ __('Proposed Layout: Format :fmt (:name)', ['fmt' => $quotation->pdf_format ?? '1', 'name' => $quotation->pdf_format_name]) }}
                                    </span>
                                </div>
                                <p class="text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                                    {{ __('Submitted on-site by') }} <strong class="text-slate-800 dark:text-slate-100">{{ $quotation->creator->name ?? __('Technician') }}</strong>. {{ __('Review the equipment scope and pricing below. Confirm or update the PDF format before approving.') }}
                                </p>
                            </div>
                        </div>

                        @if(auth()->user()->isOffice())
                            <form method="POST" action="{{ route('quotations.approve', $quotation) }}" class="p-3.5 sm:p-4 rounded-xl bg-white dark:bg-slate-900/90 border border-amber-200 dark:border-amber-800/80 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                @csrf
                                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 flex-wrap">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wider">{{ __('Confirm PDF Format:') }}</span>
                                        <div class="inline-flex items-center p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 gap-1">
                                            @foreach(\App\Models\Quotation::FORMATS as $key => $title)
                                                @php $isFmtSelected = ($quotation->pdf_format ?? '1') == $key; @endphp
                                                <label class="px-2.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-all flex items-center gap-1.5 {{ $isFmtSelected ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-xs border border-emerald-500/40' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                                                    <div class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $isFmtSelected ? 'border-emerald-600 bg-emerald-600' : 'border-slate-400 dark:border-slate-500 bg-transparent' }}">
                                                        @if($isFmtSelected)
                                                            <div class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                                        @endif
                                                    </div>
                                                    <input type="radio" name="pdf_format" value="{{ $key }}" {{ $isFmtSelected ? 'checked' : '' }} class="sr-only">
                                                    <span>F{{ $key }}: {{ $title }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-wider">{{ __('Pricing Mode:') }}</span>
                                        <div class="inline-flex items-center p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 gap-1">
                                            <label class="px-2.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-all flex items-center gap-1.5 {{ !$quotation->isTotalCostOnly() ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-xs border border-blue-500/40' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                                                <div class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center shrink-0 {{ !$quotation->isTotalCostOnly() ? 'border-blue-600 bg-blue-600' : 'border-slate-400 dark:border-slate-500 bg-transparent' }}">
                                                    @if(!$quotation->isTotalCostOnly())
                                                        <div class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                                    @endif
                                                </div>
                                                <input type="radio" name="pricing_mode" value="itemized" {{ !$quotation->isTotalCostOnly() ? 'checked' : '' }} class="sr-only">
                                                <span>With Product Cost</span>
                                            </label>
                                            <label class="px-2.5 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-all flex items-center gap-1.5 {{ $quotation->isTotalCostOnly() ? 'bg-white dark:bg-slate-900 text-purple-700 dark:text-purple-400 shadow-xs border border-purple-500/40' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                                                <div class="w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $quotation->isTotalCostOnly() ? 'border-purple-600 bg-purple-600' : 'border-slate-400 dark:border-slate-500 bg-transparent' }}">
                                                    @if($quotation->isTotalCostOnly())
                                                        <div class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                                    @endif
                                                </div>
                                                <input type="radio" name="pricing_mode" value="total_only" {{ $quotation->isTotalCostOnly() ? 'checked' : '' }} class="sr-only">
                                                <span>Total Cost Only</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.98] !text-white font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition cursor-pointer shrink-0" style="color: #ffffff !important; background-color: #059669 !important;">
                                    <svg class="w-4 h-4 !text-white shrink-0" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span class="!text-white font-bold" style="color: #ffffff !important;">{{ __('Approve Format & Quotation') }}</span>
                                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    {{-- Technician View while waiting for office approval --}}
                    <div class="p-4 rounded-2xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 text-xs flex items-start gap-3 shadow-xs">
                        <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 animate-pulse" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <strong class="font-bold text-sm text-slate-900 dark:text-white">{{ __('Submitted for Office Review & Pricing') }}</strong>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/60 dark:bg-amber-900/80 text-amber-900 dark:text-amber-200">
                                    {{ __('Proposed Format: :fmt (:name)', ['fmt' => $quotation->pdf_format ?? '1', 'name' => $quotation->pdf_format_name]) }}
                                </span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                                {{ __('Your equipment list and proposed format have been submitted to office management. As soon as admin reviews and approves the quotation, WhatsApp and Email dispatch will automatically unlock.') }}
                            </p>
                        </div>
                    </div>
                @endif
            @endif

            {{-- Quotation Sent Status Banner & Response Actions --}}
            @if($quotation->status === 'sent')
                <div class="p-4 sm:p-5 rounded-2xl border border-sky-300 dark:border-sky-800 bg-sky-50/90 dark:bg-sky-950/40 text-sky-900 dark:text-sky-200 text-xs shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-sky-100 dark:bg-sky-900/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                            </svg>
                        </div>
                        <div>
                            <strong class="font-bold text-sm text-slate-900 dark:text-white">{{ __('Quotation Sent to Customer') }}</strong>
                            <p class="text-slate-600 dark:text-slate-300 mt-0.5 leading-relaxed">
                                {{ __('This proposal was marked as sent to customer') }} {{ $quotation->sent_at ? $quotation->sent_at->diffForHumans() : '' }}. {{ __('Record customer feedback below:') }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('quotations.accept', $quotation) }}" class="inline">
                            @csrf
                            <button type="submit" data-confirm="Confirm customer approved this quotation?" 
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95 text-white" 
                                    style="background-color: #059669 !important; color: #ffffff !important;" 
                                    title="Record Customer Approval (Accept Quotation)">
                                <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span style="color: #ffffff !important; font-weight: 700;">Approve</span>
                            </button>
                        </form>
                        <button type="button" 
                                onclick="document.getElementById('reject-modal').classList.add('open')" 
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition shadow-xs cursor-pointer hover:opacity-95 text-white" 
                                style="background-color: #e11d48 !important; color: #ffffff !important;" 
                                title="Record Customer Rejection">
                            <svg class="w-4 h-4 shrink-0 text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span style="color: #ffffff !important; font-weight: 700;">Reject</span>
                        </button>
                    </div>
                </div>
            @endif

            @if($quotation->status === 'rejected' && $quotation->rejection_reason)
                <div class="crm-section border-rose-300 bg-rose-50 text-rose-800 text-xs">
                    <p class="font-bold mb-1">Rejection Reason</p>
                    <p>{{ $quotation->rejection_reason }}</p>
                </div>
            @endif

            {{-- Customer-Approved Tax Invoice Payment Summary & Transaction History --}}
            @if(($quotation->doc_type ?? 'quotation') === 'invoice' && in_array($quotation->status, ['accepted', 'approved', 'partially_paid', 'paid'], true))
                @php
                    $invPayments = $quotation->payments()->orderByDesc('paid_on')->orderByDesc('id')->get();
                    $invPaid = (float) $invPayments->sum('amount');
                    $invBalance = max(0.0, (float) $quotation->total - $invPaid);
                @endphp
                <div class="crm-section p-4 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-4 text-xs">
                            <div>
                                <span class="text-slate-500 dark:text-slate-400">Invoice Total:</span>
                                <span class="font-bold text-slate-900 dark:text-white ml-1">₹ {{ number_format((float) $quotation->total, 2) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 dark:text-slate-400">Amount Received:</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 ml-1">₹ {{ number_format($invPaid, 2) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 dark:text-slate-400">Balance Due:</span>
                                <span class="font-bold {{ $invBalance > 0.01 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }} ml-1">₹ {{ number_format($invBalance, 2) }}</span>
                            </div>
                        </div>
                        @if($invBalance > 0.01 && auth()->user()->isOffice())
                            <button type="button"
                                    onclick="document.getElementById('record-payment-modal').classList.add('open')"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer"
                                    style="background-color: #059669 !important; color: #ffffff !important;">
                                <span style="color: #ffffff !important;">+ Record Payment</span>
                            </button>
                        @endif
                    </div>

                    <div class="border-t border-slate-100 dark:border-slate-700 pt-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            Payment Transaction History ({{ $invPayments->count() }})
                        </div>
                        @if($invPayments->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                                    <thead class="text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700">
                                        <tr>
                                            <th class="py-1.5 pr-3">Receipt No</th>
                                            <th class="py-1.5 pr-3">Date</th>
                                            <th class="py-1.5 pr-3">Method</th>
                                            <th class="py-1.5 pr-3">Reference</th>
                                            <th class="py-1.5 pr-3">Notes</th>
                                            <th class="py-1.5 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                        @foreach($invPayments as $pay)
                                            <tr>
                                                <td class="py-1.5 pr-3 font-mono font-semibold">{{ $pay->receipt_no }}</td>
                                                <td class="py-1.5 pr-3 whitespace-nowrap">{{ optional($pay->paid_on)->format('d M Y') }}</td>
                                                <td class="py-1.5 pr-3">{{ $pay->formatted_method }}</td>
                                                <td class="py-1.5 pr-3 font-mono">{{ $pay->reference_no ?: '—' }}</td>
                                                <td class="py-1.5 pr-3 text-slate-500 dark:text-slate-400">{{ $pay->notes ?: '—' }}</td>
                                                <td class="py-1.5 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">₹ {{ number_format((float) $pay->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-700 px-3.5 py-2.5 text-xs text-slate-500 dark:text-slate-400">
                                No payment transactions recorded yet.
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Single-Line Document Controls Bar (Layout, Pricing Mode, Document Type + Preview / Download) --}}
            @php
                $activeFmt = $quotation->pdf_format ?? '1';
                $activePricing = $quotation->pricing_mode ?? 'itemized';
                $activeDocType = $quotation->doc_type ?? 'quotation';
                $fmtNames = ['1' => 'Format 1 (Precision)', '2' => 'Format 2 (NP Solutions)', '3' => 'Format 3 (Linepix)'];
                $pricingNames = ['itemized' => 'With Product Cost & Total', 'total_only' => 'Total Cost Only'];
                $docNames = ['quotation' => 'Quotation', 'challan' => 'Delivery Challan', 'invoice' => 'Tax Invoice'];
            @endphp
            <div class="crm-section p-3 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/90 dark:border-slate-700 shadow-xs"
                 x-data="{ openMenu: null }"
                 @click.outside="openMenu = null"
                 @keydown.escape.window="openMenu = null">
                <div class="flex flex-wrap items-center justify-center gap-2.5 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700">
                    {{-- 1. Layout Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>{{ __('Layout:') }}</span>
                        </span>
                        <button type="button"
                                @click="openMenu = (openMenu === 'layout' ? null : 'layout')"
                                aria-haspopup="listbox"
                                :aria-expanded="openMenu === 'layout' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="show-layout-label">{{ $fmtNames[$activeFmt] ?? 'Format 1 (Precision)' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openMenu === 'layout' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openMenu === 'layout'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[200px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($fmtNames as $fKey => $fLabel)
                                <button type="button"
                                        id="show-tab-fmt-{{ $fKey }}"
                                        onclick="setShowLayoutFormat('{{ $fKey }}')"
                                        @click="openMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $activeFmt == $fKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $fLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $activeFmt == $fKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="h-5 w-px bg-slate-300 dark:bg-slate-700 hidden lg:block"></div>

                    {{-- 2. Pricing Mode Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-[#4d8802] dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('Pricing:') }}</span>
                        </span>
                        <button type="button"
                                @click="openMenu = (openMenu === 'pricing' ? null : 'pricing')"
                                aria-haspopup="listbox"
                                :aria-expanded="openMenu === 'pricing' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="show-pricing-label">{{ $pricingNames[$activePricing] ?? 'With Product Cost & Total' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openMenu === 'pricing' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openMenu === 'pricing'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[215px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($pricingNames as $pKey => $pLabel)
                                <button type="button"
                                        id="show-tab-pricing-{{ $pKey }}"
                                        onclick="setShowPricingMode('{{ $pKey }}')"
                                        @click="openMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $activePricing === $pKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $pLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $activePricing === $pKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="h-5 w-px bg-slate-300 dark:bg-slate-700 hidden lg:block"></div>

                    {{-- 3. Locked Document Type Badge + Non-Destructive Forward Conversion --}}
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-[#4d8802] dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                            <span>{{ __('Document:') }}</span>
                        </span>
                        <span id="show-doc-label"
                              class="h-8 px-2.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-bold text-slate-800 dark:text-slate-100 inline-flex items-center gap-1.5 whitespace-nowrap"
                              title="Document type is locked once created">
                            <span>🔒 {{ $docNames[$activeDocType] ?? 'Quotation' }}</span>
                        </span>

                        @if($activeDocType === 'quotation')
                            <form method="POST" action="{{ route('quotations.convert', $quotation) }}" class="inline">
                                @csrf
                                <input type="hidden" name="target_type" value="challan">
                                <button type="submit"
                                        data-confirm="Create a new Delivery Challan from {{ $quotation->display_no }}? Your original Quotation will remain preserved."
                                        class="h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-950/40 border border-amber-300 dark:border-amber-700 text-xs font-semibold text-amber-800 dark:text-amber-300 shadow-2xs inline-flex items-center gap-1 cursor-pointer whitespace-nowrap transition"
                                        title="Create a new Delivery Challan without removing this Quotation">
                                    <span>+ Delivery Challan</span>
                                </button>
                            </form>
                            @if(!auth()->user()->isTechnician())
                            <form method="POST" action="{{ route('quotations.convert', $quotation) }}" class="inline">
                                @csrf
                                <input type="hidden" name="target_type" value="invoice">
                                <button type="submit"
                                        data-confirm="Create a new Tax Invoice from {{ $quotation->display_no }}? Your original Quotation will remain preserved."
                                        class="h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-950/40 border border-blue-300 dark:border-blue-700 text-xs font-semibold text-blue-700 dark:text-blue-300 shadow-2xs inline-flex items-center gap-1 cursor-pointer whitespace-nowrap transition"
                                        title="Create a new Tax Invoice without removing this Quotation">
                                    <span>+ Tax Invoice</span>
                                </button>
                            </form>
                            @endif
                        @elseif($activeDocType === 'challan' && !auth()->user()->isTechnician())
                            <form method="POST" action="{{ route('quotations.convert', $quotation) }}" class="inline">
                                @csrf
                                <input type="hidden" name="target_type" value="invoice">
                                <button type="submit"
                                        data-confirm="Create a new Tax Invoice from {{ $quotation->display_no }}? Your Delivery Challan and number will remain preserved."
                                        class="h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-950/40 border border-blue-300 dark:border-blue-700 text-xs font-semibold text-blue-700 dark:text-blue-300 shadow-2xs inline-flex items-center gap-1 cursor-pointer whitespace-nowrap transition"
                                        title="Create a new Tax Invoice without removing this Delivery Challan">
                                    <span>+ Tax Invoice</span>
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="h-5 w-px bg-slate-300 dark:bg-slate-700 hidden lg:block"></div>

                    {{-- 4. Preview & Download PDF Buttons (One by One on Same Centered Line) --}}
                    <a id="show-preview-btn"
                       href="{{ route('quotations.preview', [$quotation, $activeFmt, 'pricing_mode' => $activePricing, 'doc_type' => $activeDocType]) }}"
                       class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold bg-[#4d8802] hover:bg-[#3f7002] text-white shadow-xs transition cursor-pointer whitespace-nowrap"
                       title="Open live preview in selected layout and document type">
                        <svg style="width: 14px; height: 14px;" class="shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span id="show-preview-btn-text">{{ $activeDocType === 'challan' ? __('Preview Delivery Challan') : ($activeDocType === 'invoice' ? __('Preview Tax Invoice') : __('Preview Quotation')) }}</span>
                    </a>

                    <a id="show-download-btn"
                       href="{{ route('quotations.download-pdf', [$quotation, $activeFmt, 'pricing_mode' => $activePricing, 'doc_type' => $activeDocType]) }}"
                       class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-bold bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-600 shadow-2xs transition whitespace-nowrap"
                       title="Download PDF directly in active format">
                        <svg style="width: 14px; height: 14px;" class="text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>{{ __('Download PDF') }}</span>
                    </a>
                </div>
            </div>

            {{-- 1. Specifications & Overview: Two-column table inside standard section --}}
            <div class="crm-section">
                <h3>Specifications &amp; Overview</h3>
                <div class="overflow-x-auto">
                    <table class="crm-table w-full">
                        <tbody>
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Quotation Identifier</td>
                                <td style="color: var(--text-main); font-weight: 500;" class="break-words">{{ $quotation->display_no }}</td>
                            </tr>
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Date Issued</td>
                                <td style="color: var(--text-main); font-weight: 500;">{{ $quotation->quotation_date?->format('d M Y') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Valid Until</td>
                                <td style="color: var(--text-main); font-weight: 500;">{{ $quotation->valid_until?->format('d M Y') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Customer</td>
                                <td style="color: var(--text-main); font-weight: 500;" class="break-words">
                                    <a href="{{ route('leads.show', $quotation->lead) }}" class="action-link">
                                        {{ $quotation->lead->customer_name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Customer GSTIN</td>
                                <td style="color: var(--text-main); font-weight: 500;" class="font-mono break-words">{{ $quotation->lead?->gstin ?: '—' }}</td>
                            </tr>
                            @if($quotation->lead->site_address)
                            <tr>
                                <td class="w-2/5 sm:w-1/4" style="color: var(--text-muted); font-weight: 500;">Installation Facility Address</td>
                                <td style="color: var(--text-main); font-weight: 500;" class="break-words">{{ $quotation->lead->site_address }}</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Line Items Table & Pricing Management --}}
            <div class="crm-section">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="!mb-0">Line Items ({{ $quotation->items->count() }})</h3>
                            @if($quotation->isTotalCostOnly())
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800 dark:bg-purple-900/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                    Customer Mode: Total Cost Only
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                    Customer Mode: With Product Cost
                                </span>
                            @endif
                        </div>
                        @if(!$isTechnician)
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('Update unit prices and quantities below. Zero-cost items added by technicians are highlighted for review.') }}
                            </p>
                        @else
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('Equipment and hardware scope for site installation.') }}
                            </p>
                        @endif
                        @if($quotation->isTotalCostOnly())
                            <div class="mt-2 p-2 rounded-lg bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800/80 text-[11px] text-purple-900 dark:text-purple-200 flex items-center gap-2">
                                <svg class="w-4 h-4 text-purple-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span><strong>Lump Sum Mode Active:</strong> Customer-facing PDF, WhatsApp and Email present a consolidated Turnkey CCTV Solution package and grand total (₹{{ number_format($quotation->total, 2) }}). Line item prices are hidden from the client to prevent parts price-shopping.</span>
                            </div>
                        @endif
                    </div>
                    @if(!$isTechnician && in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted']))
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ route('quotations.edit', $quotation) }}" class="btn-primary text-xs font-bold px-4 py-2 rounded-xl shadow-xs" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                                <span>{{ __('Edit') }}</span>
                            </a>
                        </div>
                    @endif
                </div>

                @if(!$isTechnician && in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted']))
                    {{-- Admin quick pricing & quantity editor form --}}
                    <form method="POST" action="{{ route('quotations.update-pricing', $quotation) }}" id="quotation-pricing-form">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="crm-table w-full crm-responsive crm-responsive-form">
                                <thead>
                                    <tr>
                                        <th class="crm-col-index">#</th>
                                        <th>Item / Product</th>
                                        <th>Description</th>
                                        <th class="crm-col-hsn">HSN/SAC Code</th>
                                        <th class="text-right">Qty</th>
                                        <th>Unit</th>
                                        <th class="text-right">Unit Price (₹)</th>
                                        <th class="text-right">GST (%)</th>
                                        <th class="text-right">Subtotal</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="quotation-show-items-body">
                                    @forelse ($quotation->items as $i => $item)
                                        @php
                                            $resolvedHsn = $item->hsn_code ?: ($item->product?->hsn_code ?: $item->resolveHsnCode(true));
                                            $rawHsn = $item->hsn_code ?: ($item->product?->hsn_code ?? '');
                                        @endphp
                                        <tr class="quotation-show-item-row {{ (float)$item->unit_price == 0 ? 'bg-amber-50/50 dark:bg-amber-950/20' : '' }}" id="quotation-item-row-{{ $item->id }}">
                                            <td class="row-index crm-col-index">{{ $i + 1 }}</td>
                                            <td class="font-bold text-slate-900 dark:text-white min-w-[200px]">
                                                <input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}">
                                                <input type="hidden" class="product-id" name="items[{{ $i }}][product_id]" value="{{ $item->product_id ?? '' }}">
                                                <input type="text"
                                                       name="items[{{ $i }}][item_name]"
                                                       value="{{ $item->item_name }}"
                                                       autocomplete="off"
                                                       placeholder="Search camera, NVR, cable..."
                                                       class="item-name crm-item-search-input w-full px-2.5 py-1.5 rounded-lg border border-[#D1D5DB] dark:border-[#334155] bg-white dark:bg-[#0F172A] text-xs font-semibold text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] focus:outline-none">
                                            </td>
                                            <td class="text-xs text-slate-600 dark:text-slate-300 min-w-[140px]">
                                                <input type="text"
                                                       name="items[{{ $i }}][description]"
                                                       value="{{ $item->description ?? '' }}"
                                                       placeholder="Optional desc"
                                                       class="item-description w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-700 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                                            </td>
                                            <td class="crm-col-hsn" style="white-space: nowrap;">
                                                @if(auth()->user()->isAdmin())
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <input type="text"
                                                               name="items[{{ $i }}][hsn_code]"
                                                               value="{{ $rawHsn }}"
                                                               maxlength="8"
                                                               pattern="[0-9]{2,8}"
                                                               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                                                               placeholder="{{ $resolvedHsn }}"
                                                               class="item-hsn crm-hsn-input px-2 py-1 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold focus:border-blue-500 focus:outline-none"
                                                               title="HSN/SAC Code (Max 8 digits)">
                                                        <button type="button"
                                                                onclick="openHsnEditModal({{ $item->id }}, '{{ addslashes($item->item_name) }}', '{{ $rawHsn }}', {{ $item->product_id ? 'true' : 'false' }})"
                                                                class="p-1 text-blue-600 hover:text-blue-800 hover:bg-blue-50 dark:hover:bg-blue-900/40 rounded transition cursor-pointer"
                                                                title="Manage HSN/SAC Code">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                                        </button>
                                                        @if(!empty($rawHsn))
                                                            <button type="button"
                                                                    onclick="confirmDeleteHsn({{ $item->id }}, '{{ addslashes($item->item_name) }}')"
                                                                    class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-900/40 rounded transition cursor-pointer"
                                                                    title="Delete HSN/SAC Code">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                            </button>
                                                        @endif
                                                    </div>
                                                @else
                                                    {{-- Employee & Technician: Read-only badge --}}
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                        {{ $resolvedHsn ?: '—' }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <input type="number" step="1" min="1" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" name="items[{{ $i }}][quantity]" value="{{ max(1, (int) round((float) $item->quantity)) }}" class="item-qty w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold focus:border-blue-500 focus:outline-none">
                                            </td>
                                            <td>
                                                <input type="text" name="items[{{ $i }}][unit]" value="{{ $item->unit ?? 'Nos' }}" class="item-unit w-20 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium focus:border-blue-500 focus:outline-none">
                                            </td>
                                            <td class="text-right" style="white-space: nowrap;">
                                                <div class="inline-flex items-center gap-1 justify-end">
                                                    <span class="text-slate-400 font-bold">₹</span>
                                                    <input type="number" step="0.01" min="0" name="items[{{ $i }}][unit_price]" value="{{ $item->unit_price }}" class="item-unit-price w-28 text-right px-2 py-1 rounded-lg border {{ (float)$item->unit_price == 0 ? 'border-amber-500 ring-2 ring-amber-400 bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200' : 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white' }} text-xs font-bold focus:border-blue-500 focus:outline-none">
                                                </div>
                                                @if((float)$item->unit_price == 0)
                                                    <span class="block text-[10px] text-amber-600 dark:text-amber-400 font-bold text-right mt-0.5">⚠️ Price Required</span>
                                                @endif
                                            </td>
                                            <td class="text-right" style="white-space: nowrap;">
                                                <div class="inline-flex items-center gap-1 justify-end">
                                                    <input type="number" step="0.01" min="0" max="100" name="items[{{ $i }}][tax_percent]" value="{{ $item->tax_percent ?? $quotation->tax_percent ?? 18 }}" class="item-tax w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold focus:border-blue-500 focus:outline-none">
                                                    <span class="text-slate-400 text-xs font-semibold">%</span>
                                                </div>
                                            </td>
                                            <td class="row-subtotal text-right font-bold text-slate-900 dark:text-white" style="white-space: nowrap;">₹{{ number_format((float)$item->total, 2) }}</td>
                                            <td class="text-right">
                                                <button type="submit" form="delete-item-{{ $item->id }}" class="crm-remove-icon-btn" title="Remove" aria-label="Remove">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="quotation-show-empty-row">
                                            <td colspan="10" class="text-center py-6 text-slate-500 text-sm">
                                                No items on this quotation yet. Click <strong>Add Row</strong> below to add one.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3.5 flex items-center gap-2.5 flex-wrap">
                            <button type="button"
                                    id="show-add-item-btn"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition cursor-pointer shadow-2xs">
                                Add Row
                            </button>
                        </div>

                        {{-- Totals Summary & Quick Update Footer --}}
                        <div class="mt-4 pt-4 border-t border-[#ddd] flex flex-col md:flex-row justify-between gap-6 text-sm">
                            <div class="flex-1 space-y-3">
                                @if($quotation->notes)
                                    <div class="p-3 rounded border border-[#ddd] bg-[#f9f9f9] text-xs text-slate-700 leading-relaxed">
                                        <span class="font-bold block mb-1">Notes &amp; Scope:</span>
                                        {{ $quotation->notes }}
                                    </div>
                                @endif
                                <div class="flex items-center gap-3 pt-2">
                                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.98] !text-white font-bold text-xs sm:text-sm inline-flex items-center gap-2 shadow-sm transition cursor-pointer" style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                                        <svg class="w-4 h-4 !text-white" fill="none" stroke="#ffffff" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        <span class="!text-white font-bold">{{ __('Update Items & Recalculate') }}</span>
                                    </button>
                                </div>
                            </div>

                            <div class="w-full md:w-80 space-y-2.5 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-slate-500 dark:text-slate-400 font-semibold">Subtotal</span>
                                    <span class="font-bold text-slate-900 dark:text-white">₹{{ number_format((float)$quotation->subtotal, 2) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <label class="text-slate-500 dark:text-slate-400 font-semibold">Discount (₹)</label>
                                    <input type="number" step="0.01" min="0" name="discount" value="{{ $quotation->discount }}" class="w-28 text-right px-2 py-1 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold">
                                </div>
                                <div class="flex justify-between items-center text-xs pb-2 border-b border-slate-200 dark:border-slate-700">
                                    <label class="text-slate-500 dark:text-slate-400 font-semibold">Default GST (%)</label>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">₹{{ number_format((float)$quotation->tax_amount, 2) }}</span>
                                        <input type="number" step="0.01" min="0" max="100" name="tax_percent" value="{{ $quotation->tax_percent }}" class="w-20 text-right px-2 py-1 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold" title="Default GST %">
                                    </div>
                                </div>
                                <div class="flex justify-between items-center text-sm font-black text-slate-900 dark:text-white pt-1">
                                    <span>Grand Total</span>
                                    <span class="text-base text-blue-600 dark:text-blue-400">₹{{ number_format((float) round((float) $quotation->total, 0, PHP_ROUND_HALF_UP), 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </form>

                    {{-- Hidden individual delete item forms to avoid form nesting --}}
                    @foreach ($quotation->items as $item)
                        <form id="delete-item-{{ $item->id }}" method="POST" action="{{ route('quotation-items.destroy', $item) }}" data-confirm="Remove '{{ $item->item_name }}' from quotation?" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    @endforeach

                @else
                    {{-- Standard view for Technicians and Completed/Accepted Quotes --}}
                    @php
                        $showPricesToViewer = true;
                    @endphp
                    <div class="overflow-x-auto">
                        <table class="crm-table w-full">
                            <thead>
                                <tr>
                                    <th class="crm-col-index">#</th>
                                    <th>Item / Product</th>
                                    <th>Description</th>
                                    <th class="crm-col-hsn">HSN/SAC Code</th>
                                    <th class="text-right">Qty</th>
                                    <th>Unit</th>
                                    @if($showPricesToViewer)
                                        <th class="text-right">Unit Price</th>
                                        <th class="text-right">GST (%)</th>
                                        <th class="text-right">Subtotal</th>
                                    @endif
                                    @if(!$isTechnician && in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted']))
                                        <th class="text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($quotation->items as $i => $item)
                                    @php
                                        $resolvedHsn = $item->hsn_code ?: ($item->product?->hsn_code ?: $item->resolveHsnCode(true));
                                    @endphp
                                    <tr>
                                        <td class="crm-col-index">{{ $i + 1 }}</td>
                                        <td class="font-bold text-slate-900 dark:text-white">{{ $item->item_name }}</td>
                                        <td>{{ $item->description ?? '—' }}</td>
                                        <td class="crm-col-hsn">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                {{ $resolvedHsn ?: '—' }}
                                            </span>
                                        </td>
                                        <td class="text-right font-medium">{{ $item->quantity }}</td>
                                        <td>{{ $item->unit ?? '—' }}</td>
                                        @if($showPricesToViewer)
                                            <td class="text-right" style="white-space: nowrap;">₹{{ number_format((float)$item->unit_price, 2) }}</td>
                                            <td class="text-right font-mono text-xs" style="white-space: nowrap;">{{ rtrim(rtrim(number_format((float)($item->tax_percent ?? $quotation->tax_percent ?? 18), 2, '.', ''), '0'), '.') }}%</td>
                                            <td class="text-right font-bold text-slate-900 dark:text-white" style="white-space: nowrap;">₹{{ number_format((float)$item->total, 2) }}</td>
                                        @endif
                                        @if(!$isTechnician && in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted']))
                                            <td class="text-right">
                                                <form method="POST" action="{{ route('quotation-items.destroy', $item) }}"
                                                      data-confirm="Remove this item?" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="danger-link text-xs cursor-pointer">Remove</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $showPricesToViewer ? 10 : 7 }}" class="text-center py-6 text-slate-500 text-sm">
                                            No items on this quotation yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Totals Summary --}}
                    <div class="mt-4 pt-4 border-t border-[#ddd] flex flex-col md:flex-row justify-between gap-6 text-sm">
                        <div class="flex-1">
                            @if($quotation->notes)
                                <div class="p-3 rounded border border-[#ddd] bg-[#f9f9f9] text-xs text-slate-700 leading-relaxed">
                                    <span class="font-bold block mb-1">Notes &amp; Scope:</span>
                                    {{ $quotation->notes }}
                                </div>
                            @endif
                        </div>
                        @if($showPricesToViewer)
                        <div class="w-full md:w-72 space-y-2">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Subtotal</span>
                                <span class="font-medium text-slate-900">₹{{ number_format((float)$quotation->subtotal, 2) }}</span>
                            </div>
                            @if($quotation->discount > 0)
                            <div class="flex justify-between text-red-600">
                                <span>Discount</span>
                                <span class="font-medium">−₹{{ number_format((float)$quotation->discount, 2) }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between pb-2 border-b border-[#ddd]">
                                <span class="text-slate-500">GST (Item-wise)</span>
                                <span class="font-medium text-slate-900">₹{{ number_format((float)$quotation->tax_amount, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-base font-bold text-slate-900">
                                <span>Grand Total</span>
                                <span>₹{{ number_format((float) round((float) $quotation->total, 0, PHP_ROUND_HALF_UP), 2) }}</span>
                            </div>
                            @if($isTechnician && in_array($quotation->status, ['approved', 'sent']))
                                <div class="pt-2">
                                    <div class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-[11px] text-emerald-800 dark:text-emerald-300 font-bold flex items-center gap-1.5">
                                        <span>✅</span>
                                        <span>{{ __('Approved by Admin. Ready to share quotation with customer.') }}</span>
                                    </div>
                                </div>
                            @elseif($isTechnician && $quotation->status === 'pending_approval')
                                <div class="pt-2">
                                    <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-800 dark:text-amber-300 font-semibold flex items-center gap-1.5">
                                        <span>⏳</span>
                                        <span>{{ __('Quotation recorded with on-site pricing. Awaiting final Admin review before customer sharing.') }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- 3. Audit Trail --}}
            <div class="crm-section">
                <h3>Audit Trail &amp; Lifecycle History</h3>
                <div class="overflow-x-auto">
                    <table class="crm-table w-full">
                        <thead>
                            <tr>
                                <th>Status Event</th>
                                <th>Remarks</th>
                                <th>Changed By</th>
                                <th class="text-right">Date &amp; Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($quotation->statusHistories as $h)
                                <tr>
                                    <td class="font-medium text-slate-900">
                                        {{ $h->old_status ? ucfirst($h->old_status) . ' → ' : 'Created as ' }}{{ ucfirst($h->new_status) }}
                                    </td>
                                    <td>{{ $h->remarks ?: '—' }}</td>
                                    <td style="white-space: nowrap;">{{ $h->changedBy->name ?? 'System' }}</td>
                                    <td class="text-right" style="white-space: nowrap;">{{ $h->created_at->format('d M Y, h:i A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-6 text-slate-500 text-sm">
                                        No status changes recorded yet
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- Record Payment Modal (Tax Invoice Full / Partial Payment) --}}
    @if(($quotation->doc_type ?? 'quotation') === 'invoice' && auth()->user()->isOffice())
        @php
            $modalPaid = (float) $quotation->payments()->sum('amount');
            $modalBalance = max(0.0, (float) $quotation->total - $modalPaid);
        @endphp
        <div id="record-payment-modal" style="display:none;position:fixed;inset:0;z-index:50;background:rgba(6,9,19,0.75);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem;">
            <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-emerald-500/30 rounded-2xl p-6 max-w-lg w-full shadow-2xl">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h4 class="text-lg font-bold text-slate-900 dark:text-white uppercase font-heading">Record Payment</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Invoice {{ $quotation->display_no }} &bull; Balance Due: <strong class="text-emerald-600 dark:text-emerald-400">₹ {{ number_format($modalBalance, 2) }}</strong>
                        </p>
                    </div>
                    <x-close-button onclick="document.getElementById('record-payment-modal').classList.remove('open')" :label="__('Close')" />
                </div>
                <form method="POST" action="{{ route('quotations.payments.store', $quotation) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Amount Received (₹) <span class="required-marker">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ number_format($modalBalance, 2, '.', '') }}"
                               value="{{ number_format($modalBalance, 2, '.', '') }}" required
                               class="crm-input w-full text-sm" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="crm-label text-xs font-semibold mb-1">Paid On <span class="required-marker">*</span></label>
                            <input type="date" name="paid_on" value="{{ date('Y-m-d') }}" required
                                   class="crm-input w-full text-sm" />
                        </div>
                        <div>
                            <label class="crm-label text-xs font-semibold mb-1">Method <span class="required-marker">*</span></label>
                            <select name="method" required data-searchable="false"
                                    class="crm-select no-custom-select w-full text-sm">
                                @foreach(\App\Models\Payment::METHODS as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" @selected($mKey === 'cash')>{{ $mLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Reference / UTR No.</label>
                        <input type="text" name="reference_no" placeholder="e.g. UPI / NEFT / Cheque Ref"
                               class="crm-input w-full text-sm" />
                    </div>
                    <div>
                        <label class="crm-label text-xs font-semibold mb-1">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Optional payment remarks..."
                                  class="crm-input w-full text-sm"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" onclick="document.getElementById('record-payment-modal').classList.remove('open')"
                                class="btn-md min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 transition">Cancel</button>
                        <button type="submit" class="btn-md min-h-[40px] px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-xs">
                            <span style="color: #ffffff !important;">Save Payment</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Reject Modal --}}
    <div id="reject-modal" style="display:none;position:fixed;inset:0;z-index:50;background:rgba(6,9,19,0.8);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:1rem;">
        <div class="bg-[#0F172A] border border-rose-500/30 rounded-2xl p-6 max-w-md w-full shadow-2xl">
            <h4 class="text-lg font-bold text-white uppercase font-heading mb-1">Reject Quotation</h4>
            <p class="text-xs text-slate-400 mb-4">Please provide the reason why the customer rejected this quotation.</p>
            <form method="POST" action="{{ route('quotations.reject', $quotation) }}">
                @csrf
                <textarea aria-label="Rejection reason" name="rejection_reason" class="w-full bg-[#060913] border border-slate-700 rounded-xl p-3 text-sm text-white placeholder-slate-500 focus:border-rose-500 focus:outline-none min-h-[100px] mb-4" required
                          placeholder="e.g. Price too high, customer chose another vendor…"></textarea>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="document.getElementById('reject-modal').classList.remove('open')"
                            class="btn-md min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-300 text-sm font-semibold hover:bg-slate-700 transition">Cancel</button>
                    <button type="submit" class="btn-md min-h-[44px] px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-bold transition">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Send PDF via System Email App & SMTP Modal --}}
    <div id="email-pdf-modal" style="display:none;"
         class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="crm-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl max-w-2xl w-full my-auto flex flex-col max-h-[90vh] overflow-hidden text-slate-800 dark:text-slate-200">
            
            {{-- Fixed Modal Header (Never cut off or hidden) --}}
            <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0 bg-white dark:bg-slate-900">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    @php
                        $modalDocType = $quotation->doc_type ?? 'quotation';
                        $modalDocLabel = $modalDocType === 'challan' ? 'Delivery Challan' : ($modalDocType === 'invoice' ? 'Tax Invoice' : 'Quotation');
                        $modalDocPrefix = $modalDocType === 'challan' ? 'Delivery_Challan' : ($modalDocType === 'invoice' ? 'Tax_Invoice' : 'Quotation');
                        $modalSafeNo = str_replace(['/', '\\', ' '], '_', (string) $quotation->quotation_no);
                        $modalFmtNames = ['1' => 'Format 1 (Precision)', '2' => 'Format 2 (NP Solutions)', '3' => 'Format 3 (Linepix)'];
                        $modalPricingNames = ['itemized' => 'With Product Cost & Total', 'total_only' => 'Total Cost Only'];
                        $modalActiveFmt = $quotation->pdf_format ?? '1';
                        $modalActivePricing = $quotation->pricing_mode ?? 'itemized';
                    @endphp
                    <div>
                        <h3 id="email-modal-title" class="text-base font-bold text-slate-900 dark:text-white leading-tight">Email {{ $modalDocLabel }} to Customer</h3>
                        <p id="email-modal-subtitle" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Send {{ strtolower($modalDocLabel) }} PDF via Outlook (Auto-Attach), Gmail Web, or server SMTP</p>
                    </div>
                </div>
                <x-close-button onclick="closeEmailModal()" />
            </div>

            {{-- Scrollable Form Content Body --}}
            <div class="p-4 sm:p-6 overflow-y-auto space-y-4 flex-1">
                
                {{-- Live Attached PDF Status Card --}}
                <div class="p-4 rounded-xl bg-gradient-to-r from-blue-50/90 to-indigo-50/90 dark:from-blue-950/40 dark:to-indigo-950/40 border border-blue-200 dark:border-blue-800/80 flex items-start justify-between gap-3 flex-wrap">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-black shadow-xs shrink-0 mt-0.5">
                            PDF
                        </div>
                        <div class="text-xs space-y-0.5">
                            <div class="font-bold text-slate-900 dark:text-white flex items-center gap-2 flex-wrap">
                                <span id="email-pdf-attached-name" class="font-mono text-xs">{{ $modalDocPrefix }}_{{ $modalSafeNo }}.pdf</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 whitespace-nowrap">
                                    {{ __('Auto-Attached') }}
                                </span>
                            </div>
                            <div class="text-slate-600 dark:text-slate-300" id="email-pdf-attached-desc">
                                Layout: <strong class="text-blue-600 dark:text-blue-400" id="email-active-format-label">{{ $modalFmtNames[$modalActiveFmt] ?? 'Format 1 (Precision)' }} • {{ $modalPricingNames[$modalActivePricing] ?? 'With Product Cost & Total' }}</strong> • Total: <strong>₹{{ number_format((float)$quotation->total, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Layout & Pricing Method Controls (Exact Top-Bar Dropdown Style + Stacked Preview & Download PDF) --}}
                <div class="flex flex-col sm:flex-row sm:flex-nowrap items-stretch sm:items-center justify-between gap-2.5 p-3 rounded-xl bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 shadow-2xs"
                     x-data="{ openEmailMenu: null }"
                     @click.outside="openEmailMenu = null"
                     @keydown.escape.window="openEmailMenu = null">
                    <input type="hidden" id="email-modal-format" name="pdf_format" value="{{ $modalActiveFmt }}">
                    <input type="hidden" id="email-modal-pricing" name="pricing_mode" value="{{ $modalActivePricing }}">

                    <div class="flex flex-wrap items-center gap-2 min-w-0">

                    {{-- Layout Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>{{ __('Layout:') }}</span>
                        </span>
                        <button type="button"
                                @click="openEmailMenu = (openEmailMenu === 'layout' ? null : 'layout')"
                                aria-haspopup="listbox"
                                :aria-expanded="openEmailMenu === 'layout' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="email-layout-btn-label">{{ $modalFmtNames[$modalActiveFmt] ?? 'Format 1 (Precision)' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openEmailMenu === 'layout' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openEmailMenu === 'layout'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[205px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($modalFmtNames as $fKey => $fLabel)
                                <button type="button"
                                        id="email-tab-fmt-{{ $fKey }}"
                                        onclick="setEmailModalFormat('{{ $fKey }}')"
                                        @click="openEmailMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $modalActiveFmt == $fKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $fLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $modalActiveFmt == $fKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="h-5 w-px bg-slate-300 dark:bg-slate-700 hidden sm:block"></div>

                    {{-- Pricing Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-[#4d8802] dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('Pricing:') }}</span>
                        </span>
                        <button type="button"
                                @click="openEmailMenu = (openEmailMenu === 'pricing' ? null : 'pricing')"
                                aria-haspopup="listbox"
                                :aria-expanded="openEmailMenu === 'pricing' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="email-pricing-btn-label">{{ $modalPricingNames[$modalActivePricing] ?? 'With Product Cost & Total' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openEmailMenu === 'pricing' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openEmailMenu === 'pricing'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[215px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($modalPricingNames as $pKey => $pLabel)
                                <button type="button"
                                        id="email-tab-pricing-{{ $pKey }}"
                                        onclick="setEmailModalPricing('{{ $pKey }}')"
                                        @click="openEmailMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $modalActivePricing === $pKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $pLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $modalActivePricing === $pKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    </div>

                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <a id="btn-email-preview-pdf" href="{{ route('quotations.preview', [$quotation, $modalActiveFmt, 'pricing_mode' => $modalActivePricing, 'doc_type' => $modalDocType]) }}"
                           class="allow-brand-icon h-8 px-4 rounded-lg text-white text-xs font-bold shadow-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition hover:opacity-95"
                           style="background-color: #4d8802 !important; color: #ffffff !important;"
                           title="Preview Live Webpage">
                            <svg style="width: 15px; height: 15px; color: #ffffff !important; stroke: #ffffff !important;" class="shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span style="color: #ffffff !important;">{{ __('Preview') }}</span>
                        </a>
                        <button type="button" onclick="downloadEmailModalPdf()"
                                class="allow-brand-icon h-8 px-3 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-semibold border border-slate-300 dark:border-slate-600 shadow-2xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer"
                                title="Download PDF to computer">
                            <svg style="width: 15px; height: 15px; color: #e11d48 !important; stroke: #e11d48 !important;" class="shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>{{ __('Download PDF') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Recipient Customer Email --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                            <svg class="w-3.5 h-3.5 shrink-0 inline-block mr-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206"/></svg>
                            {{ __('Recipient Customer Email') }} <span class="text-rose-500">*</span>
                        </label>
                        <button type="button" onclick="copyModalRecipientEmail(this)" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1 cursor-pointer">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>{{ __('Copy Email') }}</span>
                        </button>
                    </div>
                    <input type="email" id="email-modal-recipient" name="email" required 
                           value="{{ old('email', $quotation->lead?->email) }}" 
                           placeholder="customer@gmail.com" 
                           class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                {{-- Subject Line --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0 inline-block mr-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        {{ __('Subject Line') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="email-modal-subject" name="subject" required 
                           value="{{ $quotation->getEmailSubject() }}" 
                           class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-medium focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                {{-- Custom Cover Note --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0 inline-block mr-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        {{ __('Custom Cover Note for Customer (Optional)') }}
                    </label>
                    <textarea id="email-modal-custom-note" rows="2" 
                              placeholder="{{ __('e.g. As discussed during our site survey, includes 2-year warranty and free installation...') }}" 
                              class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"></textarea>
                </div>

                {{-- Quick Webmail & Email App Switcher Strip --}}
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ __('Choose Where to Send:') }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800">
                            📎 {{ __('PDF Attached Automatically') }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <button type="button" onclick="executeEmailAppDispatch('gmail')"
                                class="allow-brand-icon py-2.5 px-3 rounded-lg bg-white dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/60 text-slate-800 dark:text-slate-200 font-bold border border-slate-300 dark:border-slate-600 transition flex items-center justify-center gap-2 cursor-pointer shadow-xs"
                                title="Opens Gmail Web compose with quotation summary">
                            <svg class="w-4 h-4 shrink-0 allow-brand-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill="#4285F4" d="M45,16.2l-5,2.75v19.55c0,1.38-1.12,2.5-2.5,2.5h-5.5V26.8l13-9.6V16.2z"/>
                                <path fill="#34A853" d="M16,41h-5.5c-1.38,0-2.5-1.12-2.5-2.5V18.95l-5-2.75V17.2l13,9.6V41z"/>
                                <path fill="#FBBC05" d="M37.5,7h-27C9.12,7,8,8.12,8,9.5v5.5l16,11.8l16-11.8V9.5C40,8.12,38.88,7,37.5,7z"/>
                                <path fill="#EA4335" d="M40,9.5L24,21.3L8,9.5V8.5C8,7.12,9.12,6,10.5,6h27C38.88,6,40,7.12,40,8.5V9.5z"/>
                                <path fill="#C5221F" d="M24,26.8L8,15v3.95l16,11.85l16-11.85V15L24,26.8z"/>
                            </svg>
                            <span>{{ __('Gmail Web') }}</span>
                        </button>
                        <button type="button" id="btn-outlook-dispatch" onclick="executeEmailAppDispatch('outlook')"
                                class="allow-brand-icon py-2.5 px-3 rounded-lg bg-white dark:bg-slate-800 hover:bg-blue-50 dark:hover:bg-blue-950/60 text-slate-800 dark:text-slate-200 font-bold border border-slate-300 dark:border-slate-600 transition flex items-center justify-center gap-2 cursor-pointer shadow-xs"
                                title="Opens Microsoft Outlook with PDF attached automatically">
                            <svg class="w-4 h-4 shrink-0 allow-brand-icon" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="2" y="5" width="18" height="22" rx="3" fill="#0078D4"/>
                                <path d="M11 11a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 7.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z" fill="#ffffff"/>
                                <rect x="15" y="8" width="15" height="16" rx="2" fill="#28A8EA"/>
                                <path d="M15 10l7.5 5.5L30 10" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>{{ __('Outlook (Auto-Attach PDF)') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Quick SMTP Setup Drawer (One-Time Setup for Direct PDF Dispatch) --}}
                @php
                    $quickGatewaySettings = \App\Models\GatewaySetting::getSettings();
                    $quickSmtpReady = \App\Services\MailConfigService::isSmtpConfigured();
                @endphp
                <div id="email-quick-smtp-drawer" class="{{ $quickSmtpReady ? 'hidden' : '' }} p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 text-xs space-y-2.5 transition">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                            ⚙️ {{ __('One-Time Email Server Setup (Send with attached PDF directly to inbox)') }}
                        </span>
                        <button type="button" onclick="toggleQuickSmtpDrawer()" class="text-amber-700 dark:text-amber-300 underline font-semibold cursor-pointer">
                            {{ $quickSmtpReady ? __('Edit Credentials') : __('Hide') }}
                        </button>
                    </div>
                    <p class="text-slate-600 dark:text-slate-400 text-[11px] leading-relaxed">
                        {{ __('To send quotation emails with the PDF attached directly from your Gmail / Google Workspace account, enter your Gmail address and 16-character Google App Password once:') }}
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-700 dark:text-slate-300 mb-1">{{ __('Sender Gmail Address') }}</label>
                            <input type="email" id="quick-smtp-user" value="{{ $quickGatewaySettings->smtp_username ?: 'sivaraman02032003@gmail.com' }}" placeholder="yourname@gmail.com" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-700 dark:text-slate-300 mb-1">{{ __('Google App Password (16 chars)') }}</label>
                            <input type="password" id="quick-smtp-pass" value="{{ $quickGatewaySettings->smtp_password ?: '' }}" placeholder="xxxx xxxx xxxx xxxx" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono">
                        </div>
                    </div>
                    <div class="text-[10px] text-slate-500">
                        {{ __('Don\'t have an App Password? Go to') }} <a href="https://myaccount.google.com/apppasswords" target="_blank" class="underline text-blue-600 font-bold">{{ __('Google Account > App Passwords') }}</a> {{ __('to generate one in 30 seconds.') }}
                    </div>
                </div>

            </div>

            {{-- Fixed Modal Footer (Always visible, never clipped) --}}
            <div class="p-4 sm:p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-900/90 flex items-center justify-between shrink-0 flex-wrap gap-2.5 rounded-b-2xl">
                <div>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('alerts.gateways') }}" target="_blank" class="action-link text-xs inline-flex items-center gap-1.5 text-slate-500 hover:text-blue-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ __('SMTP Settings') }}</span>
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <button type="button" onclick="closeEmailModal()" class="btn-secondary py-2 px-4 text-xs font-semibold rounded-xl text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 cursor-pointer">
                        {{ __('Cancel') }}
                    </button>

                    {{-- PRIMARY: Solution A - Direct Server Dispatch (100% Automatic Native PDF Attachment) --}}
                    <button type="button" onclick="executeServerSmtpDispatch()" id="btn-server-smtp-dispatch"
                            class="btn-primary py-2.5 px-6 rounded-xl text-xs sm:text-sm font-bold shadow-md cursor-pointer inline-flex items-center gap-2 transition"
                            style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;"
                            title="Directly compile Quotation PDF and attach it to customer email via Server">
                        <span style="color: #ffffff !important; font-weight: 700;">{{ __('Send Email (PDF Attached)') }}</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    {{-- Send Quotation via WhatsApp & Multi-Channel Modal --}}
    <div id="whatsapp-share-modal" style="display:none;position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:1.25rem;">
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl p-6 sm:p-7 max-w-2xl w-full max-h-[94vh] overflow-y-auto text-slate-900 dark:text-slate-100">
            
            {{-- Modal Header --}}
            <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-black dark:text-white shrink-0">
                        <x-icon.whatsapp :badge="true" class="w-6 h-6 text-black dark:text-white" />
                    </div>
                    @php
                        $waDocType = $quotation->doc_type ?? 'quotation';
                        $waDocLabel = $waDocType === 'challan' ? 'Delivery Challan' : ($waDocType === 'invoice' ? 'Tax Invoice' : 'Quotation');
                        $waFmtNames = ['1' => 'Format 1 (Precision)', '2' => 'Format 2 (NP Solutions)', '3' => 'Format 3 (Linepix)'];
                        $waPricingNames = ['itemized' => 'With Product Cost & Total', 'total_only' => 'Total Cost Only'];
                        $waActiveFmt = $quotation->pdf_format ?? '1';
                        $waActivePricing = $quotation->pricing_mode ?? 'itemized';
                    @endphp
                    <div>
                        <h3 id="wa-modal-title" class="text-base font-bold text-slate-900 dark:text-white leading-tight">Share {{ $waDocLabel }} via WhatsApp</h3>
                        <p id="wa-modal-subtitle" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $waDocLabel }} #{{ $quotation->quotation_no }} • Total: <strong>₹{{ number_format((float)$quotation->total, 2) }}</strong></p>
                    </div>
                </div>
                <x-close-button onclick="closeWhatsAppModal()" />
            </div>

            {{-- Step 1: Layout & Pricing Dropdowns (Exact Top-Bar Dropdown Style + Stacked Preview & Download PDF) --}}
            <div class="mb-5 flex flex-col sm:flex-row sm:flex-nowrap items-stretch sm:items-center justify-between gap-2.5 p-3 rounded-xl bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 shadow-2xs"
                 x-data="{ openWaMenu: null }"
                 @click.outside="openWaMenu = null"
                 @keydown.escape.window="openWaMenu = null">
                <input type="hidden" id="wa-modal-format" name="wa_pdf_format" value="{{ $waActiveFmt }}">
                <input type="hidden" id="wa-modal-pricing" name="wa_pricing_mode" value="{{ $waActivePricing }}">

                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    {{-- Layout Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>{{ __('Layout:') }}</span>
                        </span>
                        <button type="button"
                                @click="openWaMenu = (openWaMenu === 'layout' ? null : 'layout')"
                                aria-haspopup="listbox"
                                :aria-expanded="openWaMenu === 'layout' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="wa-layout-btn-label">{{ $waFmtNames[$waActiveFmt] ?? 'Format 1 (Precision)' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openWaMenu === 'layout' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openWaMenu === 'layout'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[205px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($waFmtNames as $fKey => $fLabel)
                                <button type="button"
                                        id="wa-tab-fmt-{{ $fKey }}"
                                        onclick="setWaModalFormat('{{ $fKey }}')"
                                        @click="openWaMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $waActiveFmt == $fKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $fLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $waActiveFmt == $fKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="h-5 w-px bg-slate-300 dark:bg-slate-700 hidden sm:block"></div>

                    {{-- Pricing Dropdown --}}
                    <div class="relative flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-1 whitespace-nowrap">
                            <svg class="w-4 h-4 text-[#4d8802] dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('Pricing:') }}</span>
                        </span>
                        <button type="button"
                                @click="openWaMenu = (openWaMenu === 'pricing' ? null : 'pricing')"
                                aria-haspopup="listbox"
                                :aria-expanded="openWaMenu === 'pricing' ? 'true' : 'false'"
                                class="crm-dropdown-btn h-8 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-2xs inline-flex items-center justify-between gap-2 transition cursor-pointer whitespace-nowrap"
                                style="justify-content: space-between !important;">
                            <span id="wa-pricing-btn-label">{{ $waPricingNames[$waActivePricing] ?? 'With Product Cost & Total' }}</span>
                            <svg style="width: 14px; height: 14px;" class="text-slate-500 shrink-0 transition-transform" :class="openWaMenu === 'pricing' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="openWaMenu === 'pricing'" x-cloak
                             class="absolute left-0 top-full mt-1.5 z-50 min-w-[215px] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-1 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($waPricingNames as $pKey => $pLabel)
                                <button type="button"
                                        id="wa-tab-pricing-{{ $pKey }}"
                                        onclick="setWaModalPricing('{{ $pKey }}')"
                                        @click="openWaMenu = null"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer {{ $waActivePricing === $pKey ? 'font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70' : 'font-medium text-slate-700 dark:text-slate-200' }}"
                                        style="justify-content: space-between !important; text-align: left !important;">
                                    <span>{{ $pLabel }}</span>
                                    <svg class="tab-indicator w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0 {{ $waActivePricing === $pKey ? '' : 'hidden' }}" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex flex-col items-end gap-1.5 shrink-0">
                    <a id="btn-wa-preview-selected-pdf" href="{{ route('quotations.preview', [$quotation, $waActiveFmt, 'pricing_mode' => $waActivePricing, 'doc_type' => $waDocType]) }}"
                       class="allow-brand-icon h-8 px-4 rounded-lg text-white text-xs font-bold shadow-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition hover:opacity-95"
                       style="background-color: #4d8802 !important; color: #ffffff !important;"
                       title="Preview Live Webpage">
                        <svg style="width: 15px; height: 15px; color: #ffffff !important; stroke: #ffffff !important;" class="shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span style="color: #ffffff !important;">{{ __('Preview') }}</span>
                    </a>
                    <button type="button" onclick="downloadSelectedPdfOnly()"
                            class="allow-brand-icon h-8 px-3 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-semibold border border-slate-300 dark:border-slate-600 shadow-2xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer"
                            title="Download PDF to computer">
                        <svg style="width: 15px; height: 15px; color: #e11d48 !important; stroke: #e11d48 !important;" class="shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>{{ __('Download PDF') }}</span>
                    </button>
                </div>
            </div>

            {{-- Step 2: Customer Contact & Target Mobile --}}
            <div class="mb-5 bg-slate-50/80 dark:bg-slate-800/40 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-700/60">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        2. Customer Contact &amp; Target Mobile
                    </label>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1">
                        <span>Target:</span>
                        <strong class="font-mono text-emerald-600 dark:text-emerald-400" id="wa-phone-preview-badge">{{ $quotation->getWhatsAppPhone() ?: 'Customer Number' }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Customer Name</label>
                        <input aria-label="Customer Name" type="text" id="wa-customer-name" value="{{ $quotation->lead?->customer_name ?? 'Valued Customer' }}"
                               placeholder="e.g. John Doe"
                               oninput="onWhatsAppNameInput(this.value)"
                               class="crm-input text-xs py-2 bg-white dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">
                            WhatsApp Phone <span class="required-marker text-rose-500">*</span>
                        </label>
                        <input aria-label="WhatsApp Phone" type="tel" id="wa-customer-phone" value="{{ $quotation->getWhatsAppPhone() ?: $quotation->lead?->phone }}" placeholder="e.g. 9876543210"
                               oninput="onWhatsAppPhoneInput(this.value)"
                               class="crm-input text-xs py-2 bg-white dark:bg-slate-800 font-mono">
                    </div>
                </div>
            </div>

            {{-- Step 3: Message Text with Clickable Toggle (Default: PDF Only) --}}
            <div class="mb-5 bg-white dark:bg-slate-900/60 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700/80 shadow-2xs transition-all" id="wa-message-preview-container">
                <div class="flex items-center justify-between mb-2 flex-wrap gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <label class="crm-label font-bold mb-0 flex items-center gap-1.5 text-xs text-slate-800 dark:text-slate-200">
                            <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            <span>3. WhatsApp Proposal Message Preview</span>
                        </label>

                        {{-- The Clickable Toggle Button: Default OFF (Quotation PDF Only) --}}
                        <button type="button" 
                                id="btn-toggle-include-msg" 
                                onclick="toggleWhatsAppMessageInclusion()" 
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition border cursor-pointer bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 shadow-2xs"
                                title="{{ __('Toggle to include or exclude proposal text message on WhatsApp') }}">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-400" id="indicator-include-msg"></span>
                            <span id="label-include-msg">Share Message: <strong class="text-slate-800 dark:text-slate-200">OFF (PDF Only Default)</strong></span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="copyWhatsAppCustomText()" id="btn-copy-wa-text" class="action-link text-xs inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>Copy Message</span>
                        </button>
                    </div>
                </div>

                {{-- Status Banner showing Default PDF Only vs Message Included --}}
                <div id="wa-mode-notice-banner" class="mb-2 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-400 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span id="wa-mode-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300 whitespace-nowrap shrink-0">Default Mode</span>
                        <span id="wa-mode-desc">Shares <strong>{{ $waDocLabel }} PDF File Only</strong> (clean chat without proposal text).</span>
                    </div>
                    <span id="wa-mode-hint" class="text-slate-400 dark:text-slate-500 text-[10px] whitespace-nowrap hidden sm:inline">Click button above to include text</span>
                </div>

                <textarea aria-label="WhatsApp message" id="wa-custom-message" rows="4" class="crm-input h-auto py-2.5 font-sans text-xs leading-relaxed bg-slate-50/80 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700">{{ $quotation->getWhatsAppFormattedMessage($quotation->pdf_format ?: '1') }}</textarea>
            </div>

            {{-- Action Buttons Footer --}}
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="closeWhatsAppModal()" class="btn-secondary text-xs py-2 px-3 rounded-lg text-slate-600 dark:text-slate-300">
                        <span>Cancel</span>
                    </button>
                    <button type="button" onclick="shareViaNativeWebShare()" class="btn-secondary text-xs py-2 px-3.5 rounded-lg flex items-center justify-center font-bold text-blue-600 dark:text-blue-400 hover:text-blue-700 hover:border-blue-300 transition" title="Share quotation PDF file directly via OS share dialog">
                        <span class="font-bold">Share PDF File</span>
                    </button>
                </div>

                <div class="flex items-center gap-2 justify-end">
                    <button type="button" id="btn-wa-web-dispatch" onclick="openWhatsAppDirect('web')" class="btn-primary text-xs sm:text-sm py-2 px-4 rounded-xl font-bold flex items-center justify-center gap-2 shadow-xs transition cursor-pointer" style="background-color: #059669 !important; color: #ffffff !important;" title="Auto-copies quotation for Ctrl+V paste and opens customer chat on WhatsApp Web">
                        <span style="color: #ffffff !important;">Web WhatsApp</span>
                    </button>
                    <button type="button" id="btn-wa-app-dispatch" onclick="openWhatsAppDirect('app')" class="btn-secondary text-xs sm:text-sm py-2 px-4 rounded-xl font-bold flex items-center justify-center gap-2 hover:border-emerald-500 hover:text-emerald-600 transition shadow-xs cursor-pointer" title="Auto-copies quotation for Ctrl+V paste and opens customer chat on WhatsApp Desktop App">
                        <span>Desktop App</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <script>
    @php
        $waItemsJson = json_encode($quotation->items->map(function($it) {
            return [
                'name'  => (string) $it->item_name,
                'qty'   => (float) $it->quantity,
                'unit'  => '₹' . number_format((float) $it->unit_price, 2),
                'total' => '₹' . number_format((float) $it->total_price, 2),
            ];
        })->values()->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        $waCompanyJson = json_encode([
            'name'  => $quotation->company?->trade_name ?? 'PRECISION IT SYSTEMS',
            'phone' => $quotation->company?->phone ?? '96772 57774',
            'email' => $quotation->company?->email ?? 'precisionitsystem@gmail.com',
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        $waSubtotalStr   = '₹' . number_format((float) $quotation->subtotal, 2);
        $waTaxAmountStr  = '₹' . number_format((float) $quotation->tax_amount, 2);
        $waGrandTotalStr = '₹' . number_format((float) $quotation->total, 2);
    @endphp

    // State for Quotation WhatsApp Dispatcher
    const waQuotationData = {
        id: {{ $quotation->id }},
        quoteNo: @json($quotation->quotation_no),
        customerName: @json($quotation->lead?->customer_name ?? 'Customer'),
        customerEmail: @json($quotation->lead?->email ?? ''),
        customerAddress: @json($quotation->lead?->site_address ?? ''),
        defaultPhone: @json($quotation->getWhatsAppPhone()),
        selectedFormat: @json($quotation->pdf_format ?: '1'),
        selectedPricing: @json($quotation->pricing_mode ?: 'itemized'),
        date: @json($quotation->quotation_date?->format('d M Y') ?: now()->format('d M Y')),
        validUntil: @json($quotation->valid_until?->format('d M Y') ?: ''),
        subtotal: @json($waSubtotalStr),
        taxPercent: @json($quotation->tax_percent . '%'),
        taxAmount: @json($waTaxAmountStr),
        grandTotal: @json($waGrandTotalStr),
        items: {!! $waItemsJson !!},
        company: {!! $waCompanyJson !!},
        messages: {
            '1_itemized': @json($quotation->getWhatsAppFormattedMessage('1', 'itemized')),
            '1_total_only': @json($quotation->getWhatsAppFormattedMessage('1', 'total_only')),
            '2_itemized': @json($quotation->getWhatsAppFormattedMessage('2', 'itemized')),
            '2_total_only': @json($quotation->getWhatsAppFormattedMessage('2', 'total_only')),
            '3_itemized': @json($quotation->getWhatsAppFormattedMessage('3', 'itemized')),
            '3_total_only': @json($quotation->getWhatsAppFormattedMessage('3', 'total_only')),
        },
        vcardUrl: @json(route('quotations.vcard', $quotation)),
        sendUrl: @json(route('quotations.send-whatsapp', $quotation))
    };

    const shareDocTypeMeta = {
        quotation: { label: 'Quotation', prefix: 'Quotation' },
        challan:   { label: 'Delivery Challan', prefix: 'Delivery_Challan' },
        invoice:   { label: 'Tax Invoice', prefix: 'Tax_Invoice' }
    };
    const shareFmtLabels = {
        '1': 'Format 1 (Precision)',
        '2': 'Format 2 (NP Solutions)',
        '3': 'Format 3 (Linepix)'
    };
    const sharePricingLabels = {
        'itemized': 'With Product Cost & Total',
        'total_only': 'Total Cost Only'
    };

    function syncModalDropdownUI(prefix, format, pricing) {
        const fmtBtnLabel = document.getElementById(`${prefix}-layout-btn-label`);
        if (fmtBtnLabel) fmtBtnLabel.textContent = shareFmtLabels[format] || `Format ${format}`;
        ['1', '2', '3'].forEach(f => {
            const tab = document.getElementById(`${prefix}-tab-fmt-${f}`);
            if (!tab) return;
            const dot = tab.querySelector('.tab-indicator');
            if (f === String(format)) {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                if (dot) dot.classList.remove('hidden');
            } else {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                if (dot) dot.classList.add('hidden');
            }
        });

        const prcBtnLabel = document.getElementById(`${prefix}-pricing-btn-label`);
        if (prcBtnLabel) prcBtnLabel.textContent = sharePricingLabels[pricing] || pricing;
        ['itemized', 'total_only'].forEach(m => {
            const tab = document.getElementById(`${prefix}-tab-pricing-${m}`);
            if (!tab) return;
            const dot = tab.querySelector('.tab-indicator');
            if (m === String(pricing)) {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                if (dot) dot.classList.remove('hidden');
            } else {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                if (dot) dot.classList.add('hidden');
            }
        });
    }

    function setWaModalFormat(fmt) {
        const el = document.getElementById('wa-modal-format');
        if (el) el.value = fmt;
        onWhatsAppOptionsChange();
    }

    function setWaModalPricing(mode) {
        const el = document.getElementById('wa-modal-pricing');
        if (el) el.value = mode;
        onWhatsAppOptionsChange();
    }

    function onWhatsAppOptionsChange() {
        const formatSelect = document.getElementById('wa-modal-format');
        const pricingSelect = document.getElementById('wa-modal-pricing');
        const format = formatSelect ? formatSelect.value : (waQuotationData.selectedFormat || '1');
        const pricing = pricingSelect ? pricingSelect.value : (waQuotationData.selectedPricing || 'itemized');

        waQuotationData.selectedFormat = format;
        waQuotationData.selectedPricing = pricing;

        syncModalDropdownUI('wa', format, pricing);

        // Update live PDF Preview Link
        const docType = typeof showCurrentDocType !== 'undefined' ? showCurrentDocType : 'quotation';
        const previewBtn = document.getElementById('btn-wa-preview-selected-pdf');
        if (previewBtn) {
            previewBtn.href = `/quotations/${waQuotationData.id}/preview/${format}?pricing_mode=${encodeURIComponent(pricing)}&doc_type=${encodeURIComponent(docType)}`;
        }

        // Update Message textarea
        const key = `${format}_${pricing}`;
        const msgBox = document.getElementById('wa-custom-message');
        if (msgBox && waQuotationData.messages[key]) {
            msgBox.value = waQuotationData.messages[key];
        }
    }

    let waIncludeMessage = false; // Default: false (Quotation PDF file ONLY)

    function toggleWhatsAppMessageInclusion() {
        waIncludeMessage = !waIncludeMessage;
        updateWhatsAppMessageToggleUI();
    }

    function updateWhatsAppMessageToggleUI() {
        const btn = document.getElementById('btn-toggle-include-msg');
        const indicator = document.getElementById('indicator-include-msg');
        const label = document.getElementById('label-include-msg');
        const bannerBadge = document.getElementById('wa-mode-badge');
        const bannerDesc = document.getElementById('wa-mode-desc');
        const bannerHint = document.getElementById('wa-mode-hint');
        const msgBox = document.getElementById('wa-custom-message');
        const container = document.getElementById('wa-message-preview-container');
        const btnWeb = document.getElementById('btn-wa-web-dispatch');

        if (waIncludeMessage) {
            if (btn) btn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition border cursor-pointer bg-emerald-600 text-white border-emerald-600 ring-2 ring-emerald-500/20 shadow-xs';
            if (indicator) indicator.className = 'w-2.5 h-2.5 rounded-full bg-white';
            if (label) label.innerHTML = 'Share Message: <strong>ON (Text + PDF)</strong>';
            if (bannerBadge) {
                bannerBadge.innerText = 'Active';
                bannerBadge.className = 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-600 text-white';
            }
            if (bannerDesc) bannerDesc.innerHTML = 'Proposal message text will be pre-filled into WhatsApp chat alongside the PDF file.';
            if (bannerHint) bannerHint.innerText = 'Click button above to switch to PDF only';
            if (msgBox) {
                msgBox.classList.remove('opacity-60', 'bg-slate-50/80', 'dark:bg-slate-800/60');
                msgBox.classList.add('bg-white', 'dark:bg-slate-800');
            }
            if (container) {
                container.classList.remove('border-slate-200', 'dark:border-slate-700/80');
                container.classList.add('border-emerald-500/50', 'dark:border-emerald-500/50', 'ring-1', 'ring-emerald-500/20');
            }
            if (btnWeb) btnWeb.innerHTML = '<span style="color: #ffffff !important;">Web WhatsApp (Text + PDF)</span>';
        } else {
            if (btn) btn.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition border cursor-pointer bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 shadow-2xs';
            if (indicator) indicator.className = 'w-2.5 h-2.5 rounded-full bg-slate-400';
            if (label) label.innerHTML = 'Share Message: <strong class="text-slate-800 dark:text-slate-200">OFF (PDF Only Default)</strong>';
            const activeDoc = typeof showCurrentDocType !== 'undefined' ? showCurrentDocType : 'quotation';
            const docLabel = (shareDocTypeMeta[activeDoc] || shareDocTypeMeta.quotation).label;
            if (bannerBadge) {
                bannerBadge.innerText = 'Default Mode';
                bannerBadge.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300 whitespace-nowrap shrink-0';
            }
            if (bannerDesc) bannerDesc.innerHTML = `Shares <strong>${docLabel} PDF File Only</strong> (clean chat without proposal text).`;
            if (bannerHint) bannerHint.innerText = 'Click button above to include text';
            if (msgBox) {
                msgBox.classList.add('opacity-60', 'bg-slate-50/80', 'dark:bg-slate-800/60');
                msgBox.classList.remove('bg-white', 'dark:bg-slate-800');
            }
            if (container) {
                container.classList.add('border-slate-200', 'dark:border-slate-700/80');
                container.classList.remove('border-emerald-500/50', 'dark:border-emerald-500/50', 'ring-1', 'ring-emerald-500/20');
            }
            if (btnWeb) btnWeb.innerHTML = '<span style="color: #ffffff !important;">Web WhatsApp</span>';
        }
    }

    function openWhatsAppModal() {
        const modal = document.getElementById('whatsapp-share-modal');
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('open');
            waIncludeMessage = false;
            updateWhatsAppMessageToggleUI();
            onWhatsAppOptionsChange();
            syncCustomerStatusUI();
        }
    }

    function shareWhatsAppWithPdf(btn) {
        openWhatsAppModal();
    }

    function closeWhatsAppModal() {
        const modal = document.getElementById('whatsapp-share-modal');
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('open');
        }
    }

    function onWhatsAppFormatChange(format) {
        const formatSelect = document.getElementById('wa-modal-format');
        if (formatSelect) {
            formatSelect.value = format;
        }
        onWhatsAppOptionsChange();
    }

    function onWhatsAppNameInput(val) {
        waQuotationData.customerName = val.trim() || 'Customer';
        syncCustomerStatusUI();
    }

    function onWhatsAppPhoneInput(val) {
        const phone = getNormalizedPhone();
        const badge = document.getElementById('wa-phone-preview-badge');
        if (badge) {
            badge.innerText = phone || 'Customer Number';
        }
        syncCustomerStatusUI();
    }

    function getNormalizedPhone() {
        const input = document.getElementById('wa-customer-phone');
        let phone = (input ? input.value : (waQuotationData.defaultPhone || '')).replace(/[^0-9]/g, '');
        if (phone.startsWith('0') && phone.length === 11) {
            phone = '91' + phone.substring(1);
        } else if (phone.length === 10) {
            phone = '91' + phone;
        }
        return phone;
    }

    function getCustomerSafeName() {
        const nameInput = document.getElementById('wa-customer-name');
        const rawName = (nameInput ? nameInput.value : '').trim() || waQuotationData.customerName || 'customer';
        return rawName.toLowerCase().replace(/[^a-z0-9_-]/g, '_').replace(/_+/g, '_');
    }

    function getQuotationPdfFilename() {
        const safeName = getCustomerSafeName();
        return `Quotation_${waQuotationData.quoteNo}_${safeName}.pdf`;
    }

    function syncCustomerStatusUI() {
        const phone = getNormalizedPhone();
        const badge = document.getElementById('wa-phone-preview-badge');
        if (badge) {
            badge.innerText = phone || 'Customer Number';
        }
        const btnText = document.getElementById('btn-wa-dispatch-text');
        if (btnText) {
            btnText.innerText = 'Share PDF & Open WhatsApp Chat';
        }
    }

    function openCustomerGoogleContacts() {
        const contactData = {
            name: @json($quotation->lead?->customer_name ?? 'Customer'),
            phone: @json($quotation->getWhatsAppPhone() ?: ($quotation->lead?->phone ?? '')),
            email: @json($quotation->lead?->email ?? ''),
            address: @json($quotation->lead?->site_address ?? ''),
            company: @json($quotation->company?->trade_name ?? config('app.name', 'Precision IT Systems'))
        };

        if (window.triggerSaveContactDirect) {
            window.triggerSaveContactDirect(contactData);
        } else {
            const parts = (contactData.name || '').trim().split(/\s+/);
            const firstName = parts[0] || '';
            const lastName = parts.slice(1).join(' ') || '';
            let phoneClean = (contactData.phone || '').trim();
            if (phoneClean && !phoneClean.startsWith('+')) {
                const digits = phoneClean.replace(/[^0-9]/g, '');
                if (digits.length === 10) phoneClean = '+91' + digits;
                else if (digits.length > 10) phoneClean = '+' + digits;
            }
            const params = new URLSearchParams();
            if (firstName) params.set('givenname', firstName);
            if (lastName) params.set('familyname', lastName);
            if (phoneClean) params.set('phone', phoneClean);
            if (contactData.email) params.set('email', contactData.email);

            window.open('https://contacts.google.com/new?' + params.toString(), '_blank');
        }
    }
    window.openCustomerGoogleContacts = openCustomerGoogleContacts;

    function saveCustomerContactFromModal() {
        const phone = getNormalizedPhone();
        const nameInput = document.getElementById('wa-customer-name');
        const name = nameInput ? nameInput.value.trim() : (waQuotationData.customerName || 'Customer');

        if (!phone) {
            crmAlert('Please enter a valid customer phone number first.');
            return;
        }

        if (window.triggerSaveContactDirect) {
            window.triggerSaveContactDirect({
                name: name,
                phone: phone,
                email: waQuotationData.customerEmail || '',
                address: waQuotationData.customerAddress || '',
                company: waQuotationData.company?.name || 'Precision IT Systems'
            });
        }
    }

    // Alias for backward compatibility
    window.quickSaveCustomerContact = openCustomerGoogleContacts;

    async function copyWhatsAppCustomText() {
        const msgBox = document.getElementById('wa-custom-message');
        const text = msgBox ? msgBox.value : '';
        const btn = document.getElementById('btn-copy-wa-text');
        try {
            await navigator.clipboard.writeText(text);
            if (btn) {
                const prev = btn.innerHTML;
                btn.innerHTML = 'Copied!';
                setTimeout(() => { btn.innerHTML = prev; }, 2000);
            }
        } catch (e) {
            crmAlert('Could not copy to clipboard. Please select text manually.');
        }
    }

    function downloadSelectedPdfOnly() {
        const format = waQuotationData.selectedFormat || '1';
        const pricing = waQuotationData.selectedPricing || 'itemized';
        const pdfUrl = `/quotations/${waQuotationData.id}/pdf/${format}?pricing_mode=${encodeURIComponent(pricing)}`;
        const filename = getQuotationPdfFilename();

        const link = document.createElement('a');
        link.href = pdfUrl;
        link.download = filename;
        // Do NOT use target="_blank" here so browser does not block WhatsApp chat as a second popup
        document.body.appendChild(link);
        link.click();
        setTimeout(() => link.remove(), 600);
    }

    function showWhatsAppAttachmentBanner(filename) {
        let existing = document.getElementById('wa-attachment-toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.id = 'wa-attachment-toast';
        toast.className = 'fixed bottom-6 right-6 z-[100] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl p-4 border border-slate-700 flex items-start gap-3 transition-all duration-300 transform translate-y-0 opacity-100';
        toast.innerHTML = `
            <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="flex-1 text-xs">
                <div class="font-bold text-sm text-white flex items-center gap-2">
                    <span>PDF Proposal Ready</span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">Downloaded</span>
                </div>
                <p class="text-slate-300 mt-1 leading-relaxed">
                    Customer chat is open! The official quotation PDF <strong class="text-emerald-300">${filename}</strong> is downloaded in your browser tray. Drag the PDF file directly into chat (or click 📎 Document) and click <strong>Send</strong>.
                </p>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-white p-1 text-base leading-none">&times;</button>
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

    async function sendViaWhatsAppCloudApi() {
        const btn = document.getElementById('btn-cloud-api-dispatch');
        const originalHtml = btn ? btn.innerHTML : '';
        const format = waQuotationData.selectedFormat || '1';
        const pricing = waQuotationData.selectedPricing || 'itemized';
        const phone = getNormalizedPhone();

        if (!phone || phone.length < 10) {
            crmAlert('Please enter a valid WhatsApp phone number for the customer (e.g. 9876543210).');
            return;
        }

        const msgBox = document.getElementById('wa-custom-message');
        const caption = (msgBox ? msgBox.value : '') || waQuotationData.messages[`${format}_${pricing}`] || '';

        if (btn) btn.innerHTML = `<span>⏳ Delivering PDF via Cloud API...</span>`;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch(`/quotations/${waQuotationData.id}/send-whatsapp-document`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    phone: phone,
                    format: format,
                    pricing_mode: pricing,
                    caption: caption
                })
            });
            const data = await res.json();
            if (data.success) {
                if (btn) btn.innerHTML = `<span>✓ PDF Delivered to Customer Chat!</span>`;
                setTimeout(() => {
                    closeWhatsAppModal();
                    if (btn) btn.innerHTML = originalHtml;
                }, 2200);
            } else if (data.requires_setup) {
                crmAlert('Meta WhatsApp Cloud API requires WHATSAPP_PHONE_NUMBER_ID and WHATSAPP_ACCESS_TOKEN in .env.\n\nOpening direct customer chat with pre-downloaded PDF for immediate sending...');
                if (btn) btn.innerHTML = originalHtml;
                executeWhatsAppShareWithPdf();
            } else {
                crmAlert(data.error || data.message || 'WhatsApp Cloud API dispatch note. Opening direct customer WhatsApp chat with auto-downloaded PDF...');
                if (btn) btn.innerHTML = originalHtml;
                executeWhatsAppShareWithPdf();
            }
        } catch (e) {
            if (btn) btn.innerHTML = originalHtml;
            executeWhatsAppShareWithPdf();
        }
    }

    async function executeWhatsAppShareWithPdf() {
        const btn = document.getElementById('btn-do-whatsapp-dispatch');
        const originalHtml = btn ? btn.innerHTML : '';
        const format = waQuotationData.selectedFormat || '1';
        const pricing = waQuotationData.selectedPricing || 'itemized';
        const phone = getNormalizedPhone();

        if (!phone || phone.length < 10) {
            crmAlert('Please enter a valid WhatsApp phone number for the customer (e.g. 9876543210).');
            const phoneInput = document.getElementById('wa-customer-phone');
            if (phoneInput) {
                phoneInput.focus();
                phoneInput.classList.add('ring-2', 'ring-rose-500');
                setTimeout(() => phoneInput.classList.remove('ring-2', 'ring-rose-500'), 3000);
            }
            return;
        }

        const nameInput = document.getElementById('wa-customer-name');
        const name = (nameInput ? nameInput.value : '').trim() || waQuotationData.customerName || 'Customer';
        const msgBox = document.getElementById('wa-custom-message');
        const message = (msgBox ? msgBox.value : '') || waQuotationData.messages[`${format}_${pricing}`] || '';
        const filename = getQuotationPdfFilename();
        const encodedText = encodeURIComponent(message);

        if (btn) btn.innerHTML = `<span>⏳ Preparing PDF & Opening Chat...</span>`;

        // 1. Automatically download the PDF proposal file into browser downloads tray
        downloadSelectedPdfOnly();

        // 2. Fetch the PDF blob and prime clipboard so user can press Ctrl + V in chat
        try {
            const pdfResponse = await fetch(`/quotations/${waQuotationData.id}/pdf/${format}?pricing_mode=${encodeURIComponent(pricing)}`);
            const pdfBlob = await pdfResponse.blob();
            if (window.ClipboardItem && navigator.clipboard && navigator.clipboard.write) {
                try {
                    const item = new ClipboardItem({ [pdfBlob.type]: pdfBlob });
                    await navigator.clipboard.write([item]);
                } catch (clipErr) {
                    if (message && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(message).catch(() => {});
                    }
                }
            } else if (message && navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(message).catch(() => {});
            }
        } catch (e) {
            if (message && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(message).catch(() => {});
            }
        }

        // 3. Direct customer deep-link: opens chat for BOTH saved and brand new customers with zero search dialog!
        const targetUrl = waIncludeMessage
            ? `https://api.whatsapp.com/send?phone=${phone}&text=${encodedText}`
            : `https://api.whatsapp.com/send?phone=${phone}`;
        let waTab = window.open(targetUrl, '_blank');
        if (!waTab) {
            window.location.href = targetUrl;
        }

        // 4. Automatically save/sync customer details into CRM contact list immediately
        const params = new URLSearchParams({
            format: format,
            pricing_mode: pricing,
            phone: phone,
            customer_name: name,
            custom_message: message
        });
        fetch(`${waQuotationData.sendUrl}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(res => res.json()).then(data => {
            if (data.success) {
                waQuotationData.customerName = name;
                waQuotationData.defaultPhone = phone;
                syncCustomerStatusUI();
                if (data.monthly_count !== undefined) {
                    updateWhatsAppMonthlyCounters(data.monthly_count);
                }
            }
        }).catch(e => console.warn('Contact sync skipped', e));

        // 4. Trigger PDF download with slight delay so browser treats it as file download without blocking the WhatsApp tab
        setTimeout(() => {
            downloadSelectedPdfOnly();
        }, 500);

        // 5. Automatically copy proposal text to clipboard
        if (message && navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(message).catch(() => {});
        }

        // 6. Visual notification banner & button feedback
        showWhatsAppAttachmentBanner(filename);

        if (btn) {
            btn.innerHTML = `<span>✓ Opening WhatsApp Chat...</span>`;
            setTimeout(() => {
                if (btn) btn.innerHTML = originalHtml;
            }, 3500);
        }
    }

    function updateWhatsAppMonthlyCounters(newCount) {
        if (newCount === undefined || newCount === null) return;
        const count = parseInt(newCount, 10);
        const limit = 1000;
        const remaining = Math.max(0, limit - count);
        const percentage = Math.min(100, Math.max(1, Math.round((count / limit) * 100)));

        const elHeader = document.getElementById('wa-header-month-count');
        if (elHeader) elHeader.innerText = count;

        const elBannerSent = document.getElementById('wa-banner-sent-count');
        if (elBannerSent) elBannerSent.innerText = count;

        const elBannerRemaining = document.getElementById('wa-banner-remaining-count');
        if (elBannerRemaining) elBannerRemaining.innerText = remaining.toLocaleString();

        const elProgressBar = document.getElementById('wa-banner-progress-bar');
        if (elProgressBar) elProgressBar.style.width = percentage + '%';

        const elTableSent = document.getElementById('wa-table-sent-count');
        if (elTableSent) elTableSent.innerText = count;

        const elTableRemaining = document.getElementById('wa-table-remaining-count');
        if (elTableRemaining) elTableRemaining.innerText = remaining.toLocaleString();
    }

    async function openWhatsAppDirect(type) {
        const format = waQuotationData.selectedFormat || '1';
        const pricing = waQuotationData.selectedPricing || 'itemized';
        const phone = getNormalizedPhone();
        if (!phone || phone.length < 10) {
            crmAlert('Please enter a valid WhatsApp phone number for the customer (e.g. 9876543210).');
            const phoneInput = document.getElementById('wa-customer-phone');
            if (phoneInput) {
                phoneInput.focus();
                phoneInput.classList.add('ring-2', 'ring-rose-500');
                setTimeout(() => phoneInput.classList.remove('ring-2', 'ring-rose-500'), 3000);
            }
            return;
        }

        const nameInput = document.getElementById('wa-customer-name');
        const name = (nameInput ? nameInput.value : '').trim() || waQuotationData.customerName || 'Customer';
        const msgBox = document.getElementById('wa-custom-message');
        const message = (msgBox ? msgBox.value : '') || waQuotationData.messages[`${format}_${pricing}`] || '';
        const filename = getQuotationPdfFilename();
        const encodedText = encodeURIComponent(message);

        // 1. Automatically download the exact chosen Quotation PDF file (Format 1, 2, or 4) into browser downloads
        downloadSelectedPdfOnly();

        // 2. Copy the formatted proposal text to clipboard ONLY IF enabled
        if (waIncludeMessage && message && navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(message).catch(() => {});
        }

        // 3. Open WhatsApp chat directly with customer's phone preloaded
        let url = '';
        if (type === 'web') {
            url = waIncludeMessage
                ? `https://web.whatsapp.com/send?phone=${phone}&text=${encodedText}`
                : `https://web.whatsapp.com/send?phone=${phone}`;
        } else if (type === 'app') {
            url = waIncludeMessage
                ? `whatsapp://send?phone=${phone}&text=${encodedText}`
                : `whatsapp://send?phone=${phone}`;
        }

        const waTab = window.open(url, '_blank');
        if (!waTab && type === 'web') {
            window.location.href = url;
        }

        // 4. Save customer to CRM contact list
        const params = new URLSearchParams({
            format: format,
            pricing_mode: pricing,
            phone: phone,
            customer_name: name,
            custom_message: waIncludeMessage ? message : ''
        });
        fetch(`${waQuotationData.sendUrl}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(res => res.json()).then(data => {
            if (data.success) {
                waQuotationData.customerName = name;
                waQuotationData.defaultPhone = phone;
                syncCustomerStatusUI();
                if (data.monthly_count !== undefined) {
                    updateWhatsAppMonthlyCounters(data.monthly_count);
                }
            }
        }).catch(console.warn);

        // 5. Show guidance toast
        showWhatsAppAttachmentBanner(filename);
    }

    async function shareViaNativeWebShare() {
        const format = waQuotationData.selectedFormat || '1';
        const pricing = waQuotationData.selectedPricing || 'itemized';
        const filename = getQuotationPdfFilename();
        const msgBox = document.getElementById('wa-custom-message');
        const message = (msgBox ? msgBox.value : '') || waQuotationData.messages[`${format}_${pricing}`] || '';

        try {
            const pdfResponse = await fetch(`/quotations/${waQuotationData.id}/pdf/${format}?pricing_mode=${encodeURIComponent(pricing)}`);
            const pdfBlob = await pdfResponse.blob();
            const pdfFile = new File([pdfBlob], filename, { type: 'application/pdf' });

            const shareData = {
                files: [pdfFile],
                title: `Quotation #${waQuotationData.quoteNo}`
            };
            if (waIncludeMessage && message) {
                shareData.text = message;
            }

            if (navigator.canShare && navigator.canShare(shareData)) {
                await navigator.share(shareData);

                // Log dispatch & update monthly count in CRM
                const shareParams = new URLSearchParams({
                    format: format,
                    pricing_mode: pricing,
                    phone: getNormalizedPhone() || waQuotationData.defaultPhone || '',
                    customer_name: (document.getElementById('wa-customer-name')?.value || '').trim() || waQuotationData.customerName,
                    custom_message: waIncludeMessage ? message : ''
                });
                fetch(`${waQuotationData.sendUrl}?${shareParams.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(res => res.json()).then(data => {
                    if (data.monthly_count !== undefined) {
                        updateWhatsAppMonthlyCounters(data.monthly_count);
                    }
                }).catch(() => {});
            } else {
                crmAlert('Native OS file sharing is not supported by this browser. Downloaded PDF automatically instead.');
                downloadSelectedPdfOnly();
            }
        } catch (e) {
            if (e.name !== 'AbortError') {
                console.warn('Native share cancelled or failed', e);
            }
        }
    }

    function shareWhatsAppWithPdf(format = '1') {
        return executeWhatsAppShareWithPdf();
    }

    // Email Quotation / Challan / Invoice Modal Management & Multi-Client Dispatch System
    const emailQuotationData = {
        id: {{ $quotation->id }},
        quoteNo: @json($quotation->quotation_no),
        docType: @json($quotation->doc_type ?? 'quotation'),
        customerName: @json($quotation->lead?->customer_name ?? 'Customer'),
        defaultEmail: @json($quotation->lead?->email ?? ''),
        formatNames: shareFmtLabels
    };

    function setEmailModalFormat(fmt) {
        const el = document.getElementById('email-modal-format');
        if (el) el.value = fmt;
        onEmailModalOptionsChange();
    }

    function setEmailModalPricing(mode) {
        const el = document.getElementById('email-modal-pricing');
        if (el) el.value = mode;
        onEmailModalOptionsChange();
    }

    function onEmailModalOptionsChange() {
        const formatSelect = document.getElementById('email-modal-format');
        const pricingSelect = document.getElementById('email-modal-pricing');
        const format = formatSelect ? formatSelect.value : '1';
        const pricing = pricingSelect ? pricingSelect.value : 'itemized';
        const docType = typeof showCurrentDocType !== 'undefined' ? showCurrentDocType : (emailQuotationData.docType || 'quotation');
        const meta = shareDocTypeMeta[docType] || shareDocTypeMeta.quotation;

        syncModalDropdownUI('email', format, pricing);

        const safeNo = String(emailQuotationData.quoteNo || '').replace(/[\/\\\s]+/g, '_');
        const nameEl = document.getElementById('email-pdf-attached-name');
        if (nameEl) {
            nameEl.textContent = `${meta.prefix}_${safeNo}.pdf`;
        }

        const formatLabel = document.getElementById('email-active-format-label');
        if (formatLabel) {
            const pricingText = sharePricingLabels[pricing] || pricing;
            formatLabel.textContent = `${shareFmtLabels[format] || 'Format ' + format} • ${pricingText}`;
        }

        const previewBtn = document.getElementById('btn-email-preview-pdf');
        if (previewBtn) {
            previewBtn.href = `/quotations/${emailQuotationData.id}/preview/${format}?pricing_mode=${encodeURIComponent(pricing)}&doc_type=${encodeURIComponent(docType)}`;
        }
    }

    function downloadEmailModalPdf() {
        const formatSelect = document.getElementById('email-modal-format');
        const pricingSelect = document.getElementById('email-modal-pricing');
        const format = formatSelect ? formatSelect.value : '1';
        const pricing = pricingSelect ? pricingSelect.value : 'itemized';
        const docType = typeof showCurrentDocType !== 'undefined' ? showCurrentDocType : (emailQuotationData.docType || 'quotation');
        const meta = shareDocTypeMeta[docType] || shareDocTypeMeta.quotation;
        const safeNo = String(emailQuotationData.quoteNo || '').replace(/[\/\\\s]+/g, '_');
        const filename = `${meta.prefix}_${safeNo}_${getCustomerSafeName()}.pdf`;

        const link = document.createElement('a');
        link.href = `/quotations/${emailQuotationData.id}/pdf/${format}?pricing_mode=${encodeURIComponent(pricing)}&doc_type=${encodeURIComponent(docType)}`;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        setTimeout(() => link.remove(), 500);
    }

    function copyModalRecipientEmail(btn = null) {
        const emailInput = document.getElementById('email-modal-recipient');
        const email = emailInput ? emailInput.value.trim() : '';
        if (!email) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(email).then(() => {
                if (btn) {
                    const span = btn.querySelector('span');
                    if (span) {
                        const orig = span.innerText;
                        span.innerText = '✓ Copied!';
                        setTimeout(() => span.innerText = orig, 2000);
                    }
                }
            }).catch(() => {});
        }
    }

    function showEmailAppGuideToast(email, filename, clientType = 'outlook', mode = '') {
        let existing = document.getElementById('email-app-toast');
        if (existing) existing.remove();

        const autoOpened = ['COM_OK', 'OLK_OK', 'SHELL_OK'].includes(mode);
        const outlookMsg = autoOpened
            ? `Outlook opened automatically with <strong class="text-white">${filename}</strong> attached. Just review and click Send!`
            : `Draft with <strong class="text-white">${filename}</strong> automatically attached. Open the downloaded draft in Outlook—customer email copied to clipboard!`;

        const toast = document.createElement('div');
        toast.id = 'email-app-toast';
        toast.className = 'fixed bottom-6 right-6 z-[100] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl p-4 border border-blue-500/40 flex items-start gap-3 transition-all duration-300';
        toast.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <div class="flex-1 text-xs">
                <div class="font-bold text-sm text-white flex items-center gap-1.5">
                    <span>${clientType === 'gmail' ? 'Gmail Web Ready' : (autoOpened ? 'Outlook Opened' : 'Outlook Draft Ready')}</span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-semibold">📎 Auto-Attached</span>
                </div>
                <p class="text-slate-300 mt-1 leading-relaxed">
                    ${clientType === 'gmail' 
                        ? `Opened Gmail compose to <strong class="text-white">${email}</strong> with pre-filled proposal. The PDF is ready in your browser.`
                        : outlookMsg
                    }
                </p>
                ${clientType === 'outlook' ? `
                <div class="mt-2.5 pt-2 border-t border-slate-700/80 flex items-center justify-between gap-2">
                    <span class="text-[11px] text-amber-300 font-mono truncate max-w-[180px]">${email}</span>
                    <button type="button" onclick="navigator.clipboard.writeText('${email}'); this.innerText='✓ Copied!';" class="px-2 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-bold shrink-0 transition cursor-pointer">
                        Paste / Copy Email
                    </button>
                </div>
                ` : ''}
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-white p-1 text-base leading-none cursor-pointer">&times;</button>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            if (toast && toast.parentElement) {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 400);
            }
        }, 12000);
    }

    function toggleQuickSmtpDrawer(forceOpen = null) {
        const drawer = document.getElementById('email-quick-smtp-drawer');
        if (!drawer) return;
        if (forceOpen === true) {
            drawer.classList.remove('hidden');
        } else if (forceOpen === false) {
            drawer.classList.add('hidden');
        } else {
            drawer.classList.toggle('hidden');
        }
    }

    async function executeEmailAppDispatch(clientType = 'outlook') {
        const emailInput = document.getElementById('email-modal-recipient');
        const email = emailInput ? emailInput.value.trim() : '';

        if (!email || !email.includes('@')) {
            crmAlert('Please enter a valid customer email address.');
            if (emailInput) {
                emailInput.focus();
                emailInput.classList.add('ring-2', 'ring-rose-500');
                setTimeout(() => emailInput.classList.remove('ring-2', 'ring-rose-500'), 3000);
            }
            return;
        }

        const subjectInput = document.getElementById('email-modal-subject');
        const subject = subjectInput ? subjectInput.value.trim() : `Official CCTV Quotation #${emailQuotationData.quoteNo} - Precision IT Systems`;

        const formatSelect = document.getElementById('email-modal-format');
        const pricingSelect = document.getElementById('email-modal-pricing');
        const format = formatSelect ? formatSelect.value : '1';
        const pricingMode = pricingSelect ? pricingSelect.value : 'itemized';

        const noteInput = document.getElementById('email-modal-custom-note');
        const customNote = noteInput ? noteInput.value.trim() : '';

        const safeCustomer = getCustomerSafeName();
        const filename = `Quotation_${emailQuotationData.quoteNo}_${safeCustomer}.pdf`;

        // Build clean email message body (Strictly proposal details, NO download links!)
        const dateStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Asia/Kolkata' });
        const formatName = emailQuotationData.formatNames[format] || `Format ${format}`;

        let body = `Dear ${emailQuotationData.customerName || 'Valued Customer'},\n\n`
                 + `Thank you for contacting Precision IT Systems. Please find your official ${formatName} details below:\n\n`
                 + `Quotation No: #${emailQuotationData.quoteNo}\n`
                 + `Date: ${dateStr}\n`
                 + `Valid Until: 15 days from issue\n`
                 + `Pricing Breakdown: ${pricingMode === 'total_only' ? 'Turnkey Total Cost' : 'Itemized with Product Costs'}\n\n`;

        if (customNote) {
            body += `Special Note:\n${customNote}\n\n`;
        }

        body += `----------------------------------------------\n`
              + `📎 The official signed PDF proposal document (${filename}) is attached to this email.\n`
              + `----------------------------------------------\n\n`
              + `Please feel free to reply directly to this email or call us if you have any questions.\n\n`
              + `Best Regards,\n`
              + `Precision IT Systems`;

        // 1. Outlook / Native Email App:
        if (clientType === 'outlook') {
            // Automatically copy customer email directly to system clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(email).catch(() => {});
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const outlookBtn = document.getElementById('btn-outlook-dispatch');
            const originalOutlookHtml = outlookBtn ? outlookBtn.innerHTML : '';
            if (outlookBtn) {
                outlookBtn.disabled = true;
                outlookBtn.innerHTML = `<span class="text-blue-600 font-bold">Opening Outlook...</span>`;
            }

            let launched = false;
            let launchMode = 'download';

            try {
                const payload = new FormData();
                payload.append('email', email);
                payload.append('subject', subject);
                payload.append('pdf_format', format);
                payload.append('pricing_mode', pricingMode);
                payload.append('custom_note', customNote);

                const res = await fetch(`/quotations/${emailQuotationData.id}/open-outlook`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: payload
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data && data.launched) {
                        launched = true;
                        launchMode = data.mode || 'COM_OK';
                    }
                }
            } catch (err) {
                // Fall back to .eml download below
            } finally {
                if (outlookBtn) {
                    outlookBtn.disabled = false;
                    outlookBtn.innerHTML = originalOutlookHtml;
                }
            }

            if (!launched) {
                // Fallback for non-local/non-Windows environments: download RFC-822 .eml draft
                const emlUrl = `/quotations/${emailQuotationData.id}/download-eml?`
                    + `email=${encodeURIComponent(email)}`
                    + `&subject=${encodeURIComponent(subject)}`
                    + `&pdf_format=${encodeURIComponent(format)}`
                    + `&pricing_mode=${encodeURIComponent(pricingMode)}`
                    + `&custom_note=${encodeURIComponent(customNote)}`;

                const downloadLink = document.createElement('a');
                downloadLink.href = emlUrl;
                downloadLink.download = `Draft_${filename.replace(/\.pdf$/i, '')}.eml`;
                document.body.appendChild(downloadLink);
                downloadLink.click();
                setTimeout(() => downloadLink.remove(), 600);
            }

            showEmailAppGuideToast(email, filename, 'outlook', launchMode);
        } else {
            // Gmail Web
            downloadEmailModalPdf();
            const gmailUrl = `https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(email)}&su=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
            window.open(gmailUrl, '_blank');
            showEmailAppGuideToast(email, filename, 'gmail');

            // Copy clean proposal draft text to clipboard for Gmail
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(body).catch(() => {});
            }
        }

        // Background sync to CRM
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const formData = new FormData();
        formData.append('email', email);
        formData.append('subject', subject);
        formData.append('pdf_format', format);
        formData.append('pricing_mode', pricingMode);
        formData.append('custom_message', customNote);

        fetch(`/quotations/${emailQuotationData.id}/send-email`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).catch(() => {});

        setTimeout(() => closeEmailModal(), 1200);
    }

    async function executeServerSmtpDispatch() {
        const btn = document.getElementById('btn-server-smtp-dispatch');
        const originalHtml = btn ? btn.innerHTML : '';
        const emailInput = document.getElementById('email-modal-recipient');
        const email = emailInput ? emailInput.value.trim() : '';

        if (!email || !email.includes('@')) {
            crmAlert('Please enter a valid customer email address.');
            if (emailInput) emailInput.focus();
            return;
        }

        const subjectInput = document.getElementById('email-modal-subject');
        const subject = subjectInput ? subjectInput.value.trim() : `Official CCTV Quotation #${emailQuotationData.quoteNo}`;
        const formatSelect = document.getElementById('email-modal-format');
        const pricingSelect = document.getElementById('email-modal-pricing');
        const format = formatSelect ? formatSelect.value : '1';
        const pricingMode = pricingSelect ? pricingSelect.value : 'itemized';
        const noteInput = document.getElementById('email-modal-custom-note');
        const customNote = noteInput ? noteInput.value.trim() : '';

        // Check if quick SMTP credentials are provided
        const smtpUser = document.getElementById('quick-smtp-user')?.value.trim();
        const smtpPass = document.getElementById('quick-smtp-pass')?.value.trim();

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<span style="color:#ffffff !important;">Compiling & Sending PDF...</span>`;
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const formData = new FormData();
            formData.append('email', email);
            formData.append('subject', subject);
            formData.append('pdf_format', format);
            formData.append('pricing_mode', pricingMode);
            formData.append('custom_message', customNote);

            if (smtpUser && smtpPass) {
                formData.append('smtp_username', smtpUser);
                formData.append('smtp_password', smtpPass);
            }

            const res = await fetch(`/quotations/${emailQuotationData.id}/send-email`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (data.success) {
                if (btn) btn.innerHTML = `<span style="color:#ffffff !important;">✓ Email Dispatched (PDF Attached)!</span>`;
                setTimeout(() => {
                    closeEmailModal();
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                    }
                    window.location.reload();
                }, 1500);
            } else {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
                if (data.is_log_mode) {
                    toggleQuickSmtpDrawer(true);
                    const passInput = document.getElementById('quick-smtp-pass');
                    if (passInput) passInput.focus();
                    crmAlert('To send emails with the PDF attached directly to the customer, please enter your Gmail address and 16-character Google App Password in the setup box shown above.');
                } else {
                    crmAlert(data.message || 'Server email dispatch failed. ' + (data.error || 'Please check SMTP settings.'));
                }
            }
        } catch (e) {
            crmAlert('Server email connection failed: ' + (e.message || 'Network error'));
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }

    function closeEmailModal() {
        const modal = document.getElementById('email-pdf-modal');
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('open');
        }
    }

    function openEmailModal() {
        const modal = document.getElementById('email-pdf-modal');
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('open');
            onEmailModalOptionsChange();
        }
    }

    async function copyQuotationEmailText() {
        const btn = document.getElementById('btn-copy-email-text');
        const emailBody = @json($quotation->getEmailFormattedBody());
        try {
            await navigator.clipboard.writeText(emailBody);
            if (btn) {
                const prev = btn.innerHTML;
                btn.innerHTML = 'Copied to Clipboard!';
                setTimeout(() => { btn.innerHTML = prev; }, 2000);
            }
        } catch (e) {
            crmAlert('Could not auto-copy to clipboard. Please copy manually.');
        }
    }

    // Close modals on backdrop click
    document.getElementById('reject-modal')?.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
    document.getElementById('email-pdf-modal')?.addEventListener('click', function(e) {
        if (e.target === this) closeEmailModal();
    });
    document.getElementById('whatsapp-share-modal')?.addEventListener('click', function(e) {
        if (e.target === this) closeWhatsAppModal();
    });

    document.getElementById('btn-whatsapp-share')?.addEventListener('click', function(e) {
        e.preventDefault();
        openWhatsAppModal();
    });

    document.querySelectorAll('[onclick*="email-pdf-modal"]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openEmailModal();
        });
    });

    @if(request()->has('open_email'))
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => openEmailModal(), 150);
    });
    @endif

    // Interactive Layout & Document Type Method Buttons Handler
    let showCurrentFormat = '{{ $quotation->pdf_format ?? '1' }}';
    let showCurrentPricingMode = '{{ $quotation->pricing_mode ?? 'itemized' }}';
    let showCurrentDocType = '{{ $quotation->doc_type ?? 'quotation' }}';
    const showQuotationId = '{{ $quotation->id }}';

    function setShowLayoutFormat(fmt) {
        showCurrentFormat = fmt;
        const fmtLabels = { '1': 'Format 1 (Precision)', '2': 'Format 2 (NP Solutions)', '3': 'Format 3 (Linepix)' };
        const labelEl = document.getElementById('show-layout-label');
        if (labelEl) labelEl.textContent = fmtLabels[fmt] || `Format ${fmt}`;
        ['1', '2', '3'].forEach(f => {
            const tab = document.getElementById(`show-tab-fmt-${f}`);
            if (!tab) return;
            const dot = tab.querySelector('.tab-indicator');
            if (f === fmt) {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                if (dot) dot.classList.remove('hidden');
            } else {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                if (dot) dot.classList.add('hidden');
            }
        });
        updateShowActionLinks();
        persistShowFormat();
    }

    function setShowPricingMode(mode) {
        showCurrentPricingMode = mode;
        const pricingLabels = { 'itemized': 'With Product Cost & Total', 'total_only': 'Total Cost Only' };
        const labelEl = document.getElementById('show-pricing-label');
        if (labelEl) labelEl.textContent = pricingLabels[mode] || mode;
        ['itemized', 'total_only'].forEach(m => {
            const tab = document.getElementById(`show-tab-pricing-${m}`);
            if (!tab) return;
            const dot = tab.querySelector('.tab-indicator');
            if (m === mode) {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                if (dot) dot.classList.remove('hidden');
            } else {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                if (dot) dot.classList.add('hidden');
            }
        });
        updateShowActionLinks();
        persistShowFormat();
    }

    function setShowDocType(docType) {
        showCurrentDocType = docType;
        const docLabels = { 'quotation': 'Quotation', 'challan': 'Delivery Challan', 'invoice': 'Tax Invoice' };
        const labelEl = document.getElementById('show-doc-label');
        if (labelEl) labelEl.textContent = docLabels[docType] || docType;
        ['quotation', 'challan', 'invoice'].forEach(d => {
            const tab = document.getElementById(`show-tab-doc-${d}`);
            if (!tab) return;
            const dot = tab.querySelector('.tab-indicator');
            if (d === docType) {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-bold text-blue-600 dark:text-blue-400 bg-blue-50/50 dark:bg-slate-800/70';
                if (dot) dot.classList.remove('hidden');
            } else {
                tab.className = 'w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer font-medium text-slate-700 dark:text-slate-200';
                if (dot) dot.classList.add('hidden');
            }
        });
        updateShowActionLinks();
        persistShowFormat();
    }

    function updateShowActionLinks() {
        const queryParams = `pricing_mode=${encodeURIComponent(showCurrentPricingMode)}&doc_type=${encodeURIComponent(showCurrentDocType)}`;
        const previewUrl = `/quotations/${showQuotationId}/preview/${showCurrentFormat}?${queryParams}`;
        const downloadUrl = `/quotations/${showQuotationId}/download-pdf/${showCurrentFormat}?${queryParams}`;

        const previewBtn = document.getElementById('show-preview-btn');
        const previewText = document.getElementById('show-preview-btn-text');
        const downloadBtn = document.getElementById('show-download-btn');
        const headerDownloadBtn = document.getElementById('header-download-pdf-btn');

        if (previewBtn) previewBtn.href = previewUrl;
        if (downloadBtn) downloadBtn.href = downloadUrl;
        if (headerDownloadBtn) headerDownloadBtn.href = downloadUrl;
        if (previewText) {
            previewText.innerText = showCurrentDocType === 'challan'
                ? 'Preview Delivery Challan'
                : (showCurrentDocType === 'invoice' ? 'Preview Tax Invoice' : 'Preview Quotation');
        }

        // Sync modal format, pricing, and document type
        const meta = shareDocTypeMeta[showCurrentDocType] || shareDocTypeMeta.quotation;
        emailQuotationData.docType = showCurrentDocType;

        const headerWaBtn = document.getElementById('btn-header-whatsapp-share');
        if (headerWaBtn) headerWaBtn.title = `Share ${meta.label} PDF via WhatsApp`;
        const headerEmailBtn = document.getElementById('btn-header-email-share');
        if (headerEmailBtn) headerEmailBtn.title = `Email ${meta.label} with Attached PDF`;

        const emailTitle = document.getElementById('email-modal-title');
        if (emailTitle) emailTitle.textContent = `Email ${meta.label} to Customer`;
        const emailSubtitle = document.getElementById('email-modal-subtitle');
        if (emailSubtitle) emailSubtitle.textContent = `Send ${meta.label.toLowerCase()} PDF via Outlook (Auto-Attach), Gmail Web, or server SMTP`;
        const emailSubject = document.getElementById('email-modal-subject');
        if (emailSubject) emailSubject.value = `Official CCTV ${meta.label} #${emailQuotationData.quoteNo} - Precision IT Systems`;

        const waTitle = document.getElementById('wa-modal-title');
        if (waTitle) waTitle.textContent = `Share ${meta.label} via WhatsApp`;
        const waSubtitle = document.getElementById('wa-modal-subtitle');
        if (waSubtitle) {
            const totalText = @json('₹' . number_format((float)$quotation->total, 2));
            waSubtitle.innerHTML = `${meta.label} #${emailQuotationData.quoteNo} • Total: <strong>${totalText}</strong>`;
        }

        const waFormat = document.getElementById('wa-modal-format');
        if (waFormat) waFormat.value = showCurrentFormat;
        const waPricing = document.getElementById('wa-modal-pricing');
        if (waPricing) waPricing.value = showCurrentPricingMode;

        const emailFormat = document.getElementById('email-modal-format');
        if (emailFormat) emailFormat.value = showCurrentFormat;
        const emailPricing = document.getElementById('email-modal-pricing');
        if (emailPricing) emailPricing.value = showCurrentPricingMode;

        onWhatsAppOptionsChange();
        onEmailModalOptionsChange();
        updateWhatsAppMessageToggleUI();
    }

    function persistShowFormat() {
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('pdf_format', showCurrentFormat);
        formData.append('pricing_mode', showCurrentPricingMode);
        fetch(`/quotations/${showQuotationId}/set-format`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).catch(err => console.log('Sync error:', err));
    }
    </script>

    @if(auth()->user()->isAdmin())
    {{-- Admin HSN/SAC Code Quick Manager Modal --}}
    <div id="hsn-manager-modal" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4">
        <div class="relative bg-white dark:bg-slate-900 rounded-[4px] border border-slate-200 dark:border-slate-800 shadow-xl max-w-md w-full p-5 space-y-4 text-slate-900 dark:text-slate-100">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Manage HSN / SAC Code') }}</h3>
                <button type="button" onclick="closeHsnEditModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div>
                <span class="text-xs text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('Item / Product:') }}</span>
                <span id="hsn-modal-item-name" class="font-bold text-sm text-slate-900 dark:text-white block"></span>
            </div>

            <form id="hsn-modal-form" method="POST" onsubmit="submitHsnForm(event)" class="space-y-4">
                @csrf
                <div>
                    <label for="hsn-modal-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        {{ __('HSN / SAC Code (2 to 8 digits only):') }}
                    </label>
                    <input type="text"
                           id="hsn-modal-input"
                           name="hsn_code"
                           maxlength="8"
                           pattern="[0-9]{2,8}"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)"
                           placeholder="e.g. 85258900"
                           class="w-full font-mono font-bold text-sm px-3 h-[38px] rounded-[4px] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        {{ __('Numbers only. Maximum 8 digits allowed (no 9+ digits).') }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="hsn-modal-update-product" name="update_product" value="1" checked
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <label for="hsn-modal-update-product" class="text-xs text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                        {{ __('Update master product catalog (apply to all products project-wide)') }}
                    </label>
                </div>

                <div id="hsn-modal-error" class="hidden text-xs font-semibold text-rose-600 dark:text-rose-400"></div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" id="hsn-modal-delete-btn" onclick="executeHsnDelete()"
                            class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 hover:underline cursor-pointer">
                        {{ __('Delete HSN Code') }}
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeHsnEditModal()"
                                class="h-[38px] px-3 rounded-[4px] border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="btn-primary h-[38px] px-4 rounded-[4px] text-xs font-bold cursor-pointer">
                            {{ __('Save HSN Code') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentHsnItemId = null;
        function openHsnEditModal(itemId, itemName, currentHsn, hasProduct) {
            currentHsnItemId = itemId;
            document.getElementById('hsn-modal-item-name').innerText = itemName;
            const input = document.getElementById('hsn-modal-input');
            input.value = currentHsn || '';
            document.getElementById('hsn-modal-error').classList.add('hidden');
            document.getElementById('hsn-modal-error').innerText = '';

            const delBtn = document.getElementById('hsn-modal-delete-btn');
            if (currentHsn) {
                delBtn.classList.remove('hidden');
            } else {
                delBtn.classList.add('hidden');
            }

            document.getElementById('hsn-manager-modal').style.display = 'flex';
            setTimeout(() => input.focus(), 50);
        }

        function closeHsnEditModal() {
            document.getElementById('hsn-manager-modal').style.display = 'none';
            currentHsnItemId = null;
        }

        async function submitHsnForm(e) {
            e.preventDefault();
            if (!currentHsnItemId) return;

            const inputVal = document.getElementById('hsn-modal-input').value.trim();
            const updateProduct = document.getElementById('hsn-modal-update-product').checked;
            const errBox = document.getElementById('hsn-modal-error');

            if (inputVal && (!/^[0-9]{2,8}$/.test(inputVal))) {
                errBox.innerText = 'The HSN/SAC code must be numeric and between 2 to 8 digits maximum (no 9+ digits).';
                errBox.classList.remove('hidden');
                return;
            }

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`/quotation-items/${currentHsnItemId}/hsn`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        hsn_code: inputVal,
                        update_product: updateProduct ? 1 : 0
                    })
                });

                const data = await res.json();
                if (!res.ok) {
                    errBox.innerText = data.message || (data.errors && data.errors.hsn_code ? data.errors.hsn_code[0] : 'Error updating HSN code.');
                    errBox.classList.remove('hidden');
                    return;
                }

                closeHsnEditModal();
                window.location.reload();
            } catch (err) {
                errBox.innerText = 'Request failed. Please check network connection.';
                errBox.classList.remove('hidden');
            }
        }

        async function confirmDeleteHsn(itemId, itemName) {
            if (!confirm(`Are you sure you want to delete / clear the HSN/SAC code for "${itemName}"?`)) return;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`/quotation-items/${itemId}/hsn`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    }
                });
                window.location.reload();
            } catch (e) {
                alert('Failed to delete HSN code.');
            }
        }

        function executeHsnDelete() {
            if (!currentHsnItemId) return;
            const itemName = document.getElementById('hsn-modal-item-name').innerText;
            confirmDeleteHsn(currentHsnItemId, itemName);
        }
    </script>
    @endif

    @if(!$isTechnician && in_array($quotation->status, ['draft', 'pending_approval', 'approved', 'sent', 'accepted']))
    <script>
        (function () {
            const itemsBody = document.getElementById('quotation-show-items-body');
            const addItemBtn = document.getElementById('show-add-item-btn');
            if (!itemsBody) return;

            const isAdminUser = {{ auth()->user()?->isAdmin() ? 'true' : 'false' }};
            const defaultTax = {{ (float)($quotation->tax_percent ?? 18) }};
            const searchUrl = @json(route('products.search'));
            let nextIndex = {{ $quotation->items->count() }};
            let searchTimer = null;
            let searchController = null;
            let activeRow = null;
            let activeInput = null;
            let productDropdown = null;

            function escapeHtml(value) {
                const el = document.createElement('div');
                el.textContent = value ?? '';
                return el.innerHTML;
            }

            function formatInr(amount) {
                return new Intl.NumberFormat('en-IN', {
                    style: 'currency',
                    currency: 'INR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(amount || 0);
            }

            function renumberRows() {
                const rows = itemsBody.querySelectorAll('tr.quotation-show-item-row');
                rows.forEach((row, idx) => {
                    const idxCell = row.querySelector('.row-index');
                    if (idxCell) idxCell.textContent = String(idx + 1);
                });
            }

            function updateRowSubtotal(row) {
                const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
                const price = parseFloat(row.querySelector('.item-unit-price')?.value) || 0;
                const subCell = row.querySelector('.row-subtotal');
                if (subCell) {
                    subCell.textContent = formatInr(qty * price);
                }
            }

            function ensureDropdown() {
                if (productDropdown) return productDropdown;
                productDropdown = document.createElement('div');
                productDropdown.id = 'quotation-show-product-dropdown';
                productDropdown.className = 'hidden fixed z-[9999] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl max-h-64 overflow-y-auto';
                document.body.appendChild(productDropdown);
                return productDropdown;
            }

            function hideDropdown() {
                if (productDropdown) {
                    productDropdown.classList.add('hidden');
                }
            }

            function positionDropdown(input) {
                const dd = ensureDropdown();
                const rect = input.getBoundingClientRect();
                dd.style.top = `${rect.bottom + 4}px`;
                dd.style.left = `${Math.max(12, rect.left)}px`;
                dd.style.width = `${Math.max(rect.width, 320)}px`;
            }

            function selectProductForRow(row, product) {
                if (!row || !product) return;
                const pidInput = row.querySelector('.product-id');
                const nameInput = row.querySelector('.item-name');
                const descInput = row.querySelector('.item-description');
                const hsnInput = row.querySelector('.item-hsn');
                const unitInput = row.querySelector('.item-unit');
                const priceInput = row.querySelector('.item-unit-price');

                if (pidInput) pidInput.value = product.id || '';
                if (nameInput) nameInput.value = product.name || '';
                if (descInput && !descInput.value) descInput.value = product.description || '';
                if (hsnInput && product.hsn_code) {
                    hsnInput.value = String(product.hsn_code).replace(/[^0-9]/g, '').slice(0, 8);
                }
                if (unitInput && product.unit) unitInput.value = product.unit;
                if (priceInput) priceInput.value = parseFloat(product.unit_price) || 0;

                updateRowSubtotal(row);
                hideDropdown();
            }

            let lowStockOnly = false;

            async function searchProducts(row, query) {
                activeRow = row;
                activeInput = row.querySelector('.item-name');
                const q = (query || '').trim();
                if (!q && !lowStockOnly) {
                    hideDropdown();
                    return;
                }

                if (searchController) searchController.abort();
                searchController = new AbortController();

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}${lowStockOnly ? '&low_stock=1' : ''}`, {
                        headers: { Accept: 'application/json' },
                        signal: searchController.signal
                    });
                    if (!res.ok) return;
                    const products = await res.json();
                    const dd = ensureDropdown();

                    if (!Array.isArray(products) || products.length === 0) {
                        dd.innerHTML = `<div class="px-3 py-2.5 text-xs text-slate-500">No catalog product found for "<strong>${escapeHtml(q)}</strong>". Custom item name will be saved.</div>`;
                    } else {
                        dd.innerHTML = products.map((p, idx) => {
                            const stockQty = Number(p.net_stock ?? p.stock_quantity ?? 0);
                            const stockUnit = p.unit ? ` ${escapeHtml(p.unit)}` : '';
                            const stockCls = stockQty > 5
                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200/80 dark:border-emerald-800/50'
                                : (stockQty > 0
                                    ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-800/50'
                                    : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border-rose-200/80 dark:border-rose-800/50');
                            const stockText = `Stock: ${stockQty}${stockUnit}`;
                            return `
                            <button type="button" data-idx="${idx}" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800 border-b border-slate-100 dark:border-slate-800 last:border-b-0 flex items-start justify-between gap-2.5 text-xs cursor-pointer">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-slate-900 dark:text-white">${escapeHtml(p.name)}</div>
                                    ${p.description ? `<div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">${escapeHtml(p.description)}</div>` : `<div class="text-[11px] text-slate-500">${escapeHtml(p.sku || '')}${p.hsn_code ? ' · HSN ' + escapeHtml(p.hsn_code) : ''}</div>`}
                                </div>
                                <div class="shrink-0 text-right flex flex-col items-end gap-1">
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200/80 dark:border-emerald-800/50">${formatInr(parseFloat(p.unit_price) || 0)}</span>
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-semibold border ${stockCls}">${stockText}</span>
                                </div>
                            </button>
                            `;
                        }).join('');

                        dd.querySelectorAll('button[data-idx]').forEach((btn) => {
                            btn.addEventListener('mousedown', (e) => {
                                e.preventDefault();
                                const prod = products[parseInt(btn.dataset.idx, 10)];
                                selectProductForRow(activeRow, prod);
                            });
                        });
                    }

                    const headerBar = document.createElement('div');
                    headerBar.className = 'sticky top-0 z-10 w-full px-3.5 py-2 bg-blue-50/90 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2';

                    const addCatalogBtn = document.createElement('button');
                    addCatalogBtn.type = 'button';
                    addCatalogBtn.className = 'text-left text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1.5 cursor-pointer transition';
                    addCatalogBtn.innerHTML = `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg><span>+ Add Product to Catalog</span>`;
                    const openModal = (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        window.__showQuotationQuickAddTargetRow = activeRow;
                        hideDropdown();
                        if (typeof window.openQuickAddProductModal === 'function') {
                            window.openQuickAddProductModal({ name: q });
                        }
                    };
                    addCatalogBtn.addEventListener('mousedown', openModal);
                    addCatalogBtn.addEventListener('click', openModal);

                    const lowBtn = document.createElement('button');
                    lowBtn.type = 'button';
                    lowBtn.className = lowStockOnly
                        ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-600 text-white border border-amber-700 cursor-pointer transition shrink-0'
                        : 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-amber-950/50 cursor-pointer transition shrink-0';
                    lowBtn.textContent = 'Low Stock';
                    lowBtn.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        lowStockOnly = !lowStockOnly;
                        searchProducts(activeRow, activeInput ? activeInput.value : q);
                    });

                    headerBar.appendChild(addCatalogBtn);
                    headerBar.appendChild(lowBtn);
                    dd.prepend(headerBar);

                    positionDropdown(activeInput);
                    dd.classList.remove('hidden');
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        hideDropdown();
                    }
                }
            }

            function appendNewItemRow(prefill = null) {
                const emptyRow = document.getElementById('quotation-show-empty-row');
                if (emptyRow) emptyRow.remove();

                const idx = nextIndex++;
                const rowNum = itemsBody.querySelectorAll('tr.quotation-show-item-row').length + 1;
                const tr = document.createElement('tr');
                tr.className = 'quotation-show-item-row bg-blue-50/40 dark:bg-blue-950/20';

                const hsnCellHtml = isAdminUser
                    ? `<input type="text" name="items[${idx}][hsn_code]" value="${escapeHtml(prefill?.hsn_code || '')}" maxlength="8" pattern="[0-9]{2,8}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8)" placeholder="85258900" class="item-hsn crm-hsn-input px-2 py-1 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-semibold focus:border-blue-500 focus:outline-none">`
                    : `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">—</span>`;

                const unitPrice = prefill && prefill.unit_price ? parseFloat(prefill.unit_price) : 0;

                tr.innerHTML = `
                    <td class="row-index crm-col-index">${rowNum}</td>
                    <td class="font-bold text-slate-900 dark:text-white min-w-[200px]">
                        <input type="hidden" class="product-id" name="items[${idx}][product_id]" value="${escapeHtml(prefill?.id || '')}">
                        <input type="text" name="items[${idx}][item_name]" value="${escapeHtml(prefill?.name || '')}" autocomplete="off" required placeholder="Search camera, NVR, cable..." class="item-name crm-item-search-input w-full px-2.5 py-1.5 rounded-lg border border-[#D1D5DB] dark:border-[#334155] bg-white dark:bg-[#0F172A] text-xs font-semibold text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] focus:outline-none">
                    </td>
                    <td class="text-xs text-slate-600 dark:text-slate-300 min-w-[140px]">
                        <input type="text" name="items[${idx}][description]" value="${escapeHtml(prefill?.description || '')}" placeholder="Optional desc" class="item-description w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-700 dark:text-slate-200 focus:border-blue-500 focus:outline-none">
                    </td>
                    <td class="crm-col-hsn" style="white-space: nowrap;">${hsnCellHtml}</td>
                    <td class="text-right">
                        <input type="number" step="1" min="1" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" name="items[${idx}][quantity]" value="1" class="item-qty w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold focus:border-blue-500 focus:outline-none">
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][unit]" value="${escapeHtml(prefill?.unit || 'Nos')}" class="item-unit w-20 px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium focus:border-blue-500 focus:outline-none">
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <div class="inline-flex items-center gap-1 justify-end">
                            <span class="text-slate-400 font-bold">₹</span>
                            <input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" value="${unitPrice}" class="item-unit-price w-28 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold focus:border-blue-500 focus:outline-none">
                        </div>
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <div class="inline-flex items-center gap-1 justify-end">
                            <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_percent]" value="${defaultTax}" class="item-tax w-20 text-right px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-bold focus:border-blue-500 focus:outline-none">
                            <span class="text-slate-400 text-xs font-semibold">%</span>
                        </div>
                    </td>
                    <td class="row-subtotal text-right font-bold text-slate-900 dark:text-white" style="white-space: nowrap;">${formatInr(unitPrice)}</td>
                    <td class="text-right">
                        <button type="button" class="remove-unsaved-row crm-remove-icon-btn" title="Remove" aria-label="Remove">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </td>
                `;

                itemsBody.appendChild(tr);
                renumberRows();

                if (!prefill) {
                    const nameInput = tr.querySelector('.item-name');
                    if (nameInput) nameInput.focus();
                }
            }

            if (addItemBtn) {
                addItemBtn.addEventListener('click', () => appendNewItemRow(null));
            }

            itemsBody.addEventListener('input', (e) => {
                const row = e.target.closest('tr.quotation-show-item-row');
                if (!row) return;

                if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-unit-price')) {
                    updateRowSubtotal(row);
                }

                if (e.target.classList.contains('item-name')) {
                    const pidInput = row.querySelector('.product-id');
                    if (pidInput && !e.target.dataset.keepProductId) {
                        pidInput.value = '';
                    }
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => searchProducts(row, e.target.value), 180);
                }
            });

            itemsBody.addEventListener('click', (e) => {
                const removeBtn = e.target.closest('.remove-unsaved-row');
                if (removeBtn) {
                    const row = removeBtn.closest('tr.quotation-show-item-row');
                    if (row) {
                        row.remove();
                        renumberRows();
                    }
                }
            });

            document.addEventListener('click', (e) => {
                if (productDropdown && !productDropdown.contains(e.target) && !e.target.classList.contains('item-name')) {
                    hideDropdown();
                }
            });

            window.addEventListener('product-created-in-catalog', (e) => {
                if (e.detail) {
                    const targetRow = window.__showQuotationQuickAddTargetRow;
                    window.__showQuotationQuickAddTargetRow = null;
                    if (targetRow && document.body.contains(targetRow)) {
                        selectProductForRow(targetRow, e.detail);
                    } else {
                        appendNewItemRow(e.detail);
                    }
                }
            });
        })();
    </script>
    @endif

</x-app-layout>