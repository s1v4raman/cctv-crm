<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\InstallationJob;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\ProjectTaskPhoto;
use App\Models\ServiceTicket;
use App\Models\SiteSurvey;
use App\Models\User;
use App\Models\WorkDay;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeWorkController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isOffice = $user->isOffice();

        $selectedDate = (string) $request->input('date', now()->toDateString());
        try {
            $dateObj = Carbon::parse($selectedDate);
            $selectedDate = $dateObj->toDateString();
        } catch (\Throwable $e) {
            $dateObj = now();
            $selectedDate = $dateObj->toDateString();
        }

        $scope = $request->input('scope', 'all'); // 'day' or 'all'
        if (!in_array($scope, ['day', 'all'], true)) {
            $scope = 'all';
        }
        // If the user explicitly clicked Previous/Next day or picked a date, switch to day scope automatically
        if ($request->filled('date') && !$request->filled('scope')) {
            $scope = 'day';
        }

        $workType = (string) $request->input('work_type', 'all');
        if (!in_array($workType, ['all', 'service', 'daily', 'installation', 'survey', 'software'], true)) {
            $workType = 'all';
        }

        $search = trim((string) $request->input('search', ''));
        $employeeId = $isOffice ? $request->input('employee_id') : $user->id;

        $employees = $isOffice
            ? User::whereIn('role', ['admin', 'staff', 'technician'])->orderBy('name')->get(['id', 'name', 'role'])
            : collect([$user]);

        // 1. Service-Based Work (ServiceTicket)
        $serviceQuery = ServiceTicket::with(['assignedTechnician', 'lead'])
            ->when($employeeId, fn ($q) => $q->where('assigned_technician_id', $employeeId))
            ->when($scope === 'day', function ($q) use ($selectedDate) {
                $q->where(function ($sub) use ($selectedDate) {
                    $sub->whereDate('scheduled_date', $selectedDate)
                        ->orWhere(function ($s2) use ($selectedDate) {
                            $s2->whereNull('scheduled_date')->whereDate('created_at', $selectedDate);
                        });
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ticket_no', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('issue_type', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
                });
            })
            ->latest('id');
        $serviceWorks = $serviceQuery->take(100)->get();

        // 2. Daily Work (WorkDay + EmployeeAttendance)
        $dailyWorkQuery = WorkDay::with(['project', 'logger'])
            ->when($employeeId, fn ($q) => $q->where('logged_by', $employeeId))
            ->when($scope === 'day', fn ($q) => $q->whereDate('work_date', $selectedDate))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('notes', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhereHas('project', fn ($p) => $p->where('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%"));
                });
            })
            ->latest('work_date')->latest('id');
        $dailyWorks = $dailyWorkQuery->take(100)->get();

        $attendanceQuery = EmployeeAttendance::with('user')
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->when($scope === 'day', fn ($q) => $q->whereDate('date', $selectedDate))
            ->when($search !== '', fn ($q) => $q->where('notes', \App\Support\SearchHelper::likeOperator(), "%{$search}%"))
            ->latest('date')->latest('id');
        $dailyAttendances = $attendanceQuery->take(50)->get();

        // 3. Installation Work (InstallationJob)
        $installationQuery = InstallationJob::with(['assignedTechnician', 'quotation.lead'])
            ->when($employeeId, fn ($q) => $q->where('assigned_technician_id', $employeeId))
            ->when($scope === 'day', function ($q) use ($selectedDate) {
                $q->where(function ($sub) use ($selectedDate) {
                    $sub->whereDate('scheduled_date', $selectedDate)
                        ->orWhere(function ($s2) use ($selectedDate) {
                            $s2->whereNull('scheduled_date')->whereDate('created_at', $selectedDate);
                        });
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('job_no', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('installation_notes', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
                });
            })
            ->latest('id');
        $installationWorks = $installationQuery->take(100)->get();

        // 4. Site Survey Work (SiteSurvey)
        $surveyQuery = SiteSurvey::with(['surveyedBy', 'lead'])
            ->when($employeeId, fn ($q) => $q->where('surveyed_by', $employeeId))
            ->when($scope === 'day', function ($q) use ($selectedDate) {
                $q->where(function ($sub) use ($selectedDate) {
                    $sub->whereDate('survey_date', $selectedDate)
                        ->orWhere(function ($s2) use ($selectedDate) {
                            $s2->whereNull('survey_date')->whereDate('created_at', $selectedDate);
                        });
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('site_address', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('visit_notes', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhereHas('lead', fn ($l) => $l->where('customer_name', \App\Support\SearchHelper::likeOperator(), "%{$search}%"));
                });
            })
            ->latest('id');
        $surveyWorks = $surveyQuery->take(100)->get();

        // 5. Software Work (Projects of type software_web/hybrid & their ProjectTasks)
        $softwareProjects = Project::with(['leadTechnician', 'assignedUser', 'creator', 'lead', 'tasks'])
            ->whereIn('project_type', ['software_web', 'hybrid'])
            ->when($employeeId, function ($q) use ($employeeId) {
                $q->where(function ($sub) use ($employeeId) {
                    $sub->where('lead_technician_id', $employeeId)
                        ->orWhere('assigned_to', $employeeId)
                        ->orWhere('created_by', $employeeId)
                        ->orWhereHas('tasks', fn ($t) => $t->where('assigned_to', $employeeId));
                });
            })
            ->when($scope === 'day', function ($q) use ($selectedDate) {
                $q->where(function ($sub) use ($selectedDate) {
                    $sub->whereDate('start_date', $selectedDate)
                        ->orWhereDate('target_end_date', $selectedDate)
                        ->orWhereDate('created_at', $selectedDate)
                        ->orWhereHas('tasks', fn ($t) => $t->whereDate('due_date', $selectedDate)->orWhereDate('start_date', $selectedDate));
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('project_code', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('description', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
                });
            })
            ->latest('id')
            ->take(100)
            ->get();

        $softwareTasks = ProjectTask::with(['project', 'assignedUser'])
            ->whereHas('project', fn ($p) => $p->whereIn('project_type', ['software_web', 'hybrid']))
            ->when($employeeId, fn ($q) => $q->where('assigned_to', $employeeId))
            ->when($scope === 'day', function ($q) use ($selectedDate) {
                $q->where(function ($sub) use ($selectedDate) {
                    $sub->whereDate('due_date', $selectedDate)
                        ->orWhereDate('start_date', $selectedDate)
                        ->orWhereDate('created_at', $selectedDate);
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('phase_name', \App\Support\SearchHelper::likeOperator(), "%{$search}%");
                });
            })
            ->latest('id')
            ->take(100)
            ->get();

        $counts = [
            'service'      => $serviceWorks->count(),
            'daily'        => $dailyWorks->count() + $dailyAttendances->count(),
            'installation' => $installationWorks->count(),
            'survey'       => $surveyWorks->count(),
            'software'     => $softwareProjects->count() + $softwareTasks->count(),
        ];
        $counts['all'] = array_sum($counts);

        // 6. Technician Work Done Photos on Assigned Project Tasks
        $taskPhotos = ProjectTaskPhoto::with(['project', 'task', 'uploader'])
            ->when($employeeId, fn ($q) => $q->where('uploaded_by', $employeeId))
            ->when($scope === 'day', fn ($q) => $q->whereDate('created_at', $selectedDate))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('caption', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhere('file_name', \App\Support\SearchHelper::likeOperator(), "%{$search}%")
                        ->orWhereHas('task', fn ($t) => $t->where('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%"))
                        ->orWhereHas('project', fn ($p) => $p->where('title', \App\Support\SearchHelper::likeOperator(), "%{$search}%"));
                });
            })
            ->latest('id')
            ->take(40)
            ->get();

        return view('employee_works.index', compact(
            'selectedDate',
            'scope',
            'workType',
            'search',
            'employeeId',
            'employees',
            'isOffice',
            'serviceWorks',
            'dailyWorks',
            'dailyAttendances',
            'installationWorks',
            'surveyWorks',
            'softwareProjects',
            'softwareTasks',
            'taskPhotos',
            'counts'
        ));
    }
}
