<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">New Supplier</h2>
    </x-slot>

    <div class="py-5">
        <div class="max-w-[800px] mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('suppliers.index') }}" class="back-link">&larr; Back</a>

            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-gray-900">New Supplier</h2>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-[4px] bg-red-50 border border-red-200 text-[#dc2626] text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Google / Live Supplier Search & Auto-Fill Panel --}}
            <div class="crm-section mb-5" id="google-supplier-lookup">
                <div class="flex items-start justify-between gap-3 flex-wrap mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-0.5">Search Supplier via Google / Live Directory</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Find any supplier, visit their website or Google listing, and auto-fill or auto-add their full details into the CRM.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" id="supplier-google-query"
                           placeholder="Type supplier name & city (e.g. Hikvision Chennai, Prama India, D-Link Distributor)..."
                           class="crm-input flex-1"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); searchLiveSuppliers(); }">
                    <button type="button" id="supplier-google-search-btn" onclick="searchLiveSuppliers()" class="btn-primary whitespace-nowrap">
                        Google Search
                    </button>
                    <a id="supplier-direct-google-link" href="https://www.google.com/search?q=CCTV+suppliers" target="_blank" rel="noopener noreferrer"
                       class="btn-secondary whitespace-nowrap inline-flex items-center justify-center">
                        Open Google
                    </a>
                </div>

                <div id="supplier-live-status" class="hidden mt-3 text-xs font-medium text-slate-600 dark:text-slate-300"></div>
                <div id="supplier-live-results" class="mt-3 space-y-2.5"></div>
            </div>

            <div class="crm-section">
                <form method="POST" action="{{ route('suppliers.store') }}" id="new-supplier-form">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="crm-label">Supplier Name <span class="required-marker">*</span></label>
                            <input aria-label="Supplier Name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Hikvision India Central" required class="crm-input">
                            @error('name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Company Name</label>
                            <input aria-label="Company Name" type="text" name="company_name" value="{{ old('company_name') }}" placeholder="e.g. Prama Hikvision Pvt Ltd" class="crm-input">
                            @error('company_name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="crm-label">Contact Person</label>
                            <input aria-label="Contact Person" type="text" name="contact_person" value="{{ old('contact_person') }}" placeholder="e.g. Ramesh Sharma" class="crm-input">
                            @error('contact_person') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Phone</label>
                            <input aria-label="Phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9876543210" class="crm-input">
                            @error('phone') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Email</label>
                            <input aria-label="Email" type="email" name="email" value="{{ old('email') }}" placeholder="e.g. orders@supplier.com" class="crm-input">
                            @error('email') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="crm-label">GSTIN</label>
                            <input aria-label="GSTIN" type="text" name="gst_number" value="{{ old('gst_number') }}" placeholder="e.g. 27AAAAA0000A1Z5" class="crm-input font-mono">
                            @error('gst_number') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="crm-label">Payment Terms</label>
                            <input aria-label="Payment Terms" type="text" name="payment_terms" value="{{ old('payment_terms', 'Net 30 Days') }}" placeholder="e.g. Net 30 Days" class="crm-input">
                            @error('payment_terms') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="crm-label">Address</label>
                        <textarea aria-label="Address" name="address" rows="3" class="crm-input" style="height: auto;" placeholder="e.g. 42 Industrial Area, Guindy, Chennai">{{ old('address') }}</textarea>
                        @error('address') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="crm-label">City</label>
                            <input aria-label="City" type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Chennai" class="crm-input">
                            @error('city') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">State</label>
                            <input aria-label="State" type="text" name="state" value="{{ old('state') }}" placeholder="e.g. Tamil Nadu" class="crm-input">
                            @error('state') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="crm-label">Website</label>
                            <input aria-label="Website" type="text" name="website" value="{{ old('website') }}" placeholder="e.g. https://supplier.com" class="crm-input">
                            @error('website') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Bank & Financial Account Details (For Reference & Offline Transfers) --}}
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 mb-4">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-3">Bank & Payment Details (For Offline Transfers)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="crm-label">Bank Name</label>
                                <input aria-label="Bank Name" type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="e.g. HDFC Bank, ICICI Bank" class="crm-input">
                                @error('bank_name') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="crm-label">Account Number</label>
                                <input aria-label="Account Number" type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" placeholder="e.g. 50200012345678" class="crm-input font-mono">
                                @error('bank_account_number') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label class="crm-label">IFSC Code</label>
                                <input aria-label="IFSC Code" type="text" name="bank_ifsc" value="{{ old('bank_ifsc') }}" placeholder="e.g. HDFC0001234" class="crm-input font-mono uppercase">
                                @error('bank_ifsc') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="crm-label">Branch Name</label>
                                <input aria-label="Branch Name" type="text" name="bank_branch" value="{{ old('bank_branch') }}" placeholder="e.g. Guindy Industrial Branch" class="crm-input">
                                @error('bank_branch') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="crm-label">UPI ID / VPA</label>
                                <input aria-label="UPI ID / VPA" type="text" name="upi_id" value="{{ old('upi_id') }}" placeholder="e.g. vendor@hdfcbank" class="crm-input font-mono">
                                @error('upi_id') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="crm-label">UPI QR Code / Payment Portal Link</label>
                            <input aria-label="UPI QR Code / Payment Portal Link" type="text" name="payment_link" value="{{ old('payment_link') }}" placeholder="e.g. https://upi.me/... or vendor payment portal URL" class="crm-input font-mono">
                            <p class="text-[11px] text-slate-500 mt-1">Optional URL for payment portal or UPI QR code link.</p>
                            @error('payment_link') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Product Categories & Brands Supplied --}}
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 mb-4">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-3">Supplied Hardware & Categories</h4>
                        <div class="mb-4">
                            <label class="crm-label mb-2">Hardware Product Categories</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach(\App\Models\Supplier::CATEGORIES as $cat)
                                    <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        <input type="checkbox" name="categories[]" value="{{ $cat }}" @checked(in_array($cat, old('categories', []))) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span>{{ $cat }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('categories') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="crm-label">Brands Supplied (Comma Separated)</label>
                            <input aria-label="Brands Supplied" type="text" name="brands_supplied" value="{{ old('brands_supplied') }}" placeholder="e.g. Hikvision, Dahua, WD Purple, Seagate, D-Link" class="crm-input">
                            @error('brands_supplied') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="crm-label">Vendor Notes</label>
                        <textarea aria-label="Vendor Notes" name="notes" rows="3" class="crm-input" style="height: auto;" placeholder="e.g. Delivery terms, payment schedules, contact notes">{{ old('notes') }}</textarea>
                        @error('notes') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4 flex items-center gap-2">
                        <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', true)) class="w-4 h-4 rounded-[4px] border-[#ccc] text-blue-600">
                        <label for="is_active" class="text-sm text-gray-700">
                            Active Supplier
                        </label>
                    </div>

                    <div class="form-actions">
                        <a href="{{ route('suppliers.index') }}" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const searchInput = document.getElementById('supplier-google-query');
            const directGoogleLink = document.getElementById('supplier-direct-google-link');
            const statusEl = document.getElementById('supplier-live-status');
            const resultsEl = document.getElementById('supplier-live-results');
            const formEl = document.getElementById('new-supplier-form');
            let liveResultsCache = [];

            if (searchInput && directGoogleLink) {
                searchInput.addEventListener('input', function () {
                    const q = searchInput.value.trim();
                    directGoogleLink.href = 'https://www.google.com/search?q=' + encodeURIComponent(q || 'CCTV suppliers');
                });
            }

            function setStatus(msg, isError = false) {
                if (!statusEl) return;
                statusEl.textContent = msg;
                statusEl.className = 'mt-3 text-xs font-semibold ' + (isError ? 'text-rose-600' : 'text-emerald-700 dark:text-emerald-400');
                statusEl.classList.remove('hidden');
            }

            function escapeHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, function (m) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
                });
            }

            function setFormValue(name, val) {
                if (!formEl || val === undefined || val === null || String(val).trim() === '') return;
                const el = formEl.querySelector(`[name="${name}"]`);
                if (el) el.value = String(val).trim();
            }

            window.searchLiveSuppliers = async function () {
                const q = (searchInput?.value || '').trim();
                if (q.length < 2) {
                    setStatus('Please enter at least 2 characters to search suppliers.', true);
                    return;
                }

                const btn = document.getElementById('supplier-google-search-btn');
                if (btn) btn.disabled = true;
                setStatus('Searching Google / Live Directory for "' + q + '"...');
                resultsEl.innerHTML = '';

                try {
                    const res = await fetch(`{{ route('suppliers.external-search') }}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    liveResultsCache = Array.isArray(data.results) ? data.results : [];

                    if (liveResultsCache.length === 0) {
                        setStatus('No directory matches found. You can open Google Search directly or fill the form below.', true);
                        return;
                    }

                    const sourceLabel = data.source === 'google' ? 'Google Live Suppliers' : 'Live Directory Suppliers';
                    setStatus(`Found ${liveResultsCache.length} result(s) from ${sourceLabel}.`);

                    resultsEl.innerHTML = liveResultsCache.map((item, idx) => {
                        const googleUrl = item.google_search_url || ('https://www.google.com/search?q=' + encodeURIComponent((item.name || '') + ' ' + (item.city || '')));
                        const websiteUrl = item.website ? (item.website.match(/^https?:\/\//i) ? item.website : 'https://' + item.website) : '';
                        const contactParts = [
                            item.phone ? `📞 ${escapeHtml(item.phone)}` : '',
                            item.email ? `✉ ${escapeHtml(item.email)}` : '',
                            item.gst_number ? `GST: ${escapeHtml(item.gst_number)}` : '',
                        ].filter(Boolean).join(' · ');

                        return `
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/50 p-3.5 flex flex-col gap-2.5">
                                <div class="flex items-start justify-between gap-2 flex-wrap">
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-sm text-slate-900 dark:text-white">${escapeHtml(item.name)}</span>
                                            ${item.category ? `<span class="px-2 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-300">${escapeHtml(item.category)}</span>` : ''}
                                            ${item.existing_id ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">In CRM</span>` : `<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[11px] font-bold">New</span>`}
                                        </div>
                                        <div class="text-xs text-slate-600 dark:text-slate-400 mt-1">${escapeHtml(item.address || [item.city, item.state].filter(Boolean).join(', ') || 'Location not listed')}</div>
                                        ${contactParts ? `<div class="text-xs font-medium text-slate-700 dark:text-slate-300 mt-1">${contactParts}</div>` : ''}
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    ${websiteUrl ? `<a href="${escapeHtml(websiteUrl)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 plain-link">Visit Company Website</a>` : ''}
                                    <a href="${escapeHtml(googleUrl)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 plain-link">Visit Google Search</a>
                                    <button type="button" onclick="autoFillSupplier(${idx}, this)" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white cursor-pointer" style="background-color: var(--crm-accent, #4d8802);">Auto-Fill Form</button>
                                    <button type="button" onclick="autoAddSupplier(${idx}, this)" class="px-3 py-1.5 rounded-lg border border-emerald-600 text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/30 text-xs font-bold hover:bg-emerald-100 cursor-pointer">Auto-Add to CRM</button>
                                </div>
                            </div>
                        `;
                    }).join('');
                } catch (err) {
                    setStatus('Search failed. Please try again or use Open Google.', true);
                } finally {
                    if (btn) btn.disabled = false;
                }
            };

            window.autoFillSupplier = async function (idx, btnEl) {
                const item = liveResultsCache[idx];
                if (!item) return;

                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.textContent = 'Enriching...';
                }

                let enriched = item;
                try {
                    const res = await fetch(`{{ route('suppliers.enrich-external') }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(item)
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.supplier) enriched = data.supplier;
                    }
                } catch (_) {}

                setFormValue('name', enriched.name);
                setFormValue('company_name', enriched.company_name || enriched.name);
                setFormValue('contact_person', enriched.contact_person);
                setFormValue('phone', enriched.phone);
                setFormValue('email', enriched.email);
                setFormValue('gst_number', enriched.gst_number);
                setFormValue('website', enriched.website);
                setFormValue('address', enriched.address);
                setFormValue('city', enriched.city);
                setFormValue('state', enriched.state);
                if (enriched.category) {
                    setFormValue('notes', 'Imported from ' + (enriched.source === 'google' ? 'Google' : 'Directory') + ' (' + enriched.category + ')');
                }

                setStatus('Auto-filled available details for "' + enriched.name + '". Review/add any remaining fields (like GSTIN or Bank Account) and click Save.');
                formEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });

                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.textContent = 'Auto-Fill Form';
                }
            };

            window.autoAddSupplier = async function (idx, btnEl) {
                const item = liveResultsCache[idx];
                if (!item) return;

                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.textContent = 'Adding...';
                }

                try {
                    const res = await fetch(`{{ route('suppliers.import-external') }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(item)
                    });
                    const data = await res.json();
                    if (res.ok && data.supplier?.id) {
                        window.location.href = `{{ url('/suppliers') }}/${data.supplier.id}`;
                        return;
                    }
                    setStatus(data.message || 'Could not auto-add supplier.', true);
                } catch (_) {
                    setStatus('Network error while auto-adding supplier.', true);
                } finally {
                    if (btnEl) {
                        btnEl.disabled = false;
                        btnEl.textContent = 'Auto-Add to CRM';
                    }
                }
            };
        })();
    </script>
</x-app-layout>
