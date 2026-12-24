{{-- Menu for the Workers module. Weekly Wages is admin-only. --}}
@props(['active' => null])

@php
    $items = [
        ['label' => __('Overview'), 'url' => route('workers.overview'), 'active' => request()->routeIs('workers.overview')],
        ['label' => __('Workers'), 'url' => route('workers.index'), 'active' => request()->routeIs('workers.index', 'workers.create', 'workers.edit', 'workers.show')],
        ['label' => __('Worker Attendance'), 'url' => route('workers.attendance.index'), 'active' => request()->routeIs('workers.attendance.*')],
    ];
    if (auth()->user()?->isAdmin()) {
        $items[] = ['label' => __('Weekly Wages'), 'url' => route('wages.index'), 'active' => request()->routeIs('wages.*')];
    }
    if (auth()->user()?->isOffice()) {
        $items[] = ['label' => __('Bio Data'), 'url' => route('staff.bio-data.index', ['tab' => 'workers']), 'active' => request()->routeIs('staff.bio-data.*')];
    }
@endphp

<div class="mb-4">
    <x-section-nav :items="$items" label="Workers" />
</div>
