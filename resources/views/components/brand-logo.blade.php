@props(['mark' => false, 'dark' => null, 'color' => null])
{{--
    Precision IT Systems brand logo, in two layers:
    - the "PRECISION" word is a mask filled with the theme accent, so it follows Profile → Theme
      (pass color="#2563eb" to fix it, as the storefront does)
    - the red chevrons, the crosshair and "IT SYSTEMS" stay as drawn: navy by day, white at night
--}}
@php
    $prec = $mark ? 'logo-mark-precision.png' : 'logo-precision.png';
    $staticLight = $mark ? 'logo-mark-static.png' : 'logo-static.png';
    $staticDark = $mark ? 'logo-mark-static-dark.png' : 'logo-static-dark.png';
    $url = fn (string $file) => asset($file) . '?v=' . (file_exists(public_path($file)) ? filemtime(public_path($file)) : '1');
    // A fixed colour must beat the theme's !important accent rule, so it goes inline with !important
    $fill = $color ? e($color) . ' !important' : 'var(--crm-accent, #2563eb)';
    $size = $mark ? 'width="512" height="512"' : 'width="962" height="259"';
@endphp
<span role="img" aria-label="Precision IT Systems" {{ $attributes->merge(['class' => 'crm-brand-logo relative inline-flex items-center justify-center select-none overflow-visible ' . ($mark ? 'crm-brand-logo-mark' : 'crm-brand-logo-animated')]) }}>
    @if(!$mark)
        <span class="crm-logo-reveal relative inline-flex items-center justify-center h-full w-auto max-w-full">
            <span class="crm-logo-prec-mask absolute inset-0 pointer-events-none" aria-hidden="true"
                  style="-webkit-mask: url('{{ $url($prec) }}') center / contain no-repeat; mask: url('{{ $url($prec) }}') center / contain no-repeat; background-color: {!! $fill !!};"></span>
            @if($dark === true)
                <img src="{{ $url($staticDark) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none shrink-0">
            @elseif($dark === false)
                <img src="{{ $url($staticLight) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none shrink-0">
            @else
                <img src="{{ $url($staticLight) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none dark:hidden shrink-0">
                <img src="{{ $url($staticDark) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none hidden dark:block shrink-0">
            @endif
        </span>
        {{-- Lightweight Bow & Arrow hitting Target "O" -> split into O -> full logo reveal --}}
        <svg class="crm-logo-bow-stage absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 962 259" fill="none" aria-hidden="true">
            {{-- Target O ring visible before full wordmark reveal --}}
            <g class="crm-bow-target">
                <circle cx="739" cy="89" r="46" stroke="var(--crm-accent, #2563eb)" stroke-width="8" stroke-dasharray="18 10" />
                <circle cx="739" cy="89" r="26" stroke="#dc2626" stroke-width="5" />
                <circle cx="739" cy="89" r="7" fill="#dc2626" />
            </g>
            {{-- Bow on the left aiming right at Target O --}}
            <g class="crm-bow-arc">
                <path d="M168 32 C218 62, 218 116, 168 146" stroke="currentColor" stroke-width="9" stroke-linecap="round" class="text-slate-800 dark:text-slate-200" />
                <path d="M168 32 L132 89 L168 146" stroke="#64748b" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
            </g>
            {{-- Arrow streaking into Target O --}}
            <g class="crm-bow-arrow">
                <line x1="110" y1="89" x2="232" y2="89" stroke="var(--crm-accent, #2563eb)" stroke-width="7" stroke-linecap="round" />
                <polygon points="256,89 224,75 224,103" fill="#dc2626" />
                <path d="M116 89 L96 75 M116 89 L96 103" stroke="#dc2626" stroke-width="5" stroke-linecap="round" />
            </g>
            {{-- Bullseye impact ripple + split halves dissolving into O --}}
            <circle class="crm-bow-ripple-1" cx="739" cy="89" r="14" stroke="#dc2626" stroke-width="6" />
            <circle class="crm-bow-ripple-2" cx="739" cy="89" r="10" stroke="var(--crm-accent, #2563eb)" stroke-width="5" />
            <g class="crm-bow-split-top">
                <line x1="690" y1="89" x2="739" y2="89" stroke="var(--crm-accent, #2563eb)" stroke-width="6" stroke-linecap="round" />
                <polygon points="745,89 726,79 726,89" fill="#dc2626" />
            </g>
            <g class="crm-bow-split-bot">
                <line x1="690" y1="89" x2="739" y2="89" stroke="var(--crm-accent, #2563eb)" stroke-width="6" stroke-linecap="round" />
                <polygon points="745,89 726,99 726,89" fill="#dc2626" />
            </g>
        </svg>
    @else
        <span class="crm-logo-prec-mask absolute inset-0 pointer-events-none" aria-hidden="true"
              style="-webkit-mask: url('{{ $url($prec) }}') center / contain no-repeat; mask: url('{{ $url($prec) }}') center / contain no-repeat; background-color: {!! $fill !!};"></span>
        @if($dark === true)
            <img src="{{ $url($staticDark) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none shrink-0">
        @elseif($dark === false)
            <img src="{{ $url($staticLight) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none shrink-0">
        @else
            <img src="{{ $url($staticLight) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none dark:hidden shrink-0">
            <img src="{{ $url($staticDark) }}" alt="" {!! $size !!} class="relative h-full w-auto max-w-full object-contain pointer-events-none hidden dark:block shrink-0">
        @endif
    @endif
</span>
