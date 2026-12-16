<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ProjectAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    use \App\Http\Controllers\Concerns\ListsRecords;

    /**
     * Display a listing of client installation sites.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $cityFilter = $request->input('city', 'all');

        $query = Site::withCount('projects');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('site_code', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('client_name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('client_phone', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('address', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('city', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        if ($cityFilter && $cityFilter !== 'all') {
            $query->where('city', $cityFilter);
        }

        $this->applyListSort($query, $request, [
            'date_desc'     => ['created_at', 'desc'],
            'name'          => ['name', 'asc'],
            'city'          => ['city', 'asc'],
            'projects_desc' => ['projects_count', 'desc'],
        ]);
        $sites = $query->paginate($this->listPerPage($request))->withQueryString();

        $cities = Site::select('city')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $totalSitesCount = Site::count();
        $totalProjectsOnSites = \App\Models\Project::whereNotNull('site_id')->count();

        return view('sites.index', compact(
            'sites',
            'search',
            'cityFilter',
            'cities',
            'totalSitesCount',
            'totalProjectsOnSites'
        ));
    }

    /**
     * Show the form for creating a new site.
     */
    public function create()
    {
        $nextCode = Site::generateSiteCode();
        $leads = Lead::orderBy('customer_name')->get();
        return view('sites.create', compact('nextCode', 'leads'));
    }

    /**
     * Store a newly created site in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'lead_id' => 'nullable|exists:leads,id',
            'type' => 'nullable|string|max:50',
            'client_name' => 'nullable|string|max:255',
            'client_phone' => 'nullable|string|max:50',
            'client_email' => 'nullable|email|max:150',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|string|max:500',
            'contact_person' => 'nullable|string|max:150',
            'client_contact_person' => 'nullable|string|max:150',
            'contact_phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        if (empty($validated['contact_person']) && !empty($validated['client_contact_person'])) {
            $validated['contact_person'] = $validated['client_contact_person'];
        }
        unset($validated['client_contact_person']);

        // Sync emails bidirectionally
        if (!empty($validated['client_email'])) {
            $validated['email'] = $validated['client_email'];
        } elseif (!empty($validated['email'])) {
            $validated['client_email'] = $validated['email'];
        }

        // Sync phones bidirectionally
        if (!empty($validated['client_phone'])) {
            $validated['phone'] = $validated['client_phone'];
            $validated['contact_phone'] = $validated['client_phone'];
        } elseif (!empty($validated['contact_phone'])) {
            $validated['client_phone'] = $validated['contact_phone'];
            $validated['phone'] = $validated['contact_phone'];
        } elseif (!empty($validated['phone'])) {
            $validated['client_phone'] = $validated['phone'];
            $validated['contact_phone'] = $validated['phone'];
        }

        // Auto-populate client & contact details from lead if linked
        if (!empty($validated['lead_id'])) {
            $lead = Lead::find($validated['lead_id']);
            if ($lead) {
                if (empty($validated['client_name'])) {
                    $validated['client_name'] = $lead->company_name ?: $lead->customer_name;
                }
                if (empty($validated['client_phone'])) {
                    $validated['client_phone'] = $lead->phone;
                    $validated['phone'] = $lead->phone;
                    $validated['contact_phone'] = $lead->phone;
                }
                if (empty($validated['client_email'])) {
                    $validated['client_email'] = $lead->email;
                    $validated['email'] = $lead->email;
                }
                if (empty($validated['contact_person']) || $validated['contact_person'] === 'Site Manager') {
                    $validated['contact_person'] = $lead->customer_name;
                }
            }
        }

        $validated['site_code'] = Site::generateSiteCode();

        // If Google Maps URL is provided and lat/lng are empty, attempt to parse coords
        if (!empty($validated['google_maps_url']) && (empty($validated['latitude']) || empty($validated['longitude']))) {
            $parsed = $this->extractCoordinatesFromUrl($validated['google_maps_url']);
            if ($parsed) {
                $validated['latitude'] = $parsed['lat'];
                $validated['longitude'] = $parsed['lng'];
            }
        }

        if (empty($validated['phone'])) {
            $validated['phone'] = $validated['client_phone'] ?? $validated['contact_phone'] ?? '-';
        }
        if (empty($validated['contact_person'])) {
            $validated['contact_person'] = $validated['client_name'] ?? 'Site Manager';
        }
        if (empty($validated['google_maps_link']) && !empty($validated['google_maps_url'])) {
            $validated['google_maps_link'] = $validated['google_maps_url'];
        }

        $site = Site::create($validated);

        ProjectAuditLog::logChange(
            $site,
            'created',
            null,
            null,
            "Site {$site->site_code} ({$site->name}) created"
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'site' => $site,
                'message' => "Site {$site->site_code} successfully registered."
            ]);
        }

        return redirect()->route('sites.show', $site)
            ->with('status', "Site #{$site->site_code} created successfully!");
    }

    /**
     * Display the specified site with map and associated projects.
     */
    public function show(Site $site)
    {
        $site->load(['lead', 'projects.company', 'projects.leadTechnician']);

        return view('sites.show', compact('site'));
    }

    /**
     * Show the form for editing the specified site.
     */
    public function edit(Site $site)
    {
        $leads = Lead::orderBy('customer_name')->get();
        return view('sites.edit', compact('site', 'leads'));
    }

    /**
     * Update the specified site in storage.
     */
    public function update(Request $request, Site $site)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'lead_id' => 'nullable|exists:leads,id',
            'type' => 'nullable|string|max:50',
            'client_name' => 'nullable|string|max:255',
            'client_phone' => 'nullable|string|max:50',
            'client_email' => 'nullable|email|max:150',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'google_maps_url' => 'nullable|string|max:500',
            'contact_person' => 'nullable|string|max:150',
            'client_contact_person' => 'nullable|string|max:150',
            'contact_phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        if (empty($validated['contact_person']) && !empty($validated['client_contact_person'])) {
            $validated['contact_person'] = $validated['client_contact_person'];
        }
        unset($validated['client_contact_person']);

        // Sync emails bidirectionally
        if (!empty($validated['client_email'])) {
            $validated['email'] = $validated['client_email'];
        } elseif (!empty($validated['email'])) {
            $validated['client_email'] = $validated['email'];
        }

        // Sync phones bidirectionally
        if (!empty($validated['client_phone'])) {
            $validated['phone'] = $validated['client_phone'];
            $validated['contact_phone'] = $validated['client_phone'];
        } elseif (!empty($validated['contact_phone'])) {
            $validated['client_phone'] = $validated['contact_phone'];
            $validated['phone'] = $validated['contact_phone'];
        } elseif (!empty($validated['phone'])) {
            $validated['client_phone'] = $validated['phone'];
            $validated['contact_phone'] = $validated['phone'];
        }

        // Auto-populate from lead if linked and not specified
        if (!empty($validated['lead_id'])) {
            $lead = Lead::find($validated['lead_id']);
            if ($lead) {
                if (empty($validated['client_name'])) {
                    $validated['client_name'] = $lead->company_name ?: $lead->customer_name;
                }
                if (empty($validated['client_phone'])) {
                    $validated['client_phone'] = $lead->phone;
                    $validated['phone'] = $lead->phone;
                    $validated['contact_phone'] = $lead->phone;
                }
                if (empty($validated['client_email'])) {
                    $validated['client_email'] = $lead->email;
                    $validated['email'] = $lead->email;
                }
                if (empty($validated['contact_person']) || $validated['contact_person'] === 'Site Manager') {
                    $validated['contact_person'] = $lead->customer_name;
                }
            }
        }

        if (!empty($validated['google_maps_url']) && (empty($validated['latitude']) || empty($validated['longitude']))) {
            $parsed = $this->extractCoordinatesFromUrl($validated['google_maps_url']);
            if ($parsed) {
                $validated['latitude'] = $parsed['lat'];
                $validated['longitude'] = $parsed['lng'];
            }
        }

        if (empty($validated['phone'])) {
            $validated['phone'] = $validated['client_phone'] ?? $validated['contact_phone'] ?? $site->phone ?? '-';
        }
        if (empty($validated['contact_person'])) {
            $validated['contact_person'] = $validated['client_name'] ?? $site->contact_person ?? 'Site Manager';
        }
        if (empty($validated['google_maps_link']) && !empty($validated['google_maps_url'])) {
            $validated['google_maps_link'] = $validated['google_maps_url'];
        }

        $site->update($validated);

        return redirect()->route('sites.show', $site)
            ->with('status', "Site #{$site->site_code} details updated successfully.");
    }

    /**
     * Remove the specified site from storage.
     */
    public function destroy(Site $site)
    {
        if ($site->projects()->exists()) {
            return back()->with('error', 'Cannot delete site because projects are already linked to it.');
        }

        $code = $site->site_code;
        $site->delete();

        return redirect()->route('sites.index')
            ->with('status', "Site #{$code} deleted.");
    }

    /**
     * JSON search API for Project Wizard Autocomplete.
     */
    public function search(Request $request)
    {
        $query = trim($request->input('q', ''));

        if (strlen($query) < 1) {
            $sites = Site::latest()->limit(10)->get();
        } else {
            $sites = Site::where('name', \App\Support\SearchHelper::likeOperator(), "%{$query}%")
                ->orWhere('site_code', \App\Support\SearchHelper::likeOperator(), "%{$query}%")
                ->orWhere('client_name', \App\Support\SearchHelper::likeOperator(), "%{$query}%")
                ->orWhere('client_phone', \App\Support\SearchHelper::likeOperator(), "%{$query}%")
                ->orWhere('address', \App\Support\SearchHelper::likeOperator(), "%{$query}%")
                ->limit(20)
                ->get();
        }

        return response()->json($sites);
    }

    /**
     * Check for duplicate sites by phone number or location proximity.
     */
    public function checkDuplicate(Request $request)
    {
        $phone = trim($request->input('phone', ''));
        $lat = $request->input('lat');
        $lng = $request->input('lng');
        $name = trim($request->input('name', ''));

        $duplicate = null;

        if (!empty($phone)) {
            $duplicate = Site::where('client_phone', $phone)
                ->orWhere('contact_phone', $phone)
                ->first();
        }

        if (!$duplicate && !empty($name)) {
            $duplicate = Site::where('name', \App\Support\SearchHelper::likeOperator(), "%{$name}%")->first();
        }

        if ($duplicate) {
            return response()->json([
                'duplicate' => true,
                'reason' => "Matching existing site found: {$duplicate->site_code} - {$duplicate->name} ({$duplicate->address})",
                'site' => $duplicate
            ]);
        }

        return response()->json(['duplicate' => false]);
    }

    /**
     * Quickly create a new site location and associated active project on the fly.
     */
    public function quickCreateSiteProject(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'client_name' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:150',
            'contact_phone' => 'nullable|string|max:50',
            'client_email' => 'nullable|string|max:150',
            'google_maps_url' => 'nullable|string|max:500',
            'project_type' => 'nullable|string|max:50',
            'project_title' => 'nullable|string|max:255',
        ]);

        $currentUser = Auth::user();
        $siteCode = Site::generateSiteCode();
        $contactPerson = $validated['contact_person'] ?? ($validated['client_name'] ?? 'Site Manager');
        $phone = $validated['contact_phone'] ?? '-';

        $siteData = [
            'site_code' => $siteCode,
            'name' => $validated['name'],
            'client_name' => $validated['client_name'] ?? null,
            'contact_person' => $contactPerson,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'phone' => $phone,
            'client_phone' => $validated['contact_phone'] ?? null,
            'client_email' => $validated['client_email'] ?? null,
            'address' => $validated['address'],
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? 'Tamil Nadu',
            'google_maps_url' => $validated['google_maps_url'] ?? null,
            'google_maps_link' => $validated['google_maps_url'] ?? null,
            'created_by' => $currentUser?->id,
        ];

        // Parse coordinates if maps URL is provided
        if (!empty($validated['google_maps_url'])) {
            $parsed = $this->extractCoordinatesFromUrl($validated['google_maps_url']);
            if ($parsed) {
                $siteData['latitude'] = $parsed['lat'];
                $siteData['longitude'] = $parsed['lng'];
            }
        }

        $site = Site::create($siteData);

        // Auto-create an associated active project for this site and assign to the logged-in technician
        $projectTitle = !empty($validated['project_title']) 
            ? $validated['project_title'] 
            : ($site->name . ' - Site Installation');

        $projectType = in_array($validated['project_type'] ?? null, array_keys(Project::projectTypeOptions()))
            ? $validated['project_type']
            : 'hardware_cctv';

        // Auto-create or link Lead customer record for this site location
        $customerName = !empty($validated['client_name']) 
            ? $validated['client_name'] 
            : (!empty($validated['contact_person']) ? $validated['contact_person'] : $validated['name']);

        $lead = Lead::create([
            'customer_name' => $customerName,
            'company_legal_name' => $validated['client_name'] ?? null,
            'phone' => $validated['contact_phone'] ?? '',
            'email' => $validated['client_email'] ?? null,
            'site_address' => $validated['address'],
            'state' => $validated['state'] ?? 'Tamil Nadu',
            'source' => 'field_site',
            'status' => 'won',
        ]);

        $project = Project::create([
            'project_code' => Project::generateProjectCode(),
            'title' => $projectTitle,
            'project_type' => $projectType,
            'site_id' => $site->id,
            'lead_id' => $lead->id,
            'company_name' => $site->client_name ?: $site->name,
            'site_address' => $site->address,
            'contact_person' => $site->contact_person,
            'contact_phone' => $site->contact_phone,
            'contact_email' => $site->client_email,
            'status' => 'in_progress',
            'priority' => 'medium',
            'start_date' => now()->toDateString(),
            'assigned_to' => $currentUser?->id,
            'lead_technician_id' => $currentUser?->id,
            'created_by' => $currentUser?->id,
        ]);

        ProjectAuditLog::logChange(
            $site,
            'created',
            null,
            null,
            "Site {$site->site_code} ({$site->name}) quick-created and linked to Project {$project->project_code} by " . ($currentUser?->name ?? 'User')
        );

        $locParts = [];
        if ($site->name) {
            $locParts[] = $site->name;
        }
        if ($site->city) {
            $locParts[] = $site->city;
        } elseif ($site->address) {
            $locParts[] = Str::limit($site->address, 32);
        }
        $locStr = count($locParts) ? implode(', ', $locParts) : ($site->address ?: 'Site Location');
        $label = "â­ [Assigned Site] {$project->title} â€” ðŸ“ {$locStr}";
        $leadLabel = "{$project->project_code} - {$project->title} ({$lead->customer_name})";

        return response()->json([
            'success' => true,
            'site' => $site,
            'project' => $project,
            'project_id' => $project->id,
            'lead' => $lead,
            'lead_id' => $lead->id,
            'lead_label' => $leadLabel,
            'label' => $label,
            'message' => "New site location '{$site->name}' added and assigned successfully!",
        ]);
    }

    /**
     * Helper to extract coordinates from Google Maps URLs.
     */
    protected function extractCoordinatesFromUrl(string $url): ?array
    {
        // Pattern 1: @lat,lng,zoom
        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $matches)) {
            return ['lat' => (float) $matches[1], 'lng' => (float) $matches[2]];
        }

        // Pattern 2: ?q=lat,lng
        if (preg_match('/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $matches)) {
            return ['lat' => (float) $matches[1], 'lng' => (float) $matches[2]];
        }

        // Pattern 3: !3dlat!4dlng
        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $url, $matches)) {
            return ['lat' => (float) $matches[1], 'lng' => (float) $matches[2]];
        }

        return null;
    }
}
