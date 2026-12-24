{{--
    Card-style tab menu for the pages of one module (Employees, Field Workers, Finance), shown under the page title.
    $items: [['label' => 'Attendance', 'url' => route(...), 'active' => bool], ...]
--}}
@props(['items' => [], 'label' => 'Section'])

<style>
    .crm-section-card-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 15px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.25;
        white-space: nowrap;
        text-decoration: none;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: all 0.15s ease;
    }
    .crm-section-card-tab:hover {
        background-color: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    html.dark .crm-section-card-tab {
        background-color: #0f172a;
        border-color: #1e293b;
        color: #cbd5e1;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
    }
    html.dark .crm-section-card-tab:hover {
        background-color: #1e293b;
        color: #ffffff;
        border-color: #334155;
    }
    .crm-section-card-tab.is-active,
    html.dark .crm-section-card-tab.is-active {
        background-color: var(--crm-accent, #1e1b4b) !important;
        border-color: var(--crm-accent, #1e1b4b) !important;
        color: #ffffff !important;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(var(--crm-accent-rgb, 30, 27, 75), 0.25);
    }
</style>

<nav aria-label="{{ $label }}" class="mb-5">
    <ul class="flex flex-wrap gap-2">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif
                   class="crm-section-card-tab {{ $item['active'] ? 'is-active' : '' }}">
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
