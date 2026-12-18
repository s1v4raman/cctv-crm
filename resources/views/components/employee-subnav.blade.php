{{-- Menu for the Employees module. Salaries and payroll are admin-only. --}}
@props(['active' => null])

@php
    $items = [
        ['label' => 'Overview', 'url' => route('employee.hub'), 'active' => request()->routeIs('employee.hub')],
    ];
    if (!auth()->user()?->isAdmin()) {
        $items[] = ['label' => 'Attendance', 'url' => route('attendance.index'), 'active' => request()->routeIs('attendance.index')];
    }
    $items[] = ['label' => 'Employee Works', 'url' => route('employee.works.index'), 'active' => request()->routeIs('employee.works.*')];
    $items[] = ['label' => 'Leave', 'url' => route('leaves.index'), 'active' => request()->routeIs('leaves.*')];
    $items[] = ['label' => 'Expense claims', 'url' => route('finance.expenses.index'), 'active' => request()->routeIs('finance.expenses.*')];
    if (auth()->user()?->isOffice()) {
        $items[] = ['label' => 'Bio Data', 'url' => route('staff.bio-data.index'), 'active' => request()->routeIs('staff.bio-data.*')];
    }
    if (auth()->user()?->isAdmin()) {
        $items[] = ['label' => 'Salaries', 'url' => route('finance.salaries.index'), 'active' => request()->routeIs('finance.salaries.*')];
        $items[] = ['label' => 'Payroll', 'url' => route('finance.payroll.index'), 'active' => request()->routeIs('finance.payroll.*')];
    }
@endphp

<x-section-nav :items="$items" label="Employees" />
