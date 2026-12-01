@props([
    'action',
    'date',
    'prevUrl',
    'nextUrl',
    'todayUrl' => null,
    'dateName' => 'date',
    'dateLabel' => 'Date',
    'hiddenParams' => [],
    'showToday' => false,
])

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5 sm:gap-2']) }}>
    <a href="{{ $prevUrl }}" class="btn-day-nav btn-icon plain-link" title="Previous day" aria-label="Previous day">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>

    <form method="GET" action="{{ $action }}" class="inline-flex items-center">
        @foreach($hiddenParams as $paramKey => $paramVal)
            @if($paramVal !== null && $paramVal !== '')
                <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
            @endif
        @endforeach
        <input aria-label="{{ $dateLabel }}" type="date" name="{{ $dateName }}" value="{{ $date }}" onchange="this.form.submit()"
               class="text-xs sm:text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 sm:px-3 py-1.5 text-slate-800 dark:text-slate-200 font-medium h-[34px]">
    </form>

    <a href="{{ $nextUrl }}" class="btn-day-nav btn-icon plain-link" title="Next day" aria-label="Next day">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </a>

    @if($showToday && $todayUrl)
        <a href="{{ $todayUrl }}" class="text-xs sm:text-sm font-semibold action-link ml-1">Today</a>
    @endif
</div>
