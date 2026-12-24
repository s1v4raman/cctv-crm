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
    $initDate = $defaultDate ?: $nowIst->toDateString();
    $initMonth = $defaultMonth ?: $nowIst->format('Y-m');
    $todayStr = $nowIst->toDateString();
    $prevWeekStr = $nowIst->copy()->subWeek()->toDateString();
    $thisMonthStr = $nowIst->format('Y-m');
    $prevMonthStr = $nowIst->copy()->subMonthNoOverflow()->format('Y-m');
@endphp

<div x-data="{
        isOpen: false,
        period: 'weekly',
        weekDate: @js($initDate),
        monthVal: @js($initMonth),
        openModal(defaultPeriod = null) {
            if (defaultPeriod) this.period = defaultPeriod;
            this.isOpen = true;
        },
        downloadReport(format) {
            const params = new URLSearchParams();
            params.set('period', this.period);
            params.set('format', format);
            if (this.period === 'weekly') {
                params.set(@js($weekParam), this.weekDate);
            } else {
                params.set('month', this.monthVal);
            }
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
                        @click="period = 'weekly'"
                        :class="period === 'weekly' ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-300 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition cursor-pointer">
                    Weekly Report
                </button>
                <button type="button"
                        @click="period = 'monthly'"
                        :class="period === 'monthly' ? 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-300 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition cursor-pointer">
                    Monthly Report
                </button>
            </div>
        </div>

        {{-- Weekly Selector (Current & Previous Week) --}}
        <div x-show="period === 'weekly'" class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">Select Week (Mon–Sun)</label>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="weekDate = @js($todayStr)"
                            :class="weekDate === @js($todayStr) ? 'bg-blue-600 !text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold whitespace-nowrap transition cursor-pointer">
                        This Week
                    </button>
                    <button type="button" @click="weekDate = @js($prevWeekStr)"
                            :class="weekDate === @js($prevWeekStr) ? 'bg-blue-600 !text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold whitespace-nowrap transition cursor-pointer">
                        Previous Week
                    </button>
                </div>
            </div>
            <input type="date" x-model="weekDate" aria-label="Select Week Date"
                   class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 text-slate-800 dark:text-slate-200">
        </div>

        {{-- Monthly Selector (Current & Previous Month) --}}
        <div x-show="period === 'monthly'" class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">Select Month</label>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="monthVal = @js($thisMonthStr)"
                            :class="monthVal === @js($thisMonthStr) ? 'bg-blue-600 !text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold whitespace-nowrap transition cursor-pointer">
                        This Month
                    </button>
                    <button type="button" @click="monthVal = @js($prevMonthStr)"
                            :class="monthVal === @js($prevMonthStr) ? 'bg-blue-600 !text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold whitespace-nowrap transition cursor-pointer">
                        Previous Month
                    </button>
                </div>
            </div>
            <input type="month" x-model="monthVal" aria-label="Select Month"
                   class="w-full text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 text-slate-800 dark:text-slate-200">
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
