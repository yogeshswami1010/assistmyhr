<?php

namespace App\Http\Controllers\Admin;

use App\Exports\JobApplicationArchiveExport;
use App\Helper\Reply;
use App\JobApplication;
use App\JobApplicationAnswer;
use App\Skill;
use App\Job;
use App\JobLocation;
use App\Company;
use App\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel as ExcelExcel;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use App\ApplicationStatus;
class AdminApplicationArchiveController extends AdminBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = __('menu.candidateDatabase');
        $this->pageIcon = 'icon-drawer';
    }

    public function index(Request $request)
    {
        abort_if(! $this->user->cans('view_job_applications'), 403);

        $this->companies = Company::select('id', 'company_name')->orderBy('company_name')->get();
        $this->jobs      = Job::select('id', 'title')->orderBy('title')->get();
        $this->locations = JobLocation::select('id', 'location')->orderBy('location')->get();
        $this->statuses = ApplicationStatus::select('id', 'status')->orderBy('position')->orderBy('id')->get()
            ->unique(fn ($status) => mb_strtolower(trim($status->status)));


        $this->questions = Question::select('id', 'question')->orderBy('question')->get();

        return view('admin.applications-archive.index', $this->data);
    }

    private function candidateQuery(Request $request, ?string $legacySkill = null): Builder
    {
        $jobApplications = JobApplication::withTrashed()
            ->whereNull('moved_to_trash_at')
            ->with([
                'job',
                'location',
                'status'
            ])
            ->orderBy('created_at', 'desc');

        $schema = $jobApplications->getModel()->getConnection()->getSchemaBuilder();
        if ($schema->hasColumn('candidate_profile_activities', 'source_application_id')) {
            $jobApplications->where(function (Builder $candidates) {
                $candidates->whereNull('job_applications.deleted_at')
                    ->orWhereNotExists(function ($merges) {
                        $merges->selectRaw('1')->from('candidate_profile_activities')
                            ->where('action', 'merged')
                            ->whereColumn('source_application_id', 'job_applications.id');
                    });
            });
        }
        // ── Skill filter ───────────────────────────────────────────────
        $skillFilter = trim((string) $request->input('skill', $legacySkill));
        if ($skillFilter !== '' && !in_array($skillFilter, ['all', 'undefined'], true)) {
            $skill = Skill::select('id', 'name')
                ->where('name', 'LIKE', '%' . strtolower($skillFilter) . '%')
                ->first();

            if ($skill) {
                $jobApplications->whereJsonContains('skills', (string) $skill->id);
            } else {
                // No matching skill — return empty result
                $jobApplications->whereRaw('1 = 0');
            }
        }

        // ── Company filter ─────────────────────────────────────────────
        if ($request->filled('company') && $request->company !== 'all') {
            $jobApplications->whereHas('job', function ($q) use ($request) {
                $q->where('company_id', $request->company);
            });
        }

        // ── Job filter ────────────────────────────────────────────────
        if ($request->filled('jobs') && $request->jobs !== 'all') {
            $jobApplications->where('job_id', $request->jobs);
        }

        // ── Location filter ───────────────────────────────────────────
        if ($request->filled('location') && $request->location !== 'all') {
            $jobApplications->where('location_id', $request->location);
        }

        $statusName = mb_strtolower(trim($request->string('status_name')->toString()));
        if ($statusName !== '') {
            $jobApplications->whereHas('status', fn ($query) => $query->whereRaw('LOWER(TRIM(status)) = ?', [$statusName]));
        } elseif ($request->filled('status') && $request->status !== 'all') {
            $jobApplications->where('status_id', $request->status);
        }

        // ── Question / answer filter ──────────────────────────────────
        if ($request->filled('questions') && $request->questions !== 'all') {
            $jobApplications->whereHas('answers', function ($q) use ($request) {
                $q->where('question_id', $request->questions);
                if ($request->filled('question_value')) {
                    $q->where('answer', 'LIKE', '%' . $request->question_value . '%');
                }
            });
        }

        // ── Date range filter ─────────────────────────────────────────
        if ($request->filled('start_date') && $request->start_date != '0') {
            $jobApplications->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date') && $request->end_date != '0') {
            $jobApplications->whereDate('created_at', '<=', $request->end_date);
        }

        return $jobApplications;
    }

    public function data(Request $request)
    {
        abort_if(! $this->user->cans('view_job_applications'), 403);

        return DataTables::of($this->candidateQuery($request))

        ->addColumn('select_orders', function ($row) {
            return '<input type="checkbox" name="check[]" class="checkBoxClass" value="'.$row->id.'">';
        })

        ->editColumn('full_name', function ($row) {
            $name = collect(explode(' ', trim($row->full_name)))
                ->map(fn($word) => ucfirst(strtolower($word)))
                ->join(' ');

            $initial = mb_strtoupper(mb_substr($name, 0, 1));

            return '<div class="ja-applicant">'
                . '<span class="ja-applicant-avatar" aria-hidden="true">'.e($initial).'</span>'
                . '<button type="button" class="show-detail ja-applicant-name" data-row-id="'.$row->id.'">'.e($name).'</button>'
                . '</div>';
        })

        ->addColumn('title', function ($row) {
            return \App\Support\CandidateJobLabel::html($row->job);
        })

        ->addColumn('location', function ($row) {
            return optional($row->location)->location; 
        })

        ->addColumn('status', function ($row) {

            if ($row->trashed()) {
                return '<span class="ja-status-pill ja-status-red">'.e(__('Archived')).'</span>';
            }

            // Show actual status if assigned
            if ($row->status_id && $row->status) {
                $stage = $row->status->status;
                $tone = match (strtolower($stage)) {
                    'applied' => 'blue',
                    'interview' => 'amber',
                    'hired' => 'green',
                    'rejected' => 'red',
                    default => 'neutral',
                };

                return '<span class="ja-status-pill ja-status-'.$tone.'">'.e(ucfirst($stage)).'</span>';
            }

            // Candidate with no status assigned
            if ($row->is_candidate) {
                return '<span class="ja-status-pill ja-status-neutral">'.e(__('Internal')).'</span>';
            }

            return '<span class="ja-status-pill ja-status-neutral">'.e(__('No Status')).'</span>';
        })

        ->addColumn('action', function ($row) {
            if (! $this->user->cans('view_job_applications')) {
                return '';
            }

            return '<div class="flex justify-end"><button type="button" class="show-detail ja-act-btn inline-flex items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-blue-50 hover:text-blue-700"'
                . ' data-row-id="'.$row->id.'" aria-label="'.e(__('View profile')).'" title="'.e(__('View profile')).'">'
                . '<i class="fa fa-eye" aria-hidden="true"></i></button></div>';
        })

        ->rawColumns([
            'title',
            'select_orders',
            'full_name',
            'status',
            'action'
        ])
        ->addColumn('created_at', function ($row) {        // ← ADD THIS
            return $row->created_at->format('Y-m-d H:i:s');
        })
        ->addIndexColumn()
        ->make(true);
    }

    public function destroy($id)
    {
        abort_if(! $this->user->cans('delete_job_applications'), 403);

        $jobApplication = JobApplication::withTrashed()->findOrFail($id);

        $jobApplication->moved_to_trash_at = now();
        $jobApplication->save();
        $jobApplication->delete();

        return Reply::success(__('messages.recordDeleted'));
    }

    public function show($id)
    {
        $this->application = JobApplication::with([
            'documents',
            'schedule',
            'notes',
            'onboard',
            'status',
            'schedule.employee',
            'schedule.comments.user',
            'statusHistories.fromStatus',
            'statusHistories.toStatus',
            'statusHistories.user',
            'resumeHistories.updatedBy:id,name',
            'smsMessages.user:id,name',
        ])->withTrashed()->find($id);

        $this->skills = Skill::select('id', 'name')->get();

        $this->answers = $this->application->job_id
            ? JobApplicationAnswer::with(['question'])
                ->where('job_id', $this->application->job_id)
                ->where('job_application_id', $this->application->id)
                ->get()
            : collect();

        $this->allJobs     = \App\Job::orderBy('title')->with('location')->get();
        $this->zoom_setting = \App\ZoomSetting::first();

        $view = view('admin.applications-archive.show', $this->data)->render();

        return Reply::dataOnly(['status' => 'success', 'view' => $view]);
    }

    public function export(Request $request, string $skill)
    {
        abort_if(! $this->user->cans('view_job_applications'), 403);

        $validated = $request->validate([
            'selected_ids' => ['sometimes', 'required', 'string', 'regex:/\A[1-9][0-9]*(?:,[1-9][0-9]*)*\z/'],
        ]);
        $candidates = $this->candidateQuery($request, $skill);
        if (isset($validated['selected_ids'])) {
            $candidates->whereIn('job_applications.id', explode(',', $validated['selected_ids']));
        }

        return Excel::download(
            new JobApplicationArchiveExport($candidates, $this->companyName),
            __('modules.applicationArchive.exportFileName') . '.xlsx',
            ExcelExcel::XLSX
        );
    }

    public function deleteRecords(Request $request, $id)
    {
        JobApplication::withTrashed()
            ->whereIn('id', explode(',', $id))
            ->update(['moved_to_trash_at' => now(), 'deleted_at' => now()]);

        return Reply::success(__('messages.recordDeleted'));
    }
    public function getLocations(Request $request)
    {
        abort_unless($this->user->cans('view_job_applications'), 403);

        $candidates = $this->candidateQuery($request)->reorder()->select('location_id');
        $locations = JobLocation::whereIn('id', $candidates)->orderBy('location')->get(['id', 'location']);

        return response()->json(['locations' => $locations]);
    }

    public function getJobs(Request $request)
    {
        abort_unless($this->user->cans('view_job_applications'), 403);

        $candidates = $this->candidateQuery($request)->reorder()->select('job_id');
        $jobs = Job::whereIn('id', $candidates)->orderBy('title')->get(['id', 'title']);

        return response()->json(['jobs' => $jobs]);
    }
}
