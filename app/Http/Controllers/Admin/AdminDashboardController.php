<?php

namespace App\Http\Controllers\Admin;

use App\EmailSetting;
use App\InterviewSchedule;
use App\Job;
use App\JobApplication;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Company;
use App\User;

class AdminDashboardController extends AdminBaseController
{
    public function __construct()
    {
        parent::__construct();
        
        $this->pageIcon = 'icon-speedometer';
        $this->pageTitle = __('menu.dashboard');
    }

    public function index()
    {        
        $tenant = config('saas.enabled') ? app(\App\Saas\TenantContext::class)->current() : null;
        if ($tenant && !request()->has('workspace')) {
            return redirect(tenant_route('admin.dashboard', request()->query()));
        }
        $this->tourAvailable = (bool) $tenant;
        $this->replayTour = $tenant && request()->boolean('tour');
        $this->showWelcome = $tenant && $tenant->slug !== 'main'
            && !\App\Saas\PlatformSetting::valueFor('welcome.'.$tenant->id.'.'.$this->user->id);
        $online = Schema::hasColumn('users', 'last_seen_at')
            ? User::where('last_seen_at', '>=', now()->subSeconds(75))->pluck('id')
            : collect();
        $this->onlineTeamMemberIds = $online->push((int) $this->user->id)->unique()->values();
        $applicationColumns = Schema::getColumnListing('job_applications');
        $hasTrash = in_array('moved_to_trash_at', $applicationColumns, true);
        
        $this->totalCompanies = Company::count();
        $this->totalApplications = JobApplication::withTrashed()
            ->when($hasTrash, fn ($query) => $query->whereNull('moved_to_trash_at'))
            ->count();
        $this->totalHired = JobApplication::join('application_status', 'application_status.id', '=', 'job_applications.status_id')
            ->where('application_status.status', 'hired')
            ->count();
            $this->totalRejected = JobApplication::join('application_status', 'application_status.id', '=', 'job_applications.status_id')
            ->where('application_status.status', 'rejected')
            ->count();
            $this->newApplications = JobApplication::join('application_status', 'application_status.id', '=', 'job_applications.status_id')
            ->where('application_status.status', 'applied')
            ->count();
        $this->candidateMarketing = in_array('is_marketing', $applicationColumns, true)
            ? JobApplication::where('is_marketing', 1)->count() : null;

        $currentDate = Carbon::now()->format('Y-m-d');

        $this->totalTodayInterview = InterviewSchedule::where(DB::raw('DATE(`schedule_date`)'), "$currentDate")
            ->count();

        $this->progressPercent = $this->progressbarPercent();
        $this->todoItemsView = $this->generateTodoView();

        // Recent Applications (same exclusion rule as your Candidate Database count)
        $this->recentApplications = JobApplication::with(['job', 'status'])
            ->when($hasTrash, fn ($query) => $query->whereNull('moved_to_trash_at'))
            ->latest()
            ->take(5)
            ->get();

        // Jobs Overview (donut)
        $jobStatusCounts = Job::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalJobs = (int) $jobStatusCounts->sum();
        $jobsByStatus = [
            'open' => (int) ($jobStatusCounts[Job::STATUS_OPEN] ?? 0) + (int) ($jobStatusCounts['active'] ?? 0),
            'filled' => (int) ($jobStatusCounts[Job::STATUS_FILLED] ?? 0),
            'closed' => (int) ($jobStatusCounts[Job::STATUS_CLOSED] ?? 0)
                + (int) ($jobStatusCounts['inactive'] ?? 0) + (int) ($jobStatusCounts['expired'] ?? 0),
            'on_hold' => (int) ($jobStatusCounts[Job::STATUS_ON_HOLD] ?? 0),
        ];
        $this->totalOpenings = $jobsByStatus['open'];
        $this->jobsOverview = $jobsByStatus + [
            'total' => $totalJobs,
            'other' => $totalJobs - array_sum($jobsByStatus),
        ];

        return view('admin.dashboard.index', $this->data);
    }
    public function dismissWelcome(\Illuminate\Http\Request $request)
    {
        abort_unless(config('saas.enabled'), 404);
        $tenant = app(\App\Saas\TenantContext::class)->current();
        abort_unless($tenant, 404);
        \App\Saas\PlatformSetting::updateOrCreate(
            ['key' => 'welcome.'.$tenant->id.'.'.$request->user()->id],
            ['value' => now()->toIso8601String()]
        );
        return redirect(tenant_route('admin.dashboard'));
    }

    private function progressbarPercent()
    {
        $totalItems = config('saas.enabled') ? 3 : 4;
        $completedItem = 1;
        $progress = [];
        $progress['progress_completed'] = false;

        $smtpSetting = config('saas.enabled') ? null : EmailSetting::first();
        if ($this->global->company_email != 'company@example.com') {
            $completedItem++;
            $progress['company_setting_completed'] = true;
        }

        if ($smtpSetting && ($smtpSetting->verified !== 0 || $smtpSetting->mail_driver == 'mail')) {
            $progress['smtp_setting_completed'] = true;

            $completedItem++;
        }

        if ($this->user->email != 'admin@example.com') {
            $progress['profile_setting_completed'] = true;

            $completedItem++;
        }


        if ($totalItems == $completedItem) {
            $progress['progress_completed'] = true;
        }

        $this->progress = $progress;


        return ($completedItem / $totalItems) * 100;

    }
}
