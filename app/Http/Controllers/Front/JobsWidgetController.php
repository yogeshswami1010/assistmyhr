<?php

namespace App\Http\Controllers\Front;

use App\ApplicationSetting;
use App\Http\Controllers\Api\JobController;
use App\JobApiIntegration;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\URL;

class JobsWidgetController extends Controller
{
    public function __invoke(Request $request, JobApiIntegration $integration, JobController $jobs)
    {
        $this->authorizeWidget($request, $integration, ['page', 'apply', 'job', 'theme']);
        if ($request->query('apply') !== null) {
            $data = $request->validate(['apply' => 'required|integer|min:1']);
            $id = (int) $data['apply'];
            $form = $jobs->applicationForm($request, $id)->getData(true);
            $parameters = $request->only(['workspace', 'version']) + ['integration' => $integration->id, 'id' => $id];

            return response()->view('front.partials.jobs-widget-form', [
                'form' => $form,
                'submitUrl' => URL::temporarySignedRoute('jobs.widget.submit', now()->addHour(), $parameters),
                'terms' => $form['fields']['term_agreement']['required'] ? ApplicationSetting::first()?->legal_term : null,
            ])->header('Cache-Control', 'no-store');
        }

        if ($request->query('job') !== null) {
            $data = $request->validate(['job' => 'required|integer|min:1']);
            $job = $jobs->show($request, (int) $data['job'])->getData(true)['job'];

            return response()->view('front.jobs-widget', compact('job', 'request'))
                ->header('Cache-Control', 'no-store');
        }

        $apiRequest = $request->duplicate();
        $apiRequest->merge(['per_page' => 100]);
        $feed = $jobs->index($apiRequest)->getData(true);

        return response()->view('front.jobs-widget', compact('feed', 'request'))->header('Cache-Control', 'no-store');
    }

    public function submit(Request $request, JobApiIntegration $integration, int $id, JobController $jobs, FrontJobsController $applications)
    {
        $this->authorizeWidget($request, $integration);

        return $jobs->apply($request, $id, $applications, fromWidget: true);
    }

    private function authorizeWidget(Request $request, JobApiIntegration $integration, array $ignored = []): void
    {
        abort_unless(URL::hasValidSignature($request, true, $ignored), 403);
        abort_unless(hash_equals(substr($integration->token_hash, 0, 16), (string) $request->query('version')), 403);
        $all = $integration->feed_scope === 'all' && $integration->company_id === null;
        abort_unless($integration->enabled && ($all || $integration->company?->status === 'active'), 404);
        $request->attributes->set('job_api_all_jobs', $all);
        $request->attributes->set('job_api_company_id', $integration->company_id);
    }
}
