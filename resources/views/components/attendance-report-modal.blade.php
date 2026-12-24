@props([
    'exportUrl',
    'title' => 'Download Attendance Report',
    'weekParam' => 'week_date',
    'defaultDate' => null,
    'defaultMonth' => null,
    'extraParams' => [],
])

@php
    $nowIst = now('Asia/Kolkata');
    $refCarbon = $defaultDate ? \Carbon\Carbon::parse($defaultDate, 'Asia/Kolkata') : $nowIst->copy();
    $weekStartStr = $refCarbon->copy()->startOfWeek()->toDateString();
    $weekEndStr = $refCarbon->copy()->endOfWeek()->toDateString();
    $monthCarbon = $defaultMonth ? \Carbon\Carbon::parse($defaultMonth . '-01', 'Asia/Kolkata') : $refCarbon->copy();
    $monthStartStr = $monthCarbon->copy()->startOfMonth()->toDateString();
    $monthEndStr = $monthCarbon->copy()->endOfMonth()->toDateString();
@endphp

<div x-data="{
        isOpen: false,
        period: 'weekly',
        startDate: @js($weekStartStr),
        endDate: @js($weekEndStr),
        openModal(defaultPeriod = null) {
            if (defaultPeriod) this.setPeriod(defaultPeriod);
            this.isOpen = true;
        },
        setPeriod(p) {
            this.period = p;
            if (p === 'weekly') {
                this.startDate = @js($weekStartStr);
                this.endDate = @js($weekEndStr);
            } else {
                this.startDate = @js($monthStartStr);
                this.endDate = @js($monthEndStr);
            }
        },
        downloadReport(format) {
            const params = new URLSearchParams();
            params.set('period', this.period);
            params.set('format', format);
            if (this.startDate) params.set('start_date', this.startDate);
            if (this.endDate) params.set('end_date', this.endDate);
            const extra = @js(array_filter($extraParams, fn ($v) => $v !== null && $v !== ''));
            Object.entries(extra).forEach(([k, v]) => {
                if (v !== null && v !== '') params.set(k, v);
            });
            this.isOpen = false;
            window.location.href = @js($exportUrl) + '?' + params.toString();
        }
     }"
     @open-attendance-report-modal.window="openModal($event.detail?.period || null)"
     @keydown.escape.window="isOpen = false"
     x-show="isOpen"
     x-cloak
     class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
     style="display: none;">
    <div @click.outside="isOpen = false"
         class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-2xl space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $title }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Choose Weekly or Monthly period and download PDF or Excel.</p>
            </div>
            <x-close-button @click="isOpen = false" />
        </div>

        {{-- Period Type Switcher --}}
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Report Type</label>
            <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 dark:bg-slate-800">
                <button type="button"
                        @click="setPeriod('weekly')"
                        :class="period === 'weekly' ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-300 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition cursor-pointer">
                    Weekly Report
                </button>
                <button type="button"
                        @click="setPeriod('monthly')"
                        :class="period === 'monthly' ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-300 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition cursor-pointer">
                    Monthly Report
                </button>
            </div>
        </div>

        {{-- Start Date & End Date Range --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Start Date</label>
                <input type="date" x-model="startDate" aria-label="Start Date"
                       class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 text-slate-800 dark:text-slate-200">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">End Date</label>
                <input type="date" x-model="endDate" aria-label="End Date"
                       class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 text-slate-800 dark:text-slate-200">
            </div>
        </div>

        {{-- Download Buttons (PDF & Excel only) --}}
        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <button type="button"
                    @click="downloadReport('pdf')"
                    class="py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 !text-white text-xs font-bold shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-2"
                    style="color: #ffffff !important;">
                <span>Download PDF</span>
            </button>
            <button type="button"
                    @click="downloadReport('excel')"
                    class="py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 !text-white text-xs font-bold shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-2"
                    style="color: #ffffff !important;">
                <span>Download Excel</span>
            </button>
        </div>
    </div>
</div>
