<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectAuditLog;
use App\Models\ProjectWorkerAttendance;
use App\Models\WorkDay;
use App\Models\Worker;
use Carbon\Carbon;
use Carbon\Constants\UnitValue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerAttendanceController extends Controller
{
    /**
     * Display the Worker Attendance Maintenance Console.
     * Supports views: 'day', 'week', 'month'.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $viewMode = $request->input('view', 'day');
        if (!in_array($viewMode, ['day', 'week', 'month', 'approvals'], true)) {
            $viewMode = 'day';
        }

        $search = trim((string) $request->input('search', ''));
        $workerFilter = $request->input('worker_id');
        $projectFilter = $request->input('project_id');

        // Master lists for modal & filter dropdowns
        /** @var Collection<int, Worker> $activeWorkers */
        $activeWorkers = Worker::where('is_active', true)->orderBy('name')->get();
        $allWorkers = Worker::orderBy('name')->get();

        /** @var Collection<int, Project> $activeProjects */
        $activeProjects = Project::whereIn('status', ['in_progress', 'scheduled', 'draft'])
            ->orderBy('title')
            ->get();
        if ($activeProjects->isEmpty()) {
            $activeProjects = Project::orderBy('title')->get();
        }

        if ($viewMode === 'approvals') {
            return $this->renderApprovalsView($request, $activeWorkers, $activeProjects, $search, $workerFilter, $projectFilter);
        }

        if ($viewMode === 'day') {
            return $this->renderDayView($request, $activeWorkers, $activeProjects, $search, $workerFilter, $projectFilter);
        }

        if ($viewMode === 'week') {
            return $this->renderWeekView($request, $activeWorkers, $activeProjects, $search, $workerFilter, $projectFilter);
        }

        return $this->renderMonthView($request, $activeWorkers, $activeProjects, $search, $workerFilter, $projectFilter);
    }

    /**
     * Site Approvals tab for pending worker attendance submissions.
     */
    protected function renderApprovalsView(
        Request $request,
        Collection $activeWorkers,
        Collection $activeProjects,
        string $search,
        mixed $workerFilter,
        mixed $projectFilter
    ): View {
        $selectedDate = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();
        $pendingWorkerAttendances = ProjectWorkerAttendance::with(['worker', 'workDay.project', 'logger'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get();
        $pendingApprovalsCount = $pendingWorkerAttendances->count();

        return view('workers.attendance.index', [
            'viewMode'                 => 'approvals',
            'selectedDate'             => $selectedDate,
            'activeWorkers'            => $activeWorkers,
            'activeProjects'           => $activeProjects,
            'search'                   => $search,
            'workerFilter'             => $workerFilter,
            'projectFilter'            => $projectFilter,
            'pendingWorkerAttendances' => $pendingWorkerAttendances,
            'pendingApprovalsCount'    => $pendingApprovalsCount,
            'summaryCounts'            => ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'on_leave' => 0, 'not_marked' => 0],
            'attendances'              => collect(),
        ]);
    }

    /**
     * Per-Day Attendance Roster.
     *
     * @param Collection<int, Worker> $activeWorkers
     * @param Collection<int, Project> $activeProjects
     */
    protected function renderDayView(
        Request $request,
        Collection $activeWorkers,
        Collection $activeProjects,
        string $search,
        mixed $workerFilter,
        mixed $projectFilter
    ): View|StreamedResponse {
        $dateParam = $request->input('date');
        try {
            $selectedDate = $dateParam ? Carbon::parse($dateParam) : Carbon::today();
        } catch (\Throwable $e) {
            $selectedDate = Carbon::today();
        }

        // 1. Fetch all logged attendances for this date
        $attendances = ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->leftJoin('workers', 'project_worker_attendances.worker_id', '=', 'workers.id')
            ->whereDate('work_days.work_date', $selectedDate->toDateString())
            ->select('project_worker_attendances.*')
            ->with(['worker', 'workDay.project', 'logger'])
            ->orderBy('project_worker_attendances.check_in_at', 'asc')
            ->orderBy('workers.name', 'asc')
            ->get();

        $punchedByWorkerId = $attendances->keyBy('worker_id');

        // Fetch all work days logged for this date to display per-day overall site work output & reporting technician
        $workDaysToday = WorkDay::whereDate('work_date', $selectedDate->toDateString())
            ->with(['project.site', 'logger', 'attendances.worker'])
            ->get();

        $siteWorkSummaries = $workDaysToday->map(function ($wd) {
            $cabling = (float) ($wd->total_cabling_metres > 0 ? $wd->total_cabling_metres : $wd->attendances->sum('cabling_metres'));
            $cameras = (int) ($wd->total_cameras_installed > 0 ? $wd->total_cameras_installed : $wd->attendances->sum('cameras_installed'));

            return (object) [
                'work_day_id' => $wd->id,
                'project' => $wd->project,
                'project_title' => $wd->project?->title ?? 'CCTV Site',
                'site_name' => $wd->project?->site?->site_name ?? ($wd->project?->customer_name ?? 'Project Site'),
                'logger_name' => $wd->logger?->name ?? 'Technician',
                'total_cabling' => $cabling,
                'total_cameras' => $cameras,
                'workers_count' => $wd->attendances->count(),
                'worker_names' => $wd->attendances->map(fn ($a) => $a->worker?->name)->filter()->values()->all(),
                'notes' => $wd->notes,
                'created_at' => $wd->created_at,
            ];
        });

        $reportingTechNames = $siteWorkSummaries->pluck('logger_name')->unique()->values();

        // Summary metrics for the day: total site cable, total cameras, and reporting technician
        $metrics = [
            'total_present' => $attendances->count(),
            'full_day_count' => $attendances->where('attendance_type', 'full')->count(),
            'half_day_count' => $attendances->where('attendance_type', 'half')->count(),
            'total_cabling' => (float) $siteWorkSummaries->sum('total_cabling'),
            'total_cameras' => (int) $siteWorkSummaries->sum('total_cameras'),
            'reporting_technicians' => $reportingTechNames,
            'technician_display' => $reportingTechNames->isNotEmpty() ? $reportingTechNames->join(', ') : __('Direct / Office'),
        ];

        // 2. Build complete workforce roster (all active workers + any punched inactive/archived workers)
        $punchedWorkers = $attendances->map(fn ($att) => $att->worker)->filter();
        $allWorkersPool = $activeWorkers->concat($punchedWorkers)->unique('id')->values();

        $rosterItems = $allWorkersPool->map(function ($worker) use ($punchedByWorkerId) {
            /** @var ProjectWorkerAttendance|null $att */
            $att = $punchedByWorkerId->get($worker->id);
            $isPresent = !is_null($att);

            return (object) [
                'worker' => $worker,
                'worker_id' => $worker->id,
                'name' => $worker->name,
                'phone' => $worker->phone,
                'attendance' => $att,
                'is_present' => $isPresent,
                'status' => $isPresent ? 'present' : 'unpunched',
                'check_in_at' => $att?->check_in_at,
                'project' => $att?->workDay?->project,
                'project_id' => $att?->workDay?->project_id,
                'notes' => $att?->notes,
            ];
        });

        // Workforce status counts before status/project filtering
        $statusCounts = [
            'all' => $rosterItems->count(),
            'present' => $rosterItems->where('is_present', true)->count(),
            'unpunched' => $rosterItems->where('is_present', false)->count(),
        ];

        // 3. Status filter tab ('all' [default], 'present', 'unpunched' / 'absent')
        $statusFilter = strtolower((string) $request->input('status', 'all'));
        if (!in_array($statusFilter, ['all', 'present', 'unpunched', 'absent'], true)) {
            $statusFilter = 'all';
        }

        if ($statusFilter === 'present') {
            $rosterItems = $rosterItems->where('is_present', true);
        } elseif ($statusFilter === 'unpunched' || $statusFilter === 'absent') {
            $rosterItems = $rosterItems->where('is_present', false);
        }

        // 4. Worker filter
        if ($workerFilter) {
            $rosterItems = $rosterItems->where('worker_id', (int) $workerFilter);
        }

        // 5. Project filter
        if ($projectFilter) {
            $rosterItems = $rosterItems->where('project_id', (int) $projectFilter);
        }

        // 6. Search filter (name, phone, notes, project title)
        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $rosterItems = $rosterItems->filter(function ($item) use ($searchLower) {
                return str_contains(mb_strtolower($item->name ?? ''), $searchLower)
                    || str_contains(mb_strtolower($item->phone ?? ''), $searchLower)
                    || str_contains(mb_strtolower($item->notes ?? ''), $searchLower)
                    || str_contains(mb_strtolower($item->project?->title ?? ''), $searchLower);
            });
        }

        // 7. Sort: Present workers first (by check-in time), followed by unpunched workers alphabetically
        $sortedRoster = $rosterItems->sort(function ($a, $b) {
            if ($a->is_present !== $b->is_present) {
                return $a->is_present ? -1 : 1;
            }
            if ($a->is_present && $b->is_present) {
                $aTime = $a->check_in_at ? $a->check_in_at->timestamp : 0;
                $bTime = $b->check_in_at ? $b->check_in_at->timestamp : 0;
                if ($aTime !== $bTime) {
                    return $aTime <=> $bTime;
                }
            }
            return strcasecmp($a->name ?? '', $b->name ?? '');
        })->values();

        // 8. Stream CSV Export if requested
        if ($request->input('export') === 'csv') {
            return $this->exportDayViewCsv($selectedDate, $sortedRoster);
        }

        // 9. Pagination
        $perPageParam = $request->input('per_page', 20);
        $perPage = is_numeric($perPageParam) ? (int) $perPageParam : 20;
        if ($perPageParam === 'all' || $perPage <= 0) {
            $perPage = max(1, $sortedRoster->count());
        } elseif ($perPage > 200) {
            $perPage = 200;
        }

        $currentPage = Paginator::resolveCurrentPage('page') ?: 1;
        $totalItems = $sortedRoster->count();
        $currentPageItems = $sortedRoster->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $roster = new LengthAwarePaginator(
            $currentPageItems,
            $totalItems,
            $perPage,
            $currentPage,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        // List of currently unpunched active workers for the bulk punch action
        $unpunchedWorkers = $activeWorkers->whereNotIn('id', $punchedByWorkerId->keys()->toArray())->values();

        $pendingApprovalsCount = ProjectWorkerAttendance::where('approval_status', 'pending')->count();
        $pendingAttendancesToday = $attendances->where('approval_status', 'pending')->values();

        $summaryCounts = [
            'present'    => $attendances->filter(fn ($a) => ($a->status ?? 'present') === 'present' && $a->attendance_type !== 'half')->count(),
            'late'       => $attendances->where('status', 'late')->count(),
            'half_day'   => $attendances->filter(fn ($a) => $a->status === 'half_day' || $a->attendance_type === 'half')->count(),
            'absent'     => $attendances->where('status', 'absent')->count(),
            'on_leave'   => $attendances->where('status', 'on_leave')->count(),
            'not_marked' => $statusCounts['unpunched'],
        ];

        return view('workers.attendance.index', compact(
            'selectedDate',
            'roster',
            'attendances',
            'siteWorkSummaries',
            'unpunchedWorkers',
            'metrics',
            'statusCounts',
            'statusFilter',
            'perPage',
            'activeWorkers',
            'activeProjects',
            'search',
            'workerFilter',
            'projectFilter',
            'pendingApprovalsCount',
            'pendingAttendancesToday',
            'summaryCounts'
        ))->with('viewMode', 'day');
    }

    /**
     * Stream CSV export of daily attendance roster for spreadsheet analysis.
     *
     * @param \Illuminate\Support\Collection<int, object> $rosterItems
     */
    protected function exportDayViewCsv(Carbon $selectedDate, \Illuminate\Support\Collection $rosterItems): StreamedResponse
    {
        $fileName = 'worker-attendance-' . $selectedDate->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($selectedDate, $rosterItems) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            // UTF-8 BOM for Microsoft Excel compatibility
            fputs($handle, "\xEF\xBB\xBF");

            \App\Support\CsvHelper::writeRow($handle, [
                'Date',
                'Worker ID',
                'Worker Name',
                'Phone',
                'Status',
                'Project / Site',
                'Check-in Time',
                'Shift Type',
                'Cabling (m)',
                'Cameras Installed',
                'Daily Wage (INR)',
                'Extra Allowance (INR)',
                'Payment Status',
                'Logged By (Technician)',
                'Notes',
            ]);

            foreach ($rosterItems as $item) {
                $w = $item->worker;
                $att = $item->attendance;
                $p = $item->project;

                \App\Support\CsvHelper::writeRow($handle, [
                    $selectedDate->format('Y-m-d'),
                    $w?->id ?? '',
                    $w?->name ?? 'Unknown',
                    $w?->phone ?? '',
                    $item->is_present ? 'Present' : 'Absent / Not Punched',
                    $p ? ($p->title . ($p->site?->site_name ? ' (' . $p->site->site_name . ')' : '')) : ($item->is_present ? 'Direct Labor Shift' : 'Not Assigned'),
                    $att?->check_in_at ? $att->check_in_at->format('h:i A') : ($item->is_present ? 'Standard Day' : '-'),
                    $att ? ($att->attendance_type === 'half' ? 'Half Day (0.5x)' : 'Full Day (1.0x)') : 'None',
                    $att ? number_format((float) $att->cabling_metres, 1, '.', '') : '0.0',
                    $att ? (int) $att->cameras_installed : 0,
                    $att ? number_format((float) $att->total_amount, 2, '.', '') : '0.00',
                    $att ? number_format((float) $att->extra_amount, 2, '.', '') : '0.00',
                    $att ? ($att->is_paid ? 'Paid' : 'Pending') : '-',
                    $att?->logger?->name ?? ($att?->logged_by ? 'Technician #' . $att->logged_by : ($item->is_present ? 'Direct / Office' : '-')),
                    $att?->notes ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Per-Week Attendance Matrix.
     *
     * @param Collection<int, Worker> $activeWorkers
     * @param Collection<int, Project> $activeProjects
     */
    protected function renderWeekView(
        Request $request,
        Collection $activeWorkers,
        Collection $activeProjects,
        string $search,
        mixed $workerFilter,
        mixed $projectFilter
    ): View {
        $weekParam = $request->input('week');
        try {
            $weekStart = $weekParam
                ? Carbon::parse($weekParam)->startOfWeek(UnitValue::MONDAY)
                : Carbon::today()->startOfWeek(UnitValue::MONDAY);
        } catch (\Throwable $e) {
            $weekStart = Carbon::today()->startOfWeek(UnitValue::MONDAY);
        }

        $weekEnd = $weekStart->copy()->endOfWeek(UnitValue::SUNDAY);

        // Fetch all attendances for the week
        $query = ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->leftJoin('workers', 'project_worker_attendances.worker_id', '=', 'workers.id')
            ->whereBetween('work_days.work_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->select('project_worker_attendances.*', 'work_days.work_date')
            ->with(['worker', 'workDay.project', 'logger']);

        if ($workerFilter) {
            $query->where('project_worker_attendances.worker_id', $workerFilter);
        }

        if ($projectFilter) {
            $query->where('work_days.project_id', $projectFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('workers.name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('workers.phone', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        $weekAttendances = $query->get();

        // Generate the 7 days of the week
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $weekDays[] = [
                'date' => $day->toDateString(),
                'day_name' => $day->format('D'),
                'label' => $day->format('D, d M'),
                'is_today' => $day->isToday(),
            ];
        }

        // Determine list of workers to display in matrix
        $workerIdsInWeek = $weekAttendances->pluck('worker_id')->unique();
        $workersInMatrix = Worker::withTrashed()
            ->where(function ($q) use ($workerIdsInWeek) {
                $q->where('is_active', true)
                  ->orWhereIn('id', $workerIdsInWeek);
            });

        if ($workerFilter) {
            $workersInMatrix->where('id', $workerFilter);
        }

        if ($search !== '') {
            $workersInMatrix->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
        }

        $workers = $workersInMatrix->orderBy('name')->get();

        [$matrixData, $metrics] = $this->buildWeeklyMatrix($workers, $weekAttendances, $weekDays);

        return view('workers.attendance.index', compact(
            'weekStart',
            'weekEnd',
            'weekDays',
            'matrixData',
            'metrics',
            'activeWorkers',
            'activeProjects',
            'search',
            'workerFilter',
            'projectFilter'
        ))->with('viewMode', 'week');
    }

    /**
     * Compute weekly worker matrix data and aggregate metrics.
     */
    protected function buildWeeklyMatrix($workers, $weekAttendances, array $weekDays): array
    {
        $matrixData = [];
        $weeklyTotalShifts = 0.0;
        $weeklyTotalCabling = 0.0;
        $weeklyTotalCameras = 0;
        $weeklyTotalWages = 0.0;

        $attendancesByWorker = $weekAttendances->groupBy('worker_id');

        foreach ($workers as $w) {
            $workerAtts = $attendancesByWorker->get($w->id, collect());
            $dayMap = [];
            $wShifts = 0.0;
            $wCabling = 0.0;
            $wCameras = 0;
            $wWages = 0.0;

            $attsByDate = [];
            foreach ($workerAtts as $att) {
                $rawDate = $att->work_date;
                $dateKey = is_string($rawDate) ? substr($rawDate, 0, 10) : (is_object($rawDate) && method_exists($rawDate, 'toDateString') ? $rawDate->toDateString() : (string) $rawDate);
                $attsByDate[$dateKey] = $att;
            }

            foreach ($weekDays as $wd) {
                $targetDate = $wd['date'];
                $attForDay = $attsByDate[$targetDate] ?? null;

                if ($attForDay) {
                    $dayMap[$targetDate] = $attForDay;
                    $wShifts += ($attForDay->attendance_type === 'half' ? 0.5 : 1.0);
                    $wCabling += (float) $attForDay->cabling_metres;
                    $wCameras += (int) $attForDay->cameras_installed;
                    $wWages += (float) $attForDay->total_amount;
                } else {
                    $dayMap[$targetDate] = null;
                }
            }

            if ($w->is_active || $wShifts > 0) {
                $matrixData[] = [
                    'worker' => $w,
                    'days' => $dayMap,
                    'total_shifts' => $wShifts,
                    'total_cabling' => $wCabling,
                    'total_cameras' => $wCameras,
                    'total_wages' => $wWages,
                ];

                $weeklyTotalShifts += $wShifts;
                $weeklyTotalCabling += $wCabling;
                $weeklyTotalCameras += $wCameras;
                $weeklyTotalWages += $wWages;
            }
        }

        $metrics = [
            'total_shifts' => $weeklyTotalShifts,
            'total_cabling' => $weeklyTotalCabling,
            'total_cameras' => $weeklyTotalCameras,
            'total_labor_cost' => $weeklyTotalWages,
            'workers_count' => count($matrixData),
        ];

        return [$matrixData, $metrics];
    }

    /**
     * Per-Month Attendance Summary & Timesheet.
     *
     * @param Collection<int, Worker> $activeWorkers
     * @param Collection<int, Project> $activeProjects
     */
    protected function renderMonthView(
        Request $request,
        Collection $activeWorkers,
        Collection $activeProjects,
        string $search,
        mixed $workerFilter,
        mixed $projectFilter
    ): View {
        $monthParam = $request->input('month');
        try {
            $monthStart = $monthParam
                ? Carbon::parse($monthParam . '-01')->startOfMonth()
                : Carbon::today()->startOfMonth();
        } catch (\Throwable $e) {
            $monthStart = Carbon::today()->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $selectedMonth = $monthStart->format('Y-m');

        $query = ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->leftJoin('workers', 'project_worker_attendances.worker_id', '=', 'workers.id')
            ->whereBetween('work_days.work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->select('project_worker_attendances.*', 'work_days.work_date')
            ->with(['worker', 'workDay.project', 'logger']);

        if ($workerFilter) {
            $query->where('project_worker_attendances.worker_id', $workerFilter);
        }

        if ($projectFilter) {
            $query->where('work_days.project_id', $projectFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('workers.name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('workers.phone', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }

        $monthAttendances = $query->get();

        // Group by worker
        $groupedByWorker = $monthAttendances->groupBy('worker_id');
        $workerSummary = [];

        $allWorkersInSystem = Worker::withTrashed()->orderBy('name')->get();
        if ($workerFilter) {
            $allWorkersInSystem = $allWorkersInSystem->where('id', (int) $workerFilter);
        }

        [$workerSummary, $metrics] = $this->buildMonthlySummary($allWorkersInSystem, $groupedByWorker);

        return view('workers.attendance.index', compact(
            'selectedMonth',
            'monthStart',
            'monthEnd',
            'workerSummary',
            'metrics',
            'activeWorkers',
            'activeProjects',
            'search',
            'workerFilter',
            'projectFilter'
        ))->with('viewMode', 'month');
    }

    /**
     * Compute monthly worker summaries and aggregate metrics.
     */
    protected function buildMonthlySummary($workers, $groupedByWorker): array
    {
        $workerSummary = [];
        $monthTotalShifts = 0.0;
        $monthTotalCabling = 0.0;
        $monthTotalCameras = 0;
        $monthTotalGross = 0.0;
        $monthTotalPaid = 0.0;

        foreach ($workers as $w) {
            $wAtts = $groupedByWorker->get($w->id, collect());

            if ($wAtts->isEmpty() && !$w->is_active) {
                continue;
            }

            $fullDays = $wAtts->where('attendance_type', 'full')->count();
            $halfDays = $wAtts->where('attendance_type', 'half')->count();
            $totalShifts = $fullDays + ($halfDays * 0.5);
            $cabling = (float) $wAtts->sum('cabling_metres');
            $cameras = (int) $wAtts->sum('cameras_installed');
            $grossEarned = (float) $wAtts->sum('total_amount');
            $paidAmount = (float) $wAtts->where('is_paid', true)->sum('total_amount');
            $unpaidAmount = $grossEarned - $paidAmount;

            $workerSummary[] = [
                'worker' => $w,
                'full_days' => $fullDays,
                'half_days' => $halfDays,
                'total_shifts' => $totalShifts,
                'cabling' => $cabling,
                'cameras' => $cameras,
                'gross_earned' => $grossEarned,
                'paid_amount' => $paidAmount,
                'unpaid_amount' => $unpaidAmount,
                'attendances' => $wAtts->sortByDesc('work_date'),
            ];

            $monthTotalShifts += $totalShifts;
            $monthTotalCabling += $cabling;
            $monthTotalCameras += $cameras;
            $monthTotalGross += $grossEarned;
            $monthTotalPaid += $paidAmount;
        }

        $metrics = [
            'total_shifts' => $monthTotalShifts,
            'total_cabling' => $monthTotalCabling,
            'total_cameras' => $monthTotalCameras,
            'total_gross' => $monthTotalGross,
            'total_paid' => $monthTotalPaid,
            'total_unpaid' => $monthTotalGross - $monthTotalPaid,
            'active_workers' => count($workerSummary),
        ];

        return [$workerSummary, $metrics];
    }

    /**
     * Check which workers already have attendance logged for a specific date.
     * Prevents duplicate worker attendance punches across multiple technicians.
     */
    public function checkDateAttendance(Request $request): \Illuminate\Http\JsonResponse
    {
        $dateStr = $request->query('date', now()->toDateString());
        try {
            $parsedDate = Carbon::parse($dateStr)->toDateString();
        } catch (\Throwable $e) {
            $parsedDate = now()->toDateString();
        }

        $attendances = ProjectWorkerAttendance::with(['worker', 'workDay.project', 'logger'])
            ->whereHas('workDay', function ($q) use ($parsedDate) {
                $q->whereDate('work_date', $parsedDate);
            })
            ->get();

        $alreadyLogged = [];
        foreach ($attendances as $att) {
            $alreadyLogged[$att->worker_id] = [
                'worker_id' => $att->worker_id,
                'worker_name' => $att->worker?->name ?? 'Worker',
                'attendance_type' => $att->attendance_type === 'half' ? 'Half Day' : 'Full Day',
                'logger_name' => $att->logger?->name ?? __('Technician'),
                'project_title' => $att->workDay?->project?->title ?? __('Assigned Project'),
                'check_in_at' => $att->check_in_at ? $att->check_in_at->format('h:i A') : '',
            ];
        }

        return response()->json([
            'date' => $parsedDate,
            'already_logged_ids' => array_keys($alreadyLogged),
            'attendances' => $alreadyLogged,
        ]);
    }

    /**
     * Check existing daily site work output metrics for a project and date.
     */
    public function checkWorkOutput(Request $request): \Illuminate\Http\JsonResponse
    {
        $projectId = $request->query('project_id');
        $dateStr = $request->query('date', now()->toDateString());

        if (!$projectId) {
            return response()->json(['exists' => false]);
        }

        try {
            $parsedDate = Carbon::parse($dateStr)->toDateString();
        } catch (\Throwable $e) {
            $parsedDate = now()->toDateString();
        }

        $workDay = WorkDay::where('project_id', $projectId)
            ->whereDate('work_date', $parsedDate)
            ->first();

        if (!$workDay) {
            return response()->json([
                'exists' => false,
                'project_id' => (int) $projectId,
                'work_date' => $parsedDate,
                'cabling_metres' => '',
                'pvc_pipe_used' => '',
                'cameras_installed' => '',
                'extra_materials' => [],
                'work_stages' => [],
                'notes' => '',
            ]);
        }

        return response()->json([
            'exists' => true,
            'project_id' => (int) $projectId,
            'work_date' => $parsedDate,
            'cabling_metres' => (float) $workDay->total_cabling_metres,
            'pvc_pipe_used' => (float) ($workDay->total_pvc_pipe_used ?? 0),
            'cameras_installed' => (int) $workDay->total_cameras_installed,
            'extra_materials' => $workDay->extra_materials ?? [],
            'work_stages' => $workDay->work_stages ?? [],
            'notes' => $workDay->notes ?? '',
            'logger_name' => $workDay->logger?->name ?? 'Technician',
            'updated_at' => $workDay->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    /**
     * Store site daily work output only (cabling metres, PVC pipe, cameras installed, hardware, work stages, notes).
     * Dedicated method that does not require worker check-in.
     */
    public function storeWorkOutput(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'work_date' => 'required|date',
            'cabling_metres' => 'nullable|numeric|min:0',
            'pvc_pipe_used' => 'nullable|numeric|min:0',
            'cameras_installed' => 'nullable|integer|min:0',
            'extra_materials' => 'nullable|array',
            'extra_materials.nvr_units' => 'nullable|integer|min:0',
            'extra_materials.switch_units' => 'nullable|integer|min:0',
            'extra_materials.smps_units' => 'nullable|integer|min:0',
            'extra_materials.junction_boxes' => 'nullable|integer|min:0',
            'extra_materials.connectors_count' => 'nullable|integer|min:0',
            'work_stages' => 'nullable|array',
            'work_stages.*' => 'string|max:50',
            'notes' => 'nullable|string',
        ]);

        $project = Project::findOrFail($validated['project_id']);
        $workDate = Carbon::parse($validated['work_date'])->toDateString();

        DB::beginTransaction();
        try {
            $workDay = WorkDay::firstOrCreate(
                [
                    'project_id' => $project->id,
                    'work_date' => $workDate,
                ],
                [
                    'logged_by' => Auth::id() ?? 1,
                    'notes' => $validated['notes'] ?? "Site work output logged by " . (Auth::user()?->name ?? 'Technician'),
                ]
            );

            $cabling = (float) ($validated['cabling_metres'] ?? 0);
            $pvcPipe = (float) ($validated['pvc_pipe_used'] ?? 0);
            $cameras = (int) ($validated['cameras_installed'] ?? 0);
            $extraMaterials = array_filter([
                'nvr_units' => (int) ($validated['extra_materials']['nvr_units'] ?? 0),
                'switch_units' => (int) ($validated['extra_materials']['switch_units'] ?? 0),
                'smps_units' => (int) ($validated['extra_materials']['smps_units'] ?? 0),
                'junction_boxes' => (int) ($validated['extra_materials']['junction_boxes'] ?? 0),
                'connectors_count' => (int) ($validated['extra_materials']['connectors_count'] ?? 0),
            ], fn ($v) => $v > 0);
            $workStages = array_values(array_unique(array_filter($validated['work_stages'] ?? [])));

            $workDay->update([
                'logged_by' => Auth::id() ?? $workDay->logged_by,
                'total_cabling_metres' => $cabling,
                'total_pvc_pipe_used' => $pvcPipe,
                'total_cameras_installed' => $cameras,
                'extra_materials' => !empty($extraMaterials) ? $extraMaterials : null,
                'work_stages' => !empty($workStages) ? $workStages : null,
                'notes' => $validated['notes'] ?? $workDay->notes,
            ]);

            ProjectAuditLog::logChange(
                $project,
                'site_work_output_logged',
                null,
                [
                    'work_date' => $workDate,
                    'cabling_metres' => $cabling,
                    'pvc_pipe_used' => $pvcPipe,
                    'cameras_installed' => $cameras,
                    'extra_materials' => $extraMaterials,
                    'work_stages' => $workStages,
                    'logged_by' => Auth::user()?->name ?? 'Technician',
                ],
                "Daily site work output recorded: {$cabling}m cable, {$pvcPipe}m PVC pipe, {$cameras} cameras on {$workDate}"
            );

            DB::commit();

            return back()->with('status', __("Daily work output for ':project' on :date saved successfully (:cabling m cable, :pipe m PVC pipe, :cameras cameras).", [
                'project' => $project->title,
                'date' => Carbon::parse($workDate)->format('d M Y'),
                'cabling' => $cabling,
                'pipe' => $pvcPipe,
                'cameras' => $cameras,
            ]));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['project_id' => __('Failed to save work output: ') . $e->getMessage()])->withInput();
        }
    }

    /**
     * Store attendance entry with photo, shift type, and work output metrics.
     * Supports both single worker check-in and bulk multi-worker attendance logging.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'worker_id' => 'nullable|exists:workers,id',
            'worker_ids' => 'nullable|array',
            'worker_ids.*' => 'exists:workers,id',
            'project_id' => 'required|exists:projects,id',
            'work_date' => 'required|date',
            'attendance_type' => 'required|string',
            'status' => 'nullable|in:present,late,half_day,absent,on_leave',
            'location' => 'nullable|string|max:120',
            'photo' => 'nullable|image|max:8192',
            'photo_data' => 'nullable|string',
            'check_in_time' => 'nullable|string',
            'check_out_time' => 'nullable|string',
            'cabling_metres' => 'nullable|numeric|min:0',
            'cameras_installed' => 'nullable|integer|min:0',
            'extra_amount' => 'nullable|numeric|min:0',
            'extra_description' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $workerIds = [];
        if (!empty($validated['worker_ids']) && is_array($validated['worker_ids'])) {
            $workerIds = array_values(array_unique(array_filter(array_map('intval', $validated['worker_ids']))));
        } elseif (!empty($validated['worker_id'])) {
            $workerIds = [(int) $validated['worker_id']];
        }

        if (empty($workerIds)) {
            return back()->withErrors(['worker_id' => __('Please select at least one worker.')])->withInput();
        }

        $workDate = Carbon::parse($validated['work_date'])->toDateString();

        // Identify any workers who already have attendance logged for this work date across ANY project/workday
        // We allow updating existing attendance rather than blocking it
        $alreadyLoggedAttendances = ProjectWorkerAttendance::whereIn('worker_id', $workerIds)
            ->whereHas('workDay', function ($q) use ($workDate) {
                $q->whereDate('work_date', $workDate);
            })
            ->with(['worker', 'logger', 'workDay.project'])
            ->get()
            ->keyBy('worker_id');

        $workerStatus = $validated['status'] ?? 'present';
        $validated['attendance_type'] = $workerStatus === 'half_day' ? 'half' : 'full';

        $workers = Worker::whereIn('id', $workerIds)->get();
        if ($workers->isEmpty()) {
            return back()->withErrors(['worker_id' => __('Selected workers could not be found.')])->withInput();
        }

        $project = Project::findOrFail($validated['project_id']);

        $photoPath = null;
        $photoData = null;

        // 1. Process uploaded file photo
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $ext = $file->extension() ?: 'jpg';
            $filename = 'attendance_' . (count($workerIds) === 1 ? $workerIds[0] : 'bulk') . '_' . time() . '_' . uniqid() . '.' . $ext;
            $photoPath = $file->storeAs('attendance_photos', $filename, 'public');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $fileContent = @file_get_contents($file->getRealPath());
            if ($fileContent !== false) {
                $photoData = 'data:' . $mime . ';base64,' . base64_encode($fileContent);
            }
        } elseif (!empty($validated['photo_data']) && str_starts_with($validated['photo_data'], 'data:image')) {
            // 2. Process base64 camera image
            $photoData = $validated['photo_data'];
            $data = preg_replace('/^data:image\/\w+;base64,/', '', $photoData);
            $data = str_replace(' ', '+', $data);
            $filename = 'attendance_' . (count($workerIds) === 1 ? $workerIds[0] : 'bulk') . '_' . time() . '_' . uniqid() . '.jpg';
            $photoPath = 'attendance_photos/' . $filename;
            try {
                Storage::disk('public')->put($photoPath, base64_decode($data));
            } catch (\Throwable $t) {
                // Ignore ephemeral disk write failure if database base64 is active
            }
        }

        DB::beginTransaction();
        try {
            $workDate = Carbon::parse($validated['work_date'])->toDateString();

            // Find or create WorkDay for this project and date
            $workDay = WorkDay::firstOrCreate(
                [
                    'project_id' => $project->id,
                    'work_date' => $workDate,
                ],
                [
                    'logged_by' => Auth::id() ?? 1,
                    'notes' => "Attendance logged via Attendance Maintenance by " . (Auth::user()?->name ?? 'System'),
                ]
            );

            $updateData = [
                'logged_by' => Auth::id() ?? $workDay->logged_by,
            ];
            if ($request->filled('cabling_metres')) {
                $updateData['total_cabling_metres'] = (float) $validated['cabling_metres'];
            }
            if ($request->filled('cameras_installed')) {
                $updateData['total_cameras_installed'] = (int) $validated['cameras_installed'];
            }
            if ($request->filled('notes')) {
                $updateData['notes'] = $validated['notes'];
            }
            $workDay->update($updateData);

            $isAbsentOrLeave = in_array($workerStatus, ['absent', 'on_leave'], true);
            $multiplier = $isAbsentOrLeave ? 0.0 : (($validated['attendance_type'] === 'half') ? 0.5 : 1.0);

            $checkInAt = $isAbsentOrLeave ? null : now();
            if (!$isAbsentOrLeave && !empty($validated['check_in_time'])) {
                try {
                    $checkInAt = Carbon::parse($workDate . ' ' . $validated['check_in_time']);
                } catch (\Throwable $t) {
                    $checkInAt = now();
                }
            }

            $checkOutAt = null;
            if (!$isAbsentOrLeave && !empty($validated['check_out_time'])) {
                try {
                    $checkOutAt = Carbon::parse($workDate . ' ' . $validated['check_out_time']);
                } catch (\Throwable $t) {
                    $checkOutAt = null;
                }
            }

            $isAdmin = Auth::user()?->isAdmin() ?? false;
            $isTechnician = Auth::user()?->isTechnician() ?? false;
            $approvalStatus = $isAdmin ? 'approved' : 'pending';
            $approvedBy = $isAdmin ? Auth::id() : null;
            $approvedAt = $isAdmin ? now() : null;

            $savedWorkerNames = [];
            $updatedWorkerNames = [];
            foreach ($workers as $worker) {
                $dailyRate = (float) ($worker->daily_rate > 0 ? $worker->daily_rate : 700.00);
                $basePay = $dailyRate * $multiplier;
                $totalAmount = $basePay;

                // 1. Check if record already exists for this work day and worker
                $attendance = ProjectWorkerAttendance::where('work_day_id', $workDay->id)
                    ->where('worker_id', $worker->id)
                    ->first();

                // 2. If not on this work day, check if worker had attendance logged on another project for the same date
                if (!$attendance && isset($alreadyLoggedAttendances[$worker->id])) {
                    $attendance = $alreadyLoggedAttendances[$worker->id];
                }

                if ($attendance) {
                    $attendance->update([
                        'work_day_id' => $workDay->id, // Re-assigns to current site if moved
                        'attendance_type' => $validated['attendance_type'],
                        'status' => $workerStatus,
                        'location' => !empty($validated['location']) ? trim((string) $validated['location']) : $attendance->location,
                        'photo_path' => $photoPath ?: $attendance->photo_path,
                        'photo_data' => $photoData ?: $attendance->photo_data,
                        'check_in_at' => $attendance->check_in_at ?: $checkInAt,
                        'check_out_at' => $checkOutAt ?: $attendance->check_out_at,
                        'daily_rate_snapshot' => $dailyRate,
                        'rate_applied' => $basePay,
                        'cabling_metres' => 0,
                        'cameras_installed' => 0,
                        'cabling_rate' => 0,
                        'cabling_amount' => 0,
                        'extra_amount' => 0,
                        'extra_description' => null,
                        'total_amount' => $totalAmount,
                        'notes' => $validated['notes'] ?? $attendance->notes,
                        'approval_status' => $approvalStatus,
                        'logged_by' => Auth::id(), // Updated by current technician
                        'approved_by' => $approvedBy,
                        'approved_at' => $approvedAt,
                    ]);
                    $updatedWorkerNames[] = $worker->name;
                } else {
                    $attendance = ProjectWorkerAttendance::create([
                        'work_day_id' => $workDay->id,
                        'worker_id' => $worker->id,
                        'attendance_type' => $validated['attendance_type'],
                        'status' => $workerStatus,
                        'location' => !empty($validated['location']) ? trim((string) $validated['location']) : null,
                        'photo_path' => $photoPath,
                        'photo_data' => $photoData,
                        'check_in_at' => $checkInAt,
                        'check_out_at' => $checkOutAt,
                        'daily_rate_snapshot' => $dailyRate,
                        'rate_applied' => $basePay,
                        'cabling_metres' => 0,
                        'cameras_installed' => 0,
                        'cabling_rate' => 0,
                        'cabling_amount' => 0,
                        'extra_amount' => 0,
                        'extra_description' => null,
                        'total_amount' => $totalAmount,
                        'notes' => $validated['notes'] ?? null,
                        'approval_status' => $approvalStatus,
                        'logged_by' => Auth::id(),
                        'approved_by' => $approvedBy,
                        'approved_at' => $approvedAt,
                    ]);
                }
                $savedWorkerNames[] = $worker->name;
            }

            ProjectAuditLog::logChange(
                $project,
                count($workers) > 1 ? 'bulk_worker_attendance_logged' : 'worker_attendance_logged',
                null,
                [
                    'workers_count' => count($workers),
                    'worker_names' => implode(', ', $savedWorkerNames),
                    'attendance_type' => $validated['attendance_type'],
                    'work_date' => $workDate,
                    'approval_status' => $approvalStatus,
                    'has_photo' => !empty($photoPath) || !empty($photoData),
                ],
                count($workers) > 1
                    ? "Bulk attendance logged for " . count($workers) . " workers (" . implode(', ', $savedWorkerNames) . ") on " . $workDate . " (" . $validated['attendance_type'] . " shift)" . ($isTechnician ? ' - Pending Review' : '')
                    : "Attendance logged for worker {$workers->first()->name} on {$workDate} ({$validated['attendance_type']} day)" . ($isTechnician ? ' - Pending Review' : '')
            );

            // Notify Admin if logged by a Technician or Employee (non-admin)
            if (!$isAdmin) {
                $submitterName = Auth::user()?->name ?? ($isTechnician ? 'Technician' : 'Employee');
                $submitterRole = $isTechnician ? 'Technician' : 'Employee';
                $wNamesStr = implode(', ', $savedWorkerNames);
                $notifMsg = count($workers) > 1
                    ? "{$submitterRole} {$submitterName} submitted worker attendance for " . count($workers) . " workers ({$wNamesStr}) on project {$project->title}. Please review and accept/reject."
                    : "{$submitterRole} {$submitterName} submitted worker attendance for {$workers->first()->name} on project {$project->title}. Please review and accept/reject.";

                \App\Services\HeaderNotificationService::notifyAdminAndStaffOfAttendance(
                    "Worker Attendance: {$submitterName} on {$project->title}",
                    $notifMsg,
                    route('attendance.overview') . '#pending-approvals'
                );
            }

            DB::commit();

            $hasUpdates = !empty($updatedWorkerNames);
            if ($isTechnician) {
                if ($hasUpdates && count($updatedWorkerNames) === count($workers)) {
                    $statusMessage = count($workers) > 1
                        ? __('Attendance updated for :count workers on site and submitted for Admin approval.', ['count' => count($workers)])
                        : __('Attendance for :name updated to :shift on :project and submitted for Admin approval.', ['name' => $workers->first()->name, 'shift' => $validated['attendance_type'] . ' day', 'project' => $project->title]);
                } else {
                    $statusMessage = count($workers) > 1
                        ? __('Attendance for :count workers saved on site and submitted for Admin approval.', ['count' => count($workers)])
                        : __('Attendance for :name saved on site and submitted for Admin approval.', ['name' => $workers->first()->name]);
                }
            } elseif (!$isAdmin) {
                $statusMessage = count($workers) > 1
                    ? __('Attendance recorded for :count workers on :project and submitted for Admin approval.', ['count' => count($workers), 'project' => $project->title])
                    : __('Attendance recorded for :name on :date and submitted for Admin approval.', ['name' => $workers->first()->name, 'date' => $workDate]);
            } else {
                $statusMessage = count($workers) > 1
                    ? __('Bulk attendance marked/updated for :count workers on :project.', ['count' => count($workers), 'project' => $project->title])
                    : __('Attendance successfully recorded/updated for :name on :date.', ['name' => $workers->first()->name, 'date' => $workDate]);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $statusMessage,
                    'redirect_url' => $request->boolean('return_back')
                        ? url()->previous()
                        : ($isTechnician ? route('technician.dashboard') : route('workers.attendance.index', ['date' => $workDate, 'view' => 'day'])),
                ]);
            }

            if ($isTechnician || $request->boolean('return_back')) {
                return back()->with('status', $statusMessage);
            }

            return redirect()->route('workers.attendance.index', [
                'date' => $workDate,
                'view' => 'day'
            ])->with('status', $statusMessage);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error storing worker attendance: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Failed to log attendance: :error', ['error' => $e->getMessage()])
                ], 422);
            }

            return redirect()->back()->with('error', __('Failed to log attendance: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Delete an attendance record.
     */
    public function destroy(ProjectWorkerAttendance $attendance): RedirectResponse
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only administrators can remove worker attendance records.');
        }

        if ($attendance->is_paid) {
            return redirect()->back()->with('error', 'Cannot delete this attendance record as wages have already been settled and locked.');
        }

        $workerName = $attendance->worker?->name ?? 'Worker';
        $workDate = $attendance->workDay?->work_date ? Carbon::parse($attendance->workDay->work_date)->toDateString() : 'date';

        // Delete photo if exists
        if ($attendance->photo_path && Storage::disk('public')->exists($attendance->photo_path)) {
            Storage::disk('public')->delete($attendance->photo_path);
        }

        $attendance->delete();

        return redirect()->back()->with('status', "Attendance record for {$workerName} on {$workDate} has been removed.");
    }

    /**
     * Stream attendance photo with local disk caching and database persistence fallback.
     */
    public function streamPhoto(ProjectWorkerAttendance $attendance)
    {
        // 1. If photo exists on local public disk, serve it directly
        if ($attendance->photo_path) {
            $cleanPath = ltrim(str_replace('public/', '', $attendance->photo_path), '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                return response()->file(Storage::disk('public')->path($cleanPath), [
                    'Cache-Control' => 'private, max-age=31536000, immutable',
                ])->setPrivate();
            }
        }

        // 2. If not on local disk, check photo_data in database
        if (!empty($attendance->photo_data)) {
            $data = $attendance->photo_data;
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
                // Cache to local disk for fast subsequent file serving
                if ($attendance->photo_path) {
                    $cleanPath = ltrim(str_replace('public/', '', $attendance->photo_path), '/');
                    try {
                        Storage::disk('public')->put($cleanPath, $binary);
                    } catch (\Throwable $e) {
                        // ignore disk write errors in read-only containers
                    }
                }

                return response($binary, 200, [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'private, max-age=31536000, immutable',
                ]);
            }
        }

        // Return a clean initials SVG avatar fallback with 200 OK so broken 404 images never appear
        $initials = collect(explode(' ', $attendance->worker?->name ?? 'Worker'))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'W';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#047857"/></linearGradient></defs>'
            . '<rect width="128" height="128" rx="64" fill="url(#g)"/>'
            . '<text x="50%" y="54%" text-anchor="middle" dominant-baseline="middle" fill="#ffffff" font-family="system-ui, -apple-system, sans-serif" font-size="44" font-weight="700">'
            . htmlspecialchars($initials) . '</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Fallback direct storage handler when web server falls through to Laravel on 404 for attendance_photos/{filename}.
     */
    public function serveStoragePhoto(string $filename)
    {
        $path = 'attendance_photos/' . $filename;
        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path), [
                'Cache-Control' => 'private, max-age=31536000, immutable',
            ])->setPrivate();
        }

        $attendance = null;
        try {
            $attendance = ProjectWorkerAttendance::where('photo_path', \App\Support\SearchHelper::likeOperator(), '%' . $filename)->first();
            if ($attendance && !empty($attendance->photo_data)) {
                $data = $attendance->photo_data;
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
            // Fall through to SVG fallback
        }

        // Return a clean initials SVG avatar fallback with 200 OK so broken 404 images never appear
        $initials = collect(explode(' ', $attendance?->worker?->name ?? 'Worker'))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'W';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#047857"/></linearGradient></defs>'
            . '<rect width="128" height="128" rx="64" fill="url(#g)"/>'
            . '<text x="50%" y="54%" text-anchor="middle" dominant-baseline="middle" fill="#ffffff" font-family="system-ui, -apple-system, sans-serif" font-size="44" font-weight="700">'
            . htmlspecialchars($initials) . '</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Quick single-click status mark (P / L / A) for a worker on a given date.
     */
    public function quickMark(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'worker_id' => 'required|exists:workers,id',
            'work_date' => 'required|date',
            'status'    => 'required|in:present,late,half_day,absent,on_leave',
        ]);

        $workDate = Carbon::parse($validated['work_date'])->toDateString();
        $worker = Worker::findOrFail($validated['worker_id']);
        $status = $validated['status'];

        $existing = ProjectWorkerAttendance::where('worker_id', $worker->id)
            ->whereHas('workDay', fn ($q) => $q->whereDate('work_date', $workDate))
            ->first();

        $projectId = $existing?->workDay?->project_id
            ?? Project::whereIn('status', ['in_progress', 'scheduled', 'draft'])->value('id')
            ?? Project::value('id');

        if (!$projectId) {
            return back()->with('error', __('Please create at least one Project before marking worker attendance.'));
        }

        $workDay = WorkDay::firstOrCreate(
            ['project_id' => $projectId, 'work_date' => $workDate],
            ['logged_by' => Auth::id(), 'is_locked' => false]
        );

        $isAbsentOrLeave = in_array($status, ['absent', 'on_leave'], true);
        $attType = $status === 'half_day' ? 'half' : 'full';
        $dailyRate = (float) ($worker->daily_rate > 0 ? $worker->daily_rate : 700.00);
        $multiplier = $isAbsentOrLeave ? 0.0 : ($attType === 'half' ? 0.5 : 1.0);
        $isAdmin = Auth::user()?->isAdmin() ?? false;

        $payload = [
            'work_day_id'         => $workDay->id,
            'worker_id'           => $worker->id,
            'attendance_type'     => $attType,
            'status'              => $status,
            'check_in_at'         => $isAbsentOrLeave ? null : Carbon::parse($workDate . ' ' . ($status === 'late' ? '10:00' : '09:00')),
            'check_out_at'        => $isAbsentOrLeave ? null : Carbon::parse($workDate . ' ' . ($attType === 'half' ? '13:00' : '18:00')),
            'daily_rate_snapshot' => $dailyRate,
            'rate_applied'        => $dailyRate * $multiplier,
            'total_amount'        => $dailyRate * $multiplier,
            'approval_status'     => $isAdmin ? 'approved' : 'pending',
            'logged_by'           => Auth::id(),
            'approved_by'         => $isAdmin ? Auth::id() : null,
            'approved_at'         => $isAdmin ? now() : null,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            ProjectWorkerAttendance::create($payload);
        }

        return back()->with('status', __('Marked :name as :status.', ['name' => $worker->name, 'status' => ucfirst(str_replace('_', ' ', $status))]));
    }

    /**
     * Bulk mark all unmarked active workers as present or absent for a date.
     */
    public function batchStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'work_date' => 'required|date',
            'status'    => 'required|in:present,absent',
        ]);

        $workDate = Carbon::parse($validated['work_date'])->toDateString();
        $status = $validated['status'];

        $projectId = Project::whereIn('status', ['in_progress', 'scheduled', 'draft'])->value('id')
            ?? Project::value('id');

        if (!$projectId) {
            return back()->with('error', __('Please create at least one Project before marking worker attendance.'));
        }

        $workDay = WorkDay::firstOrCreate(
            ['project_id' => $projectId, 'work_date' => $workDate],
            ['logged_by' => Auth::id(), 'is_locked' => false]
        );

        $markedIds = ProjectWorkerAttendance::whereHas('workDay', fn ($q) => $q->whereDate('work_date', $workDate))
            ->pluck('worker_id')
            ->all();

        $unmarkedWorkers = Worker::where('is_active', true)->whereNotIn('id', $markedIds)->get();
        $isAdmin = Auth::user()?->isAdmin() ?? false;
        $isAbsent = $status === 'absent';

        foreach ($unmarkedWorkers as $worker) {
            $dailyRate = (float) ($worker->daily_rate > 0 ? $worker->daily_rate : 700.00);
            ProjectWorkerAttendance::create([
                'work_day_id'         => $workDay->id,
                'worker_id'           => $worker->id,
                'attendance_type'     => 'full',
                'status'              => $status,
                'check_in_at'         => $isAbsent ? null : Carbon::parse($workDate . ' 09:00'),
                'check_out_at'        => $isAbsent ? null : Carbon::parse($workDate . ' 18:00'),
                'daily_rate_snapshot' => $dailyRate,
                'rate_applied'        => $isAbsent ? 0 : $dailyRate,
                'total_amount'        => $isAbsent ? 0 : $dailyRate,
                'approval_status'     => $isAdmin ? 'approved' : 'pending',
                'logged_by'           => Auth::id(),
                'approved_by'         => $isAdmin ? Auth::id() : null,
                'approved_at'         => $isAdmin ? now() : null,
            ]);
        }

        return back()->with('status', __('Marked :count unmarked workers as :status.', ['count' => $unmarkedWorkers->count(), 'status' => $status]));
    }

    /**
     * Accept (approve) worker site attendance.
     */
    public function acceptWorkerAttendance(Request $request, ProjectWorkerAttendance $attendance): RedirectResponse
    {
        $attendance->update([
            'approval_status'  => 'approved',
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
            'rejection_reason' => null,
        ]);

        \App\Services\HeaderNotificationService::clearCacheForOfficeUsers();

        return back()->with('status', __('Worker attendance for :name accepted and saved to official project records.', ['name' => $attendance->worker?->name ?? 'Worker']));
    }

    /**
     * Reject worker site attendance.
     */
    public function rejectWorkerAttendance(Request $request, ProjectWorkerAttendance $attendance): RedirectResponse
    {
        $reason = $request->input('rejection_reason', __('Not approved by office'));
        $attendance->update([
            'approval_status'  => 'rejected',
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
            'rejection_reason' => $reason,
        ]);

        \App\Services\HeaderNotificationService::clearCacheForOfficeUsers();

        return back()->with('status', __('Worker attendance for :name has been rejected.', ['name' => $attendance->worker?->name ?? 'Worker']));
    }

    /**
     * Bulk accept worker site attendances.
     */
    public function bulkAcceptWorkers(Request $request): RedirectResponse
    {
        $query = ProjectWorkerAttendance::where('approval_status', 'pending');
        if ($request->filled('ids') && is_array($request->input('ids'))) {
            $query->whereIn('id', $request->input('ids'));
        } elseif ($request->filled('date') && $request->input('date') !== 'all') {
            $query->whereHas('workDay', function ($q) use ($request) {
                $q->whereDate('work_date', $request->input('date'));
            });
        }
        $count = $query->count();
        if ($count > 0) {
            $query->update([
                'approval_status'  => 'approved',
                'approved_by'      => Auth::id(),
                'approved_at'      => now(),
                'rejection_reason' => null,
            ]);
        }

        \App\Services\HeaderNotificationService::clearCacheForOfficeUsers();

        return back()->with('status', $count > 0 
            ? __('Successfully accepted :count worker attendance records into official project records.', ['count' => $count])
            : __('No pending worker attendance records found to accept.')
        );
    }

    /**
     * Export Weekly or Monthly Field Worker Attendance Report in PDF or Excel (.xls) format.
     */
    public function export(Request $request)
    {
        $period = $request->input('period') === 'monthly' ? 'monthly' : 'weekly';
        $format = $request->input('format') === 'excel' ? 'excel' : 'pdf';

        $workerFilter = $request->input('worker_id');
        $projectFilter = $request->input('project_id');
        $search = trim((string) $request->input('search', ''));

        $workersQuery = Worker::approved()->where('is_active', true)->orderBy('name');
        if ($workerFilter) {
            $workersQuery->where('id', $workerFilter);
        }
        if ($search !== '') {
            $workersQuery->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
        }
        $workers = $workersQuery->get();

        if ($request->filled('start_date') && $request->filled('end_date')) {
            try {
                $start = Carbon::parse($request->input('start_date'))->startOfDay();
                $end = Carbon::parse($request->input('end_date'))->startOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end, $start];
                }
                $periodLabel = $start->format('d M Y') . ' to ' . $end->format('d M Y');
                $filename = "worker-attendance-{$period}-" . $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d');
            } catch (\Throwable $e) {
                $start = Carbon::today()->startOfWeek(UnitValue::MONDAY);
                $end = $start->copy()->endOfWeek(UnitValue::SUNDAY);
                $periodLabel = $start->format('d M Y') . ' to ' . $end->format('d M Y');
                $filename = 'worker-attendance-weekly-' . $start->format('Y-m-d');
            }
        } elseif ($period === 'weekly') {
            $weekParam = $request->input('week');
            try {
                $start = $weekParam
                    ? Carbon::parse($weekParam)->startOfWeek(UnitValue::MONDAY)
                    : Carbon::today()->startOfWeek(UnitValue::MONDAY);
            } catch (\Throwable $e) {
                $start = Carbon::today()->startOfWeek(UnitValue::MONDAY);
            }
            $end = $start->copy()->endOfWeek(UnitValue::SUNDAY);
            $periodLabel = $start->format('d M Y') . ' to ' . $end->format('d M Y');
            $filename = 'worker-attendance-weekly-' . $start->format('Y-m-d');
        } else {
            $monthParam = $request->input('month');
            try {
                $start = $monthParam
                    ? Carbon::parse($monthParam . '-01')->startOfMonth()
                    : Carbon::today()->startOfMonth();
            } catch (\Throwable $e) {
                $start = Carbon::today()->startOfMonth();
            }
            $end = $start->copy()->endOfMonth();
            $periodLabel = $start->format('F Y');
            $filename = 'worker-attendance-monthly-' . $start->format('Y-m');
        }

        $dates = [];
        for ($c = $start->copy(); $c->lte($end); $c->addDay()) {
            $dates[] = $c->toDateString();
        }

        $attsQuery = ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->whereBetween('work_days.work_date', [$start->toDateString(), $end->toDateString()])
            ->select('project_worker_attendances.*', 'work_days.work_date');
        if ($projectFilter) {
            $attsQuery->where('work_days.project_id', $projectFilter);
        }
        $records = $attsQuery->get()
            ->groupBy(fn ($r) => $r->worker_id . '::' . Carbon::parse($r->work_date)->toDateString());

        $nowIst = now('Asia/Kolkata');
        $todayIst = $nowIst->toDateString();
        $reportRows = [];

        foreach ($dates as $ds) {
            $autoAbsent = ($ds < $todayIst) || ($ds === $todayIst && $nowIst->hour >= 12);
            $dateLabel = Carbon::parse($ds)->format('d M Y');

            foreach ($workers as $w) {
                $rec = $records->get($w->id . '::' . $ds)?->first();
                $statusLabel = match ($rec?->status) {
                    'present'  => 'Present',
                    'late'     => 'Late',
                    'half_day' => 'Half Day',
                    'absent'   => 'Absent',
                    'on_leave' => 'On Leave',
                    default    => $rec
                        ? ($rec->attendance_type === 'half' ? 'Half Day' : 'Present')
                        : ($autoAbsent ? 'Absent' : 'Not Marked'),
                };

                $reportRows[] = [
                    'date'        => $dateLabel,
                    'name'        => $w->name,
                    'emp_no'      => $w->employee_code ?: ('WRK-' . str_pad((string) $w->id, 3, '0', STR_PAD_LEFT)),
                    'designation' => $w->designation ?: ($w->skills ?: 'Field Worker'),
                    'status'      => $statusLabel,
                    'time_in'     => $rec?->check_in_at ? $rec->check_in_at->format('h:i A') : '—',
                    'time_out'    => $rec?->check_out_at ? $rec->check_out_at->format('h:i A') : '—',
                ];
            }
        }

        $viewData = [
            'period'      => $period,
            'periodLabel' => $periodLabel,
            'reportRows'  => $reportRows,
        ];

        if ($format === 'excel') {
            $headers = ['S.No', 'Date', 'Name', 'Emp No', 'Designation', 'Status', 'Time In', 'Time Out'];
            $rows = [];
            foreach (array_values($reportRows) as $idx => $row) {
                $rows[] = [
                    $idx + 1,
                    $row['date'] ?? '',
                    $row['name'] ?? '',
                    $row['emp_no'] ?? '',
                    $row['designation'] ?? '',
                    $row['status'] ?? '',
                    $row['time_in'] ?? '—',
                    $row['time_out'] ?? '—',
                ];
            }

            return \App\Support\SimpleXlsxExporter::download(
                'Field Worker Attendance Report (' . ucfirst($period) . ') - ' . $periodLabel,
                $headers,
                $rows,
                $filename
            );
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('workers.attendance.report-pdf', $viewData)
            ->setPaper('a4', 'landscape')
            ->download($filename . '.pdf');
    }
}
