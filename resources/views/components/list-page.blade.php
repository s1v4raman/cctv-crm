{{--
    A record list in the shared list design (see list-page-assets): views chip and menu,
    Filter / Sort tools, optional Create split button, More menu, filter panel, table with a
    column chooser, and the Total Records / per page / page arrows footer.

    The page passes its own filter fields (slot "filters"), header cells (slot "head") and
    rows (default slot). Columns listed in :columns can be hidden from the chooser; give
    their <th>/<td> x-show="cols.key".
--}}
@props([
    'key',
    'paginator',
    'views' => [],          // [['label' => 'All', 'url' => ..., 'active' => bool], ...]
    'sorts' => [],          // ['sort_key' => 'Label'], first one is the default
    'createUrl' => null,
    'createLabel' => null,
    'createMenu' => [],     // ['Label' => url]
    'exportUrl' => null,
    'filterTitle' => 'Filter by',
    'filterAction',
    'keep' => [],           // hidden fields kept when filters are applied
    'filterCount' => 0,
    'clearUrl' => null,
    'columns' => [],        // ['key' => 'Label'] for the column chooser
    'emptyText' => 'Nothing here yet.',
    'filteredText' => 'Nothing matches these filters.',
])

@php
    $currentView = collect($views)->firstWhere('active', true) ?? ($views[0] ?? ['label' => 'All']);
    $sortKeys = array_keys($sorts);
    $currentSort = in_array(request('sort'), $sortKeys, true) ? request('sort') : ($sortKeys[0] ?? null);
    $perPage = in_array((int) request('per_page'), [10, 20, 50, 100], true) ? (int) request('per_page') : $paginator->perPage();
    $here = fn (array $change) => request()->fullUrlWithQuery(array_merge(['page' => null], $change));
    $hasFilters = trim((string) ($filters ?? '')) !== '';

    // Mass actions for this list and user (App\Support\ListActions); rows add <x-list-pick>
    $mass = \App\Support\ListActions::forUser($key, auth()->user());
    $pick = $mass['pick'] ?? false;
    if ($createUrl && count($createMenu) === 0 && !empty($mass['create'])) {
        $createMenu = [$createLabel => $createUrl] + $mass['create'];
    }
@endphp

<x-list-page-assets />

