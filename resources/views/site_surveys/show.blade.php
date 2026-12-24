<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('site-surveys.index') }}" class="back-link">&larr; Back</a>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-1">
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">Site Survey #{{ $siteSurvey->id }}</h2>
                    @php
                        $surveyStatusColor = 'var(--link-color)';
                        if ($siteSurvey->status === 'completed') $surveyStatusColor = 'var(--status-success-fg)';
                        elseif ($siteSurvey->status === 'cancelled') $surveyStatusColor = 'var(--status-danger-fg)';
                    @endphp
                    <span class="text-sm font-bold" style="color: {{ $surveyStatusColor }};">
                        {{ ucfirst($siteSurvey->status) }}
                    </span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    @php
                        $surveyAddress = $siteSurvey->site_address ?: ($siteSurvey->lead->site_address ?? '');
                        $surveyPhone = $siteSurvey->contact_phone ?: ($siteSurvey->lead->phone ?? '');
                    @endphp
                    @if($surveyPhone)
                        <a href="tel:{{ $surveyPhone }}" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs" title="Call Contact">
                            <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span>Call Contact</span>
                        </a>
                    @endif
                    @if($surveyAddress)
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($surveyAddress) }}" target="_blank" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs" title="Open in Google Maps">
                            <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Location</span>
                        </a>
                    @endif
                    <a href="{{ route('site-surveys.edit', $siteSurvey) }}" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        <span>Edit Details</span>
                    </a>
                    <a href="{{ route('quotations.create', $siteSurvey->lead) }}" class="btn-primary text-xs inline-flex items-center gap-1.5 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Create Quotation</span>
                    </a>
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('site-surveys.destroy', $siteSurvey) }}" data-confirm="Delete this survey and all photos?" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-secondary text-xs cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 text-rose-600 hover:text-rose-700 hover:border-rose-300 dark:hover:border-rose-700 shadow-2xs transition" title="Delete Survey">
                                <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Delete</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </x-slot>

    <div class="max-w-[1200px] mx-auto space-y-6">
        @if(session('status'))
            <div class="p-3 bg-white dark:bg-slate-900 border border-emerald-500 text-emerald-700 dark:text-emerald-300 rounded text-xs">
                {{ session('status') }}
            </div>
        @endif

        {{-- Details: Two-column table in crm-section --}}
        <div class="crm-section">
            <h3>Survey Details</h3>
            <table class="crm-table">
                <tbody>
                    <tr>
                        <td class="w-1/3 text-slate-500 font-bold">Customer</td>
                        <td class="w-2/3 text-slate-900 dark:text-white">
                            <a href="{{ route('leads.show', $siteSurvey->lead) }}" class="action-link">
                                {{ $siteSurvey->lead->customer_name }}
                            </a>
                            @if($siteSurvey->lead->company_name)
                                <span class="text-slate-500 text-xs">({{ $siteSurvey->lead->company_name }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Survey Date</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->survey_date->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Surveyed By</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->surveyedBy->name ?? 'None' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Premises Address</td>
                        <td class="text-slate-900 dark:text-white">
                            <div class="flex items-center justify-between gap-2">
                                <span>{{ $siteSurvey->site_address ?: ($siteSurvey->lead->site_address ?? 'Not specified') }}</span>
                                @if($siteSurvey->site_address ?: $siteSurvey->lead?->site_address)
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($siteSurvey->site_address ?: $siteSurvey->lead->site_address) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-800 dark:text-slate-200 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 px-2 py-0.5 rounded border border-slate-300 dark:border-slate-700 shrink-0 shadow-2xs">
                                        <svg class="w-3 h-3 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>Map</span>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Contact Person</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->contact_person ?: ($siteSurvey->lead->customer_name ?? 'Not specified') }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Contact Phone</td>
                        <td class="text-slate-900 dark:text-white">
                            @php $phone = $siteSurvey->contact_phone ?: $siteSurvey->lead->phone; @endphp
                            @if($phone)
                                <div class="flex items-center justify-between gap-2">
                                    <a href="tel:{{ $phone }}" class="action-link">{{ $phone }}</a>
                                    <a href="tel:{{ $phone }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-800 dark:text-slate-200 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 px-2 py-0.5 rounded border border-slate-300 dark:border-slate-700 shrink-0 shadow-2xs">
                                        <svg class="w-3 h-3 text-slate-800 dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                        <span>Call</span>
                                    </a>
                                </div>
                            @else
                                Not specified
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Cameras Recommended</td>
                        <td class="text-slate-900 dark:text-white font-medium">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-800 dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                {{ $siteSurvey->camera_count_recommended ?? '0' }} Units
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Estimated Cable Length</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->cable_length_estimate ? ($siteSurvey->cable_length_estimate . ' m') : 'Not specified' }}</td>
                    </tr>
                    @if((float) ($siteSurvey->pvc_pipe_estimate ?? 0) > 0)
                        <tr>
                            <td class="text-slate-500 font-bold">PVC Pipe / Conduit</td>
                            <td class="text-slate-900 dark:text-white">{{ rtrim(rtrim(number_format((float) $siteSurvey->pvc_pipe_estimate, 2, '.', ''), '0'), '.') }} m</td>
                        </tr>
                    @endif
                    @if(!empty($siteSurvey->estimated_materials))
                        @php $admMats = $siteSurvey->estimated_materials; @endphp
                        <tr>
                            <td class="text-slate-500 font-bold">Estimated Hardware</td>
                            <td class="text-slate-900 dark:text-white">
                                <div class="flex flex-wrap gap-2 text-xs">
                                    @if(!empty($admMats['nvr_units']))<span><strong>NVR/Rack:</strong> {{ (int) $admMats['nvr_units'] }}</span>@endif
                                    @if(!empty($admMats['switch_units']))<span><strong>PoE Switch:</strong> {{ (int) $admMats['switch_units'] }}</span>@endif
                                    @if(!empty($admMats['smps_units']))<span><strong>SMPS/UPS:</strong> {{ (int) $admMats['smps_units'] }}</span>@endif
                                    @if(!empty($admMats['junction_boxes']))<span><strong>Junction Boxes:</strong> {{ (int) $admMats['junction_boxes'] }}</span>@endif
                                    @if(!empty($admMats['connectors_count']))<span><strong>Connectors:</strong> {{ (int) $admMats['connectors_count'] }} nos</span>@endif
                                </div>
                            </td>
                        </tr>
                    @endif
                    @if(!empty($siteSurvey->required_stages))
                        <tr>
                            <td class="text-slate-500 font-bold">Site Scope &amp; Stages</td>
                            <td class="text-slate-900 dark:text-white">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($siteSurvey->required_stages as $st)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800">✓ {{ $st }}</span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-slate-500 font-bold">DVR / NVR Location</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->dvr_location ?? 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 font-bold">Power / UPS Availability</td>
                        <td class="text-slate-900 dark:text-white">{{ $siteSurvey->power_availability ?? 'Not specified' }}</td>
                    </tr>
                    @if($siteSurvey->challenges)
                        <tr>
                            <td class="text-slate-500 font-bold">Challenges</td>
                            <td class="text-slate-900 dark:text-white whitespace-pre-line">{{ $siteSurvey->challenges }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-slate-500 font-bold">Technician Notes</td>
                        <td class="text-slate-900 dark:text-white whitespace-pre-line">{{ $siteSurvey->visit_notes ?: 'No notes recorded' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Photos Section --}}
        <div class="crm-section">
            <div class="flex items-center justify-between mb-3">
                <h3 class="m-0">Site Photos ({{ $siteSurvey->photos->count() }})</h3>
                <button type="button" onclick="openUploadModal()" class="btn-secondary text-xs inline-flex items-center gap-1.5 shadow-2xs">
                    <svg class="w-3.5 h-3.5 text-black dark:text-slate-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Upload Photo</span>
                </button>
            </div>

            @if($siteSurvey->photos->count())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-2">
                    @foreach($siteSurvey->photos as $photo)
                        <div class="border border-slate-300 dark:border-slate-700 rounded p-1.5 bg-white dark:bg-slate-800 flex flex-col justify-between">
                            <div class="relative overflow-hidden rounded bg-slate-100 dark:bg-slate-900 h-32 flex items-center justify-center">
                                <img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}"
                                     class="w-full h-full object-cover cursor-pointer hover:opacity-90 transition"
                                     loading="lazy"
                                     onclick="openLightbox('{{ $photo->url() }}')">
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-1 text-xs">
                                <span class="text-slate-600 dark:text-slate-400 truncate flex-1" title="{{ $photo->caption ?: $photo->original_name }}">
                                    {{ $photo->caption ?: $photo->original_name }}
                                </span>
                                <form method="POST" action="{{ route('site-surveys.photos.destroy', $photo) }}" data-confirm="Remove this photo?" class="inline m-0">
                                    @csrf
                                    @method('DELETE')
                                    <x-close-button size="sm" tone="danger" label="Delete photo" type="submit" />
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 my-2">No photos uploaded.</p>
            @endif
        </div>
    </div>

    {{-- Lightbox --}}
    <div id="lightbox" class="hidden fixed inset-0 bg-slate-950/80 z-50 flex items-center justify-center p-4">
        <x-close-button tone="dark" label="Close photo" onclick="closeLightbox()" class="absolute top-4 right-4" />
        <img id="lightbox-img" alt="Site photo" class="max-w-[90vw] max-h-[85vh] rounded border border-white/20">
    </div>

    {{-- Upload Photo Modal --}}
    <div id="upload-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-300 dark:border-slate-700 shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                <h3 class="text-base font-bold text-slate-900 dark:text-white m-0">Upload Site Photos</h3>
                <x-close-button onclick="closeUploadModal()" />
            </div>

            <form id="site-survey-photo-form" method="POST" action="{{ route('site-surveys.photos.upload', $siteSurvey) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Capture or Select Photos *</label>
                    <input id="f-photos-cam" type="file" name="photos[]" accept="image/*" capture="environment" class="hidden" onchange="if (this.files && this.files.length) document.getElementById('site-survey-photo-form').submit()">
                    <input id="f-photos" type="file" name="photos[]" multiple accept="image/*" class="hidden" onchange="if (this.files && this.files.length) document.getElementById('site-survey-photo-form').submit()">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" onclick="document.getElementById('f-photos-cam').click()" class="btn-primary !w-full h-10 min-h-[40px] px-3 text-xs font-bold inline-flex items-center justify-center gap-1.5 rounded-xl">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                            <span>Take Photo</span>
                        </button>
                        <button type="button" onclick="document.getElementById('f-photos').click()" class="btn-secondary !w-full h-10 min-h-[40px] px-3 text-xs font-semibold inline-flex items-center justify-center gap-1.5 rounded-xl">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                            <span>Gallery (Multi)</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1.5">Uploads automatically as soon as you take a photo and tap ✓.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Caption (Optional — add before taking photo)</label>
                    <input aria-label="Caption (Optional)" type="text" name="captions[]" placeholder="e.g. Main Entrance Camera Position" class="crm-input text-xs">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3">
                    <button type="button" onclick="closeUploadModal()" class="btn-secondary text-xs">Close</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openLightbox(src) {
            document.getElementById('lightbox-img').src = src;
            document.getElementById('lightbox').classList.remove('hidden');
        }
        function closeLightbox() {
            document.getElementById('lightbox').classList.add('hidden');
        }
        document.getElementById('lightbox').addEventListener('click', function(e) {
            if (e.target === this) closeLightbox();
        });

        function openUploadModal() {
            document.getElementById('upload-modal').classList.remove('hidden');
        }
        function closeUploadModal() {
            document.getElementById('upload-modal').classList.add('hidden');
        }
        document.getElementById('upload-modal').addEventListener('click', function(e) {
            if (e.target === this) closeUploadModal();
        });
    </script>
</x-app-layout>
