<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use App\Models\ProjectWorkerAttendance;
use App\Models\WagePayment;
use App\Models\ProjectAuditLog;
use App\Services\BioDataValidationService;
use App\Services\HeaderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class WorkerController extends Controller
{
    use \App\Http\Controllers\Concerns\ListsRecords;

    /**
     * Display the Field Workers overview dashboard (matching Employee Hub design).
     */
    public function overview()
    {
        $today = now()->toDateString();
        $canSeePay = auth()->user()?->isAdmin() ?? false;

        $workers = Worker::approved()->orderBy('name')->get();
        $activeWorkers = $workers->where('is_active', true)->values();
        $totalWorkers = $workers->count();
        $activeCount = $activeWorkers->count();
        $inactiveCount = $totalWorkers - $activeCount;

        $pendingSignupsCount = Worker::pendingApproval()->count();
        $pendingAttendancesCount = ProjectWorkerAttendance::where('approval_status', 'pending')->count();

        $todayAttendances = ProjectWorkerAttendance::with(['worker', 'workDay.project.site'])
            ->whereHas('workDay', fn ($q) => $q->whereDate('work_date', $today))
            ->get()
            ->keyBy('worker_id');

        $presentCount = $todayAttendances->count();
        $fullDayCount = $todayAttendances->where('attendance_type', 'full')->count();
        $halfDayCount = $todayAttendances->where('attendance_type', 'half')->count();
        $unmarkedCount = max(0, $activeCount - $presentCount);

        $todayWagesTotal = $canSeePay ? (float) $todayAttendances->sum('total_amount') : 0.0;
        $unpaidWagesTotal = $canSeePay ? (float) ProjectWorkerAttendance::where('is_paid', false)->sum('total_amount') : 0.0;

        $weekStart = now()->subDays(6)->toDateString();
        $recentAtts = ProjectWorkerAttendance::with('workDay')
            ->whereHas('workDay', fn ($q) => $q->whereBetween('work_date', [$weekStart, $today]))
            ->get()
            ->groupBy(fn ($r) => \Carbon\Carbon::parse($r->workDay->work_date)->toDateString());

        $attendanceTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $ds = $d->toDateString();
            $dayCount = $recentAtts->get($ds, collect())->count();
            $attendanceTrend[] = [
                'date'     => $d->format('D j'),
                'present'  => $dayCount,
                'unmarked' => max(0, $activeCount - $dayCount),
            ];
        }

        $workerRoster = $activeWorkers->map(function ($w) use ($todayAttendances, $canSeePay) {
            $att = $todayAttendances->get($w->id);
            $project = $att?->workDay?->project;
            $siteLabel = $project ? ($project->title . ($project->site?->name ? ' — ' . $project->site->name : '')) : '—';

            return [
                'id'         => $w->id,
                'name'       => $w->name,
                'phone'      => $w->phone ?: '—',
                'skills'     => $w->skills ?: 'General assistant',
                'status'     => $att ? 'present' : 'unmarked',
                'shift'      => $att ? ($att->attendance_type === 'half' ? 'Half Day' : 'Full Day') : '—',
                'site_label' => $siteLabel,
                'time_in'    => $att?->check_in_at ? $att->check_in_at->format('h:i A') : '—',
                'time_out'   => $att?->check_out_at ? $att->check_out_at->format('h:i A') : '—',
                'daily_rate' => $canSeePay ? (float) ($w->daily_rate ?? 0) : 0.0,
            ];
        });

        return view('workers.overview', compact(
            'canSeePay',
            'totalWorkers',
            'activeCount',
            'inactiveCount',
            'pendingSignupsCount',
            'pendingAttendancesCount',
            'presentCount',
            'fullDayCount',
            'halfDayCount',
            'unmarkedCount',
            'todayWagesTotal',
            'unpaidWagesTotal',
            'attendanceTrend',
            'workerRoster'
        ));
    }

    /**
     * Display a listing of daily-wage workers with financial balance highlights.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $statusFilter = $request->input('status', 'active');

        // Sign-up requests are listed separately until an admin approves them
        $query = Worker::approved();
        $pendingWorkers = Worker::pendingApproval()->latest()->get();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('phone', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('notes', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $query->withCount('attendances');
        $this->applyListSort($query, $request, [
            'name'      => ['name', 'asc'],
            'rate_desc' => ['daily_rate', 'desc'],
            'newest'    => ['created_at', 'desc'],
            'days_desc' => ['attendances_count', 'desc'],
        ]);
        $workers = $query->paginate($this->listPerPage($request))->withQueryString();

        $activeWorkersCount = Worker::where('is_active', true)->count();
        $totalWorkersCount = Worker::approved()->count();

        // Calculate aggregate outstanding labor wage liability (Admin only)
        $totalOutstandingLiability = 0;
        if (Auth::user()->isAdmin()) {
            foreach (Worker::where('is_active', true)->get() as $w) {
                $totalOutstandingLiability += $w->getRunningBalance();
            }
        }

        $activeProjects = \App\Models\Project::whereIn('status', ['in_progress', 'scheduled', 'draft'])
            ->orderBy('title')
            ->get();
        if ($activeProjects->isEmpty()) {
            $activeProjects = \App\Models\Project::orderBy('title')->get();
        }
        $activeWorkersList = Worker::where('is_active', true)->orderBy('name')->get();

        return view('workers.index', compact(
            'workers',
            'pendingWorkers',
            'search',
            'statusFilter',
            'activeWorkersCount',
            'totalWorkersCount',
            'totalOutstandingLiability',
            'activeProjects',
            'activeWorkersList'
        ));
    }

    /**
     * Show the form for creating a new worker.
     */
    public function create()
    {
        if (!Auth::user()->isOffice()) {
            abort(403, 'Only office users can create worker records with defined wage rates.');
        }

        return view('workers.create');
    }

    /**
     * Store a newly created worker in storage.
     */
    public function store(Request $request)
    {
        if (!Auth::user()->isInternal()) {
            abort(403, 'Only authorized team members can register daily workers.');
        }

        $isTechnician = Auth::user()->isTechnician();

        if ($isTechnician) {
            // Technicians can strictly add Name, Phone Number, and Worker Photo only.
            // Submitted as pending for Admin approval & cost setup; Employee adds bio data after approval.
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:50',
                'photo' => 'nullable|image|max:5120',
            ]);
            $validated['daily_rate'] = 700.00;
            $validated['registration_status'] = 'pending';
            $validated['is_active'] = false;
        } else {
            $rules = [
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:50',
                'skills' => 'nullable|array',
                'skills.*' => 'string',
                'notes' => 'nullable|string',
                'is_active' => 'nullable|boolean',
                'photo' => 'nullable|image|max:5120',
            ];

            if (Auth::user()->isAdmin()) {
                $rules['daily_rate'] = 'required|numeric|min:0';
            } else {
                $rules['daily_rate'] = 'nullable|numeric|min:0';
            }

            $validated = $request->validate($rules);

            if (!Auth::user()->isAdmin()) {
                $validated['daily_rate'] = 700.00;
            }
            $validated['registration_status'] = 'approved';
            $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
            $validated['approved_by'] = Auth::id();
            $validated['approved_at'] = now();
        }

        $this->handlePhotoUpload($request, $validated);

        $validated['created_by'] = Auth::id();

        $worker = Worker::create($validated);

        if ($isTechnician) {
            HeaderNotificationService::notifyBioDataSubmitted('worker', $worker->id, $worker->name, Auth::user());
        }

        ProjectAuditLog::logChange(
            $worker,
            'created',
            null,
            null,
            $isTechnician
                ? "Worker {$worker->name} submitted by technician for Admin approval"
                : "Worker {$worker->name} registered with daily rate â‚¹{$worker->daily_rate}"
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'worker' => array_merge($worker->toArray(), ['photo_url' => $worker->photo_url]),
                'message' => $isTechnician
                    ? "Worker {$worker->name} submitted for Admin approval."
                    : "Worker {$worker->name} registered successfully."
            ]);
        }

        if ($isTechnician) {
            return redirect()->route('technician.dashboard')
                ->with('status', "Worker '{$worker->name}' submitted for Admin approval & cost setup!");
        }

        return redirect()->route('workers.show', $worker)
            ->with('status', "Worker '{$worker->name}' added successfully!");
    }

    /**
     * Quick-add worker for technicians during work-day logging.
     * Strictly Technician: Name, Phone Number, and Worker Photo only.
     */
    public function quickStore(Request $request)
    {
        if (!Auth::user()->isOffice() && !Auth::user()->isTechnician()) {
            abort(403, 'Only office users and technicians can register workers.');
        }

        $isTechnician = Auth::user()->isTechnician();

        if (Auth::user()->isAdmin()) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:50',
                'photo' => 'nullable|image|max:5120',
                'daily_rate' => 'nullable|numeric|min:0',
            ]);
            $validated['daily_rate'] = $validated['daily_rate'] ?? 700.00;
        } else {
            // Non-admin (technician / employee): strictly Name, Phone Number, and Worker Photo only
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => $isTechnician ? 'required|string|max:50' : 'nullable|string|max:50',
                'photo' => 'nullable|image|max:5120',
            ]);
            $validated['daily_rate'] = 700.00;
        }

        $this->handlePhotoUpload($request, $validated);

        if ($isTechnician) {
            $validated['registration_status'] = 'pending';
            $validated['is_active'] = false;
        } else {
            $validated['registration_status'] = 'approved';
            $validated['is_active'] = true;
            $validated['approved_by'] = Auth::id();
            $validated['approved_at'] = now();
        }
        $validated['created_by'] = Auth::id();

        $worker = Worker::create($validated);

        if ($isTechnician) {
            HeaderNotificationService::notifyBioDataSubmitted('worker', $worker->id, $worker->name, Auth::user());
        }

        ProjectAuditLog::logChange(
            $worker,
            'quick_created',
            null,
            null,
            $isTechnician
                ? "Worker {$worker->name} submitted by technician " . Auth::user()->name . " for Admin approval"
                : "Worker {$worker->name} quick-added by " . Auth::user()->name
        );

        return response()->json([
            'success' => true,
            'worker' => array_merge($worker->toArray(), ['photo_url' => $worker->photo_url]),
            'message' => $isTechnician
                ? "Worker {$worker->name} submitted for Admin approval."
                : "Worker {$worker->name} registered."
        ]);
    }

    /**
     * Store uploaded worker photo on public disk and inline base64 fallback.
     */
    private function handlePhotoUpload(Request $request, array &$validated): void
    {
        unset($validated['photo']);

        if (!$request->hasFile('photo')) {
            return;
        }

        $file = $request->file('photo');
        $ext = $file->extension() ?: 'jpg';
        $filename = 'worker_' . time() . '_' . uniqid() . '.' . $ext;
        $photoPath = $file->storeAs('worker_photos', $filename, 'public');
        $validated['photo_path'] = $photoPath;

        $mime = $file->getMimeType() ?: 'image/jpeg';
        $fileContent = @file_get_contents($file->getRealPath());
        if ($fileContent !== false) {
            $validated['photo_data'] = 'data:' . $mime . ';base64,' . base64_encode($fileContent);
        }
    }

    /**
     * Display worker profile and complete lifetime ledger timeline.
     */
    public function show(Worker $worker)
    {
        $attendances = ProjectWorkerAttendance::where('worker_id', $worker->id)
            ->with(['workDay.project'])
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->orderByDesc('work_days.work_date')
            ->select('project_worker_attendances.*')
            ->paginate(20, ['*'], 'attendances_page');

        $payments = WagePayment::where('worker_id', $worker->id)
            ->with('settledBy')
            ->orderByDesc('payment_date')
            ->paginate(20, ['*'], 'payments_page');

        $totalEarned = $worker->getTotalEarnedLifetime();
        $totalPaid = $worker->getTotalPaidLifetime();
        $runningBalance = $worker->getRunningBalance();
        $totalDaysWorked = ProjectWorkerAttendance::where('worker_id', $worker->id)->count();

        return view('workers.show', compact(
            'worker',
            'attendances',
            'payments',
            'totalEarned',
            'totalPaid',
            'runningBalance',
            'totalDaysWorked'
        ));
    }

    /**
     * Show the form for editing the worker.
     */
    public function edit(Worker $worker)
    {
        if (!Auth::user()->isOffice()) {
            abort(403, 'Only office users can edit worker profiles and wage rates.');
        }

        return view('workers.edit', compact('worker'));
    }

    /**
     * Update the specified worker in storage.
     */
    public function update(Request $request, Worker $worker)
    {
        if (!Auth::user()->isOffice()) {
            abort(403, 'Only office users can update worker wage rates.');
        }

        $rules = [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'skills' => 'nullable|array',
            'skills.*' => 'string',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'photo' => 'nullable|image|max:5120',
        ];

        if (Auth::user()->isAdmin()) {
            $rules['daily_rate'] = 'required|numeric|min:0';
        } else {
            $rules['daily_rate'] = 'nullable|numeric|min:0';
        }

        $validated = $request->validate($rules);

        if (!Auth::user()->isAdmin()) {
            // Non-admins cannot alter worker daily wage rates
            unset($validated['daily_rate']);
        }

        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($worker->photo_path && Storage::disk('public')->exists($worker->photo_path)) {
                Storage::disk('public')->delete($worker->photo_path);
            }
            $file = $request->file('photo');
            $ext = $file->extension() ?: 'jpg';
            $filename = 'worker_' . time() . '_' . uniqid() . '.' . $ext;
            $photoPath = $file->storeAs('worker_photos', $filename, 'public');
            $validated['photo_path'] = $photoPath;
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $fileContent = @file_get_contents($file->getRealPath());
            if ($fileContent !== false) {
                $validated['photo_data'] = 'data:' . $mime . ';base64,' . base64_encode($fileContent);
            }
        } elseif ($request->boolean('remove_photo')) {
            if ($worker->photo_path && Storage::disk('public')->exists($worker->photo_path)) {
                Storage::disk('public')->delete($worker->photo_path);
            }
            $validated['photo_path'] = null;
            $validated['photo_data'] = null;
        }

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;

        $worker->update($validated);

        return redirect()->route('workers.show', $worker)
            ->with('status', "Worker '{$worker->name}' details updated successfully.");
    }

    /**
     * Soft delete the specified worker.
     */
    public function destroy(Worker $worker)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only administrators can delete worker records.');
        }

        $name = $worker->name;
        $worker->delete();

        return redirect()->route('workers.index')
            ->with('status', "Worker '{$name}' removed.");
    }

    /**
     * Store full Daily Worker Bio Data submitted by Staff (or Admin).
     * Staff submissions stay pending until Admin reviews and accepts/rejects.
     */
    public function storeBioData(Request $request)
    {
        abort_unless(Auth::user()->isOffice(), 403, 'Only office staff and admins can submit worker bio data.');

        $validated = $request->validate([
            'worker_id'           => 'nullable|exists:workers,id',
            'name'                => 'required|string|max:255',
            'employee_code'       => 'nullable|string|max:50',
            'designation'         => 'nullable|string|max:100',
            'dob'                 => 'nullable|date',
            'gender'              => 'nullable|string|max:20',
            'marital_status'      => 'nullable|string|max:20',
            'religion'            => 'nullable|string|max:60',
            'blood_group'         => 'nullable|string|max:15',
            'phone'               => 'nullable|string|max:50',
            'email'               => 'nullable|email|max:255',
            'aadhaar_number'      => 'nullable|string|max:20',
            'pan_number'          => 'nullable|string|max:20',
            'bank_name'           => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_ifsc'           => 'nullable|string|max:30',
            'bank_branch'         => 'nullable|string|max:120',
            'upi_id'              => 'nullable|string|max:100',
            'address'             => 'nullable|string|max:500',
            'notes'               => 'nullable|string|max:500',
            'photo'               => 'nullable|image|max:5120',
        ]);

        $workerId = !empty($validated['worker_id']) ? (int) $validated['worker_id'] : null;

        $validated = BioDataValidationService::validateAndNormalize(
            $validated,
            'name',
            'phone',
            null,
            $workerId
        );

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $ext = $file->extension() ?: 'jpg';
            $filename = 'worker_' . time() . '_' . uniqid() . '.' . $ext;
            $validated['photo_path'] = $file->storeAs('worker_photos', $filename, 'public');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $fileContent = @file_get_contents($file->getRealPath());
            if ($fileContent !== false) {
                $validated['photo_data'] = 'data:' . $mime . ';base64,' . base64_encode($fileContent);
            }
        }

        $isAdmin = Auth::user()->isAdmin();
        $existingWorker = $workerId ? Worker::findOrFail($workerId) : null;
        $keepApproved = $existingWorker && $existingWorker->registration_status === 'approved';

        if (!$existingWorker) {
            $validated['created_by'] = Auth::id();
        }
        $validated['registration_status'] = ($isAdmin || $keepApproved) ? 'approved' : 'pending';
        $validated['is_active'] = ($isAdmin || $keepApproved) ? ($existingWorker ? $existingWorker->is_active : true) : false;
        $validated['approved_by'] = ($isAdmin && !$keepApproved) ? Auth::id() : ($existingWorker?->approved_by);
        $validated['approved_at'] = ($isAdmin && !$keepApproved) ? now() : ($existingWorker?->approved_at);
        $validated['rejection_reason'] = null;

        if ($existingWorker) {
            $existingWorker->update($validated);
            $worker = $existingWorker;
        } else {
            $validated['daily_rate'] = 700.00;
            $worker = Worker::create($validated);
        }

        if (!$isAdmin && !$keepApproved) {
            HeaderNotificationService::notifyBioDataSubmitted('worker', $worker->id, $worker->name, Auth::user());
            return back()->with('status', "Daily worker bio data for {$worker->name} submitted for Admin approval.");
        }

        return back()->with('status', "Daily worker bio data for {$worker->name} saved and approved.");
    }

    /**
     * Accept a sign-up, technician-submitted worker, or staff-submitted bio data request.
     * Admin can also set/update the worker's daily cost upon approval.
     */
    public function approve(Request $request, Worker $worker)
    {
        abort_unless(Auth::user()->isAdmin(), 403, 'Only administrators can approve worker requests.');
        abort_unless($worker->isPendingApproval(), 404);

        $data = $request->validate([
            'daily_rate' => 'nullable|numeric|min:0',
        ]);

        $dailyRate = isset($data['daily_rate']) && $data['daily_rate'] !== ''
            ? (float) $data['daily_rate']
            : (float) ($worker->daily_rate ?: 700.00);

        $worker->update([
            'registration_status' => 'approved',
            'is_active'           => true,
            'daily_rate'          => $dailyRate,
            'approved_by'         => Auth::id(),
            'approved_at'         => now(),
            'rejection_reason'    => null,
        ]);

        ProjectAuditLog::logChange(
            $worker,
            'approved',
            null,
            null,
            "Worker {$worker->name} approved with daily cost â‚¹{$dailyRate} by " . Auth::user()->name
        );

        if ($worker->creator) {
            HeaderNotificationService::notifyBioDataDecision(
                'worker',
                $worker->id,
                $worker->name,
                'approved',
                $worker->creator,
                Auth::user()
            );
        }

        return redirect()->route('workers.index')
            ->with('status', "{$worker->name} approved (Daily Cost: â‚¹" . number_format($dailyRate, 2) . "). Employees can now add bio data.");
    }

    /**
     * Turn down a sign-up or staff-submitted worker bio data request.
     */
    public function reject(Request $request, Worker $worker)
    {
        abort_unless(Auth::user()->isAdmin(), 403, 'Only administrators can reject worker sign-ups.');
        abort_unless($worker->isPendingApproval(), 404);

        $name = $worker->name;
        $reason = trim((string) $request->input('rejection_reason', ''));

        if ($worker->created_by && $worker->creator) {
            $worker->update([
                'registration_status' => 'rejected',
                'is_active'           => false,
                'approved_by'         => Auth::id(),
                'approved_at'         => now(),
                'rejection_reason'    => $reason ?: null,
            ]);

            HeaderNotificationService::notifyBioDataDecision(
                'worker',
                $worker->id,
                $worker->name,
                'rejected',
                $worker->creator,
                Auth::user(),
                $worker->rejection_reason
            );
        } else {
            $worker->delete();
        }

        return redirect()->route('workers.index')
            ->with('status', "Request for {$name} was rejected.");
    }

    /**
     * Stream worker profile photo with local disk caching and database persistence fallback.
     */
    public function streamPhoto(Worker $worker)
    {
        // 1. If photo exists on local public disk, serve it directly
        if ($worker->photo_path) {
            $cleanPath = ltrim(str_replace('public/', '', $worker->photo_path), '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                return response()->file(Storage::disk('public')->path($cleanPath), [
                    'Cache-Control' => 'private, max-age=31536000, immutable',
                ])->setPrivate();
            }
        }

        // 2. If not on local disk, check photo_data in database
        if (!empty($worker->photo_data)) {
            $data = $worker->photo_data;
            $mime = 'image/jpeg';
            if (str_starts_with($data, 'data:')) {
                if (preg_match('/^data:([^;]+);base64,/', $data, $m)) {
                    $mime = $m[1];
                }
                $data = preg_replace('/^data:[^;]+;base64,/', '', $data);
            }
            $data = str_replace(' ', '+', $data);
            $binary = base64_decode($data);

            if ($binary) {
                if ($worker->photo_path) {
                    $cleanPath = ltrim(str_replace('public/', '', $worker->photo_path), '/');
                    try {
                        Storage::disk('public')->put($cleanPath, $binary);
                    } catch (\Throwable $e) {}
                }

                return response($binary, 200, [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'private, max-age=31536000, immutable',
                ]);
            }
        }

        // Return a clean initials SVG avatar fallback with 200 OK so broken 404 images never appear in browser console
        $initials = collect(explode(' ', $worker->name))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'W';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#1d4ed8"/></linearGradient></defs>'
            . '<rect width="128" height="128" rx="64" fill="url(#g)"/>'
            . '<text x="50%" y="54%" text-anchor="middle" dominant-baseline="middle" fill="#ffffff" font-family="system-ui, -apple-system, sans-serif" font-size="44" font-weight="700">'
            . htmlspecialchars($initials) . '</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Fallback direct storage handler when web server falls through to Laravel on 404 for worker_photos/{filename}.
     */
    public function serveStoragePhoto(string $filename)
    {
        $path = 'worker_photos/' . $filename;
        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path), [
                'Cache-Control' => 'private, max-age=31536000, immutable',
            ])->setPrivate();
        }

        $worker = null;
        try {
            $worker = Worker::where('photo_path', \App\Support\SearchHelper::likeOperator(), '%' . $filename)->first();
            if ($worker && !empty($worker->photo_data)) {
                $data = $worker->photo_data;
                $mime = 'image/jpeg';
                if (str_starts_with($data, 'data:')) {
                    if (preg_match('/^data:([^;]+);base64,/', $data, $m)) {
                        $mime = $m[1];
                    }
                    $data = preg_replace('/^data:[^;]+;base64,/', '', $data);
                }
                $data = str_replace(' ', '+', $data);
                $binary = base64_decode($data);

                if ($binary) {
                    try {
                        Storage::disk('public')->put($path, $binary);
                    } catch (\Throwable $e) {}

                    return response($binary, 200, [
                        'Content-Type' => $mime,
                        'Cache-Control' => 'private, max-age=31536000, immutable',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Log warning and fall through to SVG avatar
        }

        // Return a clean initials SVG avatar fallback with 200 OK so broken 404 images never appear in browser console
        $name = $worker?->name ?? 'Worker';
        $initials = collect(explode(' ', $name))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'W';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#1d4ed8"/></linearGradient></defs>'
            . '<rect width="128" height="128" rx="64" fill="url(#g)"/>'
            . '<text x="50%" y="54%" text-anchor="middle" dominant-baseline="middle" fill="#ffffff" font-family="system-ui, -apple-system, sans-serif" font-size="44" font-weight="700">'
            . htmlspecialchars($initials) . '</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