<div class="ld-root" x-data="listPage(@js($pick ? $paginator->getCollection()->pluck('id')->values() : []), @js($key), @js(array_fill_keys(array_keys($columns), true)), @js($filterCount > 0))" @keydown.escape.window="menu = null">

    @if (session('status'))
        <div class="px-4 py-2 text-sm bg-emerald-50 text-emerald-800 border-b border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="px-4 py-2 text-sm bg-rose-50 text-rose-800 border-b border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900">{{ session('error') }}</div>
    @endif

    @isset($above)
        {{-- e.g. a module section menu (Finance) above the views --}}
        <div class="ld-above">{{ $above }}</div>
    @endisset

    <div class="ld-band">
        {{-- Desktop / Tablet (>= 768px): Chip and optional 3-dots view switcher --}}
        <div class="hidden md:flex ld-views items-center justify-start gap-2">
            <span class="ld-chip">{{ $currentView['label'] }}</span>
            @if(count($views) > 1)
                <div class="relative" @click.outside="menu === 'views' && (menu = null)">
                    <button type="button" class="ld-icon-btn btn-icon" title="{{ __('Other views') }}" aria-label="{{ __('Other views') }}" :aria-expanded="menu === 'views'" @click="open('views')">
                        <svg class="icon-solid" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="16" cy="10" r="1.6"/></svg>
                    </button>
                    <div class="ld-menu left-0" x-show="menu === 'views'" x-cloak>
                        @foreach($views as $v)
                            <a href="{{ $v['url'] }}" class="plain-link {{ $v['active'] ? 'is-current' : '' }}">
                                <span>{{ $v['label'] }}</span>
                                @if($v['active'])<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Mobile App View (< 768px): Single-row horizontal scrollable pill strip --}}
        @if(count($views) > 1)
            <div class="tech-list-view-pills md:hidden px-2.5 py-2 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="flex items-center flex-nowrap overflow-x-auto no-scrollbar gap-1.5">
                    @foreach($views as $v)
                        <a href="{{ $v['url'] }}" 
                           class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-lg text-xs transition-all inline-flex items-center gap-1.5 border {{ $v['active'] ? 'tech-list-view-pill-active shadow-xs font-black' : 'font-bold bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700' }}"
                           @if($v['active']) style="background-color: var(--crm-accent-soft, rgba(37, 99, 235, 0.12)) !important; border-color: var(--crm-accent, #2563eb) !important; color: var(--link-color, var(--crm-accent, #2563eb)) !important;" @endif>
                            <span>{{ $v['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="ld-toolbar">
            <x-list-mass-actions :list="$key" part="bar" />

            <div class="flex items-center gap-1" @if($pick) x-show="selected.length === 0" @endif>
                @if($hasFilters)
                    <button type="button" class="ld-tool" :class="showFilter && 'is-on'" @click="showFilter = !showFilter; $nextTick(() => fit())" :aria-pressed="showFilter">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18l-7 8.5V19l-4 2v-7.5L3 5z"/></svg>
                        <span>{{ __('Filter') }}</span>
                        @if($filterCount > 0)<span class="text-xs font-semibold" style="color: var(--ld-accent)">{{ $filterCount }}</span>@endif
                    </button>
                @endif

                @if(count($sorts) > 0)
                    <div class="relative" @click.outside="menu === 'sort' && (menu = null)">
                        <button type="button" class="ld-tool" :aria-expanded="menu === 'sort'" @click="open('sort')">
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4v16m0 0l-3-3m3 3l3-3M16 20V4m0 0l-3 3m3-3l3 3"/></svg>
                            <span>{{ __('Sort') }}</span>
                        </button>
                        <div class="ld-menu left-0" x-show="menu === 'sort'" x-cloak>
                            @foreach($sorts as $sk => $label)
                                <a href="{{ $here(['sort' => $sk === $sortKeys[0] ? null : $sk]) }}" class="plain-link {{ $currentSort === $sk ? 'is-current' : '' }}">
                                    <span>{{ __($label) }}</span>
                                    @if($currentSort === $sk)<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>@endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{ $tools ?? '' }}
            </div>

            <div class="ld-head-actions flex items-center gap-2 ml-auto">
                @if($createUrl)
                    @if(count($createMenu) > 0)
                        <div class="relative" @click.outside="menu === 'create' && (menu = null)">
                            <div class="ld-split">
                                <a href="{{ $createUrl }}" class="plain-link">{{ __($createLabel) }}</a>
                                <button type="button" aria-label="More ways to {{ strtolower($createLabel) }}" :aria-expanded="menu === 'create'" @click="open('create')">
                                    <span class="ld-caret" aria-hidden="true"></span>
                                </button>
                            </div>
                            <div class="ld-menu right-0 top-full" x-show="menu === 'create'" x-cloak>
                                @foreach($createMenu as $label => $url)
                                    <a href="{{ $url }}" class="plain-link">{{ __($label) }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="ld-split"><a href="{{ $createUrl }}" class="plain-link">{{ __($createLabel) }}</a></div>
                    @endif
                @endif

                {{ $actions ?? '' }}

                {{-- Dedicated Top Scroll Navigation Controls --}}
                <div class="hidden sm:inline-flex items-center gap-1 border border-slate-200 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 p-0.5 shadow-2xs mr-1" title="{{ __('Scroll table records') }}">
                    <button type="button" @click="scrollUp()" class="btn-icon px-2 py-1 rounded text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition flex items-center gap-1 text-xs font-semibold cursor-pointer" title="{{ __('Scroll Up (Previous Records)') }}" aria-label="{{ __('Scroll Up') }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                        <span class="text-[11px]">{{ __('Up') }}</span>
                    </button>
                    <button type="button" @click="scrollDown()" class="btn-icon px-2 py-1 rounded text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition flex items-center gap-1 text-xs font-semibold cursor-pointer" title="{{ __('Scroll Down (Next Records)') }}" aria-label="{{ __('Scroll Down') }}">
                        <span class="text-[11px]">{{ __('Down') }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </div>

                <div class="relative" @click.outside="menu === 'more' && (menu = null)">
                    <button type="button" class="ld-outline btn-icon" title="{{ __('More actions') }}" aria-label="{{ __('More actions') }}" :aria-expanded="menu === 'more'" @click="open('more')">
                        <svg class="w-4 h-4 icon-solid" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="16" cy="10" r="1.6"/></svg>
                    </button>
                    <div class="ld-menu right-0" x-show="menu === 'more'" x-cloak style="min-width: 220px">
                        <x-list-mass-actions :list="$key" part="menu" />
                        @if($exportUrl)<a href="{{ $exportUrl }}" class="plain-link">{{ __('Export this view (CSV)') }}</a>@endif
                        {{ $more ?? '' }}
                        <button type="button" @click="menu = null; $nextTick(() => window.print())">{{ __('Print View') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ld-body" x-ref="body">
        @if($hasFilters)
            <div class="ld-card ld-filter" role="search" x-show="showFilter" x-cloak aria-label="{{ __($filterTitle) }}">
                <form method="GET" action="{{ $filterAction }}" class="flex flex-col h-full min-h-0">
                    @foreach($keep as $name => $value)
                        @if(filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                    @endforeach
                    <div class="ld-filter-scroll">
                        <h2>{{ __($filterTitle) }}</h2>
                        <details open>
                            <summary><span class="ld-caret ld-caret-sm" aria-hidden="true"></span><span>{{ __('Filter By Fields') }}</span></summary>
                            {{ $filters }}
                        </details>
                    </div>
                    <div class="ld-filter-actions">
                        <button type="submit" id="ld-apply" class="ld-accent" style="border-radius: 4px; height: 30px; padding: 0 12px">{{ __('Apply Filter') }}</button>
                        @if($filterCount > 0 && $clearUrl)
                            <a href="{{ $clearUrl }}" class="ld-outline plain-link" style="height: 30px">{{ __('Clear') }}</a>
                        @endif
                    </div>
                </form>
            </div>
        @endif

        <section class="ld-main">
            <div class="ld-card flex flex-col flex-1 min-h-0">
                @isset($mobileCards)
                    <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                        {{ $mobileCards }}
                        @if($paginator->isEmpty())
                            <div class="p-8 text-center text-sm" style="color: var(--ld-muted)">
                                @if($filterCount > 0 || (request()->except('page', 'per_page', 'sort') !== []))
                                    {{ __($filteredText) }}
                                    @if($clearUrl)<a href="{{ $clearUrl }}" class="ml-1 underline plain-link" style="color: var(--ld-accent, var(--crm-accent, #2563eb)); font-weight: 600;">{{ __('Show all') }}</a>@endif
                                @else
                                    {{ __($emptyText) }}
                                    @if($createUrl)<a href="{{ $createUrl }}" class="ml-1 underline plain-link" style="color: var(--ld-accent, var(--crm-accent, #2563eb)); font-weight: 600;">{{ __($createLabel) }}</a>@endif
                                @endif
                            </div>
                        @endif
                    </div>
                @endisset
                <div class="{{ isset($mobileCards) ? 'hidden md:flex flex-col flex-1 min-h-0' : 'flex flex-col flex-1 min-h-0' }} overflow-hidden">
                <div class="ld-scroll flex-1 min-h-0 overflow-y-auto overflow-x-auto">
                    <table class="ld-table">
                        <thead>
                            <tr>
                                @if($pick)
                                    <th class="ld-box"><input type="checkbox" :checked="allPicked" @change="toggleAll()" aria-label="{{ __('Select all on this page') }}"></th>
                                @endif
                                {{ $head }}
                                <th class="ld-cols" style="width: 72px; text-align: right">
                                    @if(count($columns) > 0)
                                        <div class="relative inline-block" @click.outside="menu === 'cols' && (menu = null)">
                                            <button type="button" class="ld-icon-btn btn-icon" title="{{ __('Choose columns') }}" aria-label="{{ __('Choose columns') }}" :aria-expanded="menu === 'cols'" @click="open('cols')">
                                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>
                                            </button>
                                            <div class="ld-menu right-0 text-left" x-show="menu === 'cols'" x-cloak>
                                                @foreach($columns as $col => $label)
                                                    <label><span>{{ __($label) }}</span><input type="checkbox" x-model="cols.{{ $col }}" style="accent-color: var(--ld-accent)"></label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {{ $slot }}
                            @if($paginator->isEmpty())
                                <tr>
                                    <td colspan="20" style="padding: 48px 16px; text-align: center; color: var(--ld-muted)">
                                        @if($filterCount > 0 || (request()->except('page', 'per_page', 'sort') !== []))
                                            {{ __($filteredText) }}
                                            @if($clearUrl)<a href="{{ $clearUrl }}" class="ml-1 underline plain-link" style="color: var(--ld-accent, var(--crm-accent, #2563eb)); font-weight: 600;">{{ __('Show all') }}</a>@endif
                                        @else
                                            {{ __($emptyText) }}
                                            @if($createUrl)<a href="{{ $createUrl }}" class="ml-1 underline plain-link" style="color: var(--ld-accent, var(--crm-accent, #2563eb)); font-weight: 600;">{{ __($createLabel) }}</a>@endif
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                </div>

                <div class="ld-foot">
                    <div class="flex items-center gap-3">
                        <span>{{ __('Total Records') }} <strong>{{ $paginator->total() }}</strong></span>
                        {{-- Dedicated Scroll Up / Down Controls --}}
                        <div class="hidden sm:inline-flex items-center gap-0.5 border border-slate-200 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 p-0.5 shadow-2xs" title="{{ __('Scroll table records') }}">
                            <button type="button" @click="scrollUp()" class="btn-icon px-1.5 py-0.5 rounded text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition flex items-center gap-1 text-xs font-semibold cursor-pointer" title="{{ __('Scroll Up (Previous Records)') }}" aria-label="{{ __('Scroll Up') }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                <span class="text-[11px]">{{ __('Up') }}</span>
                            </button>
                            <button type="button" @click="scrollDown()" class="btn-icon px-1.5 py-0.5 rounded text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition flex items-center gap-1 text-xs font-semibold cursor-pointer" title="{{ __('Scroll Down (Next Records)') }}" aria-label="{{ __('Scroll Down') }}">
                                <span class="text-[11px]">{{ __('Down') }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <form method="GET" action="{{ url()->current() }}">
                            @foreach(request()->except('per_page', 'page') as $k => $v)
                                @foreach((array) $v as $item)
                                    <input type="hidden" name="{{ is_array($v) ? $k . '[]' : $k }}" value="{{ $item }}">
                                @endforeach
                            @endforeach
                            <select name="per_page" onchange="this.form.submit()" aria-label="{{ __('Records per page') }}">
                                @foreach([10, 20, 50, 100] as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ __(':n Records Per Page', ['n' => $n]) }}</option>
                                @endforeach
                            </select>
                        </form>
                        <div class="flex items-center gap-1">
                            @if($paginator->onFirstPage())
                                <span class="ld-page-arrow" aria-hidden="true"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></span>
                            @else
                                <a href="{{ $paginator->previousPageUrl() }}" class="ld-page-arrow plain-link" aria-label="Previous page"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></a>
                            @endif
                            <span class="px-1">
                                @if($paginator->total() > 0)
                                    <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong>
                                @else
                                    0
                                @endif
                            </span>
                            @if($paginator->hasMorePages())
                                <a href="{{ $paginator->nextPageUrl() }}" class="ld-page-arrow plain-link" aria-label="Next page"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></a>
                            @else
                                <span class="ld-page-arrow" aria-hidden="true"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-list-mass-actions :list="$key" part="dialogs" />
</div>
