<x-app-layout>
    @php $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp
    <x-slot name="header">
        <div>
            <a href="{{ route('projects.index') }}" class="back-link">&larr; {{ __('Back') }}</a>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-1">
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ $project->title }}</h2>
                    @php
                        $projStatusColor = 'var(--link-color)';
                        if ($project->status === 'completed') $projStatusColor = 'var(--status-success-fg)';
                        elseif (in_array($project->status, ['cancelled', 'on_hold'])) $projStatusColor = 'var(--status-danger-fg)';
                    @endphp
                    <span class="text-sm font-bold" style="color: {{ $projStatusColor }};">
                        {{ $project->status_label ?? ucfirst(str_replace('_', ' ', $project->status)) }}
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    @if(auth()->user()->isAdmin() || ($project->created_by === auth()->id() && in_array($project->status, ['draft', 'pending_approval'])))
                        <a href="{{ route('projects.edit', $project) }}" class="btn-secondary">{{ __('Edit Details') }}</a>
                    @endif

                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('projects.updateStatus', $project) }}" class="inline-block">
                            @csrf
                            @method('PATCH')
                            <select aria-label="Project status" name="status" onchange="this.form.submit()" class="crm-select text-xs py-1" style="height: 38px;">
                                @foreach(['draft' => 'Draft', 'pending_approval' => 'Pending Approval', 'approved' => 'Approved', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'on_hold' => 'On Hold', 'cancelled' => 'Cancelled'] as $sVal => $sLbl)
                                    <option value="{{ $sVal }}" {{ $project->status === $sVal ? 'selected' : '' }}>{{ $sLbl }}</option>
                                @endforeach
                            </select>
                        </form>
                        <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Are you sure you want to delete this project? All associated records will be removed." class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger-link p-0 bg-transparent border-0 cursor-pointer text-xs ml-2">{{ __('Delete') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </x-slot>

    @php
        $physicalMaterials = $project->materials->reject(fn ($m) => \App\Models\Product::isServiceItem($m->product, $m->item_name, $m->unit));
        // For the Stock by product filters and the give / return form
        $stockRowsJs = collect($stockLedger['rows'])->map(fn ($r) => ['key' => $r['key'], 'name' => $r['name'], 'category' => $r['category']])->values();
        $stockHistoryKeys = collect($stockLedger['history'])->pluck('key')->unique()->values();
        $siteBalanceByProduct = collect($stockLedger['rows'])->filter(fn ($r) => $r['product_id'])->mapWithKeys(fn ($r) => [$r['product_id'] => $r['balance']]);
        $siteLedgerByProduct = collect($stockLedger['rows'])->filter(fn ($r) => $r['product_id'])->keyBy('product_id');
        $issueStockJs = $availableProducts->mapWithKeys(fn ($p) => [$p->id => [
            'store' => $qty($p->stock_quantity),
            'site' => $siteBalanceByProduct->has($p->id) ? $qty($siteBalanceByProduct[$p->id]) : null,
            'unit' => $p->unit,
        ]]);
        $issueFormFailed = (isset($errors) && $errors->any() && old('type'));
    @endphp
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6"
         x-data="{
             currentTab: '{{ $issueFormFailed ? 'materials' : $activeTab }}',
             activeTaskView: '{{ $activeTaskView ?? 'list' }}',
             taskSearchQuery: '',
             approveModalOpen: false,
             rejectModalOpen: false,
             materialModalOpen: false,
             editMaterialModalOpen: false,
             bomPoModalOpen: false,
             bomPoLoading: false,
             bomPoItems: [],
             bomPoSuppliers: [],
             async openBomPoModal() {
                 this.bomPoLoading = true;
                 this.bomPoModalOpen = true;
                 try {
                     const res = await fetch(`{{ route('projects.purchase-orders.bom-preview', $project) }}`);
                     const data = await res.json();
                     if (data.success) {
                         this.bomPoItems = data.items.map(it => ({
                             ...it,
                             selected: true,
                             supplier_id: it.supplier_id || (data.suppliers[0]?.id || '')
                         }));
                         this.bomPoSuppliers = data.suppliers;
                     }
                 } catch (e) {
                     console.error('Failed to load BOM PO preview', e);
                 } finally {
                     this.bomPoLoading = false;
                 }
             },
             productDetailsModalOpen: false,
             selectedProductData: null,
             openProductDetailsModal(data) {
                 this.selectedProductData = data;
                 this.productDetailsModalOpen = true;
             },
             editMaterialData: {
                 id: null,
                 product_id: '',
                 item_name: '',
                 quantity: '',
                 unit: 'nos',
                 unit_cost: '',
                 source: 'warehouse',
                 shop_name: '',
                 notes: '',
                 action_url: ''
             },
             openEditMaterialModal(mat) {
                 this.editMaterialData = {
                     id: mat.id || null,
                     product_id: mat.product_id ? String(mat.product_id) : '',
                     item_name: mat.item_name || '',
                     quantity: mat.quantity || '',
                     unit: mat.unit || 'nos',
                     unit_cost: mat.unit_cost || '',
                     source: mat.source || 'warehouse',
                     shop_name: mat.shop_name || '',
                     notes: mat.notes || '',
                     action_url: mat.id ? `/projects/{{ $project->id }}/materials/${mat.id}` : `{{ route('projects.materials.store', $project) }}`
                 };
                 this.editMaterialModalOpen = true;
             },
             consumeModalOpen: false,
             consumeStep: 1,
             consumeStep1Error: '',
             consumeTaskId: '',
             consumeTaskTitle: '',
             consumeMaterialId: '',
             consumeProductId: '',
             consumeItemName: '',
             consumeQty: '',
             consumeUnit: 'meters',
             consumeWastage: '0',
             consumeDrumNo: '',
             consumeDeductStock: true,
             consumeNotes: '',
             stockCategory: 'all',
             stockProduct: 'all',
             stockRows: @js($stockRowsJs),
             stockHistoryKeys: @js($stockHistoryKeys),
             issueModalOpen: false,
             issueType: 'issue',
             issueProductId: '',
             issueStock: @js($issueStockJs),
             openIssueModal(type = 'issue', productId = '') {
                 this.issueType = type;
                 this.issueProductId = productId ? String(productId) : '';
                 this.issueModalOpen = true;
             },
             stockShows(key, category) {
                 return (this.stockCategory === 'all' || this.stockCategory === category)
                     && (this.stockProduct === 'all' || this.stockProduct === key);
             },
             stockRowName() {
                 const row = this.stockRows.find(r => r.key === this.stockProduct);
                 return row ? row.name : '';
             },
             issueHint() {
                 const s = this.issueStock[this.issueProductId];
                 if (!s) return '';
                 return 'In storeroom: ' + s.store + ' ' + s.unit + (s.site !== null ? ' · On this site: ' + s.site + ' ' + s.unit : '');
             },
             documentModalOpen: false,
             selectedDcIds: [],
             allDcIds: {{ \Illuminate\Support\Js::from($projectDeliveryChallans->filter(fn ($d) => !$d->invoiced_by_id && $d->invoices->isEmpty())->pluck('id')->map(fn ($id) => (string) $id)->values()) }},
             toggleAllDcs(checked) {
                 this.selectedDcIds = checked ? [...this.allDcIds] : [];
             },
             mergeDcsToInvoice() {
                 if (!this.selectedDcIds.length) return;
                 const baseUrl = '{{ route('quotations.create-general') }}';
                 const params = new URLSearchParams({
                     doc_type: 'invoice',
                     merge_dc_ids: this.selectedDcIds.join(','),
                 });
                 window.location.href = `${baseUrl}?${params.toString()}`;
             },
             previewModalOpen: false,
             previewUrl: '',
             previewTitle: '',
             openPreviewModal(url, title) {
                 this.previewUrl = url;
                 this.previewTitle = title || 'Document Preview';
                 this.previewModalOpen = true;
             },
             workDayModalOpen: false,
             workerPhotoModalUrl: null,
             deviceModalOpen: false,
             bulkDeviceModalOpen: false,
             templateModalOpen: false,
             taskModalOpen: false,
             blockerModalOpen: false,
             blockerTaskId: null,
             blockerTaskTitle: '',
             blockerReason: '',
             blockerSubmitting: false,
             blockerAlertUrl: null,
             editTaskModalOpen: false,
             editTaskId: null,
             editTaskTitle: '',
             editTaskPhase: '',
             editTaskDescription: '',
             editTaskPriority: 'medium',
             editTaskStatus: 'pending',
             editTaskAssignedTo: '',
             editTaskStartDate: '',
             editTaskDueDate: '',
             editTaskEstHours: '',
             editTaskDependsOn: '',
             editTaskBlockerReason: '',
             selectedTemplateKey: '{{ array_key_first($workflowTemplates) ?? 'cctv_commercial' }}',
             activePhaseFilter: 'all',

             // Quick common CCTV blocker preset reasons
             quickBlockers: [
                 'Cannot start Camera Mounting until Client Finishes False Ceiling Paint',
                 'Waiting for Civil Contractor conduit pipe laying and coring',
                 'Client IT department IP pool allocation & VLAN tagging pending',
                 'Site electrical main power supply down / DG backup unavailable',
                 'Awaiting hardware dispatch / NVR & 4K Camera delivery from supplier',
                 'Server rack room locked / Site engineer access permit delayed'
             ],

             openBlockerModal(taskId, taskTitle, prefill = '') {
                 this.blockerTaskId = taskId;
                 this.blockerTaskTitle = taskTitle || 'Project Task';
                 this.blockerReason = prefill || 'Cannot start Camera Mounting until Client Finishes False Ceiling Paint';
                 this.blockerAlertUrl = null;
                 this.blockerModalOpen = true;
             },

             async submitBlockerModal() {
                 if (!this.blockerTaskId || !this.blockerReason.trim()) {
                     crmAlert('Please specify a blocker reason before submitting.', 'error');
                     return;
                 }
                 this.blockerSubmitting = true;
                 try {
                     const res = await fetch(`/projects/{{ $project->id }}/tasks/${this.blockerTaskId}/flag-blocker`, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         },
                         body: JSON.stringify({ blocker_reason: this.blockerReason.trim() })
                     });
                     const data = await res.json();
                     if (data.success) {
                         if (data.whatsapp_url) {
                             this.blockerAlertUrl = data.whatsapp_url;
                             window.open(data.whatsapp_url, '_blank');
                         }
                         window.location.reload();
                     } else {
                         crmAlert(data.message || 'Error flagging blocker', 'error');
                     }
                 } catch (e) {
                     console.error('Blocker flag error:', e);
                     crmAlert('Network error while flagging blocker', 'error');
                 } finally {
                     this.blockerSubmitting = false;
                 }
             },

             async unblockTask(taskId) {
                 if (!(await crmConfirm('Mark this task as Unblocked and resume execution to In Progress?'))) {
                     return;
                 }
                 try {
                     const res = await fetch(`/projects/{{ $project->id }}/tasks/${taskId}/unblock`, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         }
                     });
                     const data = await res.json();
                     if (data.success) {
                         window.location.reload();
                     } else {
                         crmAlert(data.message || 'Error unblocking task', 'error');
                     }
                 } catch (e) {
                     console.error('Unblock error:', e);
                 }
             },

             openEditTaskModal(task) {
                 this.editTaskId = task.id;
                 this.editTaskTitle = task.title || '';
                 this.editTaskPhase = task.phase_name || '';
                 this.editTaskDescription = task.description || '';
                 this.editTaskPriority = task.priority || 'medium';
                 this.editTaskStatus = task.status || 'pending';
                 this.editTaskAssignedTo = task.assigned_to || '';
                 this.editTaskStartDate = task.start_date ? task.start_date.substring(0, 10) : '';
                 this.editTaskDueDate = task.due_date ? task.due_date.substring(0, 10) : '';
                 this.editTaskEstHours = task.estimated_hours || '';
                 this.editTaskDependsOn = task.depends_on_task_id || '';
                 this.editTaskBlockerReason = task.blocker_reason || '';
                 this.editTaskModalOpen = true;
             },

             openConsumeModal(taskId = null, taskTitle = '', materialId = null, itemName = '', unit = 'meters', productId = '') {
                 this.consumeStep = 1;
                 this.consumeStep1Error = '';
                 this.consumeTaskId = taskId || '{{ $project->tasks->isNotEmpty() ? $project->tasks->first()->id : '' }}';
                 this.consumeTaskTitle = taskTitle || '';
                 this.consumeMaterialId = materialId || '';
                 this.consumeProductId = productId || '';
                 this.consumeItemName = itemName || '';
                 this.consumeQty = '';
                 this.consumeUnit = unit || 'meters';
                 this.consumeWastage = '0';
                 this.consumeDrumNo = '';
                 this.consumeDeductStock = true;
                 this.consumeNotes = '';
                 this.consumeModalOpen = true;
             },

             nextConsumeStep() {
                 this.consumeStep1Error = '';
                 @if($project->tasks->isNotEmpty())
                     if (!this.consumeTaskId) {
                         this.consumeStep1Error = 'Please select an associated project task.';
                         return;
                     }
                 @endif
                 if (!this.consumeItemName || !this.consumeItemName.trim()) {
                     this.consumeStep1Error = 'Please enter a material / cable description.';
                     return;
                 }
                 if (!this.consumeQty || parseFloat(this.consumeQty) <= 0) {
                     this.consumeStep1Error = 'Please enter a valid quantity used (greater than 0).';
                     return;
                 }
                 this.consumeStep = 2;
             },

             onBomSelectChange(evt) {
                 const opt = evt.target.selectedOptions[0];
                 if (opt && opt.dataset.itemName) {
                     this.consumeItemName = opt.dataset.itemName;
                     this.consumeUnit = opt.dataset.unit || 'meters';
                     this.consumeProductId = opt.dataset.productId || '';
                 }
             },

             // Device password reveal state
             revealedPasswords: {},
             async revealPassword(deviceId) {
                 if (this.revealedPasswords[deviceId]) {
                     delete this.revealedPasswords[deviceId];
                     return;
                 }
                 try {
                     const res = await fetch(`/projects/{{ $project->id }}/devices/${deviceId}/reveal`, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         }
                     });
                     const data = await res.json();
                     if (data.success) {
                         this.revealedPasswords[deviceId] = data.password;
                     }
                 } catch (e) {
                     crmAlert('Error revealing password', 'error');
                 }
             },

             // Checklist item AJAX toggle
             async toggleChecklist(checklistId, checkboxEl) {
                 try {
                     const res = await fetch(`/tasks/checklists/${checklistId}/toggle`, {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         }
                     });
                     const data = await res.json();
                     if (data.success) {
                         const label = document.getElementById(`checklist-label-${checklistId}`);
                         if (label) {
                             if (data.is_completed) {
                                 label.classList.add('line-through', 'text-slate-400');
                                 label.classList.remove('text-slate-700', 'dark:text-slate-300');
                             } else {
                                 label.classList.remove('line-through', 'text-slate-400');
                                 label.classList.add('text-slate-700', 'dark:text-slate-300');
                             }
                         }
                         const progressEl = document.getElementById(`task-progress-${data.task_id}`);
                         if (progressEl) {
                             progressEl.innerText = `${data.progress.completed}/${data.progress.total} (${data.progress.percentage}%)`;
                         }
                     }
                 } catch (e) {
                     console.error('Error toggling checklist:', e);
                 }
             },

             // Quick task status change
             async updateTaskStatus(taskId, selectEl) {
                 const newStatus = selectEl.value;
                 if (newStatus === 'blocked') {
                     this.openBlockerModal(taskId, selectEl.dataset.taskTitle || 'Task', 'Cannot start Camera Mounting until Client Finishes False Ceiling Paint');
                     return;
                 }
                 try {
                     const res = await fetch(`/projects/{{ $project->id }}/tasks/${taskId}/status`, {
                         method: 'PATCH',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         },
                         body: JSON.stringify({ status: newStatus })
                     });
                     const data = await res.json();
                     if (data.success) {
                         window.location.reload();
                     }
                 } catch (e) {
                     console.error('Error updating status:', e);
                 }
             },

             // Initialize Sortable.js drag-and-drop across the 5 Kanban columns
             initSortableKanban() {
                 this.$nextTick(() => {
                     if (typeof Sortable === 'undefined') {
                         console.warn('Sortable.js library not detected');
                         return;
                     }
                     const columns = document.querySelectorAll('.kanban-sortable-list');
                     columns.forEach(col => {
                         new Sortable(col, {
                             group: 'kanban-board',
                             animation: 200,
                             ghostClass: 'bg-blue-50/80 dark:bg-blue-950/40 border-2 border-dashed border-blue-400 rounded-xl',
                             chosenClass: 'opacity-70 scale-[1.01]',
                             dragClass: 'shadow-2xl opacity-90 rotate-1',
                             handle: '.kanban-drag-handle',
                             onEnd: async (evt) => {
                                 const taskId = evt.item.dataset.taskId;
                                 const taskTitle = evt.item.dataset.taskTitle;
                                 const newStatus = evt.to.dataset.status;
                                 const oldStatus = evt.from.dataset.status;

                                 if (newStatus === oldStatus && evt.newIndex === evt.oldIndex) {
                                     return;
                                 }

                                 if (newStatus === 'blocked' && oldStatus !== 'blocked') {
                                     // Return element to original spot and open blocker modal
                                     evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex]);
                                     this.openBlockerModal(taskId, taskTitle, 'Cannot start Camera Mounting until Client Finishes False Ceiling Paint');
                                     return;
                                 }

                                 try {
                                     const res = await fetch(`/projects/{{ $project->id }}/tasks/${taskId}/status`, {
                                         method: 'PATCH',
                                         headers: {
                                             'Content-Type': 'application/json',
                                             'Accept': 'application/json',
                                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                         },
                                         body: JSON.stringify({ status: newStatus })
                                     });
                                     const data = await res.json();
                                     if (data.success) {
                                         window.location.reload();
                                     }
                                 } catch (err) {
                                     console.error('Drag status change error:', err);
                                 }
                             }
                         });
                     });
                 });
             }
         }"
         x-init="initSortableKanban(); $watch('currentTab', (v) => { const u = new URL(window.location); u.searchParams.set('tab', v); history.replaceState(null, '', u); }); $watch('activeTaskView', (v) => { const u = new URL(window.location); u.searchParams.set('view', v); history.replaceState(null, '', u); })">

        {{-- Flash Alerts --}}
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
            </div>
        @endif

        @if ($errors->hasAny(['file', 'document_type', 'dc_number', 'dc_date', 'items_summary']))
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm flex items-center justify-between">
                <span>Document not uploaded: {{ collect(['file', 'document_type', 'dc_number', 'dc_date', 'items_summary'])->map(fn ($f) => $errors->first($f))->filter()->implode(' ') }}</span>
                <x-close-button size="sm" tone="inherit" label="Dismiss message" onclick="this.parentElement.remove()" />
            </div>
        @endif

        {{-- Admin Approval / Rejection Banner --}}
        @if($project->status === 'pending_approval')
            <div class="p-5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/40 border-2 border-amber-300 dark:border-amber-700/60 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-lg shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-amber-900 dark:text-amber-200 text-sm">Waiting for admin approval</h4>
                        <p class="text-xs text-amber-700 dark:text-amber-300 mt-0.5">
                            Created by {{ $project->creator?->name ?? 'Staff' }} on {{ $project->created_at->format('d M Y') }}. The admin sets the executing company and cabling rate when approving.
                        </p>
                    </div>
                </div>

                @if(auth()->user()->isAdmin())
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="rejectModalOpen = true" class="btn-md px-3.5 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-rose-600 border border-rose-300 dark:border-rose-800 hover:bg-rose-50 transition">
                            Reject
                        </button>
                        <button type="button" @click="approveModalOpen = true" class="btn-md px-4 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md transition">
                            Approve
                        </button>
                    </div>
                @endif
            </div>
        @elseif($project->status === 'rejected')
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs">
                <strong>Project Rejected:</strong> {{ $project->rejection_reason ?? 'No reason recorded.' }}
            </div>
        @endif

        {{-- Guided Workflow Pipeline: Direct Next Step Action Banner --}}
        <x-workflow-stage-banner stage="project" :model="$project" />

        {{-- 6-Tab Navigation Bar --}}
        <div class="bg-white dark:bg-[#0f172a] rounded-2xl border border-slate-200/80 dark:border-slate-800 p-3 shadow-xs">
            <nav class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 text-xs sm:text-[13px] font-semibold">
                <button type="button" @click="currentTab = 'overview'"
                        :class="currentTab === 'overview' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        <span>{{ __('Overview') }}</span>
                    </span>
                </button>

                <button type="button" @click="currentTab = 'materials'"
                        :class="currentTab === 'materials' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>{{ __('Materials') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 shrink-0">
                        <span :class="currentTab === 'materials' ? 'bg-white/25 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold">{{ $project->materials->count() }}</span>
                        @if($totalCableMeters > 0)
                            <span :class="currentTab === 'materials' ? 'bg-white/25 text-white' : 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300'" class="hidden sm:inline-flex px-1.5 py-0.5 text-[11px] rounded-full font-bold">{{ number_format($totalCableMeters, 0) }}m</span>
                        @endif
                    </span>
                </button>

                <button type="button" @click="currentTab = 'documents'"
                        :class="currentTab === 'documents' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>{{ __('Documents') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 shrink-0">
                        <span :class="currentTab === 'documents' ? 'bg-white/25 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold">{{ $project->documents->count() + $projectDeliveryChallans->count() }}</span>
                        @if($uninvoicedDcCount > 0)
                            <span :class="currentTab === 'documents' ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'" class="hidden sm:inline-flex px-1.5 py-0.5 text-[11px] rounded-full font-bold">{{ $uninvoicedDcCount }} {{ __('unbilled') }}</span>
                        @endif
                    </span>
                </button>

                <button type="button" @click="currentTab = 'work_days'"
                        :class="currentTab === 'work_days' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="3" ry="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>{{ __('Work days') }}</span>
                    </span>
                    <span :class="currentTab === 'work_days' ? 'bg-white/25 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold shrink-0">{{ $project->workDays->count() }}</span>
                </button>

                <button type="button" @click="currentTab = 'ip_devices'"
                        :class="currentTab === 'ip_devices' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        <span>{{ __('IP devices') }}</span>
                    </span>
                    <span :class="currentTab === 'ip_devices' ? 'bg-white/25 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold shrink-0">{{ $project->ipDevices->count() }}</span>
                </button>

                <button type="button" @click="currentTab = 'tasks'"
                        :class="currentTab === 'tasks' ? 'bg-blue-600 border-blue-600 text-white shadow-sm shadow-blue-600/25' : 'bg-slate-50 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="!w-full sm:!w-auto h-[38px] min-h-[38px] px-3 sm:px-3.5 rounded-[10px] border inline-flex items-center justify-between sm:justify-start gap-2 whitespace-nowrap cursor-pointer transition-all">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>{{ __('Tasks') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 shrink-0">
                        <span :class="currentTab === 'tasks' ? 'bg-white/25 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold">{{ $tasksCount }}</span>
                        @if($tasksCount > 0)
                            <span :class="currentTab === 'tasks' ? 'bg-white/25 text-white' : '{{ $taskCompletionPercentage === 100 ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300' }}'" class="px-1.5 py-0.5 text-[10.5px] rounded-full font-bold">{{ $taskCompletionPercentage }}%</span>
                        @endif
                    </span>
                </button>
            </nav>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: OVERVIEW                                                  --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'overview'" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Left 2 Cols: Site, Requirements, Finance --}}
                <div class="lg:col-span-2 space-y-6">

                    {{-- Site Location Card --}}
                    @if($project->site)
                        <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-5.5-7-9.5-7-13a7 7 0 0 1 14 0c0 3.5-2.5 7.5-7 13z"/>
                                        <circle cx="12" cy="8" r="2.5"/>
                                    </svg>
                                    {{ __('Site') }}
                                </h3>
                                <a href="{{ $project->site->navigate_url }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>{{ __('Directions') }}</span>
                                </a>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-xs text-slate-400 block">{{ __('Site Name') }}</span>
                                    <span class="font-bold text-slate-900 dark:text-white">{{ $project->site->name }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-slate-400 block">{{ __('Client Contact') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $project->site->client_name ?? '—' }} ({{ $project->site->client_phone ?? __('No phone') }})</span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-xs text-slate-400 block">{{ __('Address') }}</span>
                                    <span class="text-slate-700 dark:text-slate-300">{{ $project->site->address }}, {{ $project->site->city }} {{ $project->site->pincode }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Scope & Technical Requirements --}}
                    <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                                @if($project->project_type === 'software_web')
                                    <svg class="w-4 h-4 text-cyan-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                    <span>{{ __('Web Engineering & Application Scope') }}</span>
                                @elseif($project->project_type === 'networking')
                                    <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                                    <span>{{ __('Network Cabling & Infrastructure Scope') }}</span>
                                @elseif($project->project_type === 'access_control')
                                    <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>{{ __('Access Control & Security Scope') }}</span>
                                @elseif($project->project_type === 'hardware_attendance')
                                    <svg class="w-4 h-4 text-purple-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 002 2v8a2 2 0 002 2z"/></svg>
                                    <span>{{ __('Scope') }}</span>
                                @elseif($project->project_type === 'hybrid')
                                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                    <span>{{ __('Scope') }}</span>
                                @else
                                    <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>{{ __('Scope') }}</span>
                                @endif
                            </h3>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700">
                                {{ __($project->project_type_label) }}
                            </span>
                        </div>

                        @php $scopeFilled = collect($project->requirements ?? [])->filter(fn ($v) => filled($v))->isNotEmpty(); @endphp
                        @if($scopeFilled)
                        {{-- Dynamic Scope Metric Grid based on Project Type --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                            @if($project->project_type === 'software_web')
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Architecture') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-sm">{{ $project->requirements['app_architecture'] ?? 'Modular Web App' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Primary Tech Stack') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-sm">{{ $project->requirements['tech_stack'] ?? 'Laravel, Tailwind, Alpine' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Cloud Hosting') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['cloud_hosting'] ?? 'Cloud Server' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 sm:col-span-2">
                                    <span class="text-xs text-slate-400 block">{{ __('Core Modules') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['core_modules'] ?? 'Auth, Dashboard, REST API' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Domain & SSL') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['domain_ssl'] ?? 'Configured' }}</span>
                                </div>

                            @elseif($project->project_type === 'networking')
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Network Drops') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['network_drops']) ? $project->requirements['network_drops'] . ' drops' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Wi-Fi Access Points') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['wifi_access_points']) ? $project->requirements['wifi_access_points'] . ' aps' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Est. Cabling') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['cabling_metres']) ? $project->requirements['cabling_metres'] . ' m' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Server Rack Size') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['server_rack_size'] ?? __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Switch Specification') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['switch_spec'] ?? __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Router / Gateway') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['router_gateway'] ?? __('Not set') }}</span>
                                </div>

                            @elseif($project->project_type === 'access_control')
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Controlled Doors') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['doors_count']) ? $project->requirements['doors_count'] . ' doors' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Auth Method') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-sm">{{ __($project->requirements['auth_method'] ?? 'Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Lock Hardware') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ __($project->requirements['lock_type'] ?? 'Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Exit Device') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ __($project->requirements['exit_device'] ?? 'Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Controller Spec') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['controller_spec'] ?? __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Power Backup') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['backup_battery'] ?? __('Not set') }}</span>
                                </div>

                            @elseif($project->project_type === 'hardware_attendance')
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('User Capacity') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ $project->requirements['user_capacity'] ?? ($project->requirements['terminal_users'] ?? 'N/A') }} Users</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Comm. Protocol') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['comm_protocol'] ?? ($project->requirements['communication'] ?? 'TCP/IP Network') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('HRMS Sync') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['hrms_software'] ?? 'Automated Sync' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Mounting Location') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['mounting_location'] ?? 'Entry / Reception' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 sm:col-span-2">
                                    <span class="text-xs text-slate-400 block">{{ __('Battery & Backup') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['power_backup'] ?? ($project->requirements['power_battery'] ?? 'Internal Battery') }}</span>
                                </div>

                            @elseif($project->project_type === 'hybrid')
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Hardware Endpoints') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['hardware_endpoints']) ? $project->requirements['hardware_endpoints'] . ' devices' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Edge Gateway') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['edge_gateway'] ?? 'IoT Hub' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Storage / Server') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['server_storage'] ?? 'Micro-Server' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 sm:col-span-2">
                                    <span class="text-xs text-slate-400 block">{{ __('Software Platform') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['software_platform'] ?? 'Web & Mobile' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Alert Channels') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['alert_channels'] ?? 'Real-time' }}</span>
                                </div>

                            @else
                                {{-- Default CCTV Surveillance Scope --}}
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('CCTV Cameras') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['cctv_count']) ? $project->requirements['cctv_count'] . ' nos' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('NVR Channels') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['nvr_channels']) ? $project->requirements['nvr_channels'] . ' ch' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Est. Cabling') }}</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ isset($project->requirements['cabling_metres']) ? $project->requirements['cabling_metres'] . ' m' : __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Power Supply') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['power_supply'] ?? __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Storage HDD') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['storage_hdd'] ?? __('Not set') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block">{{ __('Display / Screen') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->requirements['display_screen'] ?? __('Not set') }}</span>
                                </div>
                            @endif
                        </div>
                        @else
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                Scope not filled in yet.
                                @can('update', $project)
                                    <a href="{{ route('projects.edit', $project) }}" class="action-link">Add the scope</a>
                                @endcan
                            </p>
                        @endif

                        {{-- Additional dynamic custom attributes if any other keys exist in requirements --}}
                        @php
                            $knownKeys = [
                                'cctv_count', 'nvr_channels', 'cabling_metres', 'power_supply', 'display_screen', 'storage_hdd',
                                'network_drops', 'wifi_access_points', 'server_rack_size', 'switch_spec', 'router_gateway',
                                'app_architecture', 'tech_stack', 'cloud_hosting', 'core_modules', 'domain_ssl',
                                'doors_count', 'auth_method', 'lock_type', 'exit_device', 'controller_spec', 'backup_battery',
                                'user_capacity', 'comm_protocol', 'hrms_software', 'mounting_location', 'power_backup',
                                'hardware_endpoints', 'software_platform', 'edge_gateway', 'server_storage', 'alert_channels',
                                'special_requirements'
                            ];
                            $customRequirements = is_array($project->requirements) 
                                ? array_diff_key($project->requirements, array_flip($knownKeys))
                                : [];
                        @endphp

                        @if(!empty($customRequirements))
                            <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Custom Scope Specifications</span>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach($customRequirements as $cKey => $cVal)
                                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/30 border border-slate-100 dark:border-slate-800">
                                            <span class="text-[11px] text-slate-400 uppercase block font-semibold">{{ ucwords(str_replace('_', ' ', $cKey)) }}</span>
                                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ is_array($cVal) ? json_encode($cVal) : $cVal }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if(!empty($project->requirements['special_requirements']) || $project->description)
                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300">
                                <span class="font-bold text-slate-400 block mb-1">Client Special Instructions:</span>
                                <p class="whitespace-pre-line">{{ $project->requirements['special_requirements'] ?? $project->description }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Software & Web Application Portal Panel --}}
                    @if($project->project_type === 'software_web' || $project->project_type === 'hybrid' || !empty($project->software_specs['webpage_url']) || !empty($project->software_specs['repository_url']))
                        <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-cyan-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                    <span>Web Application &amp; Deployment Links</span>
                                </span>
                                @if(!empty($project->software_specs['webpage_url']))
                                    <a href="{{ $project->software_specs['webpage_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary text-xs py-1 px-2.5 flex items-center gap-1 shadow-xs">
                                        <span>Open Live Site</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-[11px] text-slate-400 block font-semibold mb-1">Live / Production Webpage</span>
                                    @if(!empty($project->software_specs['webpage_url']))
                                        <a href="{{ $project->software_specs['webpage_url'] }}" target="_blank" rel="noopener noreferrer" class="font-mono text-cyan-600 dark:text-cyan-400 hover:underline break-all">
                                            {{ $project->software_specs['webpage_url'] }}
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic">Not set</span>
                                    @endif
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-[11px] text-slate-400 block font-semibold mb-1">Source Repository</span>
                                    @if(!empty($project->software_specs['repository_url']))
                                        <a href="{{ $project->software_specs['repository_url'] }}" target="_blank" rel="noopener noreferrer" class="font-mono text-blue-600 dark:text-blue-400 hover:underline break-all">
                                            {{ $project->software_specs['repository_url'] }}
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic">Not set</span>
                                    @endif
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-[11px] text-slate-400 block font-semibold mb-1">Primary Tech Stack</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $project->software_specs['tech_stack'] ?? ($project->requirements['tech_stack'] ?? 'Laravel & Tailwind') }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-[11px] text-slate-400 block font-semibold mb-1">Deployment Infrastructure</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $project->software_specs['deployment_server'] ?? ($project->requirements['cloud_hosting'] ?? 'Cloud Hosting') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Hardware Terminal & Attendance Specs --}}
                    @if($project->project_type === 'hardware_attendance' || !empty($project->hardware_specs['terminal_count']) || !empty($project->hardware_specs['camera_count']) || !empty($project->hardware_specs['device_brand']))
                        <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 002 2v8a2 2 0 002 2z"/></svg>
                                    <span>Terminal &amp; Camera Hardware Specifications</span>
                                </span>
                                <button type="button" @click="currentTab = 'ip_devices'" class="text-xs text-indigo-600 dark:text-indigo-400 font-bold hover:underline flex items-center gap-1">
                                    <span>Open IP Devices Register ({{ $project->ipDevices->count() }}) &rarr;</span>
                                </button>
                            </h3>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block font-medium">Terminals Count</span>
                                    <span class="font-extrabold text-indigo-600 dark:text-indigo-400 text-base">{{ $project->hardware_specs['terminal_count'] ?? 0 }} Units</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block font-medium">Cameras Count</span>
                                    <span class="font-extrabold text-slate-900 dark:text-white text-base">{{ $project->hardware_specs['camera_count'] ?? 0 }} Units</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block font-medium">Device Brand / Model</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $project->hardware_specs['device_brand'] ?? 'ZKTeco / Hikvision' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                    <span class="text-xs text-slate-400 block font-medium">Terminal IP Subnet</span>
                                    <span class="font-mono text-slate-800 dark:text-slate-200 text-xs">{{ $project->hardware_specs['terminal_ip'] ?? 'DHCP / Auto' }}</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 sm:col-span-2">
                                    <span class="text-xs text-slate-400 block font-medium">Attendance Sync Mode</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ ucwords(str_replace('_', ' ', $project->hardware_specs['attendance_sync_mode'] ?? 'AI Face Recognition')) }}</span>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                                <button type="button" @click="deviceModalOpen = true" class="btn-secondary">
                                    Add Terminal
                                </button>
                                <a href="{{ route('attendance.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-semibold hover:underline flex items-center gap-1">
                                    <span>View Attendance &amp; Shift Hub</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    @endif

                </div>

                {{-- Right 1 Col: Team Assignment, Financials & Audit Log --}}
                <div class="space-y-6">

                    {{-- Assigned Team & Technical Execution Card --}}
                    <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0" style="color: var(--crm-accent, #2563eb);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <span>Project Team</span>
                            </h3>
                            <div class="flex items-center gap-1.5">
                                @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.users.create', ['role' => 'technician', 'return_to' => route('projects.show', [$project->id, 'tab' => 'overview'])]) }}" 
                                   class="inline-flex items-center px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition"
                                   title="Add and register a new technician for this project">
                                    Add Technician
                                </a>
                                @endif
                                @if(auth()->user()->isAdmin() || ($project->created_by === auth()->id() && in_array($project->status, ['draft', 'pending_approval'])))
                                    <a href="{{ route('projects.edit', $project) }}" class="text-xs font-semibold hover:underline px-1 py-0.5" style="color: var(--link-color);">
                                        Edit
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Newly Added Technician Alert --}}
                        @if(session('new_technician_id'))
                            @php
                                $newTech = \App\Models\User::find(session('new_technician_id'));
                            @endphp
                            @if($newTech && $project->lead_technician_id != $newTech->id)
                                <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-800 dark:text-emerald-300 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>New Technician <strong>{{ $newTech->name }}</strong> registered!</span>
                                    </div>
                                    <form action="{{ route('projects.assign-technician', $project) }}" method="POST" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="lead_technician_id" value="{{ $newTech->id }}">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs">
                                            Assign as Lead
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @endif

                        <div class="space-y-3 text-xs">
                            {{-- Lead Technician --}}
                            <div x-data="{ showAssignForm: false }" class="p-3 rounded-xl border" style="background-color: rgba(var(--crm-accent-rgb, 37, 99, 235), 0.08); border-color: rgba(var(--crm-accent-rgb, 37, 99, 235), 0.25);">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[11px] uppercase tracking-wider block font-bold" style="color: var(--link-color);">Lead Technician (In-Charge)</span>
                                    <button type="button" @click="showAssignForm = !showAssignForm" class="text-[11px] font-semibold hover:underline" style="color: var(--link-color);">
                                        <span x-text="showAssignForm ? 'Cancel' : '{{ $project->leadTechnician ? 'Change' : 'Assign' }}'"></span>
                                    </button>
                                </div>

                                <div x-show="!showAssignForm">
                                    @if($project->leadTechnician)
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <span class="font-bold text-slate-900 dark:text-white text-sm block">{{ $project->leadTechnician->name }}</span>
                                                <span class="text-slate-500 text-[11px]">{{ $project->leadTechnician->email }}</span>
                                            </div>
                                            @if($project->leadTechnician->phone)
                                                <a href="tel:{{ $project->leadTechnician->phone }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-white font-bold text-[11px] shadow-xs" style="background-color: var(--crm-accent, #2563eb); color: #ffffff !important;">
                                                    <svg class="w-3.5 h-3.5 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="stroke: #ffffff !important;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                    <span>Call</span>
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <div class="flex items-center justify-between pt-1">
                                            <span class="text-slate-500">Not assigned yet</span>
                                            @if(auth()->user()->isAdmin())
                                            <a href="{{ route('admin.users.create', ['role' => 'technician', 'return_to' => route('projects.show', [$project->id, 'tab' => 'overview'])]) }}" 
                                               class="btn-subtle text-white font-semibold"
                                               style="color: #ffffff !important;">
                                                <span class="text-white font-semibold" style="color: #ffffff !important;">Add New Technician</span>
                                            </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Inline Quick Assign Form --}}
                                <div x-show="showAssignForm" x-cloak class="mt-2 pt-2 border-t border-blue-200/50 dark:border-blue-800/50 space-y-2">
                                    <form action="{{ route('projects.assign-technician', $project) }}" method="POST" class="space-y-2">
                                        @csrf
                                        <div>
                                            <select aria-label="Lead technician" name="lead_technician_id" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 p-2 focus:ring-1 focus:ring-blue-500" required>
                                                <option value="">-- Choose Lead Technician --</option>
                                                @foreach($technicians as $tech)
                                                    <option value="{{ $tech->id }}" @selected($project->lead_technician_id == $tech->id)>
                                                        {{ $tech->name }} ({{ ucfirst($tech->role) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex items-center justify-between pt-1">
                                            @if(auth()->user()->isAdmin())
                                            <a href="{{ route('admin.users.create', ['role' => 'technician', 'return_to' => route('projects.show', [$project->id, 'tab' => 'overview'])]) }}" 
                                               class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold hover:underline flex items-center gap-1">
                                                <span>Create New Technician</span>
                                            </a>
                                            @endif
                                            <div class="flex gap-2">
                                                <button type="button" @click="showAssignForm = false" class="px-2.5 py-1 text-xs text-slate-500 hover:text-slate-700">
                                                    Cancel
                                                </button>
                                                <button type="submit" class="btn-md px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs">
                                                    Save
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            {{-- Assigned Staff / Employee --}}
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-400 uppercase tracking-wider block font-bold mb-1">Assigned Staff / Employee</span>
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-bold text-slate-900 dark:text-white text-xs block">{{ $project->assignedUser?->name ?? 'Unassigned' }}</span>
                                        <span class="text-[11px] text-slate-500">{{ $project->assignedUser ? ucfirst($project->assignedUser->role) : '—' }}</span>
                                    </div>
                                    @if($project->creator)
                                        <div class="text-right">
                                            <span class="text-[11px] text-slate-400 block">Created By</span>
                                            <span class="font-semibold text-slate-700 dark:text-slate-300 text-[11px]">{{ $project->creator->name }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Executing Entity --}}
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-400 uppercase tracking-wider block font-bold mb-1">Executing Entity</span>
                                @if($project->company)
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="font-bold text-slate-900 dark:text-white text-xs block">{{ $project->company->name }}</span>
                                            <span class="text-[11px] text-emerald-600 font-semibold">✓ Admin Approved</span>
                                        </div>
                                        @if($project->approved_on)
                                            <span class="text-[11px] text-slate-400 font-mono">{{ \Carbon\Carbon::parse($project->approved_on)->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-500 text-xs">Set by the admin on approval</span>
                                @endif
                            </div>
                        </div>
                    </div>


                    {{-- Audit Trail Log --}}
                    <div class="p-6 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-3">
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ __('History') }}</span>
                        </h3>

                        <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                            @forelse($project->auditLogs as $log)
                                <div class="text-xs pl-3 py-1" style="border-left: 2px solid var(--crm-accent, #2563eb);">
                                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ $log->action_label }}</div>
                                    @if($log->reason)<div class="text-[11px] text-slate-500">{{ $log->reason }}</div>@endif
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $log->user?->name ?? 'System' }} &bull; {{ $log->created_at->diffForHumans() }}</div>
                                </div>
                            @empty
                                <div class="text-xs text-slate-400 italic">No activity logged yet.</div>
                            @endforelse
                        </div>
                    </div>

                </div>

            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 2: MATERIALS & BOM CONSUMPTION TRACKER                        --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'materials'" x-cloak class="space-y-6">

            {{-- Materials summary: cable from the storeroom to the site, then everything else --}}
            @php
                $cable = $stockLedger['cable'];
                $hardware = $stockLedger['hardware'];
            @endphp
            <div class="rounded-lg bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 px-5 py-4 space-y-4">
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Cable given to site</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($cable['given']) }} m</dd>
                        <dd class="text-[11px] text-slate-500 dark:text-slate-400">from the storeroom, less returns</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Cable pulled</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($cable['pulled']) }} m</dd>
                        <dd class="text-[11px] text-slate-500 dark:text-slate-400">{{ $cable['wastage'] > 0 ? '+ ' . $qty($cable['wastage']) . ' m wastage' : 'laid on site' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Cable balance on site</dt>
                        @if($cable['balance'] === null)
                            <dd class="text-lg font-semibold text-slate-900 dark:text-white">—</dd>
                            <dd class="text-[11px] text-slate-500 dark:text-slate-400">no cable given yet</dd>
                        @elseif($cable['balance'] < 0)
                            <dd class="text-lg font-semibold text-rose-600 dark:text-rose-400">{{ $qty($cable['balance']) }} m</dd>
                            <dd class="text-[11px] text-rose-600 dark:text-rose-400">more pulled than given</dd>
                        @else
                            <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($cable['balance']) }} m</dd>
                            <dd class="text-[11px] text-slate-500 dark:text-slate-400">with the team, to use or return</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Cable in storeroom</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($cable['in_store']) }} m</dd>
                        <dd class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $cable['all_cable'] ? 'all cable products' : 'this project\'s cable' }}{{ $cable['on_order'] > 0 ? ' · ' . $qty($cable['on_order']) . ' m on order' : '' }}
                        </dd>
                    </div>
                </dl>
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Planned</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $project->materials->count() }} {{ Str::plural('item', $project->materials->count()) }} <span class="text-sm font-normal text-slate-500">· {{ $qty($totalBomQuantity) }} units</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Hardware given to site</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($hardware['given']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Hardware installed</dt>
                        <dd class="text-lg font-semibold text-slate-900 dark:text-white">{{ $qty($hardware['installed']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Wastage</dt>
                        <dd class="text-lg font-semibold {{ $totalWastageQuantity > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">{{ $qty($totalWastageQuantity) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Stock by product: given to site, used, balance on site, storeroom, on order --}}
            <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Stock by product</h3>
                        <p class="text-xs text-slate-500 mt-0.5">What was given to this site, what was used, what is left with the team and what the storeroom still holds.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <select aria-label="Filter by category" x-model="stockCategory" @change="stockProduct = 'all'" class="crm-select text-xs">
                            <option value="all">All categories</option>
                            @foreach($stockLedger['categories'] as $stockCat)
                                <option value="{{ $stockCat }}">{{ $stockCat }}</option>
                            @endforeach
                        </select>
                        <select aria-label="Filter by product" x-model="stockProduct" class="crm-select text-xs">
                            <option value="all">All products</option>
                            <template x-for="r in stockRows.filter(r => stockCategory === 'all' || r.category === stockCategory)" :key="r.key">
                                <option :value="r.key" x-text="r.name" :selected="r.key === stockProduct"></option>
                            </template>
                        </select>
                        @if(auth()->user()->isOffice())
                            <button type="button" @click="openBomPoModal()" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Create Purchase Order from BOM</span>
                            </button>
                            <button type="button" @click="openIssueModal('issue')" class="btn-primary !w-auto !min-h-[38px] px-3.5 py-2 text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                <span>Give to site</span>
                            </button>
                            <button type="button" @click="openIssueModal('return')" class="btn-secondary !w-auto !min-h-[38px] px-3.5 py-2 text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                                <span>Return to storeroom</span>
                            </button>
                        @endif
                    </div>
                </div>

                @if($issueFormFailed)
                    <div class="mx-5 mt-4 p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs" role="alert">
                        @foreach($errors->all() as $issueError)
                            <p>{{ $issueError }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-xs uppercase font-bold text-slate-500 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3.5">Product</th>
                                <th class="px-4 py-3.5 text-right">Planned</th>
                                <th class="px-4 py-3.5 text-right">Given to site</th>
                                <th class="px-4 py-3.5 text-right">Used</th>
                                <th class="px-4 py-3.5 text-right">Wastage</th>
                                <th class="px-4 py-3.5 text-right">Balance on site</th>
                                <th class="px-4 py-3.5 text-right">In storeroom</th>
                                <th class="px-4 py-3.5 text-right">On order</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($stockLedger['rows'] as $row)
                                <tr x-show="stockShows(@js($row['key']), @js($row['category']))" class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $row['name'] }}</span>
                                            @if($row['sku'])
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">{{ $row['sku'] }}</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $row['category'] }}</span>
                                        @if($row['warning'])
                                            <span class="block text-[11px] font-semibold {{ $row['balance'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400' }}">{{ $row['warning'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap">{{ collect([$row['planned'] > 0 ? $qty($row['planned']) . ' ' . $row['unit'] : null])->merge($row['planned_other'])->filter()->implode(' + ') ?: '—' }}</td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap">{{ $qty($row['given']) }} {{ $row['unit'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap">{{ $qty($row['used']) }} {{ $row['unit'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap {{ $row['wastage'] > 0 ? 'text-amber-700 dark:text-amber-400' : '' }}">{{ $row['wastage'] > 0 ? $qty($row['wastage']) . ' ' . $row['unit'] : '—' }}</td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap font-bold {{ $row['given'] > 0 && $row['balance'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                                        {{ $row['given'] > 0 ? $qty($row['balance']) . ' ' . $row['unit'] : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap">{{ $row['in_store'] !== null ? $qty($row['in_store']) . ' ' . $row['unit'] : '—' }}</td>
                                    <td class="px-4 py-3 text-right font-mono whitespace-nowrap">{{ $row['on_order'] ? $qty($row['on_order']) . ' ' . $row['unit'] : '—' }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2 flex-wrap justify-end">
                                            {{-- View Product Details --}}
                                            <button type="button" @click="openProductDetailsModal(@js($row))" class="action-link text-xs font-semibold" title="View product specifications, warehouse stock and site allocation">
                                                View
                                            </button>

                                            {{-- Stock History --}}
                                            <button type="button" @click="stockProduct = @js($row['key'])" class="action-link text-xs">
                                                History
                                            </button>

                                            {{-- Give / Return (Office/Admin only) --}}
                                            @if($row['product_id'] && auth()->user()->isOffice())
                                                <button type="button" @click="openIssueModal('issue', {{ $row['product_id'] }})" class="action-link text-xs text-blue-600 dark:text-blue-400">
                                                    Give
                                                </button>
                                                <button type="button" @click="openIssueModal('return', {{ $row['product_id'] }})" class="action-link text-xs text-slate-600 dark:text-slate-400">
                                                    Return
                                                </button>
                                            @endif

                                            {{-- Update / Edit Product BOM data (Admin Only) --}}
                                            @if(auth()->user()->isOffice())
                                                <button type="button" @click="openEditMaterialModal({
                                                    id: @js($row['material_id'] ?? null),
                                                    product_id: @js($row['product_id'] ?? ''),
                                                    item_name: @js($row['material_item_name'] ?? $row['name']),
                                                    quantity: @js($row['planned'] > 0 ? $row['planned'] : 1),
                                                    unit: @js($row['material_unit'] ?? $row['unit']),
                                                    unit_cost: @js($row['material_unit_cost'] ?? 0),
                                                    source: @js($row['material_source'] ?? 'warehouse'),
                                                    shop_name: @js($row['material_shop_name'] ?? ''),
                                                    notes: @js($row['material_notes'] ?? '')
                                                })" class="action-link text-xs text-amber-700 dark:text-amber-400 font-semibold" title="{{ $row['material_id'] ? 'Edit BOM item' : 'Allocate to BOM' }}">
                                                    {{ $row['material_id'] ? 'Edit' : 'Allocate' }}
                                                </button>

                                                {{-- Delete BOM Product (Admin Only) --}}
                                                @if(!empty($row['material_id']))
                                                    <form method="POST" action="{{ route('projects.materials.destroy', ['project' => $project, 'material' => $row['material_id']]) }}" data-confirm="Remove '{{ addslashes($row['name']) }}' from this project's BOM?" class="inline-block">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="danger-link text-xs bg-transparent border-0 p-0 cursor-pointer font-semibold" title="Remove product from project">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-10 text-center text-slate-400 text-xs">
                                        Nothing planned, given or used on this site yet.
                                        @if(auth()->user()->isOffice()) Use <strong>Give to site</strong> when material leaves the storeroom. @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- One product's history, newest first --}}
                <div x-show="stockProduct !== 'all'" x-cloak class="border-t border-slate-100 dark:border-slate-800 px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">History: <span x-text="stockRowName()"></span></h4>
                        <button type="button" @click="stockProduct = 'all'" class="action-link text-xs">Show all products</button>
                    </div>
                    <ol class="mt-2 divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($stockLedger['history'] as $entry)
                            <li x-show="stockProduct === @js($entry['key'])" class="py-2.5 flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm">
                                <span class="w-24 shrink-0 text-xs text-slate-500 dark:text-slate-400">{{ $entry['date']?->format('d M Y') }}</span>
                                @if($entry['kind'] === 'issue')
                                    <span class="w-36 shrink-0 font-semibold text-slate-900 dark:text-white">Given to site</span>
                                    <span class="w-28 shrink-0 font-mono">+{{ $qty($entry['quantity']) }} {{ $entry['unit'] }}</span>
                                @elseif($entry['kind'] === 'return')
                                    <span class="w-36 shrink-0 font-semibold text-slate-900 dark:text-white">Returned to storeroom</span>
                                    <span class="w-28 shrink-0 font-mono">−{{ $qty($entry['quantity']) }} {{ $entry['unit'] }}</span>
                                @else
                                    <span class="w-36 shrink-0 font-semibold text-slate-900 dark:text-white">Used</span>
                                    <span class="w-28 shrink-0 font-mono">−{{ $qty($entry['quantity']) }} {{ $entry['unit'] }}@if($entry['wastage'] > 0)<span class="text-amber-700 dark:text-amber-400"> (+{{ $qty($entry['wastage']) }} waste)</span>@endif</span>
                                @endif
                                <span class="flex-1 min-w-[12rem] text-xs text-slate-500 dark:text-slate-400">
                                    {{ collect([
                                        $entry['who'] ? ($entry['kind'] === 'issue' ? 'to ' : ($entry['kind'] === 'return' ? 'from ' : 'by ')) . $entry['who'] : null,
                                        $entry['drum'] ? 'drum ' . $entry['drum'] : null,
                                        $entry['detail'] ?: null,
                                    ])->filter()->implode(' · ') }}
                                </span>
                                @if($entry['kind'] !== 'use' && auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('projects.material-issues.destroy', ['project' => $project, 'issue' => $entry['id']]) }}" data-confirm="Undo this hand-over? The storeroom stock is put back as it was." class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger-link text-xs bg-transparent border-0 p-0 cursor-pointer">Undo</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    <p x-show="!stockHistoryKeys.includes(stockProduct)" class="py-2.5 text-xs text-slate-500 dark:text-slate-400">Nothing given or used for this product yet.</p>
                </div>
                <p x-show="stockProduct === 'all'" class="border-t border-slate-100 dark:border-slate-800 px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                    Pick a product above, or press <strong>History</strong>, to see each hand-over and use by date. Balance on site = given to site − used − wastage.
                </p>
            </div>

            {{-- 1. Bill of Materials (BOM) & Reconciliation Table --}}
            <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base flex items-center gap-2">
                            <span>Materials</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">What was planned for this site and how much has been used.</p>
                    </div>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        <button type="button" @click="openConsumeModal()" class="btn-primary text-xs shadow-md">
                            Log usage
                        </button>
                        <button type="button" @click="materialModalOpen = true" class="btn-secondary text-xs">
                            Add item
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-xs uppercase font-bold text-slate-500 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3.5">Material / Equipment</th>
                                <th class="px-5 py-3.5">Sourcing</th>
                                <th class="px-5 py-3.5 text-center">Allocated (BOM)</th>
                                <th class="px-5 py-3.5 text-center">Actual Consumed</th>
                                <th class="px-5 py-3.5 text-center">Remaining Balance</th>
                                <th class="px-5 py-3.5 text-center">Wastage</th>
                                <th class="px-5 py-3.5 min-w-[160px]">Installation Progress</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:border-slate-800">
                            @forelse($physicalMaterials as $mat)
                                @php
                                    $consumed = $mat->total_consumed;
                                    $allocated = (float) $mat->quantity;
                                    $percent = $mat->consumption_percentage;
                                    $isOver = $mat->is_over_consumed;
                                    $remaining = $mat->remaining_quantity;
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                            <span>{{ $mat->item_name }}</span>
                                            @if($mat->product)
                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                    {{ $mat->product->sku }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($mat->notes)
                                            <span class="text-xs text-slate-400 block font-normal mt-0.5">{{ $mat->notes }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="text-sm text-slate-700 dark:text-slate-300">
                                            {{ in_array($mat->source, ['warehouse', 'company_stock']) ? 'Warehouse' : 'Local purchase' }}
                                        </span>
                                        @if($mat->shop_name)
                                            <span class="block text-[11px] text-slate-400 mt-0.5">{{ $mat->shop_name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold font-mono text-slate-900 dark:text-white">
                                        {{ $qty($mat->quantity) }} <span class="text-xs font-normal text-slate-400 uppercase">{{ $mat->unit }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold font-mono {{ $isOver ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                                        {{ $qty($consumed) }} <span class="text-xs font-normal text-slate-400 uppercase">{{ $mat->unit }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold font-mono">
                                        @if($isOver)
                                            <span class="text-rose-600 dark:text-rose-400 font-extrabold">+{{ $qty($consumed - $allocated) }} over</span>
                                        @else
                                            <span class="text-slate-700 dark:text-slate-300">{{ $qty($remaining) }} {{ $mat->unit }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-mono text-xs text-slate-500">
                                        {{ $qty($mat->total_wastage) }} {{ $mat->unit }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if($consumed <= 0)
                                            <span class="text-xs text-slate-500 dark:text-slate-400">Not started</span>
                                        @else
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between text-xs font-bold">
                                                <span class="{{ $isOver ? 'text-rose-600' : ($percent >= 100 ? 'text-emerald-600' : 'text-blue-600') }}">
                                                    @if($isOver)
                                                        Over by {{ round(($consumed / $allocated) * 100) - 100 }}%
                                                    @elseif($percent >= 100)
                                                        Installed
                                                    @else
                                                        {{ $percent }}% Installed
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                                                <div class="h-2 rounded-full transition-all {{ $isOver ? 'bg-rose-500' : ($percent >= 100 ? 'bg-emerald-500' : 'bg-blue-600') }}" style="width: {{ min(100, $percent) }}%"></div>
                                            </div>
                                        </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2 flex-wrap justify-end">
                                            {{-- View Product / Material Details --}}
                                            <button type="button" @click="openProductDetailsModal({
                                                name: @js($mat->item_name),
                                                sku: @js($mat->product?->sku),
                                                category: @js($mat->product?->category ?? 'Hardware'),
                                                brand: @js($mat->product?->brand),
                                                description: @js($mat->product?->description),
                                                selling_price: @js($mat->product?->selling_price),
                                                material_unit_cost: @js($mat->unit_cost),
                                                unit: @js($mat->unit),
                                                planned: @js((float)$mat->quantity),
                                                used: @js((float)$mat->total_consumed),
                                                wastage: @js((float)$mat->total_wastage),
                                                balance: @js((float)$mat->remaining_quantity),
                                                in_store: @js($mat->product ? (float)$mat->product->stock_quantity : null),
                                                material_source: @js($mat->source),
                                                material_shop_name: @js($mat->shop_name),
                                                material_notes: @js($mat->notes),
                                                product_id: @js($mat->product_id),
                                                material_id: {{ $mat->id }}
                                            })" class="action-link text-xs font-semibold" title="View details">
                                                View
                                            </button>

                                            {{-- Edit Material (Admin / Office Only) --}}
                                            @if(auth()->user()->isOffice())
                                                <button type="button" @click="openEditMaterialModal({
                                                    id: {{ $mat->id }},
                                                    product_id: '{{ $mat->product_id }}',
                                                    item_name: '{{ addslashes($mat->item_name) }}',
                                                    quantity: '{{ $mat->quantity }}',
                                                    unit: '{{ $mat->unit }}',
                                                    unit_cost: '{{ $mat->unit_cost }}',
                                                    source: '{{ $mat->source }}',
                                                    shop_name: '{{ addslashes($mat->shop_name ?? '') }}',
                                                    notes: '{{ addslashes($mat->notes ?? '') }}'
                                                })" class="action-link text-xs text-amber-700 dark:text-amber-400 font-semibold" title="Edit material allocation">
                                                    Edit
                                                </button>
                                            @endif

                                            {{-- Log Usage --}}
                                            <button type="button" @click="openConsumeModal(null, '', {{ $mat->id }}, '{{ addslashes($mat->item_name) }}', '{{ $mat->unit }}', '{{ $mat->product_id }}')" class="action-link text-xs" title="Log usage for this item">
                                                Log usage
                                            </button>

                                            {{-- Delete Material (Admin / Office Only) --}}
                                            @if(auth()->user()->isOffice() || auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('projects.materials.destroy', ['project' => $project, 'material' => $mat]) }}" data-confirm="Remove '{{ addslashes($mat->item_name) }}' from BOM?" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-link text-xs bg-transparent border-0 p-0 cursor-pointer font-semibold" title="Delete BOM item">
                                                    Delete
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-slate-400 text-xs">
                                        No materials planned yet. Use <strong>Add item</strong> to list the hardware and cable for this site.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Chronological Field Consumption & Cable Pulling History Log --}}
            <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base flex items-center gap-2">
                            <span>Usage log</span>
                            <span class="px-2 py-0.5 text-[11px] rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300 font-bold font-mono">
                                {{ $project->materialConsumptions->count() }} Entries Logged
                            </span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Audit log of cable pulls, meters, drum serials, and equipment consumed per specific task</p>
                    </div>

                    <button type="button" @click="openConsumeModal()" class="btn-secondary text-xs">
                        <span>Record Field Usage</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-xs uppercase font-bold text-slate-500 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3.5">Date &amp; Time</th>
                                <th class="px-5 py-3.5">Associated Task</th>
                                <th class="px-5 py-3.5">Item Consumed</th>
                                <th class="px-5 py-3.5 text-center">Quantity Used</th>
                                <th class="px-5 py-3.5 text-center">Scrap / Cutoff</th>
                                <th class="px-5 py-3.5">Drum / Reel / Batch #</th>
                                <th class="px-5 py-3.5">Logged By</th>
                                <th class="px-5 py-3.5">Inventory Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:border-slate-800">
                            @forelse($project->materialConsumptions as $cLog)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                        <span class="font-bold text-slate-700 dark:text-slate-300 block">{{ $cLog->consumed_at ? $cLog->consumed_at->format('d M Y') : $cLog->created_at->format('d M Y') }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $cLog->consumed_at ? $cLog->consumed_at->format('h:i A') : $cLog->created_at->format('h:i A') }}</span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-1.5 font-bold text-slate-800 dark:text-slate-200 text-xs">
                                            
                                            <span>{{ $cLog->task?->title ?? 'General Project Task' }}</span>
                                        </div>
                                        @if($cLog->task?->phase_name)
                                            <span class="text-[11px] text-slate-400 block mt-0.5">{{ $cLog->task->phase_name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-slate-900 dark:text-white">
                                        {{ $cLog->item_name }}
                                        @if($cLog->notes)
                                            <span class="text-xs text-slate-400 block font-normal mt-0.5 italic">"{{ $cLog->notes }}"</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold font-mono text-indigo-600 dark:text-indigo-400 text-sm">
                                        {{ $qty($cLog->quantity_used) }} <span class="text-xs uppercase text-slate-400 font-normal">{{ $cLog->unit }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-mono text-xs text-slate-500">
                                        @if($cLog->wastage_quantity > 0)
                                            <span class="text-amber-600 dark:text-amber-400 font-bold">{{ $qty($cLog->wastage_quantity) }} {{ $cLog->unit }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-mono text-slate-700 dark:text-slate-300">
                                        {{ $cLog->drum_or_batch_no ?: '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-[11px] font-bold flex items-center justify-center">
                                                {{ strtoupper(mb_substr($cLog->consumedBy?->name ?? 'T', 0, 1)) }}
                                            </span>
                                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ $cLog->consumedBy?->name ?? 'Technician' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                        @if($cLog->deduct_from_stock)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                ✓ Warehouse Deducted
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                Site Direct
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('projects.material-consumptions.destroy', ['project' => $project, 'consumption' => $cLog]) }}" data-confirm="Revert this consumption entry? If deducted from warehouse stock, inventory will be restored." class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs font-bold" title="Revert entry and restore inventory">
                                                Revert
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center text-slate-400 text-xs">
                                        No task-level material or cable consumption logged yet. Use <strong>Record Field Usage</strong> or log directly from any task in the Kanban board.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 3: DOCUMENTS & DELIVERY CHALLANS                             --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'documents'" x-cloak class="space-y-6">
            <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Documents &amp; Delivery Challans</h3>
                        <p class="text-xs text-slate-500">Official dispatch challans, site blueprints, sign-offs &amp; customer invoices</p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if($projectDeliveryChallans->isNotEmpty())
                            <button type="button"
                                    @click="mergeDcsToInvoice()"
                                    :disabled="selectedDcIds.length === 0"
                                    :class="selectedDcIds.length > 0 ? 'opacity-100 cursor-pointer' : 'opacity-50 cursor-not-allowed'"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-white shadow-sm transition"
                                    style="background-color: #16a34a !important; color: #ffffff !important;">
                                <span>Merge &amp; Create New Invoice</span>
                                <span x-show="selectedDcIds.length > 0" x-text="'(' + selectedDcIds.length + ')'"></span>
                            </button>
                        @endif
                        <button type="button" @click="documentModalOpen = true" class="btn-primary text-xs shadow-md">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4m0 0L7.5 8.5M12 4l4.5 4.5M4 15v3a2 2 0 002 2h12a2 2 0 002-2v-3"/></svg>
                            <span>Upload Document / DC</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-xs uppercase font-bold text-slate-500 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3.5 w-10 text-center">
                                    @if($projectDeliveryChallans->isNotEmpty())
                                        <input type="checkbox"
                                               aria-label="Select all Delivery Challans"
                                               :checked="allDcIds.length > 0 && selectedDcIds.length === allDcIds.length"
                                               @change="toggleAllDcs($event.target.checked)"
                                               class="rounded border-slate-300 text-blue-600 cursor-pointer">
                                    @endif
                                </th>
                                <th class="px-5 py-3.5">Type &amp; Title</th>
                                <th class="px-5 py-3.5">DC Number &amp; Date</th>
                                <th class="px-5 py-3.5">Items Summary</th>
                                <th class="px-5 py-3.5 text-center">Invoice Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:border-slate-800">
                            @foreach($projectDeliveryChallans as $dc)
                                @php
                                    $dcItemsSummary = $dc->items->take(3)->map(fn ($i) => ($i->item_name ?: 'Item') . ' × ' . (int) $i->quantity)->implode(', ');
                                    if ($dc->items->count() > 3) {
                                        $dcItemsSummary .= ' +' . ($dc->items->count() - 3) . ' more';
                                    }
                                    $dcInvoice = $dc->invoices->first();
                                    $dcTaxInvoice = $dc->invoicedBy;
                                    $isDcInvoiced = (bool) ($dcTaxInvoice || $dcInvoice);
                                    $dcNoDisplay = $dc->getFormattedChallanNo($dc->pdf_format ?? '1');
                                    $dcPreviewUrl = route('quotations.preview-pdf', ['quotation' => $dc, 'format' => $dc->pdf_format ?? '1', 'doc_type' => 'challan']);
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 cursor-pointer"
                                    @click="openPreviewModal(@js($dcPreviewUrl), @js('Delivery Challan: ' . $dcNoDisplay))">
                                    <td class="px-4 py-3.5 text-center" @click.stop>
                                        @if($isDcInvoiced)
                                            <input type="checkbox"
                                                   disabled
                                                   title="Already invoiced — cannot create duplicate invoice"
                                                   class="rounded border-slate-300 opacity-35 cursor-not-allowed">
                                        @else
                                            <input type="checkbox"
                                                   value="{{ $dc->id }}"
                                                   x-model="selectedDcIds"
                                                   aria-label="Select {{ $dcNoDisplay }}"
                                                   class="rounded border-slate-300 text-blue-600 cursor-pointer">
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $dc->lead?->customer_name ?? ($project->company_name ?: 'Delivery Challan') }}</div>
                                        <div class="text-xs text-blue-600 dark:text-blue-400 font-semibold">Delivery Challan &bull; {{ $dc->items->count() }} item(s)</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs">
                                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $dcNoDisplay }}</span>
                                        <div class="text-[11px] text-slate-400">{{ $dc->created_at?->format('d M Y') }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs max-w-xs">
                                        {{ $dcItemsSummary ?: '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if($dcTaxInvoice)
                                            <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                                                  title="Invoiced ({{ $dcTaxInvoice->getFormattedInvoiceNo($dcTaxInvoice->pdf_format ?? '1') }})">
                                                Invoiced
                                            </span>
                                        @elseif($dcInvoice)
                                            <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                                                  title="Invoiced ({{ $dcInvoice->invoice_no }})">
                                                Invoiced
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                Ready to Invoice
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right" @click.stop>
                                        <button type="button"
                                                @click="openPreviewModal(@js($dcPreviewUrl), @js('Delivery Challan: ' . $dcNoDisplay))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-100 transition cursor-pointer"
                                                title="Preview Delivery Challan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Preview</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            @foreach($project->documents as $doc)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3.5"></td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $doc->title }}</div>
                                        <div class="text-xs text-slate-400">{{ $doc->document_type_label }} &bull; {{ $doc->formatted_size }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs">
                                        @if($doc->dc_number)
                                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $doc->dc_number }}</span>
                                            <div class="text-[11px] text-slate-400">{{ $doc->dc_date ? $doc->dc_date->format('d M Y') : '' }}</div>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs max-w-xs">
                                        {{ $doc->items_summary ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if($doc->document_type === 'delivery_challan')
                                            @if($doc->is_invoiced)
                                                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                    Invoiced: {{ $doc->invoice_number }}
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                    Ready to Invoice
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button"
                                                    @click="openPreviewModal(@js(route('projects.documents.view', $doc)), @js($doc->title))"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 transition cursor-pointer"
                                                    title="Preview">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                            <a href="{{ route('projects.documents.download', $doc) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 transition" title="Download">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </a>
                                            @if(auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('projects.documents.destroy', $doc) }}" data-confirm="Delete this document?" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            @if($projectDeliveryChallans->isEmpty() && $project->documents->isEmpty())
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-slate-400 text-xs">
                                        No documents or Delivery Challans uploaded yet.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Technician Work Done Photos Across All Tasks --}}
            @php
                $allTaskPhotos = $project->tasks->flatMap->photos->sortByDesc('created_at')->values();
            @endphp
            <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Technician Work Done Photos ({{ $allTaskPhotos->count() }})</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Photos uploaded by technicians on assigned project tasks.</p>
                    </div>
                    <button type="button" @click="currentTab = 'tasks'" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                        Go to Tasks &rarr;
                    </button>
                </div>

                @if($allTaskPhotos->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach($allTaskPhotos as $photo)
                            <div class="group relative rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60">
                                <a href="{{ route('projects.tasks.photos.view', $photo) }}" target="_blank" rel="noopener" class="block aspect-video bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <img src="{{ route('projects.tasks.photos.view', $photo) }}" alt="{{ $photo->caption ?: $photo->file_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                </a>
                                <div class="p-2.5 text-xs space-y-1">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 truncate" title="{{ $photo->task?->title }}">{{ $photo->task?->title ?? 'Task' }}</div>
                                    @if($photo->caption)
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" title="{{ $photo->caption }}">{{ $photo->caption }}</p>
                                    @endif
                                    <div class="flex items-center justify-between gap-1 text-[11px] text-slate-400">
                                        <span class="truncate">{{ $photo->uploader?->name ?? 'Technician' }}</span>
                                        <span class="shrink-0">{{ $photo->created_at?->format('d M') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-xs text-slate-400">
                        No work done photos uploaded on tasks yet.
                    </div>
                @endif
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 4: WORK DAYS & DAILY WAGES                                   --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'work_days'" x-cloak class="space-y-6">

            @if($project->workDays->isNotEmpty())
            {{-- Summary KPI Cards --}}
            <div class="grid grid-cols-2 {{ auth()->user()->isAdmin() ? 'sm:grid-cols-3 lg:grid-cols-5' : 'sm:grid-cols-2' }} gap-4">
                <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Man-Days</span>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ $totalManDays }} <span class="text-xs font-semibold text-slate-400">Days</span></div>
                </div>
                <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Cabling Pulled</span>
                    <div class="text-xl font-black text-blue-600 dark:text-blue-400 mt-1 font-mono">{{ $totalCablingMetres }} <span class="text-xs font-semibold">m</span></div>
                </div>
                @if(auth()->user()->isAdmin())
                <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Labor Cost</span>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-1 font-mono">₹{{ number_format($totalLaborCost, 2) }}</div>
                </div>
                <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Labor Paid (Settled)</span>
                    <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-1 font-mono">₹{{ number_format($totalLaborPaid, 2) }}</div>
                </div>
                <div class="p-4 rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs col-span-2 sm:col-span-1">
                    <span class="text-[11px] font-bold uppercase text-rose-500 dark:text-rose-400 block">Cost to Pay (Pending)</span>
                    <div class="text-xl font-black text-rose-600 dark:text-rose-400 mt-1 font-mono">₹{{ number_format($totalLaborPendingPay, 2) }}</div>
                </div>
                @endif
            </div>
            @endif

            {{-- Worker-wise Project Cost & Settlement Analysis Table --}}
            @if(!empty($workerAnalysis))
                <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h4 class="font-extrabold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>Worker-wise {{ auth()->user()->isAdmin() ? 'Labor Cost & Settlement ' : '' }}Analysis ({{ count($workerAnalysis) }} Workers)</span>
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Breakdown of man-days, cabling metrics, cameras installed{{ auth()->user()->isAdmin() ? ', wages earned, amounts settled, and pending costs to pay' : '' }} for this project.
                            </p>
                        </div>
                        @if(auth()->user()->isAdmin())
                        <a href="{{ route('wages.index') }}" class="btn-md inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-xs transition">
                            <span>Open Sunday Wage Console &rarr;</span>
                        </a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                            <thead class="text-xs uppercase font-bold text-slate-400 border-b border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-5 py-3">Worker Name</th>
                                    <th class="px-5 py-3 text-center">Shifts / Man-Days</th>
                                    <th class="px-5 py-3 text-center">Cabling (m)</th>
                                    <th class="px-5 py-3 text-center">Cameras</th>
                                    @if(auth()->user()->isAdmin())
                                        <th class="px-5 py-3 text-right">Total Incurred</th>
                                        <th class="px-5 py-3 text-right">Amount Paid</th>
                                        <th class="px-5 py-3 text-right">Cost to Pay (Pending)</th>
                                        <th class="px-5 py-3 text-center">Status</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($workerAnalysis as $wId => $wData)
                                    @php
                                        $wrk = $wData['worker'] ?? null;
                                        $wrkId = $wrk?->id ?? null;
                                        $wrkName = $wrk?->name ?? ('Worker #' . $wId);
                                    @endphp
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3.5">
                                            @if($wrkId)
                                                <a href="{{ route('workers.show', $wrkId) }}" class="font-bold text-slate-900 dark:text-white hover:text-blue-600 hover:underline block leading-tight">
                                                    {{ $wrkName }}
                                                </a>
                                            @else
                                                <span class="font-bold text-slate-900 dark:text-white block leading-tight">
                                                    {{ $wrkName }}
                                                </span>
                                            @endif
                                            <span class="text-[11px] text-slate-500 font-mono">@if(auth()->user()->isAdmin())₹{{ number_format($wrk?->daily_rate ?? 0, 2) }}/day &bull; @endif<svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg> {{ $wrk?->phone ?? '—' }}</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center font-medium">
                                            {{ $wData['man_days'] }} <span class="text-xs text-slate-400">({{ $wData['shifts_count'] }} {{ Str::plural('shift', $wData['shifts_count']) }})</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center font-mono font-semibold text-slate-900 dark:text-white">
                                            {{ $wData['cabling_metres'] > 0 ? $wData['cabling_metres'] . ' m' : '—' }}
                                        </td>
                                        <td class="px-5 py-3.5 text-center font-semibold text-emerald-600 dark:text-emerald-400">
                                            {{ $wData['cameras_installed'] > 0 ? $wData['cameras_installed'] : '—' }}
                                        </td>
                                        @if(auth()->user()->isAdmin())
                                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 dark:text-white">
                                            ₹{{ number_format($wData['total_earned'], 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                                            ₹{{ number_format($wData['amount_paid'], 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-mono font-black {{ $wData['cost_to_pay'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                                            ₹{{ number_format($wData['cost_to_pay'], 2) }}
                                        </td>
                                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                            @if($wData['cost_to_pay'] <= 0)
                                                <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                    ✓ Settled
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                    Pending ₹{{ number_format($wData['cost_to_pay'], 0) }}
                                                </span>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="flex justify-between items-center pt-2 flex-wrap gap-2">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Work days</h3>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="openAttendanceModal('{{ $project->id }}')" class="btn-primary text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0" title="{{ __('Mark attendance with a photo') }}">
                        <svg class="w-3.5 h-3.5 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>{{ __('Mark Attendance') }}</span>
                    </button>
                    <button type="button" onclick="openBulkAttendanceModal('{{ $project->id }}')" class="btn-secondary text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0" title="{{ __('Bulk mark attendance for multiple workers') }}">
                        <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                        <span>{{ __('Bulk Attendance') }}</span>
                    </button>
                    <button type="button" onclick="openWorkOutputModal('{{ $project->id }}')" class="btn-secondary text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800" title="{{ __('Log daily physical cabling & cameras performance') }}">
                        <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                        <span>{{ __('Log Work Output') }}</span>
                    </button>
                    @can('logWorkDay', $project)
                        <button type="button" @click="workDayModalOpen = true" class="btn-secondary text-xs whitespace-nowrap shrink-0">
                            Batch Work Day Log
                        </button>
                    @endcan
                </div>
            </div>

            <div class="space-y-4">
                @forelse($project->workDays as $wd)
                    <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="font-black text-sm font-mono text-slate-900 dark:text-white">
                                    {{ $wd->work_date->format('d M Y (l)') }}
                                </span>
                                @if($wd->notes)
                                    <span class="text-xs text-slate-500 italic">"{{ $wd->notes }}"</span>
                                @endif
                            </div>

                            @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('projects.work-days.destroy', ['project' => $project, 'workDay' => $wd]) }}" data-confirm="Remove this work day log?" class="inline-block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs font-semibold">Delete Work Day</button>
                            </form>
                            @endif
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                                <thead class="text-xs uppercase font-bold text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <tr>
                                        <th class="px-5 py-2.5">Worker &amp; Photo</th>
                                        <th class="px-5 py-2.5">Shift Type</th>
                                        @if(auth()->user()->isAdmin())
                                            <th class="px-5 py-2.5">Rate Snapshot</th>
                                        @endif
                                        <th class="px-5 py-2.5">Cabling &amp; Cameras</th>
                                        <th class="px-5 py-2.5">Work Notes &amp; Extras</th>
                                        @if(auth()->user()->isAdmin())
                                            <th class="px-5 py-2.5 text-right">Row Total</th>
                                            <th class="px-5 py-2.5 text-center">Settlement Status</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach($wd->attendances as $att)
                                        <tr>
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-3">
                                                    @if($att->worker?->photo_url)
                                                        <img src="{{ $att->worker->photo_url }}" 
                                                             alt="{{ $att->worker->name }}" 
                                                             class="w-10 h-10 rounded-full object-cover border border-slate-300 dark:border-slate-700 shrink-0">
                                                    @else
                                                        <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 flex items-center justify-center text-xs font-bold text-slate-500 shrink-0">
                                                            {{ strtoupper(mb_substr($att->worker?->name ?? 'WK', 0, 2)) }}
                                                        </div>
                                                    @endif

                                                    <div>
                                                        <div class="font-bold text-slate-900 dark:text-white leading-tight">
                                                            @if($att->worker?->id)
                                                                <a href="{{ route('workers.show', $att->worker->id) }}" class="hover:text-blue-600 hover:underline">
                                                                    {{ $att->worker->name }}
                                                                </a>
                                                            @else
                                                                {{ $att->worker?->name ?? ('Worker #' . ($att->worker_id ?? '—')) }}
                                                            @endif
                                                        </div>
                                                        <div class="text-[11px] text-slate-500 font-mono mt-0.5 flex items-center gap-2">
                                                            <span><svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg> {{ $att->worker?->phone ?? '—' }}</span>
                                                            @if($att->logger)
                                                                <span class="text-blue-600 dark:text-blue-400 font-sans">• Logged by {{ $att->logger->name }}</span>
                                                            @elseif($att->logged_by)
                                                                <span class="text-blue-600 dark:text-blue-400 font-sans">• Tech #{{ $att->logged_by }}</span>
                                                            @endif
                                                            @if($att->check_in_at)
                                                                <span class="text-emerald-600 dark:text-emerald-400 font-sans">• {{ $att->check_in_at->format('h:i A') }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-5 py-3">
                                                <span class="px-2 py-0.5 text-xs font-semibold rounded {{ $att->attendance_type === 'full_day' ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' }}">
                                                    {{ $att->attendance_type === 'full_day' ? 'Full Day' : 'Half Day' }}
                                                </span>
                                            </td>
                                            @if(auth()->user()->isAdmin())
                                            <td class="px-5 py-3 font-mono text-xs">
                                                ₹{{ number_format($att->daily_rate_snapshot, 2) }}
                                            </td>
                                            @endif
                                            <td class="px-5 py-3 text-xs">
                                                <div class="font-mono font-semibold text-slate-900 dark:text-white">
                                                    {{ $att->cabling_metres > 0 ? $att->cabling_metres . ' m' : '—' }}
                                                    @if($att->cabling_metres > 0 && auth()->user()->isAdmin())
                                                        <span class="text-slate-400 font-normal">(+₹{{ number_format($att->cabling_amount, 2) }})</span>
                                                    @endif
                                                </div>
                                                @if($att->cameras_installed > 0)
                                                    <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                                                        {{ $att->cameras_installed }} cameras installed
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3 text-xs">
                                                @if($att->extra_amount > 0)
                                                    <div class="font-semibold text-slate-800 dark:text-slate-200">
                                                        @if(auth()->user()->isAdmin())
                                                            +₹{{ number_format($att->extra_amount, 2) }} ({{ $att->extra_description }})
                                                        @else
                                                            Extra: {{ $att->extra_description ?: 'Approved allowance' }}
                                                        @endif
                                                    </div>
                                                @endif
                                                @if($att->work_summary)
                                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2" title="{{ $att->work_summary }}">
                                                        {{ $att->work_summary }}
                                                    </div>
                                                @elseif($att->notes)
                                                    <div class="text-[11px] text-slate-400 italic mt-0.5">
                                                        "{{ $att->notes }}"
                                                    </div>
                                                @elseif($att->extra_amount <= 0)
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>
                                            @if(auth()->user()->isAdmin())
                                            <td class="px-5 py-3 text-right font-bold font-mono text-slate-900 dark:text-white">
                                                ₹{{ number_format($att->total_amount, 2) }}
                                            </td>
                                            <td class="px-5 py-3 text-center">
                                                @if($att->is_paid)
                                                    <div class="inline-flex items-center gap-1">
                                                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                             Paid &amp; Locked
                                                        </span>
                                                        <form method="POST" action="{{ route('projects.attendances.unlock', $att) }}" class="inline-block" data-confirm="Unlock this attendance record?">
                                                            @csrf
                                                            <button type="submit" class="text-[11px] text-rose-500 hover:underline">Unlock</button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <div class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                            Unpaid
                                                        </span>
                                                        @if(auth()->user()->isAdmin())
                                                            <form method="POST" action="{{ route('projects.attendances.pay', $att) }}" class="inline-block" data-confirm="Disburse daily wage payout of ₹{{ number_format($att->total_amount, 2) }} now to {{ $att->worker?->name ?? 'Worker' }}?">
                                                                @csrf
                                                                <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs cursor-pointer transition">
                                                                    Pay Shift (₹{{ number_format($att->total_amount, 0) }})
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 text-slate-400 text-xs">
                        No work days logged yet.@can('logWorkDay', $project) Use <strong>Log work day</strong> to record who worked on site and what they did.@endcan
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 5: IP DEVICES REGISTER                                       --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'ip_devices'" x-cloak class="space-y-6">
            <div class="rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Network IP Devices Register</h3>
                        <p class="text-xs text-slate-500">Camera addressing, ports, RTSP streams &amp; encrypted credentials</p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('projects.devices.export', $project) }}" class="btn-secondary text-xs flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export CSV</span>
                        </a>
                        @if(!auth()->user()->isStaff())
                            <button type="button" @click="bulkDeviceModalOpen = true" class="btn-secondary text-xs flex items-center gap-1">
                                Bulk Sequential Generator
                            </button>
                            <button type="button" @click="deviceModalOpen = true" class="btn-secondary">
                                Add Device
                            </button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/50 text-xs uppercase font-bold text-slate-500 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3.5">Device Name</th>
                                <th class="px-5 py-3.5">IP Address</th>
                                <th class="px-5 py-3.5">Ports</th>
                                <th class="px-5 py-3.5">Username</th>
                                <th class="px-5 py-3.5">Password</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($project->ipDevices as $dev)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $dev->device_name }}</div>
                                        <div class="text-xs text-slate-400">{{ $dev->device_type ?? 'Camera' }} &bull; {{ $dev->location ?? 'Main Area' }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono font-bold text-xs text-blue-600 dark:text-blue-400">
                                        {{ $dev->ip_address }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-mono">
                                        Web: {{ $dev->web_port ?? 80 }} &bull; RTSP: {{ $dev->rtsp_port ?? 554 }}
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs">
                                        {{ $dev->username ?? 'admin' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-mono">
                                        <div class="flex items-center gap-2">
                                            <span x-text="revealedPasswords[{{ $dev->id }}] ? revealedPasswords[{{ $dev->id }}] : '••••••••'"></span>
                                            <button type="button" @click="revealPassword({{ $dev->id }})" class="text-slate-400 hover:text-blue-600 cursor-pointer" title="Reveal Password (Logged to Audit Trail)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                            {{ ucfirst($dev->status ?? 'Configured') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        @if(auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('projects.devices.destroy', ['project' => $project, 'device' => $dev]) }}" data-confirm="Delete this IP device?" class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs font-bold">
                                                Delete
                                            </button>
                                        </form>
                                        @else
                                            <span class="text-slate-400 text-xs">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-12 text-center text-slate-400 text-xs">
                                        No IP devices configured yet. Use "Bulk Sequential Generator" to auto-populate camera IPs.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Technician Work Done Photos Across All Tasks --}}
            @php
                $allTaskPhotos = $project->tasks->flatMap->photos->sortByDesc('created_at')->values();
            @endphp
            <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Technician Work Done Photos ({{ $allTaskPhotos->count() }})</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Photos uploaded by technicians on assigned project tasks.</p>
                    </div>
                    <button type="button" @click="currentTab = 'tasks'" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                        Go to Tasks &rarr;
                    </button>
                </div>

                @if($allTaskPhotos->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach($allTaskPhotos as $photo)
                            <div class="group relative rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60">
                                <a href="{{ route('projects.tasks.photos.view', $photo) }}" target="_blank" rel="noopener" class="block aspect-video bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <img src="{{ route('projects.tasks.photos.view', $photo) }}" alt="{{ $photo->caption ?: $photo->file_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                </a>
                                <div class="p-2.5 text-xs space-y-1">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 truncate" title="{{ $photo->task?->title }}">{{ $photo->task?->title ?? 'Task' }}</div>
                                    @if($photo->caption)
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" title="{{ $photo->caption }}">{{ $photo->caption }}</p>
                                    @endif
                                    <div class="flex items-center justify-between gap-1 text-[11px] text-slate-400">
                                        <span class="truncate">{{ $photo->uploader?->name ?? 'Technician' }}</span>
                                        <span class="shrink-0">{{ $photo->created_at?->format('d M') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-xs text-slate-400">
                        No work done photos uploaded on tasks yet.
                    </div>
                @endif
            </div>
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- TAB 6: TASKS & WORKFLOW ENGINE (KANBAN & GANTT)                  --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}
        <div x-show="currentTab === 'tasks'" class="space-y-6">

            {{-- Flash WhatsApp Blocker Alert Banner --}}
            @if(session('whatsapp_blocker_url'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 flex flex-col sm:flex-row items-center justify-between gap-3 shadow-md animate-fade-in">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-xl shrink-0"><svg class="w-5 h-5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></span>
                    <div>
                        <strong class="font-extrabold text-sm block">Task Blocked Alert Dispatched to Dashboard &amp; WhatsApp</strong>
                        <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">The blocker has been logged. Click below to launch WhatsApp and notify the Project Manager with the pre-formatted alert.</p>
                    </div>
                </div>
                <a href="{{ session('whatsapp_blocker_url') }}" target="_blank" class="btn-md inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md transition shrink-0">
                    <x-icon.whatsapp class="w-4 h-4 fill-current" />
                    <span>Launch WhatsApp Alert</span>
                </a>
            </div>
            @endif

            {{-- ══ Tasks: one checklist grouped by phase. Tick to finish, add in place, click a task for its details.
                 The board stays available from the ··· menu. ══ --}}
            @php
                $me = auth()->id();
                $today = now()->startOfDay();
                $taskRows = $project->tasks->sortBy([['order_column', 'asc'], ['id', 'asc']])->values();
                $phaseGroups = $taskRows->groupBy(fn ($t) => $t->phase_name ?: 'General');
                $isOpenTask = fn ($t) => $t->status !== 'completed';
                $taskFlags = $taskRows->mapWithKeys(fn ($t) => [$t->id => array_values(array_filter([
                    $isOpenTask($t) && (int) $t->assigned_to === (int) $me ? 'mine' : null,
                    $isOpenTask($t) && $t->due_date && $t->due_date->lt($today) ? 'overdue' : null,
                    $t->status === 'blocked' ? 'blocked' : null,
                ]))]);
                $flagCount = fn ($flag) => $taskFlags->filter(fn ($f) => in_array($flag, $f, true))->count();
                $closedPhases = $phaseGroups->values()->keys()->filter(fn ($i) => $phaseGroups->values()[$i]->every(fn ($t) => $t->status === 'completed'))->values();
                $statusWords = ['pending' => 'To do', 'in_progress' => 'Doing', 'under_review' => 'Needs checking', 'completed' => 'Done', 'blocked' => 'Blocked', 'rejected' => 'Needs a new person'];
            @endphp

            <style>
                .tk-card { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: var(--radius-card); overflow: hidden; }
                .tk-muted { color: var(--text-muted); }
                html body .tk-card button.tk-chip { width: auto !important; min-height: 0 !important; display: inline-flex !important; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 5px 12px !important; border-radius: 999px; border: 1px solid var(--input-border); color: var(--text-muted); background: transparent; cursor: pointer; white-space: nowrap; }
                html body .tk-card button.tk-chip.on { border-color: var(--crm-accent); color: var(--crm-accent); background: color-mix(in srgb, var(--crm-accent) 10%, transparent); }
                html body .tk-card button.tk-phase-head { display: flex !important; width: 100% !important; min-height: 0 !important; align-items: center; gap: 10px; padding: 10px 16px !important; background: var(--row-hover); border-top: 1px solid var(--table-border); font-size: 13px; text-align: left; color: var(--text-main); cursor: pointer; }
                .tk-caret { width: 0; height: 0; border-left: 4px solid transparent; border-right: 4px solid transparent; border-top: 5px solid currentColor; transition: transform .15s; flex-shrink: 0; }
                .tk-caret.shut { transform: rotate(-90deg); }
                .tk-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 12px 16px; border-top: 1px solid var(--table-border); font-size: 14px; }
                .tk-row:hover { background: var(--row-hover); }
                html body .tk-card button.tk-box { position: relative; flex-shrink: 0; width: 20px !important; height: 20px !important; min-height: 0 !important; padding: 0 !important; border: 1.5px solid var(--input-border); border-radius: 5px; background: var(--card-bg); cursor: pointer; }
                html body .tk-card button.tk-box.on { background: var(--status-success, #16a34a); border-color: var(--status-success, #16a34a); }
                html body .tk-card button.tk-box.on::after { content: ''; position: absolute; left: 6px; top: 2px; width: 5px; height: 10px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg); }
                html body .tk-card button.tk-title { flex: 1 1 160px; width: auto !important; min-width: 0; min-height: 0 !important; text-align: left; background: transparent !important; border: 0 !important; padding: 0 !important; color: var(--text-main); font-size: 14px; font-weight: 600; line-height: 1.35; white-space: normal !important; word-break: break-word; cursor: pointer; }
                html body .tk-card button.tk-title:hover { text-decoration: underline; }
                .tk-row.is-done .tk-title { color: var(--text-muted); text-decoration: line-through; }
                .tk-meta { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 4px 10px; font-size: 12px; color: var(--text-muted); }
                @media (max-width: 640px) {
                    .tk-meta { flex-basis: 100%; justify-content: flex-start; padding-left: 32px; }
                }
                html body .tk-card button.tk-photo-btn { width: auto !important; min-height: 0 !important; display: inline-flex !important; align-items: center; gap: 5px; padding: 5px 10px !important; border-radius: 8px; font-size: 12px; font-weight: 600; border: 1px solid var(--input-border); background: var(--card-bg); color: var(--text-main); cursor: pointer; white-space: nowrap; flex-shrink: 0; }
                html body .tk-card button.tk-photo-btn:hover { border-color: var(--crm-accent); color: var(--crm-accent); }
                html body .tk-card .tk-add input.tk-add-input, html body .tk-card .tk-add input.tk-add-input:focus { flex: 1; width: 100% !important; max-width: none !important; border: 0 !important; background: transparent !important; box-shadow: none !important; outline: none !important; padding: 0 !important; height: auto !important; min-height: 0 !important; font-size: 14px !important; color: var(--text-main) !important; }
                .tk-drawer { background: var(--card-bg); border-left: 1px solid var(--card-border); }
                .tk-drawer dt { color: var(--text-muted); font-size: 13px; }
                .tk-drawer dd { font-size: 14px; color: var(--text-main); }
                @media (pointer: coarse) { html body .tk-card button.tk-box { width: 24px !important; height: 24px !important; } html body .tk-card button.tk-box.on::after { left: 8px; top: 3px; } }
            </style>

            <div class="tk-card"
                 x-data="{
                     taskFilter: 'all',
                     drawer: null,
                     busy: null,
                     moreOpen: false,
                     done: @js($taskRows->where('status', 'completed')->pluck('id')->values()),
                     total: {{ $tasksCount }},
                     closed: @js($closedPhases),
                     show(flags) { return this.taskFilter === 'all' || flags.includes(this.taskFilter); },
                     anyShown(list) { return list.some((f) => this.show(f)); },
                     isDone(id) { return this.done.includes(id); },
                     doneIn(ids) { return ids.filter((i) => this.done.includes(i)).length; },
                     togglePhase(i) { this.closed = this.closed.includes(i) ? this.closed.filter((x) => x !== i) : [...this.closed, i]; },
                     async setDone(id, makeDone, assigned) {
                         this.busy = id;
                         try {
                             const res = await fetch(`/projects/{{ $project->id }}/tasks/${id}/status`, {
                                 method: 'PATCH',
                                 headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                 body: JSON.stringify({ status: makeDone ? 'completed' : (assigned ? 'in_progress' : 'pending') })
                             });
                             const data = await res.json();
                             if (!res.ok || !data.success) throw new Error(data.message || 'failed');
                             this.done = makeDone ? [...this.done, id] : this.done.filter((x) => x !== id);
                         } catch (e) {
                             crmAlert('That task could not be updated. Try again.', 'error');
                         } finally {
                             this.busy = null;
                         }
                     },
                     async quickAdd(phase, input) {
                         const title = input.value.trim();
                         if (!title) return;
                         input.disabled = true;
                         try {
                             const res = await fetch(`/projects/{{ $project->id }}/tasks`, {
                                 method: 'POST',
                                 headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                 body: JSON.stringify({ title: title, phase_name: phase, priority: 'medium', status: 'pending' })
                             });
                             const data = await res.json();
                             if (!res.ok || !data.success) throw new Error(data.message || 'failed');
                             window.location.reload();
                         } catch (e) {
                             crmAlert('That task could not be added. Try again.', 'error');
                             input.disabled = false;
                         }
                     }
                 }"
                 @keydown.escape.window="drawer = null; moreOpen = false">

                {{-- Header: progress, one main button, the rest under ··· --}}
                <div class="flex flex-wrap items-center gap-3 px-4 py-3.5">
                    <div class="flex-1 min-w-[180px]">
                        <div class="text-[15px] font-semibold" style="color: var(--text-main)">
                            Tasks
                            @if($tasksCount > 0)<span class="font-normal tk-muted" x-text="'· ' + done.length + ' of ' + total + ' done'"></span>@endif
                        </div>
                        @if($tasksCount > 0)
                            <div class="mt-2 h-1 max-w-[280px] rounded-full overflow-hidden" style="background: var(--table-border)">
                                <div class="h-full rounded-full transition-all" style="background: var(--status-success, #16a34a)" :style="{ width: (total ? Math.round(done.length / total * 100) : 0) + '%' }"></div>
                            </div>
                        @endif
                    </div>
                    @if(auth()->user()->isOffice())
                        <button type="button" @click="taskModalOpen = true" class="btn-primary !w-auto shrink-0">Add task</button>
                    @endif
                    <div class="relative shrink-0" @click.outside="moreOpen = false">
                        <button type="button" @click="moreOpen = !moreOpen" class="btn-secondary btn-icon !w-auto !p-2 inline-flex items-center justify-center shrink-0" aria-label="More task actions" :aria-expanded="moreOpen">
                            <svg class="w-4 h-4 icon-solid" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="16" cy="10" r="1.6"/></svg>
                        </button>
                        <div x-show="moreOpen" x-cloak 
                             class="absolute right-0 mt-1 z-50 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 text-sm w-56 min-w-[14rem] max-w-[calc(100vw-2rem)]">
                            @if(auth()->user()->isOffice())
                                <button type="button" class="block w-full text-left px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 !whitespace-nowrap cursor-pointer !h-auto !min-h-0" @click="moreOpen = false; templateModalOpen = true">Use a template</button>
                            @endif
                            @if($tasksCount > 0)
                                <button type="button" class="block w-full text-left px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 !whitespace-nowrap cursor-pointer !h-auto !min-h-0" @click="moreOpen = false; openBlockerModal(null, null)">Flag a blocker</button>
                                <button type="button" class="block w-full text-left px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 !whitespace-nowrap cursor-pointer !h-auto !min-h-0" @click="moreOpen = false; activeTaskView = activeTaskView === 'kanban' ? 'list' : 'kanban'" x-text="activeTaskView === 'kanban' ? 'Show as a list' : 'Show as a board'"></button>
                            @endif
                        </div>
                    </div>
                </div>

                @if($tasksCount === 0)
                    {{-- Empty project: start from a ready list of steps, or add your own --}}
                    <div class="px-4 pb-6 pt-2 border-t" style="border-color: var(--table-border)">
                        @if(auth()->user()->isOffice())
                            <p class="text-sm mt-3" style="color: var(--text-main)">No tasks yet. Start from a ready list of steps for this kind of job, or add your own.</p>
                            <div class="flex flex-col sm:flex-row flex-wrap gap-2 mt-3 max-w-full">
                                @foreach($workflowTemplates as $tKey => $tpl)
                                    <button type="button" class="btn-secondary w-full sm:w-auto max-w-full !whitespace-normal !h-auto !min-h-[40px] break-words text-left px-3.5 py-2 leading-snug" @click="selectedTemplateKey = @js($tKey); templateModalOpen = true">{{ $tpl['name'] ?? Str::headline($tKey) }}</button>
                                @endforeach
                                <button type="button" class="btn-secondary w-full sm:w-auto max-w-full !whitespace-normal !h-auto !min-h-[40px] text-left px-3.5 py-2" @click="taskModalOpen = true">Add my own task</button>
                            </div>
                        @else
                            <p class="text-sm mt-3 tk-muted">No tasks assigned yet. Tasks assigned to you by Admin or Staff will appear here.</p>
                        @endif
                    </div>
                @else
                    {{-- Quick filters --}}
                    <div class="flex flex-wrap gap-2 px-4 pb-3" x-show="activeTaskView !== 'kanban'">
                        <button type="button" class="tk-chip h-auto" :class="taskFilter === 'all' && 'on'" @click="taskFilter = 'all'">All {{ $tasksCount }}</button>
                        <button type="button" class="tk-chip h-auto" :class="taskFilter === 'mine' && 'on'" @click="taskFilter = 'mine'">Mine {{ $flagCount('mine') }}</button>
                        <button type="button" class="tk-chip h-auto" :class="taskFilter === 'overdue' && 'on'" @click="taskFilter = 'overdue'">Overdue {{ $flagCount('overdue') }}</button>
                        <button type="button" class="tk-chip h-auto {{ $blockedTasksCount > 0 ? 'text-rose-700 dark:text-rose-400' : '' }}" :class="taskFilter === 'blocked' && 'on'" @click="taskFilter = 'blocked'">Blocked {{ $blockedTasksCount }}</button>
                    </div>

                    {{-- The checklist, one section per phase --}}
                    <div x-show="activeTaskView !== 'kanban'">
                        @foreach($phaseGroups as $phaseName => $phaseTasks)
                            @php
                                $pi = $loop->index;
                                $ids = $phaseTasks->pluck('id')->values();
                                $phaseFlags = $phaseTasks->map(fn ($t) => $taskFlags[$t->id])->values();
                            @endphp
                            <div x-show="taskFilter === 'all' || anyShown(@js($phaseFlags))">
                                <button type="button" class="tk-phase-head h-auto" @click="togglePhase({{ $pi }})" :aria-expanded="!closed.includes({{ $pi }})">
                                    <span class="tk-caret" :class="closed.includes({{ $pi }}) && 'shut'" aria-hidden="true"></span>
                                    <span class="font-medium">{{ $phaseName }}</span>
                                    <span class="text-[13px] tk-muted" x-text="doneIn(@js($ids)) + ' of {{ $ids->count() }} done'"></span>
                                </button>

                                <div x-show="!closed.includes({{ $pi }})">
                                    @foreach($phaseTasks as $task)
                                        @php
                                            $overdue = $isOpenTask($task) && $task->due_date && $task->due_date->lt($today);
                                            $dueToday = $isOpenTask($task) && $task->due_date && $task->due_date->isSameDay($today);
                                            $checkTotal = $task->checklists->count();
                                            $checkDone = $task->checklists->where('is_completed', true)->count();
                                        @endphp
                                        <div class="tk-row" x-show="show(@js($taskFlags[$task->id]))" :class="isDone({{ $task->id }}) && 'is-done'">
                                            <button type="button" class="tk-box h-auto" :class="isDone({{ $task->id }}) && 'on'" :disabled="busy === {{ $task->id }}"
                                                    @click="setDone({{ $task->id }}, !isDone({{ $task->id }}), {{ $task->assigned_to ? 'true' : 'false' }})"
                                                    :aria-label="(isDone({{ $task->id }}) ? 'Mark not done: ' : 'Mark done: ') + @js($task->title)"></button>
                                            <button type="button" class="tk-title h-auto" @click="drawer = {{ $task->id }}">{{ $task->title }}</button>
                                            <button type="button" class="tk-photo-btn" @click="drawer = {{ $task->id }}">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                                                <span>{{ $task->photos->count() > 0 ? $task->photos->count() : 'Photo' }}</span>
                                            </button>
                                            <div class="tk-meta" x-show="!isDone({{ $task->id }})">
                                                @if($task->status === 'blocked')
                                                    <span class="text-rose-700 dark:text-rose-400 truncate max-w-[260px]" title="{{ $task->blocker_reason }}">Blocked: {{ $task->blocker_reason ?: 'waiting' }}</span>
                                                @elseif($task->status === 'under_review')
                                                    <span style="color: var(--link-color)">Needs checking</span>
                                                @elseif($task->status === 'rejected')
                                                    <span class="text-amber-700 dark:text-amber-400">Needs a new person</span>
                                                @endif
                                                @if(in_array($task->priority, ['high', 'urgent'], true))
                                                    <span class="text-amber-700 dark:text-amber-400">{{ ucfirst($task->priority) }}</span>
                                                @endif
                                                @if($checkTotal > 0)<span>{{ $checkDone }}/{{ $checkTotal }} checks</span>@endif
                                                @if($task->photos->count() > 0)
                                                    <span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400 font-medium">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                                                        {{ $task->photos->count() }} {{ $task->photos->count() === 1 ? 'photo' : 'photos' }}
                                                    </span>
                                                @endif
                                                <span>{{ $task->assignedUser?->name ?? 'Anyone' }}</span>
                                                @if($task->due_date)
                                                    <span class="{{ $overdue ? 'text-rose-700 dark:text-rose-400' : ($dueToday ? 'text-amber-700 dark:text-amber-400' : '') }}">{{ $overdue ? 'Overdue · ' . $task->due_date->format('d M') : ($dueToday ? 'Due today' : $task->due_date->format('d M')) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach

                                    @if(auth()->user()->isOffice())
                                    <div class="tk-row tk-add tk-muted cursor-text" x-show="taskFilter === 'all'" @click="$el.querySelector('input').focus()">
                                        <span class="w-[18px] text-center text-base leading-none" aria-hidden="true">+</span>
                                        <input type="text" class="tk-add-input border-0 bg-transparent" style="border: 0 !important; box-shadow: none !important; background: transparent !important" placeholder="Add a task to {{ $phaseName }}" aria-label="Add a task to {{ $phaseName }}" @keydown.enter.prevent="quickAdd(@js($phaseName), $el)">
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <div class="tk-row tk-muted" x-show="taskFilter !== 'all' && !anyShown(@js($taskFlags->values()))"
                             x-text="({ mine: 'No open tasks for you.', overdue: 'Nothing is overdue.', blocked: 'Nothing is blocked.' })[taskFilter]"></div>
                        @if(auth()->user()->isOffice())
                        <div class="tk-row tk-muted text-[13px]" x-show="taskFilter === 'all'">
                            <button type="button" class="h-auto underline" @click="taskModalOpen = true">Add a task in a new phase</button>
                        </div>
                        @endif
                    </div>

                    {{-- Details panel for each task --}}
                    @foreach($taskRows as $task)
                        @php
                            $pmPhone = preg_replace('/[^0-9]/', '', (string) ($project->leadTechnician?->phone ?? $project->assignedUser?->phone ?? ''));
                            if (strlen($pmPhone) === 10) { $pmPhone = '91' . $pmPhone; }
                            $waLink = $task->status === 'blocked' && $pmPhone !== ''
                                ? 'https://wa.me/' . $pmPhone . '?text=' . rawurlencode("Task blocked on {$project->title} ({$project->project_code})\nTask: {$task->title}\nPhase: {$task->phase_name}\nReason: " . ($task->blocker_reason ?? 'waiting'))
                                : null;
                        @endphp
                        <div x-show="drawer === {{ $task->id }}" x-cloak class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Task details">
                            <div class="absolute inset-0 bg-slate-900/40" @click="drawer = null"></div>
                            <div class="tk-drawer relative h-full w-full max-w-md overflow-y-auto">
                                <div class="flex items-start justify-between gap-3 px-5 py-4 border-b" style="border-color: var(--table-border)">
                                    <div class="min-w-0">
                                        <div class="text-xs tk-muted">{{ $task->phase_name ?: 'General' }}</div>
                                        <h3 class="text-base font-semibold mt-0.5" style="color: var(--text-main)">{{ $task->title }}</h3>
                                    </div>
                                    <x-close-button @click="drawer = null" />
                                </div>

                                <div class="px-5 py-4 space-y-5">
                                    <div>
                                        <label class="block text-xs tk-muted mb-1" for="tk-status-{{ $task->id }}">Status</label>
                                        @if($task->status === 'blocked')
                                            <div class="p-3 rounded border text-sm" style="border-color: var(--card-border)">
                                                <div class="text-rose-700 dark:text-rose-400 font-medium">Blocked</div>
                                                <div class="mt-0.5" style="color: var(--text-main)">{{ $task->blocker_reason ?: 'Waiting' }}</div>
                                                <div class="text-xs tk-muted mt-1">by {{ $task->blockedByUser?->name ?? 'someone' }} · {{ $task->blocked_at?->diffForHumans() ?? 'recently' }}</div>
                                                <div class="flex flex-wrap gap-2 mt-3">
                                                    <button type="button" class="btn-primary" @click="unblockTask({{ $task->id }})">Resolve</button>
                                                    @if($waLink)
                                                        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon.whatsapp class="w-4 h-4" /> WhatsApp the manager</a>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <div class="flex flex-wrap items-center gap-2">
                                                <select id="tk-status-{{ $task->id }}" class="max-w-[200px]" data-task-title="{{ $task->title }}" @change="updateTaskStatus({{ $task->id }}, $el)">
                                                    @foreach(['pending', 'in_progress', 'under_review', 'completed'] as $st)
                                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ $statusWords[$st] }}</option>
                                                    @endforeach
                                                    @if($task->status === 'rejected')<option value="rejected" selected disabled>{{ $statusWords['rejected'] }}</option>@endif
                                                </select>
                                                <button type="button" class="btn-secondary" @click="drawer = null; openBlockerModal({{ $task->id }}, @js($task->title))">Flag a blocker</button>
                                            </div>
                                        @endif
                                    </div>

                                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
                                        <div><dt>Assigned to</dt><dd>{{ $task->assignedUser?->name ?? 'Anyone' }}</dd></div>
                                        <div><dt>Priority</dt><dd>{{ ucfirst($task->priority ?? 'medium') }}</dd></div>
                                        <div><dt>Start</dt><dd>{{ $task->start_date?->format('d M Y') ?? '—' }}</dd></div>
                                        <div><dt>Due</dt><dd>{{ $task->due_date?->format('d M Y') ?? '—' }}</dd></div>
                                        @if($task->estimated_hours || $task->actual_hours)
                                            <div><dt>Hours</dt><dd>{{ $task->actual_hours ? ($task->actual_hours + 0) . ' of ' : '' }}{{ ($task->estimated_hours ?? 0) + 0 }} planned</dd></div>
                                        @endif
                                        @if($task->shift)<div><dt>Shift</dt><dd>{{ $task->shift }}</dd></div>@endif
                                        @if($task->location)<div class="col-span-2"><dt>Location</dt><dd>{{ $task->location }}</dd></div>@endif
                                        @if($task->dependsOnTask)<div class="col-span-2"><dt>Starts after</dt><dd>{{ $task->dependsOnTask->title }}</dd></div>@endif
                                        @if($task->completed_at)<div class="col-span-2"><dt>Finished</dt><dd>{{ $task->completed_at->format('d M Y, h:i A') }} by {{ $task->completedByUser?->name ?? 'someone' }}</dd></div>@endif
                                    </dl>

                                    @if($task->description)
                                        <div>
                                            <div class="text-xs tk-muted mb-1">Notes</div>
                                            <p class="text-sm whitespace-pre-line" style="color: var(--text-main)">{{ $task->description }}</p>
                                        </div>
                                    @endif

                                    <div>
                                        <div class="text-xs tk-muted mb-1.5">Checklist</div>
                                        @foreach($task->checklists as $item)
                                            <label class="flex items-start gap-2 py-1 text-sm cursor-pointer" x-data="{ on: {{ $item->is_completed ? 'true' : 'false' }} }">
                                                <input type="checkbox" class="mt-0.5" :checked="on" @change="on = !on; toggleChecklist({{ $item->id }}, $el)">
                                                <span :class="on && 'line-through tk-muted'" style="color: var(--text-main)">{{ $item->item_text }}</span>
                                            </label>
                                        @endforeach
                                        <form method="POST" action="{{ route('tasks.checklists.store', $task) }}" class="flex gap-2 mt-2">
                                            @csrf
                                            <input type="text" name="item_text" required placeholder="Add a check" aria-label="Add a check to {{ $task->title }}" class="flex-1 min-w-0">
                                            <button type="submit" class="btn-secondary btn-submit">Add</button>
                                        </form>
                                    </div>

                                    @if($task->materialConsumptions->isNotEmpty())
                                        <div>
                                            <div class="text-xs tk-muted mb-1.5">Materials used</div>
                                            <ul class="text-sm space-y-1" style="color: var(--text-main)">
                                                @foreach($task->materialConsumptions as $use)
                                                    <li class="flex justify-between gap-3"><span>{{ $use->item_name }}</span><span class="tk-muted whitespace-nowrap">{{ $use->quantity_used + 0 }} {{ $use->unit }}</span></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @php
                                        $canUploadTaskPhoto = auth()->user()->isAdmin()
                                            || auth()->user()->isStaff()
                                            || (int) $project->lead_technician_id === (int) auth()->id()
                                            || (int) $project->assigned_to === (int) auth()->id()
                                            || (int) $project->created_by === (int) auth()->id()
                                            || (int) $task->assigned_to === (int) auth()->id();
                                    @endphp
                                    <div class="pt-3 border-t" style="border-color: var(--table-border)"
                                         x-data="{
                                             uploading: false,
                                             caption: '',
                                             errorMsg: '',
                                             livePhotos: [],
                                             totalCount: {{ $task->photos->count() }},
                                             async uploadFiles(e) {
                                                 const files = e.target.files;
                                                 if (!files || files.length === 0) return;
                                                 this.uploading = true;
                                                 this.errorMsg = '';
                                                 const fd = new FormData();
                                                 for (let i = 0; i < files.length; i++) {
                                                     fd.append('photos[]', files[i]);
                                                 }
                                                 if (this.caption.trim()) {
                                                     fd.append('caption', this.caption.trim());
                                                 }
                                                 try {
                                                     const res = await fetch('{{ route('projects.tasks.photos.store', ['project' => $project, 'task' => $task]) }}', {
                                                         method: 'POST',
                                                         headers: {
                                                             'Accept': 'application/json',
                                                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                         },
                                                         body: fd
                                                     });
                                                     const data = await res.json();
                                                     if (!res.ok || !data.success) {
                                                         throw new Error(data.message || 'Upload failed');
                                                     }
                                                     if (Array.isArray(data.photos)) {
                                                         this.livePhotos = [...data.photos, ...this.livePhotos];
                                                         this.totalCount += data.photos.length;
                                                     }
                                                     this.caption = '';
                                                     if (window.crmAlert) crmAlert(data.message || 'Photo uploaded!', 'success');
                                                 } catch (err) {
                                                     this.errorMsg = err.message || 'Could not upload photo. Please try again.';
                                                 } finally {
                                                     this.uploading = false;
                                                     e.target.value = '';
                                                 }
                                             }
                                         }">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="text-xs tk-muted font-semibold uppercase tracking-wide">
                                                Work Done Photos (<span x-text="totalCount">{{ $task->photos->count() }}</span>)
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2.5 mb-3" x-show="totalCount > 0">
                                            <template x-for="lp in livePhotos" :key="'lp-' + lp.id">
                                                <div class="group relative rounded-lg overflow-hidden border bg-slate-50 dark:bg-slate-800/60" style="border-color: var(--card-border)">
                                                    <a :href="lp.url" target="_blank" rel="noopener" class="block aspect-video bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                                        <img :src="lp.url" :alt="lp.caption || lp.file_name" class="w-full h-full object-cover" loading="lazy">
                                                    </a>
                                                    <div class="p-2 text-[11px] space-y-0.5">
                                                        <p x-show="lp.caption" x-text="lp.caption" class="font-medium truncate" style="color: var(--text-main)"></p>
                                                        <div class="flex items-center justify-between gap-1 tk-muted">
                                                            <span class="truncate" x-text="lp.uploader || 'Technician'"></span>
                                                            <span class="shrink-0">Just now</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            @foreach($task->photos as $photo)
                                                <div class="group relative rounded-lg overflow-hidden border bg-slate-50 dark:bg-slate-800/60" style="border-color: var(--card-border)">
                                                    <a href="{{ route('projects.tasks.photos.view', $photo) }}" target="_blank" rel="noopener" class="block aspect-video bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                                        <img src="{{ route('projects.tasks.photos.view', $photo) }}" alt="{{ $photo->caption ?: $photo->file_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                                    </a>
                                                    <div class="p-2 text-[11px] space-y-0.5">
                                                        @if($photo->caption)
                                                            <p class="font-medium truncate" style="color: var(--text-main)" title="{{ $photo->caption }}">{{ $photo->caption }}</p>
                                                        @endif
                                                        <div class="flex items-center justify-between gap-1 tk-muted">
                                                            <span class="truncate">{{ $photo->uploader?->name ?? 'Technician' }}</span>
                                                            <span class="shrink-0">{{ $photo->created_at?->format('d M') }}</span>
                                                        </div>
                                                    </div>
                                                    @if(auth()->user()->isAdmin() || auth()->user()->isStaff() || (int) $photo->uploaded_by === (int) auth()->id())
                                                        <form method="POST" action="{{ route('projects.tasks.photos.destroy', $photo) }}" data-confirm="Remove this work done photo?" class="absolute top-1.5 right-1.5">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" title="Remove photo" class="w-6 h-6 rounded-full bg-slate-900/75 text-white hover:bg-rose-600 flex items-center justify-center text-xs transition">&times;</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>

                                        <p x-show="totalCount === 0" class="text-xs tk-muted mb-2.5">No work done photos uploaded yet.</p>

                                        @if($canUploadTaskPhoto)
                                            <div class="space-y-2 p-2.5 rounded-xl border bg-slate-50/70 dark:bg-slate-800/40" style="border-color: var(--card-border)">
                                                <input type="text" x-model="caption" maxlength="255" placeholder="Photo note (optional, add before taking photo)" class="w-full text-xs rounded-lg">

                                                <input type="file" x-ref="camInput" accept="image/*" capture="environment" class="hidden" @change="uploadFiles($event)">
                                                <input type="file" x-ref="galInput" accept="image/*" multiple class="hidden" @change="uploadFiles($event)">

                                                <div class="grid grid-cols-2 gap-2">
                                                    <button type="button"
                                                            :disabled="uploading"
                                                            @click="$refs.camInput.click()"
                                                            class="btn-primary !w-full h-10 min-h-[40px] px-3 text-xs font-bold inline-flex items-center justify-center gap-1.5 rounded-xl disabled:opacity-60">
                                                        <svg x-show="!uploading" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                                                        <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                                        <span x-text="uploading ? 'Uploading...' : 'Take Photo'"></span>
                                                    </button>
                                                    <button type="button"
                                                            :disabled="uploading"
                                                            @click="$refs.galInput.click()"
                                                            class="btn-secondary !w-full h-10 min-h-[40px] px-3 text-xs font-semibold inline-flex items-center justify-center gap-1.5 rounded-xl disabled:opacity-60">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                                                        <span>Gallery (Multi)</span>
                                                    </button>
                                                </div>

                                                <p x-show="errorMsg" x-text="errorMsg" x-cloak class="text-xs text-rose-600 dark:text-rose-400 font-medium"></p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 px-5 py-4 border-t" style="border-color: var(--table-border)">
                                    @if(auth()->user()->isOffice())
                                        <button type="button" class="btn-secondary" @click="drawer = null; openEditTaskModal(@js($task->only(['id', 'title', 'phase_name', 'description', 'priority', 'status', 'assigned_to', 'estimated_hours', 'depends_on_task_id', 'blocker_reason']) + ['start_date' => $task->start_date?->toDateString(), 'due_date' => $task->due_date?->toDateString()]))">Edit details</button>
                                    @endif
                                    <button type="button" class="btn-secondary" @click="drawer = null; openConsumeModal({{ $task->id }}, @js($task->title))">Log material used</button>
                                    @if(auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('projects.tasks.destroy', ['project' => $project, 'task' => $task]) }}" class="ml-auto" data-confirm="Delete the task {{ $task->title }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-secondary btn-cancel" style="color: var(--status-danger-fg) !important">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            @if($tasksCount > 0)
            <div class="space-y-5">

                {{-- ════════════════════════════════════════════════════════════ --}}
                {{-- VIEW 1: VISUAL KANBAN BOARD                                  --}}
                {{-- ════════════════════════════════════════════════════════════ --}}
                <div x-show="activeTaskView === 'kanban'" class="space-y-4">
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 px-1">
                        <span>Showing {{ $tasksCount }} tasks</span>
                    </div>

                    {{-- 5 Columns Flex Row (Backlog -> In Progress -> Under Review -> Completed -> Blocked) - No overlap --}}
                    <div class="flex gap-4 items-start overflow-x-auto pb-4 scrollbar-thin">
                        @php
                            $columnsList = [
                                'pending' => [
                                    'title' => 'Backlog / Pending',
                                    'status' => 'pending',
                                    'border_top' => 'border-t-slate-400',
                                    'badge' => 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
                                    'bg' => 'bg-slate-50/70 dark:bg-slate-900/40',
                                    'dot' => 'bg-slate-400',
                                ],
                                'in_progress' => [
                                    'title' => 'Assigned / In Progress',
                                    'status' => 'in_progress',
                                    'border_top' => 'border-t-blue-500',
                                    'badge' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300',
                                    'bg' => 'bg-blue-50/40 dark:bg-blue-950/20',
                                    'dot' => 'bg-blue-500',
                                ],
                                'under_review' => [
                                    'title' => 'Under Review / QA',
                                    'status' => 'under_review',
                                    'border_top' => 'border-t-purple-500',
                                    'badge' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/60 dark:text-purple-300',
                                    'bg' => 'bg-purple-50/40 dark:bg-purple-950/20',
                                    'dot' => 'bg-purple-500',
                                ],
                                'completed' => [
                                    'title' => 'Completed',
                                    'status' => 'completed',
                                    'border_top' => 'border-t-emerald-500',
                                    'badge' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300',
                                    'bg' => 'bg-emerald-50/40 dark:bg-emerald-950/20',
                                    'dot' => 'bg-emerald-500',
                                ],
                                'blocked' => [
                                    'title' => 'Blocked',
                                    'status' => 'blocked',
                                    'border_top' => 'border-t-rose-500',
                                    'badge' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300',
                                    'bg' => 'bg-rose-50/40 dark:bg-rose-950/20',
                                    'dot' => 'bg-rose-500',
                                ],
                            ];
                        @endphp

                        @foreach($columnsList as $colKey => $colDef)
                        @php
                            $colTasks = $project->tasks->where('status', $colKey)->sortBy('order_column');
                        @endphp
                        <div class="rounded-2xl border-t-4 {{ $colDef['border_top'] }} bg-white dark:bg-[#0f172a] border-x border-b border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-col w-[285px] min-w-[285px] shrink-0">
                            {{-- Column Header --}}
                            <div class="p-3.5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full {{ $colDef['dot'] }}"></span>
                                    <h4 class="font-extrabold text-xs text-slate-900 dark:text-white uppercase tracking-wider">
                                        {{ $colDef['title'] }}
                                    </h4>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $colDef['badge'] }}">
                                        {{ $colTasks->count() }}
                                    </span>
                                </div>

                                <button type="button" @click="taskModalOpen = true" title="Add task to {{ $colDef['title'] }}" class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center text-xs font-bold transition">
                                    +
                                </button>
                            </div>

                            {{-- Dropzone / Task List --}}
                            <div class="p-2.5 space-y-3 min-h-[360px] kanban-sortable-list {{ $colDef['bg'] }}"
                                 data-status="{{ $colKey }}">
                                @foreach($colTasks as $task)
                                @php
                                    $chkProg = $task->checklist_progress;
                                @endphp
                                <div class="p-4 rounded-xl bg-white dark:bg-[#0b1329] border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition-all space-y-3 group cursor-grab"
                                     data-task-id="{{ $task->id }}"
                                     data-task-title="{{ $task->title }}"
                                     data-phase-md5="{{ md5($task->phase_name) }}"
                                     x-show="(activePhaseFilter === 'all' || activePhaseFilter === '{{ md5($task->phase_name) }}') && (!taskSearchQuery || '{{ strtolower(addslashes($task->title . ' ' . ($task->assignedUser?->name ?? ''))) }}'.includes(taskSearchQuery.toLowerCase()))">

                                    {{-- Card Top Row: Priority Pill, Phase, & Drag Handle --}}
                                    <div class="flex items-center justify-between gap-1.5">
                                        {{-- Priority Pill matching project schema --}}
                                        <span class="px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wide rounded-md border {{ $task->priority_badge_classes }}">
                                            {{ ucfirst($task->priority) }}
                                        </span>

                                        <div class="flex items-center gap-1">
                                            <span class="text-[11px] text-slate-400 font-semibold truncate max-w-[110px]" title="{{ $task->phase_name }}">
                                                {{ Str::limit($task->phase_name, 16) }}
                                            </span>
                                            {{-- Drag Handle --}}
                                            <span class="kanban-drag-handle p-1 text-slate-300 hover:text-slate-600 dark:hover:text-slate-200 cursor-grab active:cursor-grabbing rounded">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/></svg>
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Task Title --}}
                                    <div>
                                        <h5 class="text-xs font-bold text-slate-900 dark:text-white leading-snug flex items-start gap-1.5">
                                            @if($task->status === 'completed')
                                                <span class="text-emerald-500 font-extrabold shrink-0">✓</span>
                                            @endif
                                            <span class="{{ $task->status === 'completed' ? 'line-through text-slate-400' : '' }}">{{ $task->title }}</span>
                                        </h5>
                                        @if($task->description)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2 leading-relaxed">
                                                {{ $task->description }}
                                            </p>
                                        @endif
                                    </div>

                                    {{-- BLOCKER BANNER (If Task is Blocked) --}}
                                    @if($task->status === 'blocked')
                                    <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-900/60 space-y-1.5">
                                        <div class="flex items-start gap-1.5 text-rose-700 dark:text-rose-300 font-extrabold text-[11px] uppercase tracking-wide">
                                            <span><svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></span>
                                            <span>Blocked Dependency</span>
                                        </div>
                                        <p class="text-xs font-semibold text-rose-950 dark:text-rose-100 leading-snug">
                                            "{{ $task->blocker_reason ?? 'Awaiting site clearance' }}"
                                        </p>
                                        <div class="flex items-center justify-between pt-1 border-t border-rose-200/60 dark:border-rose-900/40 text-[11px] text-rose-600 dark:text-rose-400">
                                            <span>By: {{ $task->blockedByUser?->name ?? 'Technician' }}</span>
                                            <button type="button" @click.stop="unblockTask({{ $task->id }})" class="font-bold underline hover:text-rose-800">
                                                Resolve
                                            </button>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- TASK DEPENDENCY CALLOUT (If has dependency) --}}
                                    @if($task->dependsOnTask)
                                    @php
                                        $dep = $task->dependsOnTask;
                                        $depColor = match($dep->status) {
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300',
                                            'blocked' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300'
                                        };
                                    @endphp
                                    <div class="p-1.5 rounded-lg border text-[11px] {{ $depColor }} flex items-center justify-between gap-1" title="Depends on: {{ $dep->title }}">
                                        <div class="flex items-center gap-1 truncate">
                                            <span class="font-bold">Depends:</span>
                                            <span class="truncate font-medium">{{ Str::limit($dep->title, 20) }}</span>
                                        </div>
                                        <span class="font-extrabold uppercase shrink-0">
                                            @if($dep->status === 'completed')
                                                ✓ Ready
                                            @elseif($dep->status === 'blocked')
                                                <svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg> Blocked
                                            @else
                                                ⏳ {{ ucfirst(str_replace('_', ' ', $dep->status)) }}
                                            @endif
                                        </span>
                                    </div>
                                    @endif

                                    {{-- Quality Assurance SOP Checklist Mini Progress --}}
                                    @if($task->checklists->isNotEmpty())
                                    <div class="space-y-1 pt-1 border-t border-slate-100 dark:border-slate-800/60">
                                        <div class="flex items-center justify-between text-[11px] text-slate-500 font-semibold">
                                            <span>SOP Checkpoints</span>
                                            <span class="font-bold text-blue-600 dark:text-blue-400">{{ $chkProg['completed'] }}/{{ $chkProg['total'] }}</span>
                                        </div>
                                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $chkProg['percentage'] }}%"></div>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Task Consumed Materials & Cable Badge --}}
                                    @if($task->materialConsumptions->isNotEmpty())
                                    <div class="p-2 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200/60 dark:border-indigo-900/60 text-[11px] space-y-1">
                                        <div class="flex items-center justify-between text-indigo-700 dark:text-indigo-300 font-extrabold">
                                            <span class="flex items-center gap-1">
                                                <span><svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span>
                                                <span>Consumed ({{ $task->materialConsumptions->count() }})</span>
                                            </span>
                                            <button type="button" @click.stop="openConsumeModal({{ $task->id }}, '{{ addslashes($task->title) }}')" class="inline-flex items-center gap-0.5 hover:underline text-[11px] text-indigo-600 dark:text-indigo-400 font-bold">
                                                <span>Log More</span>
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($task->materialConsumptions->take(2) as $mUsed)
                                                <span class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] font-semibold">
                                                    {{ $qty($mUsed->quantity_used) }}{{ $mUsed->unit }} {{ Str::limit($mUsed->item_name, 14) }}
                                                </span>
                                            @endforeach
                                            @if($task->materialConsumptions->count() > 2)
                                                <span class="text-[11px] text-indigo-500 font-bold self-center">+{{ $task->materialConsumptions->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Work Done Photos Badge --}}
                                    @if($task->photos->isNotEmpty())
                                    <div class="flex items-center justify-between p-2 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-900/60 text-[11px]">
                                        <span class="inline-flex items-center gap-1.5 font-bold text-emerald-700 dark:text-emerald-300">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                                            <span>Work Photos ({{ $task->photos->count() }})</span>
                                        </span>
                                        <button type="button" @click.stop="drawer = {{ $task->id }}" class="font-bold text-emerald-700 dark:text-emerald-300 hover:underline">
                                            View
                                        </button>
                                    </div>
                                    @endif

                                    {{-- Card Footer: Assignee, Dates, & Quick Actions --}}
                                    <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs text-slate-500">
                                        {{-- Assignee Avatar & Name --}}
                                        <div class="flex items-center gap-1.5 font-medium text-slate-700 dark:text-slate-300 text-[11px] truncate max-w-[120px]">
                                            <span class="w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-[11px] font-bold flex items-center justify-center shrink-0">
                                                {{ strtoupper(mb_substr($task->assignedUser?->name ?? 'U', 0, 1)) }}
                                            </span>
                                            <span class="truncate">{{ $task->assignedUser?->name ?? 'Unassigned' }}</span>
                                        </div>

                                        {{-- Actions --}}
                                        <div class="flex items-center gap-1 shrink-0">
                                            {{-- Log Material / Cable Used --}}
                                            <button type="button" @click.stop="openConsumeModal({{ $task->id }}, '{{ addslashes($task->title) }}')" class="p-1 rounded text-slate-400 hover:text-indigo-600 transition" title="Log Cable / Material Used on this task">
                                                <svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            </button>

                                            @if($task->status !== 'blocked')
                                                <button type="button" @click.stop="openBlockerModal({{ $task->id }}, '{{ addslashes($task->title) }}')" class="p-1 rounded text-slate-400 hover:text-rose-600 transition" title="Flag Blocker on this task">
                                                    <svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21V4m0 0h13l-2 4 2 4H3"/></svg>
                                                </button>
                                            @endif

                                            <button type="button" @click.stop="openEditTaskModal({{ json_encode($task) }})" class="p-1 rounded text-slate-400 hover:text-blue-600 transition" title="Edit Task Details">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>

                                            @if(auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('projects.tasks.destroy', ['project' => $project, 'task' => $task]) }}" data-confirm="Delete this task?" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <x-close-button size="sm" tone="danger" label="Delete task" type="submit" />
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

            </div>
            @endif
        </div>

        {{-- ════════════════════════════════════════════════════════════════ --}}
        {{-- MODALS SECTION                                                   --}}
        {{-- ════════════════════════════════════════════════════════════════ --}}

        {{-- Admin Approval Modal --}}
        <div x-show="approveModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="approveModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Approve &amp; Assign Executing Company</h3>
                    <x-close-button @click="approveModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.approve', $project) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="f-company-id" class="block text-xs font-bold uppercase text-slate-500 mb-1">Select Executing Company *</label>
                        <select id="f-company-id" name="company_id" required class="crm-select w-full font-bold">
                            <option value="">-- Select Executing Company --</option>
                            @forelse($companies as $comp)
                                <option value="{{ $comp->id }}" {{ (old('company_id', $project->company_id) == $comp->id) ? 'selected' : '' }}>
                                    {{ $comp->name }}
                                </option>
                            @empty
                                <option value="1">Precision IT Systems</option>
                                <option value="2">NP Solutions</option>
                                <option value="3">Linepix</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="f-per-metre-rate" class="block text-xs font-bold uppercase text-slate-500 mb-1">Per-Metre Cabling Rate (₹/m) *</label>
                        <input id="f-per-metre-rate" type="number" step="0.5" name="per_metre_rate" value="{{ old('per_metre_rate', $project->per_metre_rate ?? 8.0) }}" required class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold font-mono outline-none">
                    </div>

                    <div>
                        <label for="f-approved-value" class="block text-xs font-bold uppercase text-slate-500 mb-1">Approved Project Value (₹)</label>
                        <input id="f-approved-value" type="number" step="0.5" name="approved_value" value="{{ old('approved_value', $project->budget ?? $project->approved_value ?? 0) }}" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold font-mono outline-none">
                    </div>

                    <div>
                        <label for="f-po-number" class="block text-xs font-bold uppercase text-slate-500 mb-1">Customer PO Number</label>
                        <input id="f-po-number" type="text" name="po_number" value="{{ old('po_number', $project->po_number) }}" placeholder="e.g. PO-892" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="approveModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Confirm Approval</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Admin Rejection Modal --}}
        <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="rejectModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Reject Project</h3>
                    <x-close-button @click="rejectModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.reject', $project) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="f-rejection-reason" class="block text-xs font-bold uppercase text-slate-500 mb-1">Rejection Reason *</label>
                        <textarea id="f-rejection-reason" name="rejection_reason" rows="3" required placeholder="Specify why this project cannot be approved..." class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="rejectModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-md px-4 py-2 text-xs font-bold rounded-xl bg-rose-600 text-white hover:bg-rose-700 shadow-md">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Material Modal --}}
        <div x-show="materialModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="materialModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Add Material Line Item to BOM</h3>
                    <x-close-button @click="materialModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.materials.store', $project) }}" class="space-y-4">
                    @csrf

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="f-product-id" class="block text-xs font-bold uppercase text-slate-500">Select from Catalog (Optional)</label>
                            <button type="button" 
                                    onclick="window.openQuickAddProductModal({ targetSelectId: 'f-product-id', nameInputId: 'bom_item_name', unitInputId: 'bom_unit', costInputId: 'f-unit-cost' })"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition cursor-pointer"
                                    title="Add a brand new item into Master Products & Pricing catalog">
                                <span>Add New Product to Catalog</span>
                            </button>
                        </div>
                        <select id="f-product-id" name="product_id" onchange="if(this.value) { const opt = this.selectedOptions[0]; document.getElementById('bom_item_name').value = opt.dataset.name; document.getElementById('bom_unit').value = opt.dataset.unit || 'nos'; if(opt.dataset.cost && Number(opt.dataset.cost) > 0) { document.getElementById('f-unit-cost').value = opt.dataset.cost; } }" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            <option value="">-- Custom Non-Catalog Item --</option>
                            @foreach($availableProducts as $prod)
                                <option value="{{ $prod->id }}" data-name="{{ $prod->name }}" data-unit="{{ $prod->unit }}" data-cost="{{ $prod->cost_price }}" data-price="{{ $prod->unit_price }}">
                                    [{{ $prod->sku }}] {{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="bom_item_name" class="block text-xs font-bold uppercase text-slate-500 mb-1">Item Description *</label>
                        <input type="text" id="bom_item_name" name="item_name" required placeholder="e.g. 4-Channel SMPS Power Supply or Cat6 Cable" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-quantity" class="block text-xs font-bold uppercase text-slate-500 mb-1">Quantity *</label>
                            <input id="f-quantity" type="number" step="any" min="0.01" name="quantity" required placeholder="1" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold font-mono text-blue-600 dark:text-blue-400">
                        </div>
                        <div>
                            <label for="bom_unit" class="block text-xs font-bold uppercase text-slate-500 mb-1">Unit *</label>
                            <select id="bom_unit" name="unit" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                <option value="meters">meters (mtr)</option>
                                <option value="nos">nos (units)</option>
                                <option value="box">box</option>
                                <option value="roll">roll</option>
                                <option value="pkt">pkt</option>
                                <option value="feet">feet</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-unit-cost" class="block text-xs font-bold uppercase text-slate-500 mb-1">Est. Unit Cost (₹)</label>
                            <input id="f-unit-cost" type="number" step="any" min="0" name="unit_cost" placeholder="0.00" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                        </div>
                        <div>
                            <label for="f-source" class="block text-xs font-bold uppercase text-slate-500 mb-1">Sourcing Channel *</label>
                            <select id="f-source" name="source" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                <option value="warehouse">Warehouse Dispatch</option>
                                <option value="local_purchase">Direct Local Purchase</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="f-shop-name" class="block text-xs font-bold uppercase text-slate-500 mb-1">Shop Name (if local purchase)</label>
                        <input id="f-shop-name" type="text" name="shop_name" placeholder="Vendor / Hardware shop name" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div>
                        <label for="f-notes" class="block text-xs font-bold uppercase text-slate-500 mb-1">Notes / Location Tag</label>
                        <input id="f-notes" type="text" name="notes" placeholder="e.g. For Floor 1 perimeter cameras" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div class="p-3 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900/40">
                        <label class="flex items-start gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="save_to_catalog" value="1" class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-xs text-slate-700 dark:text-slate-300">
                                <strong class="font-bold text-blue-700 dark:text-blue-300">{{ __('Save as Catalog Product:') }}</strong> {{ __('If this is a custom item, automatically add it into Products & Pricing catalog so it can be searched and used in future projects, quotes, and storeroom tracking.') }}
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="materialModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Add to BOM</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Product & Stock Details Modal --}}
        <div x-show="productDetailsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="productDetailsModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-bold text-slate-900 dark:text-white text-base" x-text="selectedProductData ? (selectedProductData.name || selectedProductData.item_name) : 'Product Details'"></h3>
                            <span x-show="selectedProductData && selectedProductData.sku" class="px-1.5 py-0.5 rounded text-[11px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700" x-text="selectedProductData ? selectedProductData.sku : ''"></span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="selectedProductData ? (selectedProductData.category || 'General Equipment') : ''"></p>
                    </div>
                    <x-close-button @click="productDetailsModalOpen = false" />
                </div>

                <div x-show="selectedProductData" class="space-y-4">
                    {{-- 1. Project Allocation & Work Site Status --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                            {{ __('Project Site Deployment & Progress') }}
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Planned (BOM)') }}</span>
                                <span class="text-sm font-black text-slate-900 dark:text-white font-mono mt-0.5 block" x-text="(selectedProductData ? (selectedProductData.planned || 0) : 0) + ' ' + (selectedProductData ? selectedProductData.unit : '')"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Given to Site') }}</span>
                                <span class="text-sm font-black text-blue-600 dark:text-blue-400 font-mono mt-0.5 block" x-text="(selectedProductData ? (selectedProductData.given || 0) : 0) + ' ' + (selectedProductData ? selectedProductData.unit : '')"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Used / Installed') }}</span>
                                <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono mt-0.5 block" x-text="(selectedProductData ? (selectedProductData.used || 0) : 0) + ' ' + (selectedProductData ? selectedProductData.unit : '')"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                                <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Site Balance') }}</span>
                                <span class="text-sm font-black text-purple-600 dark:text-purple-400 font-mono mt-0.5 block" x-text="(selectedProductData && selectedProductData.balance !== undefined && selectedProductData.balance !== null ? selectedProductData.balance : '—') + ' ' + (selectedProductData ? selectedProductData.unit : '')"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1 border-t border-slate-200 dark:border-slate-700/80">
                            <div>
                                <span class="text-slate-400 font-semibold">{{ __('Sourcing Channel:') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 ml-1" x-text="selectedProductData ? (selectedProductData.material_source === 'warehouse' ? 'Warehouse Dispatch' : (selectedProductData.material_source || 'Warehouse')) : 'Warehouse'"></span>
                            </div>
                            <div x-show="selectedProductData && selectedProductData.material_notes">
                                <span class="text-slate-400 font-semibold">{{ __('Notes / Location:') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 ml-1" x-text="selectedProductData ? selectedProductData.material_notes : ''"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Warehouse Storeroom & Catalog Status --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                            {{ __('Warehouse Storeroom & Catalog Information') }}
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-slate-400 block font-semibold">{{ __('Storeroom Stock') }}</span>
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-white mt-0.5 block" x-text="selectedProductData && selectedProductData.in_store !== null ? (selectedProductData.in_store + ' ' + selectedProductData.unit) : 'Not in catalog'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block font-semibold">{{ __('Brand / Vendor') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 mt-0.5 block" x-text="selectedProductData ? (selectedProductData.brand || '—') : '—'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block font-semibold">{{ __('Unit Price (₹)') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 font-mono mt-0.5 block" x-text="selectedProductData && selectedProductData.selling_price ? ('₹' + selectedProductData.selling_price) : (selectedProductData && selectedProductData.material_unit_cost ? ('₹' + selectedProductData.material_unit_cost) : '—')"></span>
                            </div>
                        </div>
                        <div x-show="selectedProductData && selectedProductData.description" class="text-xs pt-1 border-t border-slate-200 dark:border-slate-700/80">
                            <span class="text-slate-400 font-semibold block mb-0.5">{{ __('Product Description / Specs:') }}</span>
                            <p class="text-slate-700 dark:text-slate-300 text-[11px]" x-text="selectedProductData ? selectedProductData.description : ''"></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                    <template x-if="selectedProductData && selectedProductData.product_id">
                        <a :href="'/products/' + selectedProductData.product_id" target="_blank" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline inline-flex items-center gap-1">
                            <span>View in Inventory Catalog →</span>
                        </a>
                    </template>
                    <span x-show="!selectedProductData || !selectedProductData.product_id"></span>

                    <div class="flex items-center gap-2">
                        @if(auth()->user()->isOffice())
                        <template x-if="selectedProductData && selectedProductData.material_id">
                            <button type="button" @click="productDetailsModalOpen = false; openEditMaterialModal({
                                id: selectedProductData.material_id,
                                product_id: selectedProductData.product_id,
                                item_name: selectedProductData.material_item_name || selectedProductData.name,
                                quantity: selectedProductData.planned,
                                unit: selectedProductData.material_unit || selectedProductData.unit,
                                unit_cost: selectedProductData.material_unit_cost,
                                source: selectedProductData.material_source || 'warehouse',
                                shop_name: selectedProductData.material_shop_name,
                                notes: selectedProductData.material_notes
                            })" class="btn-primary text-xs shadow-xs">
                                Edit Allocation
                            </button>
                        </template>
                        @endif
                        <button type="button" @click="productDetailsModalOpen = false" class="btn-secondary text-xs">Close</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Material Line Item Modal (Admin / Office Only) --}}
        @if(auth()->user()->isOffice())
        <div x-show="editMaterialModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="editMaterialModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-base">Update Product / BOM Allocation</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Admin control to update product scope, quantity, and sourcing.</p>
                    </div>
                    <x-close-button @click="editMaterialModalOpen = false" />
                </div>

                <form method="POST" :action="editMaterialData.action_url" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_method" :value="editMaterialData.id ? 'PUT' : 'POST'">

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold uppercase text-slate-500">Catalog Product (Optional)</label>
                            <button type="button" 
                                    onclick="window.openQuickAddProductModal({ targetSelectId: 'edit-material-prod-select' })"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition cursor-pointer"
                                    title="Add new product to Catalog">
                                <span>Add New Product</span>
                            </button>
                        </div>
                        <select id="edit-material-prod-select" name="product_id" x-model="editMaterialData.product_id" 
                                @change="if ($event.target.value) { const opt = $event.target.selectedOptions[0]; editMaterialData.item_name = opt.dataset.name; editMaterialData.unit = opt.dataset.unit || editMaterialData.unit; }"
                                class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            <option value="">-- Custom Non-Catalog Item --</option>
                            @foreach($availableProducts as $prod)
                                <option value="{{ $prod->id }}" data-name="{{ $prod->name }}" data-unit="{{ $prod->unit }}">
                                    [{{ $prod->sku }}] {{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Item Description / Name *</label>
                        <input type="text" name="item_name" x-model="editMaterialData.item_name" required placeholder="e.g. 4TB Surveillance HDD" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Planned Quantity *</label>
                            <input type="number" step="any" min="0.01" name="quantity" x-model="editMaterialData.quantity" required placeholder="1" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold font-mono text-blue-600 dark:text-blue-400">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Unit *</label>
                            <select name="unit" x-model="editMaterialData.unit" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                <option value="meters">meters (mtr)</option>
                                <option value="nos">nos (units)</option>
                                <option value="box">box</option>
                                <option value="roll">roll</option>
                                <option value="pkt">pkt</option>
                                <option value="feet">feet</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Est. Unit Cost (₹)</label>
                            <input type="number" step="any" min="0" name="unit_cost" x-model="editMaterialData.unit_cost" placeholder="0.00" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Sourcing Channel *</label>
                            <select name="source" x-model="editMaterialData.source" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                <option value="warehouse">Warehouse Dispatch</option>
                                <option value="local_purchase">Direct Local Purchase</option>
                                <option value="company_stock">Company Stock</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Shop / Vendor Name (if local purchase)</label>
                        <input type="text" name="shop_name" x-model="editMaterialData.shop_name" placeholder="Vendor / Hardware shop name" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Notes / Location Tag</label>
                        <input type="text" name="notes" x-model="editMaterialData.notes" placeholder="e.g. Ground floor rack" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="editMaterialModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Update BOM</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- Give material to the site / return it to the storeroom --}}
        @if(auth()->user()->isOffice())
        <div x-show="issueModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="issueModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[90vh] overflow-y-auto"
                 x-data="{
                     batchItems: [],
                     singleQty: {{ json_encode(old('quantity', '')) }},
                     init() {
                         this.$watch('issueModalOpen', (isOpen) => {
                             if (isOpen) {
                                 this.batchItems = [];
                                 this.singleQty = '';
                             }
                         });
                     },
                     addFromDropdown() {
                         const sel = document.getElementById('issue-product-id');
                         const pid = sel ? String(sel.value || '') : (this.issueProductId ? String(this.issueProductId) : '');
                         const qty = parseInt(this.singleQty, 10) || 1;
                         if (!pid) return;
                         const opt = sel ? sel.querySelector(`option[value='${pid}']`) : null;
                         const label = opt ? opt.textContent.trim() : ('Product #' + pid);
                         const existing = this.batchItems.find(i => String(i.product_id) === pid);
                         if (existing) {
                             existing.quantity = (parseInt(existing.quantity, 10) || 0) + qty;
                         } else {
                             this.batchItems.push({ product_id: pid, label: label, quantity: qty });
                         }
                         this.singleQty = '';
                         if (sel) {
                             sel.value = '';
                             sel.dispatchEvent(new Event('change'));
                         }
                         this.issueProductId = '';
                     },
                     toggleAssigned(pid, label, defaultQty, checked) {
                         pid = String(pid);
                         if (checked) {
                             if (!this.batchItems.find(i => String(i.product_id) === pid)) {
                                 this.batchItems.push({ product_id: pid, label: label, quantity: Math.max(1, Math.round(defaultQty || 1)) });
                             }
                         } else {
                             this.batchItems = this.batchItems.filter(i => String(i.product_id) !== pid);
                         }
                     },
                     isAssignedSelected(pid) {
                         return this.batchItems.some(i => String(i.product_id) === String(pid));
                     },
                     removeBatchItem(idx) {
                         this.batchItems.splice(idx, 1);
                     },
                     prepareSubmit(e) {
                         const sel = document.getElementById('issue-product-id');
                         const pid = sel ? String(sel.value || '') : (this.issueProductId ? String(this.issueProductId) : '');
                         const qty = parseInt(this.singleQty, 10);
                         // If user used batchItems AND also has a different product in dropdown, add it cleanly on nextTick
                         if (this.batchItems.length > 0) {
                             if (pid && qty > 0 && !this.batchItems.some(i => String(i.product_id) === pid)) {
                                 e.preventDefault();
                                 this.addFromDropdown();
                                 this.$nextTick(() => e.target.submit());
                             }
                             return;
                         }
                         // Single-item submission (via direct product_id + quantity inputs)
                         if (!pid || !(qty > 0)) {
                             e.preventDefault();
                             alert('Please select at least one product and quantity.');
                         }
                     }
                 }">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base" x-text="issueType === 'return' ? 'Return material to the storeroom' : 'Give material to the site'"></h3>
                    <x-close-button @click="issueModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.material-issues.store', $project) }}" @submit="prepareSubmit($event)" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" :value="issueType">

                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Direction">
                        <button type="button" role="radio" :aria-checked="issueType === 'issue'" @click="if (issueType !== 'issue') { issueType = 'issue'; batchItems = []; }"
                                class="btn-md px-3 py-2 rounded-lg border text-xs font-semibold"
                                :class="issueType === 'issue' ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'">
                            Give to site
                        </button>
                        <button type="button" role="radio" :aria-checked="issueType === 'return'" @click="if (issueType !== 'return') { issueType = 'return'; batchItems = []; }"
                                class="btn-md px-3 py-2 rounded-lg border text-xs font-semibold"
                                :class="issueType === 'return' ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'">
                            Return to storeroom
                        </button>
                    </div>

                    {{-- 1. Project Assigned Materials (Quick Multi-Select for Give to site & Return to storeroom) --}}
                    @if($assignedProducts->isNotEmpty())
                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/40 dark:bg-emerald-950/20 p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300"
                                      x-text="issueType === 'return' ? 'Project Assigned / On-Site Materials ({{ $assignedProducts->count() }})' : 'Project Assigned Materials ({{ $assignedProducts->count() }})'">
                                </span>
                                <span class="text-[11px] text-slate-500">Click to select multiple</span>
                            </div>
                            <div class="max-h-44 overflow-y-auto space-y-1.5 pr-1">
                                @foreach($assignedProducts as $prod)
                                    @php
                                        $mInfo = $assignedMaterialMap[$prod->id] ?? ['qty' => 1, 'unit' => $prod->unit];
                                        $assignedQty = (float) ($mInfo['qty'] ?? 0);
                                        $ledgerRow = $siteLedgerByProduct->get($prod->id);
                                        $givenQty = max(0.0, (float) ($ledgerRow['issued'] ?? 0) - (float) ($ledgerRow['returned'] ?? 0));
                                        $usedQty = (float) ($ledgerRow['used'] ?? 0);
                                        $onSiteQty = max(0.0, (float) ($ledgerRow['balance'] ?? ($siteBalanceByProduct[$prod->id] ?? 0)));
                                        $remToGive = max(0.0, $assignedQty - $givenQty);
                                        $issueDefaultQty = $remToGive > 0 ? $remToGive : max(1.0, $assignedQty);
                                        $assignedLabel = "[{$prod->sku}] {$prod->name}";
                                        $fmtNum = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
                                    @endphp
                                    <label class="block rounded-lg border {{ $givenQty > 0 ? 'border-emerald-300/80 dark:border-emerald-800/70' : 'border-slate-200/80 dark:border-slate-700' }} bg-white dark:bg-slate-900 px-2.5 py-2 text-xs cursor-pointer hover:border-emerald-500">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox"
                                                       :checked="isAssignedSelected({{ $prod->id }})"
                                                       @change="toggleAssigned({{ $prod->id }}, {{ json_encode($assignedLabel) }}, issueType === 'return' ? {{ max(1, $onSiteQty) }} : {{ $issueDefaultQty }}, $event.target.checked)"
                                                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                <span class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ $assignedLabel }}</span>
                                            </span>
                                            @if($givenQty > 0)
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold {{ ($assignedQty > 0 && $givenQty >= $assignedQty) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                                    Given: {{ $fmtNum($givenQty) }}{{ $assignedQty > 0 ? ' / ' . $fmtNum($assignedQty) : '' }} {{ $mInfo['unit'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-1 pl-6 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                            <template x-if="issueType === 'return'">
                                                <span>Given: {{ $fmtNum($givenQty) }} {{ $mInfo['unit'] }} &middot; Used: {{ $fmtNum($usedQty) }} {{ $mInfo['unit'] }} &middot; On Site: {{ $fmtNum($onSiteQty) }} {{ $mInfo['unit'] }}</span>
                                            </template>
                                            <template x-if="issueType !== 'return'">
                                                <span>Assigned: {{ $fmtNum($assignedQty) }} {{ $mInfo['unit'] }} &middot; Given: {{ $fmtNum($givenQty) }} {{ $mInfo['unit'] }} &middot; Stock: {{ (int) $prod->stock_quantity }}</span>
                                            </template>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 2. All Products Dropdown + Quantity + Add Item --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="issue-product-id" class="block text-xs font-bold uppercase text-slate-500">Product (Assigned &amp; All Products) *</label>
                            <button type="button" 
                                    onclick="window.openQuickAddProductModal({ targetSelectId: 'issue-product-id' })"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition cursor-pointer"
                                    title="Add new product to Catalog">
                                <span>Add New Product</span>
                            </button>
                        </div>
                        <select id="issue-product-id" :name="batchItems.length === 0 ? 'product_id' : ''" x-model="issueProductId" :required="batchItems.length === 0" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            <option value="">-- Choose a product --</option>
                            @if($assignedProducts->isNotEmpty())
                                <optgroup label="Project Assigned Materials">
                                    @foreach($assignedProducts as $prod)
                                        @php $mInfo = $assignedMaterialMap[$prod->id] ?? ['qty' => 0, 'unit' => $prod->unit]; @endphp
                                        <option value="{{ $prod->id }}">[{{ $prod->sku }}] {{ $prod->name }} (Assigned: {{ rtrim(rtrim(number_format($mInfo['qty'], 2, '.', ''), '0'), '.') }} {{ $mInfo['unit'] }}) [Stock: {{ (int) $prod->stock_quantity }}]</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="All Products">
                                @foreach($availableProducts as $prod)
                                    <option value="{{ $prod->id }}">[{{ $prod->sku }}] {{ $prod->name }} [Stock: {{ (int) $prod->stock_quantity }}]</option>
                                @endforeach
                            </optgroup>
                        </select>
                        <p x-show="issueProductId" x-text="issueHint()" class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"></p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 items-end">
                        <div>
                            <label for="issue-quantity" class="block text-xs font-bold uppercase text-slate-500 mb-1">Quantity *</label>
                            <input id="issue-quantity" :name="batchItems.length === 0 ? 'quantity' : ''" type="number" step="1" min="1" x-model="singleQty" :required="batchItems.length === 0" placeholder="e.g. 5" class="w-full h-10 px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold font-mono">
                        </div>
                        <div class="order-3 sm:order-2 col-span-2 sm:col-span-1">
                            <button type="button" @click="addFromDropdown()" class="btn-secondary w-full h-10 min-h-[40px] px-3 text-xs font-semibold inline-flex items-center justify-center gap-1.5 rounded-xl whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                <span>Add Item</span>
                            </button>
                        </div>
                        <div class="order-2 sm:order-3">
                            <label for="issue-date" class="block text-xs font-bold uppercase text-slate-500 mb-1">Date *</label>
                            <input id="issue-date" type="date" name="issued_on" required value="{{ old('issued_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="w-full h-10 px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                        </div>
                    </div>

                    {{-- Selected Multiple Items Queue --}}
                    <div x-show="batchItems.length > 0" x-cloak class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/60 p-3 space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span>Selected Items (<span x-text="batchItems.length"></span>)</span>
                            <button type="button" @click="batchItems = []" class="text-rose-600 hover:underline font-semibold cursor-pointer">Clear All</button>
                        </div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto">
                            <template x-for="(bItem, idx) in batchItems" :key="bItem.product_id">
                                <div class="flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs">
                                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="bItem.product_id">
                                    <span class="flex-1 truncate font-semibold text-slate-800 dark:text-slate-100" x-text="bItem.label"></span>
                                    <input type="number" min="1" step="1" :name="`items[${idx}][quantity]`" x-model.number="bItem.quantity" required
                                           class="w-16 px-2 py-1 text-xs font-mono font-bold text-center rounded border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900">
                                    <button type="button" @click="removeBatchItem(idx)" class="text-rose-600 hover:text-rose-800 font-bold px-1.5 cursor-pointer" title="Remove">&times;</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label for="issue-handled-by" class="block text-xs font-bold uppercase text-slate-500 mb-1" x-text="issueType === 'return' ? 'Brought back by' : 'Given to'"></label>
                        <select id="issue-handled-by" name="handled_by" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            <option value="">-- Not recorded --</option>
                            @if($workers->isNotEmpty())
                                <optgroup label="Workers">
                                    @foreach($workers as $w)
                                        <option value="worker:{{ $w->id }}" @selected(old('handled_by') === 'worker:' . $w->id)>{{ $w->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="Staff and technicians">
                                @foreach($technicians as $t)
                                    <option value="user:{{ $t->id }}" @selected(old('handled_by') === 'user:' . $t->id)>{{ $t->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div>
                        <label for="issue-drum" class="block text-xs font-bold uppercase text-slate-500 mb-1">Drum / batch no.</label>
                        <input id="issue-drum" type="text" name="drum_or_batch_no" maxlength="100" value="{{ old('drum_or_batch_no') }}" placeholder="e.g. D-0425" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                    </div>

                    <div>
                        <label for="issue-notes" class="block text-xs font-bold uppercase text-slate-500 mb-1">Notes</label>
                        <input id="issue-notes" type="text" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="e.g. For Block A cabling" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div x-show="issueType === 'issue'" class="flex items-center gap-2 rounded-lg border border-amber-200 dark:border-amber-900/60 bg-amber-50/50 dark:bg-amber-950/20 px-3 py-2">
                        <input id="issue-emergency" type="checkbox" name="emergency" value="1" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                        <label for="issue-emergency" class="text-xs font-semibold text-amber-800 dark:text-amber-300 cursor-pointer">
                            Emergency Work (allow issuing even if storeroom stock drops to 0)
                        </label>
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="issueType === 'return' ? 'Adds the quantity back to the storeroom stock.' : 'Takes the quantity out of the storeroom stock. Usage logged later for this product is not taken out again.'"></p>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="issueModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md" x-text="issueType === 'return' ? 'Return to storeroom' : 'Give to site'"></button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- Log Material & Cable Consumption Modal --}}
        <div x-show="consumeModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
            <div @click.away="consumeModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-t-2xl sm:rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col max-h-[92vh] sm:max-h-[90vh] overflow-hidden my-0 sm:my-auto">
                <div class="px-4 sm:px-6 pt-4 sm:pt-5 pb-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0 gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate">
                            Log Material / Cable Used
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1 sm:line-clamp-none">Record actual meters laid or hardware installed for a specific task</p>
                    </div>
                    <x-close-button @click="consumeModalOpen = false" class="shrink-0" />
                </div>

                {{-- Two-Step Navigation Tabs --}}
                <div class="px-4 sm:px-6 py-2 bg-slate-50/80 dark:bg-slate-900/60 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2 shrink-0">
                    <button type="button" @click="consumeStep = 1" 
                            class="flex-1 flex items-center justify-center gap-1.5 sm:gap-2 py-1.5 px-2 sm:px-3 rounded-xl text-xs font-semibold transition border cursor-pointer"
                            :class="consumeStep === 1 
                                ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 border-blue-200 dark:border-blue-700 shadow-xs ring-1 ring-blue-500/20' 
                                : 'text-slate-500 dark:text-slate-400 border-transparent hover:bg-slate-100 dark:hover:bg-slate-800/60'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0"
                              :class="consumeStep === 1 ? 'bg-blue-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'">
                            1
                        </span>
                        <span class="truncate">
                            <span class="sm:hidden">1. Task &amp; Material</span>
                            <span class="hidden sm:inline">Step 1: Task &amp; Material</span>
                        </span>
                    </button>

                    <div class="w-2 sm:w-3 h-px bg-slate-200 dark:bg-slate-700 shrink-0"></div>

                    <button type="button" @click="nextConsumeStep()" 
                            class="flex-1 flex items-center justify-center gap-1.5 sm:gap-2 py-1.5 px-2 sm:px-3 rounded-xl text-xs font-semibold transition border cursor-pointer"
                            :class="consumeStep === 2 
                                ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 border-blue-200 dark:border-blue-700 shadow-xs ring-1 ring-blue-500/20' 
                                : 'text-slate-500 dark:text-slate-400 border-transparent hover:bg-slate-100 dark:hover:bg-slate-800/60'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0"
                              :class="consumeStep === 2 ? 'bg-blue-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'">
                            2
                        </span>
                        <span class="truncate">
                            <span class="sm:hidden">2. Notes &amp; Stock</span>
                            <span class="hidden sm:inline">Step 2: Notes &amp; Stock</span>
                        </span>
                    </button>
                </div>

                <form method="POST" action="{{ route('projects.material-consumptions.store', $project) }}" class="flex flex-col flex-1 overflow-hidden m-0">
                    @csrf
                    <input type="hidden" name="redirect_tab" :value="currentTab === 'tasks' ? 'tasks' : 'materials'">

                    <div class="p-4 sm:p-6 overflow-y-auto space-y-4 flex-1">
                        {{-- Step 1 Error Alert --}}
                        <div x-show="consumeStep1Error" x-text="consumeStep1Error" class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-medium"></div>

                        {{-- STEP 1: Task & Material Information --}}
                        <div x-show="consumeStep === 1" class="space-y-4">
                            {{-- Target Task --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Associated Project Task *</label>
                                    <button type="button" 
                                            @click="consumeModalOpen = false; taskModalOpen = true" 
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 cursor-pointer">
                                        <span>Add New Task</span>
                                    </button>
                                </div>

                                @if($project->tasks->isEmpty())
                                    <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs space-y-2">
                                        <div class="flex items-center gap-1.5 font-bold">
                                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            <span>No project tasks exist yet!</span>
                                        </div>
                                        <p class="text-[11px] leading-relaxed">
                                            Materials and cable meters must be allocated against a specific project milestone or task.
                                        </p>
                                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1 w-full">
                                            <button type="button" 
                                                    @click="consumeModalOpen = false; taskModalOpen = true" 
                                                    class="btn-md px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1 cursor-pointer w-full sm:w-auto">
                                                <span>Create First Task</span>
                                            </button>
                                            <button type="button" 
                                                    @click="consumeModalOpen = false; templateModalOpen = true" 
                                                    class="btn-md px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition cursor-pointer w-full sm:w-auto text-center justify-center">
                                                Apply Workflow Template
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <select aria-label="Task the material was used for" name="project_task_id" x-model="consumeTaskId" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none font-semibold text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                        <option value="">-- Select Project Task --</option>
                                        @foreach($project->tasks as $tItem)
                                            <option value="{{ $tItem->id }}">
                                                [{{ $tItem->phase_name }}] {{ $tItem->title }} ({{ ucfirst($tItem->status) }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            {{-- BOM Item Link (Optional) --}}
                            @if($physicalMaterials->isNotEmpty())
                            <div>
                                <label for="f-project-material-id" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Link to Planned BOM Item (Optional)</label>
                                <select id="f-project-material-id" name="project_material_id" x-model="consumeMaterialId" @change="onBomSelectChange($event)" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                    <option value="" data-item-name="" data-unit="meters" data-product-id="">-- Direct Entry / Unplanned Item --</option>
                                    @foreach($physicalMaterials as $bItem)
                                        <option value="{{ $bItem->id }}" data-item-name="{{ $bItem->item_name }}" data-unit="{{ $bItem->unit }}" data-product-id="{{ $bItem->product_id }}">
                                            {{ $bItem->item_name }} (Allocated: {{ $bItem->quantity }} {{ $bItem->unit }} &bull; Remaining: {{ $bItem->remaining_quantity }} {{ $bItem->unit }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @endif

                            {{-- Item Description --}}
                            <div>
                                <label for="f-item-name" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Material / Cable Description *</label>
                                <input id="f-item-name" type="text" name="item_name" x-model="consumeItemName" placeholder="e.g. D-Link Cat6 UTP Solid Cable" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium">
                            </div>

                            {{-- Quantity and Unit --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="f-quantity-used" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Quantity Used *</label>
                                    <input id="f-quantity-used" type="number" step="any" min="0.01" name="quantity_used" x-model="consumeQty" placeholder="e.g. 125" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold font-mono text-indigo-600 dark:text-indigo-400">
                                </div>
                                <div>
                                    <label for="f-unit" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Unit of Measure *</label>
                                    <select id="f-unit" name="unit" x-model="consumeUnit" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                        <option value="meters">meters (mtr)</option>
                                        <option value="nos">nos (units)</option>
                                        <option value="rolls">rolls</option>
                                        <option value="coils">coils</option>
                                        <option value="box">box</option>
                                        <option value="pkt">pkt</option>
                                        <option value="feet">feet</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- STEP 2: Execution Notes, Reel & Warehouse Stock --}}
                        <div x-show="consumeStep === 2" class="space-y-4">
                            {{-- Execution Notes / Location (Prominent & Clear) --}}
                            <div>
                                <label for="f-notes-2" class="block text-xs font-bold uppercase text-slate-700 dark:text-slate-300 mb-1 flex items-center justify-between">
                                    <span>Execution Notes / Location</span>
                                    <span class="text-[11px] font-normal text-slate-400">(Where installed / cable routing)</span>
                                </label>
                                <textarea id="f-notes-2" name="notes" x-model="consumeNotes" rows="3" placeholder="e.g. Pulled from server rack on 1st floor to Reception desk and front gate camera." class="w-full px-3.5 py-2.5 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 resize-none"></textarea>
                            </div>

                            {{-- Wastage & Drum / Reel # --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="f-wastage-quantity" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Scrap / Cut Wastage</label>
                                    <input id="f-wastage-quantity" type="number" step="any" min="0" name="wastage_quantity" x-model="consumeWastage" placeholder="0" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                                </div>
                                <div>
                                    <label for="f-drum-or-batch-no" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Cable Drum / Reel #</label>
                                    <input id="f-drum-or-batch-no" type="text" name="drum_or_batch_no" x-model="consumeDrumNo" placeholder="e.g. Drum #2 (140m-265m)" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-mono">
                                </div>
                            </div>

                            {{-- Warehouse Catalog Item Link & Stock Deduction --}}
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300">Warehouse Inventory Integration</label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-slate-600 dark:text-slate-400">
                                        <input type="checkbox" name="deduct_from_stock" value="1" x-model="consumeDeductStock" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span>Auto-deduct stock</span>
                                    </label>
                                </div>
                                <select aria-label="Product" name="product_id" x-model="consumeProductId" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                                    <option value="">-- Match Catalog Product (Optional) --</option>
                                    @if($assignedProducts->isNotEmpty())
                                        <optgroup label="Project Assigned Materials">
                                            @foreach($assignedProducts as $pItem)
                                                @php $cInfo = $assignedMaterialMap[$pItem->id] ?? ['qty' => 0, 'unit' => $pItem->unit]; @endphp
                                                <option value="{{ $pItem->id }}">
                                                    [{{ $pItem->sku }}] {{ $pItem->name }} (Assigned: {{ rtrim(rtrim(number_format($cInfo['qty'], 2, '.', ''), '0'), '.') }} {{ $cInfo['unit'] }}) [Stock: {{ (int) $pItem->stock_quantity }}]
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    <optgroup label="All Products">
                                        @foreach($availableProducts as $pItem)
                                            <option value="{{ $pItem->id }}">
                                                [{{ $pItem->sku }}] {{ $pItem->name }} [Stock: {{ (int) $pItem->stock_quantity }}]
                                            </option>
                                        @endforeach
                                    </optgroup>
                                </select>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">A product already given to this site is not taken from the storeroom again.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Sticky Modal Footer with Step Navigation Buttons --}}
                    <div class="px-4 sm:px-6 py-3.5 bg-slate-50 dark:bg-slate-900/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                        <div x-show="consumeStep === 1" class="w-full flex items-center gap-2">
                            <button type="button" @click="consumeModalOpen = false" class="btn-secondary text-xs flex-1 sm:flex-initial sm:w-auto justify-center">
                                Cancel
                            </button>
                            <button type="button" @click="nextConsumeStep()" class="btn-primary text-xs shadow-md inline-flex items-center justify-center gap-1.5 cursor-pointer flex-1 sm:flex-initial sm:w-auto">
                                <span class="sm:hidden">Next: Notes</span>
                                <span class="hidden sm:inline">Next: Notes &amp; Stock</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>

                        <div x-show="consumeStep === 2" class="w-full flex items-center gap-2">
                            <button type="button" @click="consumeStep = 1" class="btn-secondary text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer flex-1 sm:flex-initial sm:w-auto">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span class="sm:hidden">Back</span>
                                <span class="hidden sm:inline">Back to Step 1</span>
                            </button>
                            <button type="submit" class="btn-primary text-xs shadow-md inline-flex items-center justify-center gap-1.5 cursor-pointer flex-1 sm:flex-initial sm:w-auto">
                                <span><svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span>
                                <span class="sm:hidden">Save Log</span>
                                <span class="hidden sm:inline">Record Consumption</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Upload Document / Delivery Challan Modal --}}
        <div x-show="documentModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
            <div @click.away="documentModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-t-2xl sm:rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[92vh] sm:max-h-[90vh] overflow-y-auto my-0 sm:my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 gap-2">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate">Upload Document / Delivery Challan</h3>
                    <x-close-button @click="documentModalOpen = false" class="shrink-0" />
                </div>

                <form method="POST" action="{{ route('projects.documents.store', $project) }}" enctype="multipart/form-data" class="space-y-4"
                      x-data="{ docType: 'delivery_challan' }">
                    @csrf
                    <div>
                        <label for="f-document-type" class="block text-xs font-bold uppercase text-slate-500 mb-1">Document Type *</label>
                        <select id="f-document-type" name="document_type" x-model="docType" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                            <option value="delivery_challan">Delivery Challan (DC)</option>
                            <option value="purchase_order">Customer Purchase Order (PO)</option>
                            <option value="site_drawing">Site Blueprint / Wiring Drawing</option>
                            <option value="completion_signoff">Completion Sign-off Sheet</option>
                            <option value="invoice">Customer Invoice</option>
                            <option value="other">Other Document</option>
                        </select>
                    </div>

                    <div>
                        <label for="f-title" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Document Title <span class="text-slate-400 font-normal lowercase">(optional)</span>
                        </label>
                        <input id="f-title" type="text" 
                               name="title" 
                               placeholder="e.g. Delivery Challan (Optional - will default to DC Number or File Name)" 
                               class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    </div>

                    <div x-show="docType === 'delivery_challan'" class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-dc-number" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                DC Number <span class="text-rose-500 font-bold">*</span>
                            </label>
                            <input id="f-dc-number" type="text" 
                                   name="dc_number" 
                                   :required="docType === 'delivery_challan'" 
                                   placeholder="DC-2026-0042" 
                                   class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl font-mono font-bold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="f-dc-date" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">DC Date</label>
                            <input id="f-dc-date" type="date" 
                                   name="dc_date" 
                                   value="{{ now()->toDateString() }}" 
                                   class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                        </div>
                    </div>

                    <div x-show="docType === 'delivery_challan'">
                        <label for="f-items-summary" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Items Summary in Challan</label>
                        <textarea id="f-items-summary" name="items_summary" rows="2" placeholder="e.g. 4x Dome Camera, 1x NVR, 150m CAT6 Cable" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"></textarea>
                    </div>

                    <div>
                        <label for="f-file" class="block text-xs font-bold uppercase text-slate-500 mb-1">Attach File (PDF, photo, Word or Excel, up to 20MB) *</label>
                        <input id="f-file" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="documentModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Upload Document</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- In-Page Document & Delivery Challan Preview Modal --}}
        <div x-show="previewModalOpen"
             x-cloak
             @keydown.escape.window="previewModalOpen = false; previewUrl = ''"
             class="fixed inset-0 z-[60] flex items-center justify-center p-2 sm:p-4 bg-slate-900/75 backdrop-blur-xs">
            <div @click.away="previewModalOpen = false; previewUrl = ''"
                 style="width: 96vw; max-width: 1280px; height: 92vh; max-height: 92vh;"
                 class="bg-white dark:bg-[#0f172a] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0" style="height: 54px;">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate" x-text="previewTitle"></h3>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="previewUrl" download
                           class="px-3 py-1.5 rounded-lg text-xs font-bold text-white transition"
                           style="background-color: var(--crm-accent, #2563eb) !important; color: #ffffff !important;">
                            Download PDF
                        </a>
                        <button type="button"
                                @click="previewModalOpen = false; previewUrl = ''"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                            Close
                        </button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-100 dark:bg-slate-950 overflow-hidden" style="height: calc(92vh - 54px); min-height: 0;">
                    <iframe x-show="previewUrl" :src="previewUrl" style="width: 100%; height: 100%; border: 0;" title="Document Preview"></iframe>
                </div>
            </div>
        </div>

        {{-- Log Daily Work Day Modal --}}
        <div x-show="workDayModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
            <div @click.away="workDayModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col max-h-[90vh] overflow-hidden my-auto"
                 x-data="{
                     workersList: {{ $workers->toJson() }},
                     rows: [
                         { worker_id: '', attendance_type: 'full_day', daily_rate: 0, cabling_metres: 0, extra_amount: 0, extra_description: '', row_total: 0 }
                     ],
                     showNewWorkerModal: false,
                     newWorkerName: '',
                     newWorkerPhone: '',
                     newWorkerDailyRate: '750',
                     newWorkerNotes: '',
                     newWorkerSaving: false,
                     newWorkerError: '',
                     newWorkerSuccess: '',
                     targetRowIndexForNewWorker: null,
                     
                     openNewWorkerModal(targetIdx = null) {
                         this.targetRowIndexForNewWorker = targetIdx;
                         this.newWorkerName = '';
                         this.newWorkerPhone = '';
                         this.newWorkerDailyRate = '750';
                         this.newWorkerNotes = '';
                         this.newWorkerError = '';
                         this.newWorkerSuccess = '';
                         this.showNewWorkerModal = true;
                     },

                     async saveNewWorker() {
                         if (!this.newWorkerName || !this.newWorkerName.trim()) {
                             this.newWorkerError = 'Please enter the worker full name.';
                             return;
                         }
                         if (!this.newWorkerDailyRate || parseFloat(this.newWorkerDailyRate) <= 0) {
                             this.newWorkerError = 'Please enter a valid daily wage rate.';
                             return;
                         }
                         this.newWorkerSaving = true;
                         this.newWorkerError = '';
                         try {
                             const res = await fetch('{{ route('workers.store') }}', {
                                 method: 'POST',
                                 headers: {
                                     'Content-Type': 'application/json',
                                     'Accept': 'application/json',
                                     'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                 },
                                 body: JSON.stringify({
                                     name: this.newWorkerName.trim(),
                                     phone: this.newWorkerPhone ? this.newWorkerPhone.trim() : null,
                                     daily_rate: parseFloat(this.newWorkerDailyRate),
                                     notes: this.newWorkerNotes ? this.newWorkerNotes.trim() : null,
                                     is_active: 1
                                 })
                             });
                             const data = await res.json();
                             if (!res.ok || !data.success) {
                                 throw new Error(data.message || 'Failed to save worker.');
                             }
                             
                             this.workersList.push(data.worker);
                             
                             if (this.targetRowIndexForNewWorker !== null && this.rows[this.targetRowIndexForNewWorker]) {
                                 this.rows[this.targetRowIndexForNewWorker].worker_id = data.worker.id;
                                 this.updateRate(this.rows[this.targetRowIndexForNewWorker]);
                             } else {
                                 if (this.rows.length === 1 && !this.rows[0].worker_id) {
                                     this.rows[0].worker_id = data.worker.id;
                                     this.updateRate(this.rows[0]);
                                 } else {
                                     this.rows.push({
                                         worker_id: data.worker.id,
                                         attendance_type: 'full_day',
                                         daily_rate: parseFloat(data.worker.daily_rate),
                                         cabling_metres: 0,
                                         extra_amount: 0,
                                         extra_description: '',
                                         row_total: parseFloat(data.worker.daily_rate)
                                     });
                                 }
                             }
                             
                             this.newWorkerSuccess = `Worker '${data.worker.name}' (₹${data.worker.daily_rate}/day) registered successfully!`;
                             setTimeout(() => {
                                 this.showNewWorkerModal = false;
                                 this.newWorkerSuccess = '';
                             }, 1000);
                         } catch (err) {
                             this.newWorkerError = err.message || 'Error creating worker.';
                         } finally {
                             this.newWorkerSaving = false;
                         }
                     },

                     addRow() {
                         this.rows.push({ worker_id: '', attendance_type: 'full_day', daily_rate: 0, cabling_metres: 0, extra_amount: 0, extra_description: '', row_total: 0 });
                     },
                     removeRow(i) {
                         if (this.rows.length > 1) {
                             this.rows.splice(i, 1);
                         }
                     },
                     updateRate(row) {
                         const found = this.workersList.find(w => w.id == row.worker_id);
                         if (found) {
                             row.daily_rate = parseFloat(found.daily_rate) || 0;
                             this.calcRow(row);
                         }
                     },
                     calcRow(row) {
                         const base = (row.attendance_type === 'half_day') ? (row.daily_rate / 2) : row.daily_rate;
                         const cabling = (parseFloat(row.cabling_metres) || 0) * {{ (float) ($project->per_metre_rate ?? 8.0) }};
                         const extra = parseFloat(row.extra_amount) || 0;
                         row.row_total = base + cabling + extra;
                     },
                     get totalManDays() {
                         return this.rows.reduce((sum, r) => sum + (r.worker_id ? (r.attendance_type === 'half_day' ? 0.5 : 1.0) : 0), 0);
                     },
                     get totalCablingMtrs() {
                         return this.rows.reduce((sum, r) => sum + (parseFloat(r.cabling_metres) || 0), 0);
                     },
                     get totalWagePayout() {
                         return this.rows.reduce((sum, r) => sum + (r.row_total || 0), 0);
                     }
                 }">
                
                {{-- Sticky Modal Header --}}
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0 bg-white dark:bg-[#0f172a]">
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">Log Daily Labor Shift &amp; Wages</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Worker attendance &amp; cabling incentives (₹{{ number_format((float)($project->per_metre_rate ?? 8.0), 2) }}/m)</p>
                    </div>
                    <x-close-button @click="workDayModalOpen = false" />
                </div>

                {{-- Scrollable Form Body --}}
                <form method="POST" action="{{ route('projects.work-days.store', $project) }}" class="flex flex-col flex-1 overflow-hidden m-0" x-data="formSteps">
                    @csrf
                    <div class="px-5 pt-4 shrink-0">
                        <x-form-stepper :steps="['Shift', 'Workers & wages']" />
                    </div>

                    <div class="p-5 overflow-y-auto space-y-4 flex-1">
                        
                        {{-- Shift Date & General Notes (Compact) --}}
                        <div data-step x-show="step === 1" class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                            <div class="sm:col-span-1">
                                <label for="f-work-date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Shift Date *</label>
                                <input id="f-work-date" type="date" name="work_date" value="{{ now()->toDateString() }}" required class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg outline-none font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="f-notes-3" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">General Shift Notes</label>
                                <input id="f-notes-3" type="text" name="notes" placeholder="e.g. Ground floor cabling &amp; camera mounting" class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            </div>
                        </div>

                        <div data-step x-show="step === 2" x-cloak class="space-y-4">
                            {{-- Quick Register New Worker Drawer --}}
                            <div x-show="showNewWorkerModal" x-transition class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/80 space-y-3">
                                <div class="flex items-center justify-between pb-1.5 border-b border-blue-200/60 dark:border-blue-800/60">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-4 h-4 rounded-full bg-blue-600 text-white flex items-center justify-center text-[11px] font-bold">+</span>
                                        <h4 class="text-xs font-bold text-blue-950 dark:text-blue-200 uppercase tracking-wide">Register New Daily Worker</h4>
                                    </div>
                                    <button type="button" @click="showNewWorkerModal = false" class="text-slate-400 hover:text-slate-600 text-xs font-bold">&times; Close</button>
                                </div>

                                <div x-show="newWorkerError" x-text="newWorkerError" class="p-2 rounded-lg bg-rose-100 text-rose-800 border border-rose-300 text-xs"></div>
                                <div x-show="newWorkerSuccess" x-text="newWorkerSuccess" class="p-2 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs"></div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Full Name *</label>
                                        <input aria-label="Worker name" type="text" x-model="newWorkerName" placeholder="e.g. Ramesh Kumar" class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg outline-none font-semibold text-slate-900 dark:text-white">
                                    </div>
                                    @if(auth()->user()->isAdmin())
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Daily Wage Rate (₹) *</label>
                                        <div class="flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 overflow-hidden">
                                            <span class="px-2.5 py-1.5 text-xs font-bold text-slate-500 bg-slate-100 dark:bg-slate-800 border-r border-slate-300 dark:border-slate-700 select-none">₹</span>
                                            <input aria-label="Daily rate" type="number" step="10" min="0" x-model="newWorkerDailyRate" placeholder="750" class="w-full px-2 py-1.5 text-xs bg-transparent outline-none font-mono font-bold text-blue-600 dark:text-blue-400">
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Phone Number</label>
                                        <input aria-label="Worker phone" type="text" x-model="newWorkerPhone" placeholder="e.g. 9876543210" class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg outline-none font-mono text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Role / Notes</label>
                                        <input aria-label="Worker notes" type="text" x-model="newWorkerNotes" placeholder="e.g. Cable puller" class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg outline-none text-slate-900 dark:text-white">
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-1">
                                    <button type="button" @click="showNewWorkerModal = false" class="px-2.5 py-1 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        Cancel
                                    </button>
                                    <button type="button" @click="saveNewWorker()" :disabled="newWorkerSaving" class="px-3 py-1 text-xs font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white shadow-xs inline-flex items-center gap-1 cursor-pointer disabled:opacity-50">
                                        <span x-show="newWorkerSaving">Saving...</span>
                                        <span x-show="!newWorkerSaving">Save Worker</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Worker Attendance Rows Header --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between pb-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Workers on Shift</span>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full font-bold bg-slate-100 dark:bg-slate-800 text-slate-500" x-text="`${workersList.length} saved`"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="openNewWorkerModal(null)" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800 hover:bg-blue-100 transition inline-flex items-center gap-1 cursor-pointer">
                                            <span>Add New Worker</span>
                                        </button>
                                        <button type="button" @click="addRow()" class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition inline-flex items-center gap-1 cursor-pointer">
                                            <span>Add Row</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Rows Cards --}}
                                <template x-for="(r, idx) in rows" :key="idx">
                                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs space-y-2.5">
                                        {{-- Row Subheader --}}
                                        <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-2">
                                                <span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold flex items-center justify-center" x-text="idx + 1"></span>
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200" x-text="r.worker_id ? (workersList.find(w => w.id == r.worker_id)?.name || 'Worker') : `Worker #${idx + 1}`"></span>
                                                @if(auth()->user()->isAdmin())
                                                <template x-if="r.daily_rate > 0">
                                                    <span class="text-[11px] font-mono font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-1.5 py-0.5 rounded border border-emerald-200 dark:border-emerald-800" x-text="`₹${r.daily_rate}/day`"></span>
                                                </template>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2.5">
                                                <button type="button" @click="openNewWorkerModal(idx)" class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 cursor-pointer">
                                                    <span>New Person</span>
                                                </button>
                                                <button type="button" @click="removeRow(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-semibold cursor-pointer" x-show="rows.length > 1">
                                                    &times; Remove
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Row Fields Grid --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Worker *</label>
                                                <select aria-label="Worker" :name="`attendances[${idx}][worker_id]`" x-model="r.worker_id" @change="updateRate(r)" required class="w-full px-2.5 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg outline-none font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                                    <option value="">-- Select Worker --</option>
                                                    <template x-for="w in workersList" :key="w.id">
                                                        <option :value="w.id" x-text="`${w.name} @if(auth()->user()->isAdmin())(₹${w.daily_rate}/d)@endif`"></option>
                                                    </template>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Shift Duration *</label>
                                                <select aria-label="Attendance type" :name="`attendances[${idx}][attendance_type]`" x-model="r.attendance_type" @change="calcRow(r)" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg outline-none font-semibold text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                                    <option value="full_day">Full Day (1.0 Shift • 100%)</option>
                                                    <option value="half_day">Half Day (0.5 Shift • 50%)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 {{ auth()->user()->isAdmin() ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-2.5">
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                                                    Cabling (Metres)
                                                </label>
                                                <input aria-label="Cabling metres" type="number" step="1" min="0" :name="`attendances[${idx}][cabling_metres]`" x-model="r.cabling_metres" @input="calcRow(r)" placeholder="0" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg font-mono font-bold outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                            </div>

                                            @if(auth()->user()->isAdmin())
                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Extra Allowance</label>
                                                <div class="flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 overflow-hidden focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-500">
                                                    <span class="px-2 py-1 text-xs font-bold text-slate-500 bg-slate-100 dark:bg-slate-700/60 border-r border-slate-300 dark:border-slate-700 select-none">₹</span>
                                                    <input aria-label="Extra amount" type="number" step="0.5" min="0" :name="`attendances[${idx}][extra_amount]`" x-model="r.extra_amount" @input="calcRow(r)" placeholder="0" class="w-full px-2 py-1 text-xs bg-transparent outline-none font-mono text-slate-900 dark:text-white">
                                                </div>
                                            </div>
                                            @endif

                                            <div>
                                                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Reason for Extra</label>
                                                <input aria-label="Extra description" type="text" :name="`attendances[${idx}][extra_description]`" x-model="r.extra_description" placeholder="Overtime / travel" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg outline-none text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                            </div>
                                        </div>

                                        {{-- Row Subtotal Summary (Admin only) --}}
                                        @if(auth()->user()->isAdmin())
                                        <div class="px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 flex items-center justify-between text-xs">
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                                <span>Base: ₹<span x-text="r.attendance_type === 'half_day' ? (r.daily_rate / 2).toFixed(0) : r.daily_rate"></span></span>
                                                <span x-show="parseFloat(r.cabling_metres) > 0" x-text="`+ ₹${((parseFloat(r.cabling_metres) || 0) * {{ (float) ($project->per_metre_rate ?? 8.0) }}).toFixed(0)} cable`"></span>
                                                <span x-show="parseFloat(r.extra_amount) > 0" x-text="`+ ₹${(parseFloat(r.extra_amount) || 0).toFixed(0)} extra`"></span>
                                            </div>
                                            <div class="font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                                Subtotal: ₹<span x-text="r.row_total.toFixed(2)"></span>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </template>
                            </div>

                            {{-- Real-time Shift Summary Bar (Compact) --}}
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 grid {{ auth()->user()->isAdmin() ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-1 sm:grid-cols-3' }} gap-2.5 text-center">
                                <div>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Workers</span>
                                    <span class="text-sm font-bold font-mono text-slate-800 dark:text-slate-200" x-text="rows.filter(r => r.worker_id).length"></span>
                                </div>
                                <div>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Man-Days</span>
                                    <span class="text-sm font-bold font-mono text-slate-800 dark:text-slate-200" x-text="totalManDays.toFixed(1)"></span>
                                </div>
                                <div>
                                    <span class="text-[11px] font-bold uppercase text-slate-400 block">Cabling</span>
                                    <span class="text-sm font-bold font-mono text-slate-800 dark:text-slate-200" x-text="`${totalCablingMtrs}m`"></span>
                                </div>
                                @if(auth()->user()->isAdmin())
                                <div>
                                    <span class="text-[11px] font-bold uppercase text-emerald-600 dark:text-emerald-400 block">Total Wages</span>
                                    <span class="text-sm font-bold font-mono text-emerald-600 dark:text-emerald-400" x-text="`₹${totalWagePayout.toFixed(2)}`"></span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-5 py-3 bg-slate-50 dark:bg-slate-900/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                        <button type="button" @click="workDayModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <div class="flex items-center gap-2">
                            <x-form-step-buttons />
                            <template x-if="isLast()">
                                <button type="submit" class="btn-primary text-xs shadow-md inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>Save Work Day Log</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Single IP Device Modal --}}
        <div x-show="deviceModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="deviceModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Add IP Device</h3>
                    <x-close-button @click="deviceModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.devices.store', $project) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="f-device-name" class="block text-xs font-bold uppercase text-slate-500 mb-1">Device Name *</label>
                        <input id="f-device-name" type="text" name="device_name" required placeholder="e.g. CAM-01 Front Gate" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-ip-address" class="block text-xs font-bold uppercase text-slate-500 mb-1">IP Address *</label>
                            <input id="f-ip-address" type="text" name="ip_address" required placeholder="192.168.1.101" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold outline-none">
                        </div>
                        <div>
                            <label for="f-device-type" class="block text-xs font-bold uppercase text-slate-500 mb-1">Device Type</label>
                            <input id="f-device-type" type="text" name="device_type" placeholder="Dome Camera" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-web-port" class="block text-xs font-bold uppercase text-slate-500 mb-1">Web Port</label>
                            <input id="f-web-port" type="number" name="web_port" value="80" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                        <div>
                            <label for="f-rtsp-port" class="block text-xs font-bold uppercase text-slate-500 mb-1">RTSP Port</label>
                            <input id="f-rtsp-port" type="number" name="rtsp_port" value="554" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-username" class="block text-xs font-bold uppercase text-slate-500 mb-1">Username</label>
                            <input id="f-username" type="text" name="username" value="admin" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                        <div>
                            <label for="f-password" class="block text-xs font-bold uppercase text-slate-500 mb-1">Password (Encrypted)</label>
                            <input id="f-password" type="password" name="password" placeholder="••••••••" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="deviceModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Save Device</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bulk Sequential Generator Modal --}}
        <div x-show="bulkDeviceModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="bulkDeviceModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-base">Bulk Sequential IP Generator</h3>
                        <p class="text-xs text-slate-400">Generate multiple sequential camera IP rows in 1-click</p>
                    </div>
                    <x-close-button @click="bulkDeviceModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.devices.bulk', $project) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="f-start-ip" class="block text-xs font-bold uppercase text-slate-500 mb-1">Start IP Address *</label>
                        <input id="f-start-ip" type="text" name="start_ip" value="192.168.1.101" required placeholder="192.168.1.101" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold font-mono outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-count" class="block text-xs font-bold uppercase text-slate-500 mb-1">Total Devices Count *</label>
                            <input id="f-count" type="number" min="1" max="100" name="count" value="16" required class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-bold font-mono outline-none">
                        </div>
                        <div>
                            <label for="f-name-prefix" class="block text-xs font-bold uppercase text-slate-500 mb-1">Device Prefix</label>
                            <input id="f-name-prefix" type="text" name="name_prefix" value="Camera" required placeholder="Camera" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold">
                        </div>
                    </div>

                    <div>
                        <label for="f-device-type-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Device Type</label>
                        <input id="f-device-type-2" type="text" name="device_type" value="IP Camera" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-username-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Default Username</label>
                            <input id="f-username-2" type="text" name="username" value="admin" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                        <div>
                            <label for="f-password-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Default Password</label>
                            <input id="f-password-2" type="password" name="password" placeholder="Pass123" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="bulkDeviceModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Generate All Rows</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Workflow Template Selection Modal --}}
        <div x-show="templateModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="templateModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">Apply Pre-Built Workflow Template</h3>
                    <x-close-button @click="templateModalOpen = false" />
                </div>

                <form method="POST" action="{{ route('projects.tasks.apply-template', $project) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="f-template-key" class="block text-xs font-bold uppercase text-slate-500 mb-1">Select Industry Template *</label>
                        <select id="f-template-key" name="template_key" required x-model="selectedTemplateKey" class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach($allWorkflowTemplates as $k => $t)
                                <option value="{{ $k }}" {{ $k === array_key_first($workflowTemplates) ? 'selected' : '' }}>
                                    {{ $t['name'] }} ({{ count($t['phases']) }} Phases &bull; ~{{ $t['estimated_days'] }} Days)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="f-assigned-to" class="block text-xs font-bold uppercase text-slate-500 mb-1">Assign All Tasks By Default To</label>
                        <select id="f-assigned-to" name="assigned_to" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            <option value="">Lead Technician ({{ $project->leadTechnician?->name ?? 'Project Assignee' }})</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}">{{ $tech->name }} ({{ ucfirst($tech->role) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-xs text-blue-800 dark:text-blue-300 space-y-1">
                        <div class="font-bold">What will happen?</div>
                        <p class="text-[11px] leading-relaxed text-blue-700 dark:text-blue-400">
                            The system will automatically generate phase-wise milestones, technical requirements, estimated hours, and SOP quality assurance checklists without deleting any of your existing tasks.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="templateModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="btn-primary text-xs shadow-md">Generate Workflow</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Add Custom Task Modal --}}
        <div x-show="taskModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
            <div @click.away="taskModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-t-2xl sm:rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[92vh] sm:max-h-[90vh] overflow-y-auto my-0 sm:my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 gap-2">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate">Add Custom Project Task</h3>
                    <x-close-button @click="taskModalOpen = false" class="shrink-0" />
                </div>

                <form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="space-y-3.5" x-data="formSteps">
                    @csrf
                    <x-form-stepper :steps="['Task', 'Schedule', 'Team & checks']" />

                    <div data-step x-show="step === 1" class="space-y-3.5">
                        <div>
                            <label for="f-phase-name" class="block text-xs font-bold uppercase text-slate-500 mb-1">Phase / Milestone Name *</label>
                            <input id="f-phase-name" type="text" name="phase_name" list="existing_phases" required placeholder="e.g. Phase 2: Cabling &amp; Tagging" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                            <datalist id="existing_phases">
                                @foreach($tasksByPhase->keys() as $pName)
                                    <option value="{{ $pName }}">
                                @endforeach
                                <option value="Phase 1: Civil &amp; Site Preparation">
                                <option value="Phase 2: Cabling &amp; Tagging">
                                <option value="Phase 3: Hardware Mounting">
                                <option value="Phase 4: IP Allocation &amp; Commissioning">
                                <option value="Phase 5: Client Sign-off &amp; JCR">
                            </datalist>
                        </div>

                        <div>
                            <label for="f-title-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Task Title *</label>
                            <input id="f-title-2" type="text" name="title" required placeholder="e.g. Pull Cat6 drop to Admin Block Entrance" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                        </div>

                        <div>
                            <label for="f-description" class="block text-xs font-bold uppercase text-slate-500 mb-1">Description</label>
                            <textarea id="f-description" name="description" rows="2" placeholder="Technical instructions or notes for technician..." class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none"></textarea>
                        </div>
                    </div>

                    <div data-step x-show="step === 2" x-cloak class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-priority" class="block text-xs font-bold uppercase text-slate-500 mb-1">Priority *</label>
                                <select id="f-priority" name="priority" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            <div>
                                <label for="f-status" class="block text-xs font-bold uppercase text-slate-500 mb-1">Status *</label>
                                <select id="f-status" name="status" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                    <option value="pending" selected>Backlog / Pending</option>
                                    <option value="in_progress">Assigned / In Progress</option>
                                    <option value="under_review">Under Review / QA</option>
                                    <option value="completed">Completed</option>
                                    <option value="blocked">Blocked</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-start-date" class="block text-xs font-bold uppercase text-slate-500 mb-1">Start Date</label>
                                <input id="f-start-date" type="date" name="start_date" value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            </div>
                            <div>
                                <label for="f-due-date" class="block text-xs font-bold uppercase text-slate-500 mb-1">Due Date</label>
                                <input id="f-due-date" type="date" name="due_date" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="f-depends-on-task-id" class="block text-xs font-bold uppercase text-slate-500 mb-1">Prerequisite Task Dependency</label>
                            <select id="f-depends-on-task-id" name="depends_on_task_id" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                <option value="">No Prerequisite (Can Start Immediately)</option>
                                @foreach($project->tasks as $otherTask)
                                    <option value="{{ $otherTask->id }}">
                                        [{{ $otherTask->phase_name }}] {{ $otherTask->title }} ({{ ucfirst(str_replace('_', ' ', $otherTask->status)) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div data-step x-show="step === 3" x-cloak class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-assigned-to-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Assigned Technician</label>
                                <select id="f-assigned-to-2" name="assigned_to" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                    <option value="">Select Technician</option>
                                    @foreach($technicians as $tech)
                                        <option value="{{ $tech->id }}" {{ $project->lead_technician_id == $tech->id ? 'selected' : '' }}>
                                            {{ $tech->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="f-estimated-hours" class="block text-xs font-bold uppercase text-slate-500 mb-1">Estimated Hours</label>
                                <input id="f-estimated-hours" type="number" step="0.5" min="0" name="estimated_hours" placeholder="4.0" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="f-blocker-reason" class="block text-xs font-bold uppercase text-slate-500 mb-1">Blocker Reason (If Blocked)</label>
                            <input id="f-blocker-reason" type="text" name="blocker_reason" placeholder="e.g. Cannot start Camera Mounting until Client Finishes False Ceiling Paint" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <label for="f-checklist-items" class="block text-xs font-bold uppercase text-slate-500">Initial SOP Quality Checkpoints</label>
                            <input id="f-checklist-items" type="text" name="checklist_items[]" placeholder="Checkpoint 1 (e.g. Conduit properly clamped)" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                            <input aria-label="Checkpoint 2" type="text" name="checklist_items[]" placeholder="Checkpoint 2 (e.g. Waterproof junction box installed)" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                            <input aria-label="Checkpoint 3" type="text" name="checklist_items[]" placeholder="Checkpoint 3 (e.g. Cable ferrule marked at both ends)" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="taskModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <x-form-step-buttons />
                        <template x-if="isLast()">
                            <button type="submit" class="btn-primary text-xs shadow-md">Create Task</button>
                        </template>
                    </div>
                </form>
            </div>
        </div>

        {{-- Dedicated Flag Blocker Modal (Auto-Alerts WhatsApp & Dashboard Bell) --}}
        <div x-show="blockerModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="blockerModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-lg w-full p-6 shadow-2xl border-2 border-rose-300 dark:border-rose-800 space-y-4" x-data="formSteps">
                <div class="flex items-center justify-between pb-3 border-b border-rose-100 dark:border-rose-900/60">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Flag Blocker on Task</h3>
                        <p class="text-[11px] text-slate-400">Instantly alerts Project Managers via Dashboard Notification &amp; WhatsApp</p>
                    </div>
                    <x-close-button @click="blockerModalOpen = false" />
                </div>

                <x-form-stepper :steps="['Blocker', 'Details & alert']" />

                <div data-step x-show="step === 1" class="space-y-4">
                    {{-- Task Context --}}
                    <div class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-900/50">
                        <span class="text-[11px] font-extrabold uppercase tracking-wide text-rose-600 block">Affected Task</span>
                        <h5 class="text-xs font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="blockerTaskTitle"></h5>
                    </div>

                    {{-- Quick Select Preset Reasons: picking one fills the reason and moves on to it --}}
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold uppercase text-slate-400 block">Common CCTV Installation Blockers (Click to Fill):</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="chip in quickBlockers" :key="chip">
                                <button type="button" @click="blockerReason = chip; next()" :class="blockerReason === chip && 'ring-1 ring-rose-400 text-rose-700 dark:text-rose-300'" class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-rose-700 dark:bg-slate-800 dark:hover:bg-rose-950/50 dark:hover:text-rose-300 border border-slate-200 dark:border-slate-700 transition text-left">
                                    <span x-text="chip"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div data-step x-show="step === 2" x-cloak class="space-y-3">
                    {{-- Reason Input --}}
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">
                            Blocker Reason / Bottleneck Details *
                        </label>
                        <textarea aria-label="What is blocking this task" x-model="blockerReason" rows="3" required placeholder="e.g., Cannot start Camera Mounting until Client Finishes False Ceiling Paint" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none focus:ring-2 focus:ring-rose-500 font-medium"></textarea>
                    </div>

                    {{-- Auto-Alert Channels Callout --}}
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                        <div class="font-extrabold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="text-emerald-500">✓</span>
                            <span>Automated Multi-Channel Dispatch Enabled</span>
                        </div>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Upon submitting, a high-priority alert is saved to the topbar notification bell for Project Managers and Admins, and a formatted WhatsApp dispatch message is generated automatically.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="blockerModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                    <x-form-step-buttons />
                    <template x-if="isLast()">
                        <button type="button" @click="submitBlockerModal()" :disabled="blockerSubmitting" class="btn-md px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-md transition flex items-center gap-1.5">
                            <span x-show="!blockerSubmitting">Confirm Blocker &amp; Alert Management</span>
                            <span x-show="blockerSubmitting">Dispatching Alerts...</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Edit Task Details Modal --}}
        <div x-show="editTaskModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
            <div @click.away="editTaskModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-t-2xl sm:rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[92vh] sm:max-h-[90vh] overflow-y-auto my-0 sm:my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 gap-2">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate">Edit Project Task</h3>
                    <x-close-button @click="editTaskModalOpen = false" class="shrink-0" />
                </div>

                <form :action="`/projects/{{ $project->id }}/tasks/${editTaskId}`" method="POST" class="space-y-3.5" x-data="formSteps">
                    @csrf
                    @method('PUT')
                    <x-form-stepper :steps="['Task', 'Schedule', 'Team']" />

                    <div data-step x-show="step === 1" class="space-y-3.5">
                        <div>
                            <label for="f-phase-name-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Phase / Milestone Name *</label>
                            <input id="f-phase-name-2" type="text" name="phase_name" x-model="editTaskPhase" required class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                        </div>

                        <div>
                            <label for="f-title-3" class="block text-xs font-bold uppercase text-slate-500 mb-1">Task Title *</label>
                            <input id="f-title-3" type="text" name="title" x-model="editTaskTitle" required class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold">
                        </div>

                        <div>
                            <label for="f-description-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Description</label>
                            <textarea id="f-description-2" name="description" x-model="editTaskDescription" rows="2" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none"></textarea>
                        </div>
                    </div>

                    <div data-step x-show="step === 2" x-cloak class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-priority-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Priority *</label>
                                <select id="f-priority-2" name="priority" x-model="editTaskPriority" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            <div>
                                <label for="f-status-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Status *</label>
                                <select id="f-status-2" name="status" x-model="editTaskStatus" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold">
                                    <option value="pending">Backlog / Pending</option>
                                    <option value="in_progress">Assigned / In Progress</option>
                                    <option value="under_review">Under Review / QA</option>
                                    <option value="completed">Completed</option>
                                    <option value="blocked">Blocked</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-start-date-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Start Date</label>
                                <input id="f-start-date-2" type="date" name="start_date" x-model="editTaskStartDate" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            </div>
                            <div>
                                <label for="f-due-date-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Due Date</label>
                                <input id="f-due-date-2" type="date" name="due_date" x-model="editTaskDueDate" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="f-depends-on-task-id-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Prerequisite Task Dependency</label>
                            <select id="f-depends-on-task-id-2" name="depends_on_task_id" x-model="editTaskDependsOn" class="w-full px-3.5 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                <option value="">No Prerequisite (Can Start Immediately)</option>
                                @foreach($project->tasks as $otherTask)
                                    <option value="{{ $otherTask->id }}">
                                        [{{ $otherTask->phase_name }}] {{ $otherTask->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div data-step x-show="step === 3" x-cloak class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="f-assigned-to-3" class="block text-xs font-bold uppercase text-slate-500 mb-1">Assigned Technician</label>
                                <select id="f-assigned-to-3" name="assigned_to" x-model="editTaskAssignedTo" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none">
                                    <option value="">Select Technician</option>
                                    @foreach($technicians as $tech)
                                        <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="f-estimated-hours-2" class="block text-xs font-bold uppercase text-slate-500 mb-1">Estimated Hours</label>
                                <input id="f-estimated-hours-2" type="number" step="0.5" min="0" name="estimated_hours" x-model="editTaskEstHours" class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl font-mono outline-none">
                            </div>
                        </div>

                        {{-- Conditional Blocker Reason --}}
                        <div x-show="editTaskStatus === 'blocked'" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 space-y-1">
                            <label for="f-blocker-reason-2" class="block text-xs font-extrabold uppercase text-rose-700 dark:text-rose-300">Blocker Reason *</label>
                            <input id="f-blocker-reason-2" type="text" name="blocker_reason" x-model="editTaskBlockerReason" placeholder="e.g. Cannot start Camera Mounting until Client Finishes False Ceiling Paint" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-800 border border-rose-300 dark:border-rose-800 rounded-lg outline-none font-medium">
                        </div>

                        {{-- Quick Log Material / Cable Action --}}
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <span class="text-xs text-slate-500 font-medium">Field Material / Cable Logging:</span>
                            <button type="button" @click="editTaskModalOpen = false; openConsumeModal(editTaskId, editTaskTitle)" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100">
                                <svg class="w-3.5 h-3.5 inline-block align-[-2px] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg> Log Materials on this Task
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="editTaskModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                        <x-form-step-buttons />
                        <template x-if="isLast()">
                            <button type="submit" class="btn-primary text-xs shadow-md">Update Task</button>
                        </template>
                    </div>
                </form>
            </div>
        </div>

        {{-- Create Purchase Order from BOM Modal --}}
        <div x-show="bomPoModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.away="bomPoModalOpen = false" class="bg-white dark:bg-[#0f172a] rounded-2xl max-w-4xl w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Create Purchase Order from Project BOM</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Generates draft POs grouped by supplier for BOM lines requiring procurement (local shop purchase or stock shortage).</p>
                    </div>
                    <x-close-button @click="bomPoModalOpen = false" />
                </div>

                <div x-show="bomPoLoading" class="py-12 text-center text-slate-500 text-xs">
                    <svg class="animate-spin h-6 w-6 mx-auto mb-2 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Evaluating project BOM requirements and supplier stock balances...</span>
                </div>

                <form x-show="!bomPoLoading" method="POST" action="{{ route('projects.purchase-orders.from-bom', $project) }}" class="space-y-4">
                    @csrf

                    <template x-if="bomPoItems.length === 0">
                        <div class="p-6 text-center text-slate-500 text-xs bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-700">
                            <p class="font-bold text-slate-700 dark:text-slate-300">No BOM items require purchase orders right now.</p>
                            <p class="mt-1">All planned items are either satisfied by current storeroom stock or not designated for external local shop purchase.</p>
                        </div>
                    </template>

                    <template x-if="bomPoItems.length > 0">
                        <div class="space-y-4">
                            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                                    <thead class="bg-slate-50 dark:bg-slate-800 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                                        <tr>
                                            <th class="px-3 py-2.5 text-center w-10">Select</th>
                                            <th class="px-3 py-2.5">BOM Material Item</th>
                                            <th class="px-3 py-2.5 text-center">Req / On-Hand</th>
                                            <th class="px-3 py-2.5 w-28">Order Qty</th>
                                            <th class="px-3 py-2.5 w-32">Est. Unit Rate (₹)</th>
                                            <th class="px-3 py-2.5 w-48">Supplier / Vendor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="(item, idx) in bomPoItems" :key="item.id">
                                            <tr :class="item.selected ? 'bg-indigo-50/30 dark:bg-indigo-950/20' : 'opacity-60'">
                                                <td class="px-3 py-2.5 text-center">
                                                    <input type="checkbox" x-model="item.selected" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                                    <input type="hidden" :name="`items[${idx}][bom_item_id]`" :value="item.id" :disabled="!item.selected">
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    <div class="font-bold text-slate-900 dark:text-white" x-text="item.item_name"></div>
                                                    <div class="flex items-center gap-1.5 mt-0.5">
                                                        <span class="text-[10px] px-1.5 py-0.5 rounded font-medium"
                                                              :class="item.is_local_purchase ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300'"
                                                              x-text="item.is_local_purchase ? 'Local Shop' : 'Stock Shortage'"></span>
                                                        <template x-if="item.product_sku">
                                                            <span class="text-[10px] text-slate-400" x-text="item.product_sku"></span>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2.5 text-center">
                                                    <span class="font-semibold" x-text="`${item.required_quantity} ${item.unit}`"></span>
                                                    <div class="text-[10px] text-slate-400" x-text="`Stock: ${item.stock_on_hand}`"></div>
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    <input type="number" step="0.01" min="0.01" x-model.number="item.order_quantity" :name="`items[${idx}][quantity]`" :disabled="!item.selected" class="crm-input text-xs py-1 px-2 text-right" required>
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    <input type="number" step="0.01" min="0" x-model.number="item.unit_cost" :name="`items[${idx}][unit_cost]`" :disabled="!item.selected" class="crm-input text-xs py-1 px-2 text-right" required>
                                                    <input type="hidden" :name="`items[${idx}][tax_rate]`" :value="item.tax_rate || 18.0" :disabled="!item.selected">
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    <select x-model="item.supplier_id" :name="`items[${idx}][supplier_id]`" :disabled="!item.selected" class="crm-select text-xs py-1 px-2" required>
                                                        <option value="">Select Supplier</option>
                                                        <template x-for="sup in bomPoSuppliers" :key="sup.id">
                                                            <option :value="sup.id" x-text="sup.company_name || sup.name" :selected="sup.id == item.supplier_id"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                                <div>
                                    <label class="crm-label text-xs">Target Expected Delivery Date</label>
                                    <input type="date" name="expected_delivery_date" value="{{ now()->addDays(7)->toDateString() }}" class="crm-input text-xs">
                                </div>
                                <div>
                                    <label class="crm-label text-xs">Internal PO Notes</label>
                                    <input type="text" name="notes" placeholder="e.g. Urgent site delivery for ground floor camera wiring" class="crm-input text-xs">
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="bomPoModalOpen = false" class="btn-secondary text-xs">Cancel</button>
                                <button type="submit" class="btn-primary text-xs bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-md">
                                    Generate Draft Purchase Order(s)
                                </button>
                            </div>
                        </div>
                    </template>
                </form>
            </div>
        </div>

    </div>

    {{-- TWO-STEP SPLIT GUIDED ATTENDANCE MODAL COMPONENT --}}
    <x-mark-attendance-modal :workers="$workers" :projects="collect([$project])" :default-project-id="$project->id" />

    {{-- Self-hosted Sortable.js for Drag-and-Drop Kanban Interaction (Zero CDN tracking blocks) --}}
    <script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
</x-app-layout>
