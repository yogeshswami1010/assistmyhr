<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Front\FrontJobsController;
use App\Http\Requests\FrontJobApplication;
use App\Job;
use App\Rules\CheckApplication;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $jobs = $this->jobsQuery($request)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($data['per_page'] ?? 20);

        return response()->json([
            'status' => true,
            'total_jobs' => $jobs->total(),
            'jobs' => $jobs->getCollection()->map(fn (Job $job) => $this->formatJob($job))->values(),
            'pagination' => [
                'current_page' => $jobs->currentPage(),
                'per_page' => $jobs->perPage(),
                'last_page' => $jobs->lastPage(),
                'has_more' => $jobs->hasMorePages(),
            ],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $job = $this->jobsQuery($request)->whereKey($id)->firstOrFail();

        $details = $this->formatJob($job);
        foreach (['description_html' => $job->job_description, 'requirements_html' => $job->job_requirement] as $key => $content) {
            $details[$key] = strip_tags(\App\Services\EmailSignatureHtml::clean($content), '<div><p><br><strong><b><em><i><ul><ol><li><h2><h3><h4>');
        }

        return response()->json(['status' => true, 'job' => $details]);
    }

    public function applicationForm(Request $request, int $id)
    {
        $job = $this->applicableJob($request, $id);

        return response()->json([
            'job_id' => $job->id,
            'fields' => $this->applicationFields($job),
            'questions' => $job->questions->map(fn ($question) => [
                'id' => $question->id,
                'label' => $question->question,
                'type' => $question->type,
                'required' => $question->required === 'yes',
                'options' => $question->type === 'radio' ? explode(',', $question->answer_type ?? '') : [],
            ])->values(),
            'submission_url' => url('/api/jobs/'.$job->id.'/applications'),
            'upload_limits' => ['extensions' => ['pdf', 'doc', 'docx'], 'max_kb' => 10240],
        ]);
    }

    public function apply(Request $request, int $id, FrontJobsController $applications, bool $fromWidget = false)
    {
        $job = $this->applicableJob($request, $id);
        $request->merge(['job_id' => $job->id]);
        $fields = $this->applicationFields($job);
        $rules = [
            'full_name' => 'required|string|max:191',
            'email' => ['required', 'email', 'max:191'],
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:191',
            'cover_letter' => 'nullable|string|max:20000',
            'resume' => [$fields['resume']['required'] ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'answer' => 'prohibited',
        ];

        if ($job->questions->isNotEmpty()) {
            $rules['answer'] = 'sometimes|array:'.implode(',', $job->questions->modelKeys());
        }
        foreach ($job->questions as $question) {
            $rules['answer.'.$question->id] = [
                $question->required === 'yes' ? 'required' : 'nullable',
                ...match ($question->type) {
                    'text' => ['string', 'max:10000'],
                    'radio' => ['string', Rule::in(explode(',', $question->answer_type ?? ''))],
                    default => ['file', 'mimes:pdf,doc,docx', 'max:10240'],
                },
            ];
        }
        foreach ([
            'photo' => 'image|mimes:jpeg,png|max:2048',
            'gender' => 'in:male,female,others',
            'dob' => 'date|before:today',
            'country' => 'integer|min:1',
            'state' => 'integer|min:1',
            'city' => 'string|max:191',
            'zip_code' => 'string|max:30',
        ] as $field => $rule) {
            $rules[$field] = ($fields[$field]['required'] ? 'required|' : 'nullable|').$rule;
        }

        if ($fromWidget) {
            unset($rules['address'], $rules['city'], $rules['zip_code'], $rules['cover_letter']);
        } elseif ($fields['term_agreement']['required']) {
            $rules['term_agreement'] = 'required|accepted';
        }

        $data = validator($request->all(), $rules)->validate();
        if ($fromWidget) {
            $data['cover_letter'] = '';
        }
        if (isset($data['country']) || isset($data['state'])) {
            $countries = json_decode(file_get_contents(public_path('country-state-city/countries.json')), true)['countries'];
            $states = json_decode(file_get_contents(public_path('country-state-city/states.json')), true)['states'];
            $countryExists = isset($data['country']) && collect($countries)->contains(fn ($country) => $country['id'] == $data['country']);
            $stateExists = $countryExists && isset($data['state']) && collect($states)->contains(fn ($state) =>
                $state['id'] == $data['state'] && $state['country_id'] == $data['country']);
            if (!$countryExists || !$stateExists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $countryExists ? 'state' : 'country' => 'Select a valid country and state.',
                ]);
            }
        }

        // Forward only validated fields. The hosted form accepts internal fields that external clients must never set.
        $application = FrontJobApplication::createFrom($request);
        $application->query->replace([]);
        $application->files->replace([]);
        $application->replace($data);
        $application->files->replace(array_intersect_key($request->allFiles(), $data));
        $application->merge(['job_id' => $job->id]);

        $result = $job->getConnection()->transaction(function () use ($job, $request, $applications, $application, $fromWidget) {
            $this->jobsQuery($request)->withinPublicationWindow()->whereKey($job->id)->lockForUpdate()->firstOrFail(['id']);
            validator($application->all(), ['email' => [new CheckApplication]])->validate();

            return $applications->saveApplication($application, deferNotifications: $fromWidget);
        });

        return response()->json($result, 201);
    }

    private function applicableJob(Request $request, int $id): Job
    {
        return $this->jobsQuery($request)->withinPublicationWindow()->with('questions')->whereKey($id)->firstOrFail();
    }

    private function applicationFields(Job $job): array
    {
        $columns = $job->required_columns ?? [];
        $sections = $job->section_visibility ?? [];
        $required = [
            'full_name' => true,
            'email' => true,
            'phone' => false,
            'address' => false,
            'cover_letter' => false,
            'resume' => ($sections['resume'] ?? null) === 'yes',
            'photo' => ($sections['profile_image'] ?? null) === 'yes',
            'term_agreement' => ($sections['terms_and_conditions'] ?? null) === 'yes',
            'gender' => (bool) ($columns['gender'] ?? false),
            'dob' => (bool) ($columns['dob'] ?? false),
            'country' => (bool) ($columns['country'] ?? false),
            'state' => (bool) ($columns['country'] ?? false),
            'city' => (bool) ($columns['country'] ?? false),
            'zip_code' => false,
        ];

        return array_map(fn ($value) => ['required' => $value], $required);
    }

    private function jobsQuery(Request $request)
    {
        $companyId = $request->attributes->get('job_api_company_id');
        $allJobs = $request->attributes->get('job_api_all_jobs') === true;
        abort_unless($allJobs || (is_numeric($companyId) && (int) $companyId > 0), 401);

        return Job::published()
            ->when(!$allJobs, fn ($query) => $query->where('company_id', (int) $companyId))
            ->whereHas('company', fn ($query) => $query->where('status', 'active'))
            ->with(['company', 'category', 'jobType', 'workExperience', 'jobLocation', 'location', 'currency']);
    }

    private function formatJob(Job $job): array
    {
        $location = $job->jobLocation->first();

        // Whitelist public fields rather than serialize ATS models.
        return [
            'id' => $job->id,
            'job_code' => $job->job_code,
            'job_title' => $job->title,
            'slug' => $job->slug,
            'description' => trim(html_entity_decode(strip_tags($job->job_description ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'requirements' => trim(html_entity_decode(strip_tags($job->job_requirement ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'location' => $job->publicLocationLabel(),
            'category' => $job->category?->name ?? '',
            'company' => $job->company?->show_in_frontend === 'true' ? $job->company->company_name : '',
            'company_logo_url' => $job->company?->show_in_frontend === 'true' && filled($job->company->logo)
                ? $job->company->logo_url : null,
            'job_type' => $job->jobType?->job_type ?? '',
            'salary' => $job->publicSalaryLabel(),
            'experience' => $job->work_experience_label,
            'open_positions' => $job->total_positions === null ? null : (int) $job->total_positions,
            'start_date' => $job->start_date?->format('Y-m-d'),
            'end_date' => $job->end_date?->format('Y-m-d'),
            'detail_url' => tenant_route('jobs.jobDetail', [$job->slug, $location?->id]),
            'api_detail_url' => url('/api/jobs/'.$job->id),
            'application_form_url' => url('/api/jobs/'.$job->id.'/application-form'),
            'apply_url' => tenant_route('jobs.jobApply', [$job->slug, $location?->id]),
        ];
    }
}
