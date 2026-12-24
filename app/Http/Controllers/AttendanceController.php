<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Combined Employee & Field Worker Attendance Overview (no salary or cost data).
     */
    public function overview(Request $request): View
    {
        $nowIst = now('Asia/Kolkata');
        $todayIst = $nowIst->toDateString();
        $selectedDate = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : $todayIst;

        $markUnmarkedAsAbsent = ($selectedDate < $todayIst)
            || ($selectedDate === $todayIst && $nowIst->hour >= 12);
        $defaultMissingStatus = $markUnmarkedAsAbsent ? 'absent' : 'unmarked';

        $employees = User::whereIn('role', ['admin', 'staff', 'technician'])
            ->orderBy('name')
            ->get();
        $totalEmployees = $employees->count();
        $technicianCount = $employees->where('role', 'technician')->count();
        $staffCount = $employees->where('role', 'staff')->count();
        $adminCount = $employees->where('role', 'admin')->count();

        $todayEmployeeAttendances = EmployeeAttendance::with(['project.site'])
            ->whereDate('date', $selectedDate)
            ->get()
            ->keyBy('user_id');

        $empPresentCount = $todayEmployeeAttendances->where('status', 'present')->count();
        $lateCount = $todayEmployeeAttendances->where('status', 'late')->count();
        $halfDayCount = $todayEmployeeAttendances->where('status', 'half_day')->count();
        $leaveCount = $todayEmployeeAttendances->where('status', 'on_leave')->count();
        $markedAbsentCount = $todayEmployeeAttendances->where('status', 'absent')->count();
        $empMissingCount = max(0, $totalEmployees - $todayEmployeeAttendances->count());
        $empAbsentTotal = $markedAbsentCount + ($markUnmarkedAsAbsent ? $empMissingCount : 0);
        $empUnmarkedCount = $markUnmarkedAsAbsent ? 0 : $empMissingCount;

        $employeeRoster = $employees->map(function ($emp) use ($todayEmployeeAttendances, $defaultMissingStatus) {
            $att = $todayEmployeeAttendances->get($emp->id);
            $proj = $att?->project;
            $isAssigned = $proj ? ((int) $proj->lead_technician_id === (int) $emp->id || (int) $proj->assigned_to === (int) $emp->id) : false;
            $projLabel = $proj ? ($proj->title . ($proj->site?->name ? ' — ' . $proj->site->name : '')) : null;
            return [
                'kind'          => 'employee',
                'id'            => $emp->id,
                'name'          => $emp->name,
                'subtitle'      => $emp->email,
                'role'          => $emp->role,
                'location'      => $att && $att->location_type ? ucwords(str_replace('_', ' ', $att->location_type)) : '—',
                'status'        => $att?->status ?? $defaultMissingStatus,
                'time_in'       => $att ? $att->formatted_clock_in : '—',
                'time_out'      => $att ? $att->formatted_clock_out : '—',
                'project_title' => $projLabel,
                'is_assigned'   => $isAssigned,
            ];
        });

        $workers = \App\Models\Worker::where('is_active', true)->orderBy('name')->get();
        $totalWorkers = $workers->count();

        $todayWorkerAttendances = \App\Models\ProjectWorkerAttendance::with(['worker', 'workDay.project.site'])
            ->whereHas('workDay', fn ($q) => $q->whereDate('work_date', $selectedDate))
            ->get()
            ->keyBy('worker_id');

        $workerPresentCount = $todayWorkerAttendances->count();
        $workerMissingCount = max(0, $totalWorkers - $workerPresentCount);
        $workerAbsentTotal = $markUnmarkedAsAbsent ? $workerMissingCount : 0;
        $workerUnmarkedCount = $markUnmarkedAsAbsent ? 0 : $workerMissingCount;

        $workerRoster = $workers->map(function ($w) use ($todayWorkerAttendances, $defaultMissingStatus) {
            $att = $todayWorkerAttendances->get($w->id);
            $project = $att?->workDay?->project;
            $siteLabel = $project ? ($project->title . ($project->site?->name ? ' — ' . $project->site->name : '')) : null;
            $isAssigned = $project ? (!empty($project->lead_technician_id) || !empty($project->assigned_to)) : false;
            return [
                'kind'          => 'worker',
                'id'            => $w->id,
                'name'          => $w->name,
                'subtitle'      => $w->skills ?: 'Field Worker',
                'role'          => 'field_worker',
                'location'      => $att ? ($project?->site?->name ?: 'On Site') : '—',
                'status'        => $att ? 'present' : $defaultMissingStatus,
                'project_title' => $siteLabel,
                'is_assigned'   => $isAssigned,
                'time_in'       => $att?->check_in_at ? $att->check_in_at->format('h:i A') : '—',
                'time_out'      => $att?->check_out_at ? $att->check_out_at->format('h:i A') : '—',
            ];
        });

        $combinedRoster = $employeeRoster->concat($workerRoster)->values();

        $pendingEmpAttendances = EmployeeAttendance::with(['user', 'project'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get();
        $pendingWorkerAttendances = \App\Models\ProjectWorkerAttendance::with(['worker', 'workDay.project', 'logger'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get();
        $pendingTechCount = $pendingEmpAttendances->count();
        $pendingWorkerCount = $pendingWorkerAttendances->count();
        $pendingLeavesCount = \App\Models\LeaveRequest::where('status', 'pending')->count();
        $recentLeaves = \App\Models\LeaveRequest::with('user')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $selectedCarbon = Carbon::parse($selectedDate);
        $weekStart = $selectedCarbon->copy()->subDays(6)->toDateString();
        $recentEmpRecs = EmployeeAttendance::whereBetween('date', [$weekStart, $selectedDate])->get()
            ->groupBy(fn ($r) => Carbon::parse($r->date)->toDateString());
        $recentWorkerRecs = \App\Models\ProjectWorkerAttendance::with('workDay')
            ->whereHas('workDay', fn ($q) => $q->whereBetween('work_date', [$weekStart, $selectedDate]))
            ->get()
            ->groupBy(fn ($r) => Carbon::parse($r->workDay->work_date)->toDateString());

        $attendanceTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $selectedCarbon->copy()->subDays($i);
            $ds = $d->toDateString();
            $dayEmp = $recentEmpRecs->get($ds, collect());
            $dayWork = $recentWorkerRecs->get($ds, collect());
            $dayAutoAbsent = ($ds < $todayIst) || ($ds === $todayIst && $nowIst->hour >= 12);
            $dayEmpMissing = $dayAutoAbsent ? max(0, $totalEmployees - $dayEmp->count()) : 0;
            $dayWorkMissing = $dayAutoAbsent ? max(0, $totalWorkers - $dayWork->count()) : 0;

            $attendanceTrend[] = [
                'date'     => $d->format('D j'),
                'present'  => $dayEmp->whereIn('status', ['present', 'late', 'half_day'])->count() + $dayWork->count(),
                'absent'   => $dayEmp->where('status', 'absent')->count() + $dayEmpMissing + $dayWorkMissing,
                'on_leave' => $dayEmp->where('status', 'on_leave')->count(),
            ];
        }

        $projects = \App\Models\Project::with(['site', 'tasks:id,project_id,assigned_to'])->orderBy('title')->get();
        $workerProjectMap = \App\Models\ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->select('project_worker_attendances.worker_id', 'work_days.project_id')
            ->distinct()
            ->get()
            ->groupBy('worker_id')
            ->map(fn ($rows) => $rows->pluck('project_id')->map(fn ($id) => (int) $id)->unique()->values()->all())
            ->all();

        return view('attendance.overview', [
            'selectedDate'          => $selectedDate,
            'employees'             => $employees,
            'workers'               => $workers,
            'projects'              => $projects,
            'workerProjectMap'      => $workerProjectMap,
            'totalEmployees'        => $totalEmployees,
            'technicianCount'       => $technicianCount,
            'staffCount'            => $staffCount,
            'adminCount'            => $adminCount,
            'empPresentCount'          => $empPresentCount + $halfDayCount,
            'lateCount'                => $lateCount,
            'leaveCount'               => $leaveCount,
            'empAbsentTotal'           => $empAbsentTotal,
            'workerAbsentTotal'        => $workerAbsentTotal,
            'absentCount'              => $empAbsentTotal + $workerAbsentTotal,
            'empUnmarkedCount'         => $empUnmarkedCount,
            'totalWorkers'             => $totalWorkers,
            'workerPresentCount'       => $workerPresentCount,
            'workerUnmarkedCount'      => $workerUnmarkedCount,
            'combinedRoster'           => $combinedRoster,
            'markUnmarkedAsAbsent'     => $markUnmarkedAsAbsent,
            'combinedPresentCount'     => $empPresentCount + $halfDayCount + $workerPresentCount,
            'combinedUnmarkedCount'    => $empUnmarkedCount + $workerUnmarkedCount,
            'pendingTechCount'         => $pendingTechCount,
            'pendingWorkerCount'       => $pendingWorkerCount,
            'pendingEmpAttendances'    => $pendingEmpAttendances,
            'pendingWorkerAttendances' => $pendingWorkerAttendances,
            'pendingLeavesCount'       => $pendingLeavesCount,
            'recentLeaves'          => $recentLeaves,
            'attendanceTrend'       => $attendanceTrend,
        ]);
    }

    /**
     * Display the Employee Attendance Management System with separate Daily, Weekly, and Monthly Analysis & Views.
     */
    public function index(Request $request): View
    {
        $tab = in_array($request->input('tab'), ['daily', 'weekly', 'monthly', 'approvals']) 
            ? (string) $request->input('tab') 
            : 'daily';

        $selectedDate = $request->filled('date') 
            ? Carbon::parse($request->input('date'))->toDateString() 
            : now()->toDateString();

        $selectedMonth = $request->filled('month') 
            ? Carbon::parse($request->input('month'))->format('Y-m') 
            : Carbon::parse($selectedDate)->format('Y-m');

        $weekInput = (string) $request->input('week_date', $selectedDate);
        $weekCarbon = Carbon::parse($weekInput);
        $weekStart = $weekCarbon->copy()->startOfWeek();
        $weekEnd = $weekCarbon->copy()->endOfWeek();

        $roleFilter = $request->input('role');
        $search = trim((string) $request->input('search', ''));

        $employees = $this->getEmployees($roleFilter, $search);
        $totalEmployees = $employees->count();

        $myAttendanceToday = EmployeeAttendance::where('user_id', auth()->id())
            ->whereDate('date', now()->toDateString())
            ->first();

        // Pending site attendance submissions from technicians & workers
        $pendingTechAttendances = EmployeeAttendance::with(['user', 'project'])
            ->where('approval_status', 'pending')
            ->orderBy('date', 'desc')
            ->get();

        $pendingWorkerAttendances = \App\Models\ProjectWorkerAttendance::with(['worker', 'workDay.project', 'logger'])
            ->where('approval_status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingApprovalsCount = $pendingTechAttendances->count() + $pendingWorkerAttendances->count();

        $dailyData = $this->getDailyStats($totalEmployees, $selectedDate);
        $weeklyData = $this->getWeeklyStats($employees, $totalEmployees, $weekStart, $weekEnd);
        $monthlyData = $this->getMonthlyStats($employees, $totalEmployees, $selectedMonth);

        $workers = \App\Models\Worker::where('is_active', true)->orderBy('name')->get();
        $projects = \App\Models\Project::with(['site', 'tasks:id,project_id,assigned_to'])->orderBy('title')->get();
        $workerProjectMap = \App\Models\ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->select('project_worker_attendances.worker_id', 'work_days.project_id')
            ->distinct()
            ->get()
            ->groupBy('worker_id')
            ->map(fn ($rows) => $rows->pluck('project_id')->map(fn ($id) => (int) $id)->unique()->values()->all())
            ->all();

        /** @var array<string, mixed> $payload */
        $payload = array_merge([
            'tab'                      => $tab,
            'employees'                => $employees,
            'workers'                  => $workers,
            'projects'                 => $projects,
            'workerProjectMap'         => $workerProjectMap,
            'selectedDate'             => $selectedDate,
            'selectedMonth'            => $selectedMonth,
            'weekInput'                => $weekInput,
            'weekStart'                => $weekStart,
            'weekEnd'                  => $weekEnd,
            'roleFilter'               => $roleFilter,
            'search'                   => $search,
            'totalEmployees'           => $totalEmployees,
            'myAttendanceToday'        => $myAttendanceToday,
            'pendingTechAttendances'   => $pendingTechAttendances,
            'pendingWorkerAttendances' => $pendingWorkerAttendances,
            'pendingApprovalsCount'    => $pendingApprovalsCount,
        ], $dailyData, $weeklyData, $monthlyData);

        return view('attendance.index', $payload);
    }

    /**
     * Retrieve filtered employee workforce collection.
     */
    private function getEmployees(?string $roleFilter, string $search)
    {
        $employeeQuery = User::whereIn('role', ['admin', 'staff', 'technician'])->orderBy('name');
        if ($roleFilter && in_array($roleFilter, ['admin', 'staff', 'technician'])) {
            $employeeQuery->where('role', $roleFilter);
        }
        if ($search !== '') {
            $employeeQuery->where(function ($q) use ($search) {
                $q->where('name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                  ->orWhere('email', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
            });
        }
        return $employeeQuery->get();
    }

    /**
     * Build daily attendance dataset and metrics.
     */
    private function getDailyStats(int $totalEmployees, string $selectedDate): array
    {
        $dailyAttendances = EmployeeAttendance::with(['user', 'project'])
            ->whereDate('date', $selectedDate)
            ->get()
            ->keyBy('user_id');

        $presentCount = $dailyAttendances->where('status', 'present')->count();
        $lateCount = $dailyAttendances->where('status', 'late')->count();
        $halfDayCount = $dailyAttendances->where('status', 'half_day')->count();
        $leaveCount = $dailyAttendances->where('status', 'on_leave')->count();
        $markedAbsentCount = $dailyAttendances->where('status', 'absent')->count();
        $unmarkedCount = max(0, $totalEmployees - $dailyAttendances->count());
        $absentCount = $markedAbsentCount + $unmarkedCount;

        $attendanceRate = $totalEmployees > 0 
            ? round((($presentCount + $lateCount + ($halfDayCount * 0.5)) / $totalEmployees) * 100, 1) 
            : 0;

        $dailyTotalHours = (float) $dailyAttendances->sum('total_hours');
        $dailyTotalOvertime = (float) $dailyAttendances->sum('overtime_hours');

        return [
            'attendances'        => $dailyAttendances,
            'presentCount'       => $presentCount,
            'lateCount'          => $lateCount,
            'halfDayCount'       => $halfDayCount,
            'leaveCount'         => $leaveCount,
            'markedAbsentCount'  => $markedAbsentCount,
            'unmarkedCount'      => $unmarkedCount,
            'absentCount'        => $absentCount,
            'attendanceRate'     => $attendanceRate,
            'dailyTotalHours'    => $dailyTotalHours,
            'dailyTotalOvertime' => $dailyTotalOvertime,
        ];
    }

    /**
     * Build weekly attendance matrix and stats.
     */
    private function getWeeklyStats($employees, int $totalEmployees, Carbon $weekStart, Carbon $weekEnd): array
    {
        $weekDays = [];
        $tempDay = $weekStart->copy();
        while ($tempDay->lte($weekEnd)) {
            $weekDays[] = [
                'date'      => $tempDay->toDateString(),
                'day_name'  => $tempDay->format('D'),
                'day_full'  => $tempDay->format('l'),
                'day_num'   => $tempDay->format('d M'),
                'is_today'  => $tempDay->isToday(),
                'is_sunday' => $tempDay->isSunday(),
            ];
            $tempDay->addDay();
        }

        $weeklyRecords = EmployeeAttendance::whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get();

        $weeklyMatrix = [];
        foreach ($weeklyRecords as $rec) {
            $dateStr = Carbon::parse($rec->date)->toDateString();
            $weeklyMatrix[$rec->user_id][$dateStr] = $rec;
        }

        $weeklyEmployeeStats = [];
        foreach ($employees as $emp) {
            $empRecords = $weeklyRecords->where('user_id', $emp->id);
            $workedDays = $empRecords->whereIn('status', ['present', 'late'])->count() + ($empRecords->where('status', 'half_day')->count() * 0.5);
            $totHrs = (float) $empRecords->sum('total_hours');
            $totOt = (float) $empRecords->sum('overtime_hours');
            $levDays = $empRecords->where('status', 'on_leave')->count();

            $weeklyEmployeeStats[$emp->id] = [
                'worked_days'    => $workedDays,
                'total_hours'    => $totHrs,
                'overtime_hours' => $totOt,
                'leave_days'     => $levDays,
            ];
        }

        $weeklyTotalHours = (float) $weeklyRecords->sum('total_hours');
        $weeklyTotalOvertime = (float) $weeklyRecords->sum('overtime_hours');

        $weeklyDailyTurnout = [];
        foreach ($weekDays as $wDay) {
            $dayRecs = $weeklyRecords->where('date', $wDay['date']);
            $presentOnDay = $dayRecs->whereIn('status', ['present', 'late', 'half_day'])->count();
            $turnoutRate = $totalEmployees > 0 ? round(($presentOnDay / $totalEmployees) * 100, 1) : 0;
            $weeklyDailyTurnout[$wDay['date']] = [
                'count' => $presentOnDay,
                'rate'  => $turnoutRate,
                'hours' => round((float) $dayRecs->sum('total_hours'), 1),
            ];
        }

        $weeklyAvgTurnout = count($weeklyDailyTurnout) > 0 
            ? round(collect($weeklyDailyTurnout)->avg('rate'), 1) 
            : 0;

        return [
            'weekDays'            => $weekDays,
            'weeklyMatrix'        => $weeklyMatrix,
            'weeklyEmployeeStats' => $weeklyEmployeeStats,
            'weeklyTotalHours'    => $weeklyTotalHours,
            'weeklyTotalOvertime' => $weeklyTotalOvertime,
            'weeklyDailyTurnout'  => $weeklyDailyTurnout,
            'weeklyAvgTurnout'    => $weeklyAvgTurnout,
        ];
    }

    /**
     * Build monthly attendance matrix and analytics.
     */
    private function getMonthlyStats($employees, int $totalEmployees, string $selectedMonth): array
    {
        $monthCarbon = Carbon::parse($selectedMonth . '-01');
        $monthStart = $monthCarbon->copy()->startOfMonth();
        $monthEnd = $monthCarbon->copy()->endOfMonth();
        $daysInMonthCount = $monthEnd->day;

        $monthDays = [];
        $workingDaysInMonth = 0;
        for ($d = 1; $d <= $daysInMonthCount; $d++) {
            $currDate = Carbon::createFromDate($monthCarbon->year, $monthCarbon->month, $d);
            $isSun = $currDate->isSunday();
            if (!$isSun) {
                $workingDaysInMonth++;
            }
            $monthDays[] = [
                'day_num'   => $d,
                'date'      => $currDate->toDateString(),
                'day_name'  => $currDate->format('D'),
                'is_sunday' => $isSun,
                'is_today'  => $currDate->isToday(),
            ];
        }

        $monthlyRecords = EmployeeAttendance::whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $monthlyLogs = $monthlyRecords->groupBy('user_id');

        $monthlyMatrix = [];
        foreach ($monthlyRecords as $mRec) {
            $dateStr = Carbon::parse($mRec->date)->toDateString();
            $monthlyMatrix[$mRec->user_id][$dateStr] = $mRec;
        }

        $monthlyEmployeeStats = [];
        foreach ($employees as $emp) {
            $empMonthRecs = $monthlyRecords->where('user_id', $emp->id);
            $pDays = $empMonthRecs->where('status', 'present')->count();
            $lDays = $empMonthRecs->where('status', 'late')->count();
            $hDays = $empMonthRecs->where('status', 'half_day')->count();
            $aDays = $empMonthRecs->where('status', 'absent')->count();
            $levDays = $empMonthRecs->where('status', 'on_leave')->count();
            $totHrs = (float) $empMonthRecs->sum('total_hours');
            $totOt = (float) $empMonthRecs->sum('overtime_hours');

            $effectiveDays = $pDays + $lDays + ($hDays * 0.5);
            $empAttRate = $workingDaysInMonth > 0 ? round(($effectiveDays / $workingDaysInMonth) * 100, 1) : 0;

            $monthlyEmployeeStats[$emp->id] = [
                'present_days'   => $pDays,
                'late_days'      => $lDays,
                'half_days'      => $hDays,
                'absent_days'    => $aDays,
                'leave_days'     => $levDays,
                'effective_days' => $effectiveDays,
                'total_hours'    => $totHrs,
                'overtime_hours' => $totOt,
                'attendance_rate'=> min(100, $empAttRate),
            ];
        }

        $monthlyTotalHours = (float) $monthlyRecords->sum('total_hours');
        $monthlyTotalOvertime = (float) $monthlyRecords->sum('overtime_hours');
        $monthlyPresentPunches = $monthlyRecords->whereIn('status', ['present', 'late'])->count();
        $monthlyLatePunches = $monthlyRecords->where('status', 'late')->count();
        $monthlyHalfDays = $monthlyRecords->where('status', 'half_day')->count();
        $monthlyLeaves = $monthlyRecords->where('status', 'on_leave')->count();
        $monthlyAbsents = $monthlyRecords->where('status', 'absent')->count();

        $totalWorkOpportunities = $totalEmployees * max(1, $workingDaysInMonth);
        $effectiveTotalWorkedDays = $monthlyPresentPunches + ($monthlyHalfDays * 0.5);
        $companyMonthlyAttendanceRate = $totalWorkOpportunities > 0 
            ? round(($effectiveTotalWorkedDays / $totalWorkOpportunities) * 100, 1) 
            : 0;

        $punctualityRate = ($monthlyPresentPunches + $monthlyHalfDays) > 0 
            ? round((($monthlyPresentPunches - $monthlyLatePunches) / ($monthlyPresentPunches + $monthlyHalfDays)) * 100, 1) 
            : 100;

        return [
            'monthDays'                    => $monthDays,
            'monthlyMatrix'                => $monthlyMatrix,
            'monthlyEmployeeStats'         => $monthlyEmployeeStats,
            'workingDaysInMonth'           => $workingDaysInMonth,
            'monthlyTotalHours'            => $monthlyTotalHours,
            'monthlyTotalOvertime'         => $monthlyTotalOvertime,
            'companyMonthlyAttendanceRate' => $companyMonthlyAttendanceRate,
            'punctualityRate'              => $punctualityRate,
            'monthlyLatePunches'           => $monthlyLatePunches,
            'monthlyLeaves'                => $monthlyLeaves,
            'monthlyAbsents'               => $monthlyAbsents,
            'monthlyLogs'                  => $monthlyLogs,
        ];
    }

    /**
     * 1-Click Clock In for the authenticated user.
     */
    public function clockIn(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $now = now('Asia/Kolkata');
        $today = $now->toDateString();
        $nowTime = $now->format('H:i:s');

        $attendance = EmployeeAttendance::firstOrNew([
            'user_id' => $user->id,
            'date'    => $today,
        ]);

        if ($attendance->clock_in) {
            return back()->with('error', __('You have already clocked in today at :time.', ['time' => Carbon::parse($attendance->clock_in)->format('h:i A')]));
        }

        $isAdmin = $user->isAdmin();

        // For technicians, attendance is recorded via 1-click Clock In
        if ($user->isTechnician()) {
            $attendance->clock_in = $nowTime;
            $attendance->clock_out = $attendance->clock_out ?: '18:00:00';
            $attendance->total_hours = 8.00;
            $attendance->status = 'present';
            $attendance->location_type = $request->input('location_type', 'on_site');
            $attendance->project_id = $request->input('project_id');
            $attendance->notes = $request->input('notes');
            $attendance->marked_by = $user->id;
            $attendance->approval_status = 'pending';
            $attendance->approved_by = null;
            $attendance->approved_at = null;
        } else {
            // Standard office / staff clock-in
            $lateThreshold = Carbon::parse($today . ' 09:30:00', 'Asia/Kolkata');
            $isLate = $now->greaterThan($lateThreshold);

            $attendance->clock_in = $nowTime;
            $attendance->status = $isLate ? 'late' : 'present';
            $attendance->location_type = $request->input('location_type', 'office');
            $attendance->project_id = $request->input('project_id');
            $attendance->notes = $request->input('notes');
            $attendance->marked_by = $user->id;
            $attendance->approval_status = $isAdmin ? 'approved' : 'pending';
            $attendance->approved_by = $isAdmin ? $user->id : null;
            $attendance->approved_at = $isAdmin ? now() : null;
        }

        $attendance->save();

        if (!$isAdmin) {
            $roleLabel = $user->isTechnician() ? 'Technician' : 'Employee';
            \App\Services\HeaderNotificationService::notifyAdminAndStaffOfAttendance(
                "{$roleLabel} Attendance: {$user->name}",
                "{$roleLabel} {$user->name} clocked in at {$now->format('h:i A')} IST and is awaiting Admin approval.",
                route('attendance.overview') . '#pending-approvals'
            );
        }

        if ($user->isTechnician()) {
            $statusMsg = __('Clocked in at :time IST! Submitted for Admin approval.', ['time' => $now->format('h:i A')]);
        } else {
            $statusMsg = $isLate
                ? __('⏰ Clocked in at :time IST (Marked as Late Arrival)' . (!$isAdmin ? ' — Awaiting Admin approval.' : '.'), ['time' => $now->format('h:i A')])
                : __('✅ Successfully clocked in at :time IST!' . (!$isAdmin ? ' Submitted for Admin approval.' : ' Have a productive shift.'), ['time' => $now->format('h:i A')]);
        }

        return back()->with('status', $statusMsg);
    }

    /**
     * 1-Click Clock Out for the authenticated user.
     */
    public function clockOut(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $now = now('Asia/Kolkata');
        $today = $now->toDateString();
 
        /** @var EmployeeAttendance|null $attendance */
        $attendance = EmployeeAttendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance || !$attendance->clock_in) {
            return back()->with('error', __('You have not clocked in yet today.'));
        }

        if ($attendance->clock_out) {
            return back()->with('error', __('You have already clocked out today at :time.', ['time' => Carbon::parse($attendance->clock_out)->format('h:i A')]));
        }

        $attendance->clock_out = $now->format('H:i:s');
        $attendance->calculateHours();
        $attendance->save();

        return back()->with('status', __('🏁 Clocked out at :time IST! Total logged time: :hours hrs.', ['time' => $now->format('h:i A'), 'hours' => $attendance->total_hours]));
    }

    /**
     * Accept (approve) technician site attendance (Admin & Staff).
     */
    public function acceptTechnicianAttendance(Request $request, EmployeeAttendance $attendance): RedirectResponse
    {
        $attendance->update([
            'approval_status'  => 'approved',
            'approved_by'      => auth()->id(),
            'approved_at'      => now(),
            'rejection_reason' => null,
        ]);

        \App\Services\HeaderNotificationService::clearCacheForUser(auth()->id());

        return back()->with('status', __('Technician attendance for :name accepted and saved to official records.', ['name' => $attendance->user?->name ?? 'Technician']));
    }

    /**
     * Reject technician site attendance (Admin & Staff).
     */
    public function rejectTechnicianAttendance(Request $request, EmployeeAttendance $attendance): RedirectResponse
    {
        $reason = $request->input('rejection_reason', __('Not approved by office'));
        $attendance->update([
            'approval_status'  => 'rejected',
            'approved_by'      => auth()->id(),
            'approved_at'      => now(),
            'rejection_reason' => $reason,
        ]);

        \App\Services\HeaderNotificationService::clearCacheForUser(auth()->id());

        return back()->with('status', __('Technician attendance for :name has been rejected.', ['name' => $attendance->user?->name ?? 'Technician']));
    }

    /**
     * Bulk accept technician site attendances (Admin & Staff).
     */
    public function bulkAcceptTechnicians(Request $request): RedirectResponse
    {
        $query = EmployeeAttendance::where('approval_status', 'pending');
        if ($request->filled('ids') && is_array($request->input('ids'))) {
            $query->whereIn('id', $request->input('ids'));
        } elseif ($request->filled('date') && $request->input('date') !== 'all') {
            $query->whereDate('date', $request->input('date'));
        }
        $count = $query->count();
        if ($count > 0) {
            $query->update([
                'approval_status'  => 'approved',
                'approved_by'      => auth()->id(),
                'approved_at'      => now(),
                'rejection_reason' => null,
            ]);
        }

        \App\Services\HeaderNotificationService::clearCacheForUser(auth()->id());

        return back()->with('status', $count > 0 
            ? __('Successfully accepted :count technician attendance records.', ['count' => $count])
            : __('No pending technician attendance records found to accept.')
        );
    }

    /**
     * Admin manual single or bulk attendance record.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id'        => ['required', 'exists:users,id'],
            'date'           => ['required', 'date'],
            'status'         => ['required', 'in:present,late,half_day,absent,on_leave'],
            'clock_in'       => ['nullable', 'date_format:H:i'],
            'clock_out'      => ['nullable', 'date_format:H:i'],
            'total_hours'    => ['nullable', 'numeric', 'min:0', 'max:24'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'location_type'  => ['nullable', 'in:office,on_site,remote'],
            'project_id'     => ['nullable', 'exists:projects,id'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $targetDate = Carbon::parse($validated['date'])->toDateString();

        $attendance = EmployeeAttendance::where('user_id', $validated['user_id'])
            ->whereDate('date', $targetDate)
            ->first() ?? new EmployeeAttendance([
                'user_id' => $validated['user_id'],
                'date'    => $targetDate,
            ]);

        $clockIn = !empty($validated['clock_in']) ? (strlen($validated['clock_in']) === 5 ? $validated['clock_in'] . ':00' : $validated['clock_in']) : null;
        $clockOut = !empty($validated['clock_out']) ? (strlen($validated['clock_out']) === 5 ? $validated['clock_out'] . ':00' : $validated['clock_out']) : null;

        $isAdmin = auth()->user()?->isAdmin() ?? false;

        $attendance->status = $validated['status'];
        $attendance->clock_in = $clockIn;
        $attendance->clock_out = $clockOut;
        $attendance->location_type = $validated['location_type'] ?? 'office';
        $attendance->project_id = $validated['project_id'] ?? null;
        $attendance->notes = $validated['notes'] ?? null;
        $attendance->marked_by = auth()->id();
        $attendance->approval_status = $isAdmin ? 'approved' : 'pending';
        $attendance->approved_by = $isAdmin ? auth()->id() : null;
        $attendance->approved_at = $isAdmin ? now() : null;

        if (isset($validated['total_hours'])) {
            $attendance->total_hours = $validated['total_hours'];
            $attendance->overtime_hours = $validated['overtime_hours'] ?? 0.00;
        } else {
            $attendance->calculateHours();
            if (!$attendance->total_hours) {
                $attendance->total_hours = $validated['status'] === 'present' ? 8.00 : ($validated['status'] === 'half_day' ? 4.00 : 0.00);
                $attendance->overtime_hours = 0.00;
            }
        }

        $attendance->save();

        if (!empty($validated['clock_in']) && !empty($validated['clock_out']) && empty($validated['total_hours'])) {
            $attendance->calculateHours();
            $attendance->save();
        }

        if (!$isAdmin) {
            $targetUser = User::find($validated['user_id']);
            $submitter = auth()->user();
            \App\Services\HeaderNotificationService::notifyAdminAndStaffOfAttendance(
                "Attendance Submitted: " . ($targetUser?->name ?? 'Employee'),
                ($submitter?->name ?? 'Employee') . " submitted attendance for " . ($targetUser?->name ?? 'Employee') . " on {$targetDate} — Awaiting Admin Approval.",
                route('attendance.overview') . '#pending-approvals'
            );
        }

        return back()->with('status', $isAdmin ? 'Attendance record updated successfully.' : 'Attendance submitted and awaiting Admin approval.');
    }

    /**
     * Admin quick update attendance record.
     */
    public function update(Request $request, EmployeeAttendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'status'         => ['required', 'in:present,late,half_day,absent,on_leave'],
            'clock_in'       => ['nullable'],
            'clock_out'      => ['nullable'],
            'total_hours'    => ['nullable', 'numeric', 'min:0', 'max:24'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'project_id'     => ['nullable', 'exists:projects,id'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $attendance->update([
            'status'         => $validated['status'],
            'clock_in'       => $validated['clock_in'] ?: null,
            'clock_out'      => $validated['clock_out'] ?: null,
            'total_hours'    => $validated['total_hours'] ?? $attendance->total_hours,
            'overtime_hours' => $validated['overtime_hours'] ?? $attendance->overtime_hours,
            'project_id'     => array_key_exists('project_id', $validated) ? $validated['project_id'] : $attendance->project_id,
            'notes'          => $validated['notes'] ?? null,
            'marked_by'      => auth()->id(),
        ]);

        return back()->with('status', 'Attendance entry updated.');
    }

    /**
     * 1-Click Quick Mark status for any cell (Daily, Weekly, or Monthly view).
     */
    public function quickMark(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'date'    => ['required', 'date'],
            'status'  => ['required', 'in:present,late,half_day,absent,on_leave'],
        ]);

        $user = User::findOrFail($validated['user_id']);
        $date = Carbon::parse($validated['date'])->toDateString();

        $attendance = EmployeeAttendance::where('user_id', $user->id)
            ->whereDate('date', $date)
            ->first() ?? new EmployeeAttendance([
                'user_id' => $user->id,
                'date'    => $date,
            ]);

        $status = $validated['status'];
        $attendance->status = $status;
        $attendance->marked_by = auth()->id();

        if ($status === 'present') {
            $attendance->clock_in = '09:00:00';
            $attendance->clock_out = '18:00:00';
            $attendance->total_hours = 8.00;
            $attendance->overtime_hours = 0.00;
        } elseif ($status === 'late') {
            $attendance->clock_in = '10:00:00';
            $attendance->clock_out = '18:00:00';
            $attendance->total_hours = 8.00;
            $attendance->overtime_hours = 0.00;
        } elseif ($status === 'half_day') {
            $attendance->clock_in = '09:00:00';
            $attendance->clock_out = '13:00:00';
            $attendance->total_hours = 4.00;
            $attendance->overtime_hours = 0.00;
        } else {
            // absent or on_leave
            $attendance->clock_in = null;
            $attendance->clock_out = null;
            $attendance->total_hours = 0.00;
            $attendance->overtime_hours = 0.00;
        }

        $attendance->save();

        return back()->with('status', "Attendance for {$user->name} marked as {$attendance->status_label} for " . Carbon::parse($date)->format('d M Y') . ".");
    }

    /**
     * Batch Store Attendance (Bulk Day Fill or Bulk Employee Date Range).
     */
    public function batchStore(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'bulk_day');

        if ($mode === 'bulk_day') {
            $validated = $request->validate([
                'date'   => ['required', 'date'],
                'status' => ['required', 'in:present,late,half_day,absent,on_leave'],
                'target' => ['nullable', 'in:unmarked,all'],
            ]);

            $date = Carbon::parse($validated['date'])->toDateString();
            $status = $validated['status'];
            $target = $validated['target'] ?? 'unmarked';

            $employees = User::whereIn('role', ['admin', 'staff', 'technician'])->get();
            $count = 0;

            foreach ($employees as $emp) {
                $existing = EmployeeAttendance::where('user_id', $emp->id)->whereDate('date', $date)->first();
                if ($target === 'unmarked' && $existing) {
                    continue;
                }

                $att = $existing ?? new EmployeeAttendance(['user_id' => $emp->id, 'date' => $date]);
                $att->status = $status;
                $att->marked_by = auth()->id();

                if ($status === 'present') {
                    $att->clock_in = '09:00:00';
                    $att->clock_out = '18:00:00';
                    $att->total_hours = 8.00;
                    $att->overtime_hours = 0.00;
                } elseif ($status === 'late') {
                    $att->clock_in = '10:00:00';
                    $att->clock_out = '18:00:00';
                    $att->total_hours = 8.00;
                    $att->overtime_hours = 0.00;
                } elseif ($status === 'half_day') {
                    $att->clock_in = '09:00:00';
                    $att->clock_out = '13:00:00';
                    $att->total_hours = 4.00;
                    $att->overtime_hours = 0.00;
                } else {
                    $att->clock_in = null;
                    $att->clock_out = null;
                    $att->total_hours = 0.00;
                    $att->overtime_hours = 0.00;
                }

                $att->save();
                $count++;
            }

            $statusLabel = ucfirst(str_replace('_', ' ', $status));
            if ($count === 0) {
                return back()->with('status', "No unmarked employees found for " . Carbon::parse($date)->format('d M Y') . ".");
            }

            return back()->with('status', "Marked {$count} employee(s) as {$statusLabel} on " . Carbon::parse($date)->format('d M Y') . ".");
        }

        if ($mode === 'bulk_range') {
            $validated = $request->validate([
                'user_id'      => ['required', 'exists:users,id'],
                'start_date'   => ['required', 'date'],
                'end_date'     => ['required', 'date', 'after_or_equal:start_date'],
                'status'       => ['required', 'in:present,late,half_day,absent,on_leave'],
                'skip_sundays' => ['nullable'],
                'daily_hours'  => ['nullable', 'numeric', 'min:0', 'max:24'],
            ]);

            $start = Carbon::parse($validated['start_date']);
            $end = Carbon::parse($validated['end_date']);
            $skipSundays = $request->boolean('skip_sundays', true);
            $user = User::findOrFail($validated['user_id']);
            $status = $validated['status'];
            $dailyHours = $validated['daily_hours'] ?? ($status === 'present' ? 8.00 : ($status === 'half_day' ? 4.00 : 0.00));

            $count = 0;
            $cur = $start->copy();
            while ($cur->lte($end)) {
                if ($skipSundays && $cur->isSunday()) {
                    $cur->addDay();
                    continue;
                }

                $curDate = $cur->toDateString();
                $att = EmployeeAttendance::where('user_id', $user->id)
                    ->whereDate('date', $curDate)
                    ->first() ?? new EmployeeAttendance([
                        'user_id' => $user->id,
                        'date'    => $curDate,
                    ]);

                $att->status = $status;
                $att->total_hours = (float) $dailyHours;
                $att->overtime_hours = max(0.00, (float) $dailyHours - 8.00);
                $att->marked_by = auth()->id();

                if ($status === 'present') {
                    $att->clock_in = '09:00:00';
                    $att->clock_out = '18:00:00';
                } elseif ($status === 'half_day') {
                    $att->clock_in = '09:00:00';
                    $att->clock_out = '13:00:00';
                } else {
                    $att->clock_in = null;
                    $att->clock_out = null;
                }

                $att->save();
                $count++;
                $cur->addDay();
            }

            return back()->with('status', "Recorded {$count} days of {$status} attendance for {$user->name}.");
        }

        return back()->with('error', 'Invalid batch operation mode.');
    }

    /**
     * Export Weekly or Monthly Employee Attendance Report in PDF or Excel (.xls) format.
     */
    public function export(Request $request)
    {
        $period = $request->input('period') === 'monthly' ? 'monthly' : 'weekly';
        $format = $request->input('format') === 'excel' ? 'excel' : 'pdf';

        $roleFilter = $request->input('role');
        $search = trim((string) $request->input('search', ''));
        $employees = $this->getEmployees($roleFilter, $search);
        $employees->load('salaryStructure');

        [$dates, $periodLabel, $filenameSuffix] = $this->resolveReportPeriod(
            $period,
            $request->input('week_date'),
            $request->input('month')
        );

        $records = EmployeeAttendance::whereBetween('date', [$dates[0], end($dates)])
            ->get()
            ->groupBy(fn ($r) => $r->user_id . '::' . Carbon::parse($r->date)->toDateString());

        $reportRows = $this->buildEmployeeReportRows($employees, $dates, $records);
        $filename = "employee-attendance-{$period}-{$filenameSuffix}";

        $viewData = [
            'period'      => $period,
            'periodLabel' => $periodLabel,
            'reportRows'  => $reportRows,
        ];

        if ($format === 'excel') {
            return response()
                ->view('attendance.report-excel', $viewData)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '.xls"');
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('attendance.report-pdf', $viewData)
            ->setPaper('a4', 'landscape')
            ->download($filename . '.pdf');
    }

    /**
     * Export Combined Employee & Field Worker Weekly/Monthly Report from Attendance Overview.
     */
    public function exportOverview(Request $request)
    {
        $period = $request->input('period') === 'monthly' ? 'monthly' : 'weekly';
        $format = $request->input('format') === 'excel' ? 'excel' : 'pdf';
        $refDate = (string) $request->input('date', now('Asia/Kolkata')->toDateString());

        [$dates, $periodLabel, $filenameSuffix] = $this->resolveReportPeriod(
            $period,
            $request->input('week_date', $refDate),
            $request->input('month', Carbon::parse($refDate)->format('Y-m'))
        );

        $employees = User::with('salaryStructure')
            ->whereIn('role', ['admin', 'staff', 'technician'])
            ->orderBy('name')
            ->get();

        $empRecords = EmployeeAttendance::whereBetween('date', [$dates[0], end($dates)])
            ->get()
            ->groupBy(fn ($r) => $r->user_id . '::' . Carbon::parse($r->date)->toDateString());

        $workers = \App\Models\Worker::approved()->where('is_active', true)->orderBy('name')->get();
        $workerRecords = \App\Models\ProjectWorkerAttendance::query()
            ->join('work_days', 'project_worker_attendances.work_day_id', '=', 'work_days.id')
            ->whereBetween('work_days.work_date', [$dates[0], end($dates)])
            ->select('project_worker_attendances.*', 'work_days.work_date')
            ->get()
            ->groupBy(fn ($r) => $r->worker_id . '::' . Carbon::parse($r->work_date)->toDateString());

        $empRows = $this->buildEmployeeReportRows($employees, $dates, $empRecords);
        $workerRows = $this->buildWorkerReportRows($workers, $dates, $workerRecords);
        $reportRows = collect($empRows)->concat($workerRows)
            ->sortBy(fn ($r) => $r['date_sort'] . '::' . strtolower($r['name']))
            ->values()
            ->all();

        $filename = "overall-attendance-{$period}-{$filenameSuffix}";
        $viewData = [
            'period'      => $period,
            'periodLabel' => $periodLabel,
            'reportRows'  => $reportRows,
        ];

        if ($format === 'excel') {
            return response()
                ->view('attendance.overview-report-excel', $viewData)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '.xls"');
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('attendance.overview-report-pdf', $viewData)
            ->setPaper('a4', 'landscape')
            ->download($filename . '.pdf');
    }

    private function resolveReportPeriod(string $period, ?string $weekDate, ?string $month): array
    {
        if ($period === 'weekly') {
            $weekCarbon = Carbon::parse($weekDate ?: now('Asia/Kolkata')->toDateString());
            $start = $weekCarbon->copy()->startOfWeek();
            $end = $weekCarbon->copy()->endOfWeek();
            $dates = [];
            for ($c = $start->copy(); $c->lte($end); $c->addDay()) {
                $dates[] = $c->toDateString();
            }
            return [$dates, $start->format('d M Y') . ' to ' . $end->format('d M Y'), $start->format('Y-m-d')];
        }

        $selectedMonth = $month ? Carbon::parse($month)->format('Y-m') : now('Asia/Kolkata')->format('Y-m');
        $start = Carbon::parse($selectedMonth . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $dates = [];
        for ($c = $start->copy(); $c->lte($end); $c->addDay()) {
            $dates[] = $c->toDateString();
        }
        return [$dates, $start->format('F Y'), $selectedMonth];
    }

    private function buildEmployeeReportRows($employees, array $dates, $records): array
    {
        $nowIst = now('Asia/Kolkata');
        $todayIst = $nowIst->toDateString();
        $rows = [];

        foreach ($dates as $ds) {
            $autoAbsent = ($ds < $todayIst) || ($ds === $todayIst && $nowIst->hour >= 12);
            $dateLabel = Carbon::parse($ds)->format('d M Y');

            foreach ($employees as $emp) {
                $rec = $records->get($emp->id . '::' . $ds)?->first();
                $status = $rec?->status;
                $statusLabel = match ($status) {
                    'present'  => 'Present',
                    'late'     => 'Late',
                    'half_day' => 'Half Day',
                    'on_leave' => 'On Leave',
                    'absent'   => 'Absent',
                    default    => $autoAbsent ? 'Absent' : 'Not Marked',
                };

                $rows[] = [
                    'date_sort'   => $ds,
                    'date'        => $dateLabel,
                    'name'        => $emp->name,
                    'emp_no'      => $emp->salaryStructure?->employee_code ?: ('EMP-' . str_pad((string) $emp->id, 3, '0', STR_PAD_LEFT)),
                    'designation' => $emp->salaryStructure?->designation ?: ucfirst($emp->role),
                    'status'      => $statusLabel,
                    'time_in'     => $rec ? $rec->formatted_clock_in : '—',
                    'time_out'    => $rec ? $rec->formatted_clock_out : '—',
                ];
            }
        }

        return $rows;
    }

    private function buildWorkerReportRows($workers, array $dates, $records): array
    {
        $nowIst = now('Asia/Kolkata');
        $todayIst = $nowIst->toDateString();
        $rows = [];

        foreach ($dates as $ds) {
            $autoAbsent = ($ds < $todayIst) || ($ds === $todayIst && $nowIst->hour >= 12);
            $dateLabel = Carbon::parse($ds)->format('d M Y');

            foreach ($workers as $w) {
                $rec = $records->get($w->id . '::' . $ds)?->first();
                $statusLabel = $rec
                    ? ($rec->attendance_type === 'half' ? 'Half Day' : 'Present')
                    : ($autoAbsent ? 'Absent' : 'Not Marked');

                $rows[] = [
                    'date_sort'   => $ds,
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

        return $rows;
    }
}
