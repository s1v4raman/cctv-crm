{{-- English / Tamil switch for the worker sign-in, worker portal and technician pages.
     Saved in a cookie on this phone and on the signed-in account (LocaleController).
     portal="worker" / "technician" keeps the sign-in page on that tab after switching. --}}
@props(['portal' => null])
<form method="POST" action="{{ route('locale.update') }}" data-allow-multi-submit="true"
      {{ $attributes->merge(['class' => 'inline-flex items-center shrink-0 rounded-[6px] border border-slate-300 dark:border-slate-700 overflow-hidden']) }}
      role="group" aria-label="{{ __('Language') }}">
    @csrf
    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
    @if ($portal)
        <input type="hidden" name="portal" value="{{ $portal }}">
    @endif
    @php($isLoginSwitch = (bool) $portal || request()->routeIs('login'))
    @foreach (config('app.supported_locales') as $code => $label)
        <button type="submit" lang="{{ $code }}"
                onclick="this.form.querySelector('input[name=locale]').value='{{ $code }}'"
                aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                @class([
                    'px-2.5 py-1.5 text-xs font-semibold transition-colors cursor-pointer',
                    'bg-blue-600 text-white' => app()->getLocale() === $code && !$isLoginSwitch,
                    'text-white' => app()->getLocale() === $code && $isLoginSwitch,
                    'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' => app()->getLocale() !== $code,
                ])
                style="{{ app()->getLocale() === $code ? ($isLoginSwitch ? 'background-color: #1766cf; background: #1766cf; color: #ffffff;' : 'background-color: var(--crm-accent, #1766cf); color: #ffffff;') : '' }}">
            {{ $label }}
        </button>
    @endforeach
</form>
