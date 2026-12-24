<x-app-layout>
    @php
        $isAdmin = auth()->user()->isAdmin();
        $views = [
            ['label' => __('Active Workers (:count)', ['count' => $activeWorkersCount]), 'url' => route('workers.index'), 'active' => $statusFilter === 'active'],
            ['label' => __('Inactive Workers'), 'url' => route('workers.index', ['status' => 'inactive']), 'active' => $statusFilter === 'inactive'],
            ['label' => __('All Workers (:count)', ['count' => $totalWorkersCount]), 'url' => route('workers.index', ['status' => 'all']), 'active' => $statusFilter === 'all'],
        ];
        $filterCount = $search !== '' ? 1 : 0;
        $sortsList = $isAdmin
            ? ['name' => 'Name, A to Z', 'rate_desc' => 'Daily rate, high to low', 'days_desc' => 'Most days logged', 'newest' => 'Newest first']
            : ['name' => 'Name, A to Z', 'days_desc' => 'Most days logged', 'newest' => 'Newest first'];
        $columnList = $isAdmin
            ? ['phone' => __('Phone'), 'rate' => __('Daily Rate'), 'skills' => __('Skills'), 'balance' => __('Balance'), 'status' => __('Status')]
            : ['phone' => __('Phone'), 'skills' => __('Skills'), 'status' => __('Status')];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-3 sm:px-5 pt-3 sm:pt-5">
            <div>
                <h1 class="text-xl font-semibold text-slate-900 dark:text-white">{{ auth()->user()->isAdmin() ? __('Workers & Daily Wages') : __('Field Workers') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $activeWorkersCount }} {{ Str::plural('active worker', $activeWorkersCount) }} · {{ $totalWorkersCount }} {{ __('total') }}</p>
            </div>
            @if(auth()->user()->isOffice())
                <a href="{{ route('workers.create') }}" class="btn-primary shrink-0">{{ __('Add Worker') }}</a>
            @elseif(auth()->user()->isTechnician())
                <button type="button" onclick="openTechQuickWorkerModal()" class="btn-primary shrink-0">{{ __('Add Worker') }}</button>
            @endif
        </div>
    </x-slot>

    <div class="px-3 sm:px-5">
        <x-worker-subnav />
    </div>

    <x-list-page key="workers" :paginator="$workers" :views="$views"
        :sorts="$sortsList"
        :create-url="null" :create-label="__('Add Worker')"
        :filter-title="__('Filter Workers by')" :filter-action="route('workers.index')"
        :keep="['status' => $statusFilter === 'active' ? null : $statusFilter, 'sort' => request('sort'), 'per_page' => request('per_page')]"
        :filter-count="$filterCount" :clear-url="route('workers.index', array_filter(['status' => $statusFilter === 'active' ? null : $statusFilter]))"
        :columns="$columnList"
        :empty-text="__('No workers yet.')" :filtered-text="__('No workers match these filters.')">

        @if (auth()->user()->isAdmin() && $pendingWorkers->isNotEmpty())
            <x-slot name="above">
                {{-- Sign-up requests from the worker login page --}}
                <div id="signup-requests" class="my-3 rounded border" style="border-color: var(--ld-border)">
                    <div class="px-4 py-2.5 border-b" style="border-color: var(--ld-line)">
                        <h3 class="text-sm font-semibold">Sign-up requests ({{ $pendingWorkers->count() }})</h3>
                        <p class="text-xs mt-0.5" style="color: var(--ld-muted)">These people signed up on the worker login page. Approve them to let them sign in and see their attendance and work.</p>
                    </div>
                    @foreach ($pendingWorkers as $request)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 border-b last:border-b-0 text-sm" style="border-color: var(--ld-line)">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($request->photo_url)
                                    <img src="{{ $request->photo_url }}" alt="{{ $request->name }}" class="w-9 h-9 rounded-full object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                @else
                                    <div class="w-9 h-9 rounded-full text-white flex items-center justify-center font-bold text-xs shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                                        {{ strtoupper(mb_substr($request->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <span class="font-medium">{{ $request->name }}</span>
                                    <span class="ml-2 text-xs" style="color: var(--ld-muted)">
                                        {{ $request->phone ?: 'No phone' }}
                                        @if($request->creator)
                                            · Added by {{ $request->creator->name }}
                                        @endif
                                        · {{ $request->created_at->format('d/m/Y, h:i A') }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" onclick="openPendingWorkerBioModal({{ json_encode(array_merge($request->toArray(), ['photo_url' => $request->photo_url, 'creator_name' => $request->creator?->name])) }})" class="btn-secondary">View Details</button>
                                <form method="POST" action="{{ route('workers.approve', $request) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="daily_rate" step="any" min="0" value="{{ old('daily_rate', $request->daily_rate ?: 700) }}" required class="w-24 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 font-mono" title="{{ __('Worker Daily Cost (₹)') }}" placeholder="₹/day" aria-label="{{ __('Worker Daily Cost (₹)') }}">
                                    <button type="submit" class="btn-primary">{{ __('Approve & Set Cost') }}</button>
                                </form>
                                <form method="POST" action="{{ route('workers.reject', $request) }}" data-confirm="Reject the request from {{ $request->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-secondary">{{ __('Reject') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-slot>
        @endif

        <x-slot name="actions">
            @if(auth()->user()->isTechnician())
                <button type="button" onclick="openTechQuickWorkerModal()" class="btn-primary whitespace-nowrap shrink-0">
                    {{ __('Add New Worker') }}
                </button>
            @endif
            @if(auth()->user()->isOffice())
                <a href="{{ route('staff.bio-data.index', ['add_worker_bio' => 1]) }}" class="ld-outline plain-link whitespace-nowrap shrink-0">{{ __('Add Worker Bio Data') }}</a>
            @endif
            @if(auth()->user()->isAdmin())
                <a href="{{ route('wages.index') }}" class="ld-outline plain-link whitespace-nowrap shrink-0">{{ __('Weekly wages') }}</a>
            @endif
        </x-slot>

        <x-slot name="filters">
            <div class="ld-sub">{{ __('Name, phone or notes') }}</div>
            <input type="text" name="search" value="{{ $search }}" class="ld-input" aria-label="{{ __('Name, phone or notes') }}">
        </x-slot>

        <x-slot name="head">
            <th style="min-width: 220px">{{ __('Worker') }}</th>
            <th x-show="cols.phone" style="min-width: 140px">{{ __('Phone') }}</th>
            @if($isAdmin)
                <th x-show="cols.rate" style="min-width: 110px; text-align: right">{{ __('Daily Rate') }}</th>
            @endif
            <th x-show="cols.skills" style="min-width: 180px">{{ __('Skills') }}</th>
            @if($isAdmin)
                <th x-show="cols.balance" style="min-width: 120px; text-align: right">{{ __('Balance') }}</th>
            @endif
            <th x-show="cols.status" style="min-width: 90px">{{ __('Status') }}</th>
        </x-slot>

        @foreach($workers as $worker)
            @php $balance = $isAdmin ? $worker->getRunningBalance() : 0; @endphp
            <tr>
                <x-list-pick :id="$worker->id" :label="$worker->name" />
                <td>
                    <div class="flex items-center gap-2.5">
                        @if($worker->photo_url)
                            <img src="{{ $worker->photo_url }}" alt="{{ $worker->name }}" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-700" onerror="this.classList.add('hidden'); if(this.nextElementSibling){ this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
                            <div class="hidden w-8 h-8 rounded-full text-white items-center justify-center font-bold text-xs shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                                {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                            </div>
                        @else
                            <div class="w-8 h-8 rounded-full text-white flex items-center justify-center font-bold text-xs shrink-0 crm-user-avatar" style="background-color: var(--crm-accent, #2563eb);">
                                {{ strtoupper(mb_substr($worker->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <a href="{{ route('workers.show', $worker) }}" class="ld-name plain-link">{{ $worker->name }}</a>
                            <div class="text-xs mt-0.5" style="color: var(--ld-muted)">{{ $worker->attendances_count }} {{ __('days logged') }}</div>
                        </div>
                    </div>
                </td>
                <td x-show="cols.phone" class="whitespace-nowrap">{{ $worker->phone ?: '—' }}</td>
                @if($isAdmin)
                    <td x-show="cols.rate" class="whitespace-nowrap" style="text-align: right">{{ \App\Support\Inr::money($worker->daily_rate) }}</td>
                @endif
                <td x-show="cols.skills">{{ $worker->skills && is_array($worker->skills) ? implode(', ', array_map('ucfirst', $worker->skills)) : __('General assistant') }}</td>
                @if($isAdmin)
                    <td x-show="cols.balance" class="whitespace-nowrap" style="text-align: right">
                        <span class="{{ $balance > 0 ? 'text-amber-700 dark:text-amber-400 font-medium' : '' }}">{{ \App\Support\Inr::money($balance) }}</span>
                    </td>
                @endif
                <td x-show="cols.status">{!! $worker->is_active ? __('Active') : '<span style="color: var(--ld-muted)">' . __('Inactive') . '</span>' !!}</td>
                <td>
                    <div class="ld-row-actions">
                        <button type="button" onclick="openAttendanceModal(null, '{{ $worker->id }}')" class="plain-link p-1 text-slate-400 hover:text-blue-600 transition cursor-pointer" title="{{ __('Punch Attendance') }}" aria-label="{{ __('Punch Attendance for :name', ['name' => $worker->name]) }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </button>
                        @if(auth()->user()->isOffice())
                            <a href="{{ route('staff.bio-data.index', ['edit_worker' => $worker->id]) }}" class="plain-link text-xs font-semibold whitespace-nowrap" title="{{ __('Add / Edit Bio Data') }}" aria-label="{{ __('Bio Data for :name', ['name' => $worker->name]) }}">
                                {{ __('Bio Data') }}
                            </a>
                            <a href="{{ route('workers.edit', $worker) }}" class="plain-link" title="Edit" aria-label="Edit {{ $worker->name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 5.2l3.6 3.6M4 20l4.5-1 10.3-10.3a2.5 2.5 0 00-3.5-3.5L5 15.5 4 20z"/></svg>
                            </a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('workers.destroy', $worker) }}" data-confirm="Delete worker {{ $worker->name }}? This cannot be undone.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-cancel" title="Delete" aria-label="Delete {{ $worker->name }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-list-page>

    <x-mark-attendance-modal :workers="$activeWorkersList ?? $workers" :projects="$activeProjects ?? collect()" />

    @if (auth()->user()->isAdmin())
        <div id="pendingWorkerBioModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 hidden">
            <div class="crm-card bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="pwBioTitle">Worker Bio Data</h3>
                        <p class="text-xs text-slate-500" id="pwBioSub"></p>
                    </div>
                    <x-close-button onclick="document.getElementById('pendingWorkerBioModal').classList.add('hidden')" />
                </div>
                <div id="pwBioBody" class="grid grid-cols-2 gap-3 text-xs"></div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <form id="pwApproveForm" method="POST" action="" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center gap-1.5">
                            <label for="pwApproveDailyRate" class="text-[11px] font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ __('Daily Cost (₹):') }}</label>
                            <input id="pwApproveDailyRate" type="number" name="daily_rate" step="any" min="0" value="700" required class="w-24 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 font-mono">
                        </div>
                        <button type="submit" class="btn-primary">{{ __('Approve Worker') }}</button>
                    </form>
                    <form id="pwRejectForm" method="POST" action="" class="flex items-center gap-2">
                        @csrf
                        @method('DELETE')
                        <input type="text" name="rejection_reason" placeholder="Rejection reason (optional)" class="text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5">
                        <button type="submit" class="btn-secondary text-rose-600">Reject</button>
                    </form>
                </div>
            </div>
        </div>
        <script>
            const pendingWorkersMap = @json($pendingWorkers->map(fn ($w) => array_merge($w->toArray(), ['photo_url' => $w->photo_url, 'creator_name' => $w->creator?->name]))->keyBy('id'));
            function pwField(label, val, full = false) {
                return `<div class="${full ? 'col-span-2' : ''} p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/40"><div class="text-[10px] text-slate-400 uppercase">${label}</div><div class="font-semibold text-slate-900 dark:text-white mt-0.5 break-all">${val || '—'}</div></div>`;
            }
            function openPendingWorkerBioModal(w) {
                document.getElementById('pwBioTitle').innerText = w.name + ' — Worker Details';
                document.getElementById('pwBioSub').innerText = (w.creator_name ? 'Added by: ' + w.creator_name + ' · ' : '') + 'Status: ' + (w.registration_status || 'pending').toUpperCase();
                const photoHtml = w.photo_url
                    ? `<div class="col-span-2 flex items-center gap-3 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/40"><img src="${w.photo_url}" alt="${w.name}" class="w-14 h-14 rounded-full object-cover border border-slate-200 dark:border-slate-700"><div class="text-xs"><div class="font-bold text-slate-900 dark:text-white">${w.name}</div><div class="text-slate-500">${w.phone || '—'}</div></div></div>`
                    : '';
                document.getElementById('pwBioBody').innerHTML =
                    photoHtml +
                    pwField('Name', w.name) +
                    pwField('Employee ID', w.employee_code) +
                    pwField('Designation', w.designation) +
                    pwField('DOB', w.dob ? String(w.dob).slice(0, 10) : '') +
                    pwField('Gender', w.gender) +
                    pwField('Marital Status', w.marital_status) +
                    pwField('Religion', w.religion) +
                    pwField('Blood Group', w.blood_group) +
                    pwField('Aadhaar No', w.aadhaar_number) +
                    pwField('PAN No', w.pan_number) +
                    pwField('Bank Name', w.bank_name) +
                    pwField('Bank Account No', w.bank_account_number) +
                    pwField('IFSC Code', w.bank_ifsc) +
                    pwField('Address', w.address) +
                    pwField('Email ID', w.email) +
                    pwField('Mobile Number', w.phone) +
                    pwField('Bank Branch', w.bank_branch) +
                    pwField('UPI ID', w.upi_id) +
                    pwField('Notes', w.notes, true);
                document.getElementById('pwApproveForm').action = `/workers/${w.id}/approve`;
                const rateInput = document.getElementById('pwApproveDailyRate');
                if (rateInput) rateInput.value = w.daily_rate || 700;
                document.getElementById('pwRejectForm').action = `/workers/${w.id}/reject`;
                document.getElementById('pendingWorkerBioModal').classList.remove('hidden');
            }
            document.addEventListener('DOMContentLoaded', () => {
                const viewWorkerId = new URLSearchParams(window.location.search).get('view_worker');
                if (viewWorkerId && pendingWorkersMap[viewWorkerId]) {
                    openPendingWorkerBioModal(pendingWorkersMap[viewWorkerId]);
                }
            });
        </script>
    @endif

    @if(auth()->user()->isTechnician())
        <div id="techQuickWorkerModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="bg-white dark:bg-[#0f172a] rounded-t-2xl sm:rounded-2xl max-w-md w-full p-5 sm:p-6 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-y-auto max-h-[90vh]">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">{{ __('Add New Worker') }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Enter Name, Phone Number & Photo. Admin / Employee add bio data later.') }}</p>
                    </div>
                    <x-close-button onclick="closeTechQuickWorkerModal()" :label="__('Close')" />
                </div>
                <form id="tech-quick-worker-form" onsubmit="return submitTechQuickWorker(event)" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                    <div id="tech-quick-worker-error" class="hidden p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs"></div>
                    <div>
                        <label for="tech-worker-name" class="crm-label text-xs mb-1 block">{{ __('Worker Name') }} <span class="required-marker">*</span></label>
                        <input type="text" id="tech-worker-name" name="name" required placeholder="{{ __('e.g. Ramesh Kumar') }}" class="crm-input text-xs w-full">
                    </div>
                    <div>
                        <label for="tech-worker-phone" class="crm-label text-xs mb-1 block">{{ __('Phone Number') }} <span class="required-marker">*</span></label>
                        <input type="tel" id="tech-worker-phone" name="phone" required placeholder="{{ __('e.g. 9876543210') }}" class="crm-input text-xs w-full">
                    </div>
                    <div>
                        <label for="tech-worker-photo" class="crm-label text-xs mb-1 block">{{ __('Worker Photo') }}</label>
                        <input type="file" id="tech-worker-photo" name="photo" accept="image/*" class="w-full text-xs rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" onclick="closeTechQuickWorkerModal()" class="btn-secondary text-xs">{{ __('Cancel') }}</button>
                        <button type="submit" id="btn-tech-quick-worker-save" class="btn-primary text-xs">{{ __('Save Worker') }}</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            function openTechQuickWorkerModal() {
                document.getElementById('tech-quick-worker-error')?.classList.add('hidden');
                document.getElementById('techQuickWorkerModal')?.classList.remove('hidden');
                setTimeout(() => document.getElementById('tech-worker-name')?.focus(), 100);
            }
            function closeTechQuickWorkerModal() {
                document.getElementById('techQuickWorkerModal')?.classList.add('hidden');
            }
            async function submitTechQuickWorker(e) {
                e.preventDefault();
                const form = document.getElementById('tech-quick-worker-form');
                const errBox = document.getElementById('tech-quick-worker-error');
                const btn = document.getElementById('btn-tech-quick-worker-save');
                if (errBox) errBox.classList.add('hidden');
                if (btn) { btn.disabled = true; btn.textContent = "{{ __('Saving...') }}"; }
                try {
                    const res = await fetch("{{ route('workers.quick-store') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        window.location.reload();
                    } else {
                        const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : "{{ __('Failed to add worker.') }}");
                        if (errBox) { errBox.textContent = msg; errBox.classList.remove('hidden'); }
                    }
                } catch (err) {
                    if (errBox) { errBox.textContent = "{{ __('Error saving worker.') }}"; errBox.classList.remove('hidden'); }
                } finally {
                    if (btn) { btn.disabled = false; btn.textContent = "{{ __('Save Worker') }}"; }
                }
                return false;
            }
        </script>
    @endif
</x-app-layout>
