<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Front\FrontJobsController;
use App\Http\Requests\FrontJobApplication;
use App\Job;
use App\JobApplication;
use App\Saas\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class DrJobApplicationsController
{
    public function __invoke(Request $request, int $id, TenantContext $context, FrontJobsController $applications)
    {
        $request->headers->set('Accept', 'application/json');
        $username = (string) config('job-boards.drjob_credentials.username');
        $password = (string) config('job-boards.drjob_credentials.password');
        abort_unless($username !== '' && $password !== ''
            && hash_equals($username, (string) $request->getUser())
            && hash_equals($password, (string) $request->getPassword()), 401, 'Invalid Dr.Job credentials.');
        abort_unless(URL::hasValidSignature($request), 403);
        if (config('saas.enabled')) {
            abort_unless($context->current()?->slug === $request->query('workspace')
                && $context->featureEnabled('job_board_publishing'), 404);
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:90',
            'last_name' => 'required|string|max:90',
            'email' => 'required|email|max:191',
            'mobile' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:30',
            'street' => 'nullable|string|max:191',
            'city' => 'nullable|string|max:191',
            'state' => 'nullable|string|max:191',
            'country' => 'nullable|string|max:191',
            'resumes' => 'nullable|array|max:3',
            'resumes.*.filename' => 'required|string|max:191',
            'resumes.*.content' => 'required|string|max:13981016',
        ]);

        $uploads = [];
        try {
            foreach ($data['resumes'] ?? [] as $index => $resume) {
                $bytes = base64_decode($resume['content'], true);
                if ($bytes === false || strlen($bytes) > 10 * 1024 * 1024) {
                    throw ValidationException::withMessages(['resumes.'.$index => 'Send a Base64 résumé of 10 MB or less.']);
                }
                $path = tempnam(sys_get_temp_dir(), 'drjob-');
                if ($path === false) {
                    throw new \RuntimeException('Could not create a temporary résumé file.');
                }
                $uploads[$index] = new UploadedFile($path, basename(str_replace('\\', '/', $resume['filename'])), null, null, true);
                if (file_put_contents($path, $bytes) !== strlen($bytes)) {
                    throw new \RuntimeException('Could not write the temporary résumé file.');
                }
                validator(['resume' => $uploads[$index]], ['resume' => 'required|file|mimes:pdf,doc,docx|max:10240'])->validate();
            }

            return (new Job)->getConnection()->transaction(function () use ($id, $data, $uploads, $applications) {
                $job = Job::publicJobPage()->where('publish_on_drjob', true)->lockForUpdate()->findOrFail($id);
                $email = mb_strtolower(trim($data['email']));
                $existing = JobApplication::query()->where('job_id', $job->id)
                    ->where('job_board_source', 'drjob')->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
                if ($existing) {
                    return $this->success($existing->id, 200);
                }

                $application = FrontJobApplication::create('/internal/drjob', 'POST', [
                    'job_id' => $job->id,
                    'job_board' => 'drjob',
                    'full_name' => trim($data['first_name'].' '.$data['last_name']),
                    'email' => $email,
                    'phone' => $data['mobile'] ?? $data['phone'] ?? null,
                    'address' => $data['street'] ?? null,
                    'cover_letter' => '',
                ], [], $uploads ? ['resume' => reset($uploads)] : []);
                $applications->saveApplication($application);

                $record = JobApplication::query()->where('job_id', $job->id)
                    ->where('job_board_source', 'drjob')->where('email', $email)->latest('id')->firstOrFail();
                $record->forceFill(array_intersect_key($data, array_flip(['city', 'state', 'country'])))->saveQuietly();

                foreach (array_slice($uploads, 1) as $upload) {
                    $hashname = \App\Helper\Files::uploadLocalOrS3($upload, 'documents/'.$record->id);
                    $record->documents()->create([
                        'name' => 'Dr.Job attachment',
                        'hashname' => $hashname,
                        'original_name' => $upload->getClientOriginalName(),
                    ]);
                }

                return $this->success($record->id, 201);
            });
        } finally {
            foreach ($uploads as $upload) {
                $path = $upload->getPathname();
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    private function success(int $id, int $code)
    {
        return response()->json(['application_id' => $id, 'message' => 'Job applicant received.', 'status' => 'success'], $code);
    }
}
