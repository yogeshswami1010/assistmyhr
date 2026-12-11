<?php

namespace App\Console\Commands;

use App\Job;
use App\JobLocation;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use Illuminate\Console\Command;

class NormalizeSignaramaBramptonLocations extends Command
{
    protected $signature = 'jobs:normalize-signarama-brampton {--apply : Save the location changes}';
    protected $description = 'Normalize the three Signarama jobs and their applicants in the Consortium workspace';

    public function handle(TenantContext $context): int
    {
        $workspace = Tenant::where('slug', 'consortium-staffing-solutions-kbkwhydyve')->first();
        if (!$workspace) {
            $this->error('The Consortium Staffing Solutions workspace could not be found.');

            return self::FAILURE;
        }

        try {
            $context->activate($workspace);
            $connection = (new Job)->getConnection();

            return $connection->transaction(function () use ($connection) {
                $label = 'Brampton, ON, Canada';
                $location = JobLocation::where('location', $label)->sole();
                $jobs = Job::whereHas('company', fn ($query) => $query->whereRaw('LOWER(TRIM(company_name)) = ?', ['signarama']))
                    ->whereRaw('LOWER(TRIM(title)) IN (?, ?)', ['graphic designer', 'manager (signage industry)'])
                    ->orderBy('id')->lockForUpdate()->get();

                if ($jobs->count() !== 3 || $jobs->filter(fn (Job $job) => mb_strtolower(trim($job->title)) === 'graphic designer')->count() !== 2) {
                    throw new \RuntimeException('Expected two Graphic Designer jobs and one Manager (Signage Industry) job.');
                }

                $rows = [];
                foreach ($jobs as $job) {
                    $links = $connection->table('job_job_locations')->where('job_id', $job->id)->lockForUpdate()->get();
                    if ($links->count() !== 1) {
                        throw new \RuntimeException("Job #{$job->id} does not have exactly one location link.");
                    }
                    $link = $links->first();
                    $previous = JobLocation::findOrFail($link->location_id);
                    if (!preg_match('/\bBrampton\b/i', $previous->location)) {
                        throw new \RuntimeException("Job #{$job->id} is not currently linked to a Brampton location.");
                    }

                    $applications = $connection->table('job_applications')->where('job_id', $job->id);
                    $rows[] = [$job->id, $job->title, $previous->location, $label, $applications->count()];
                    if ($this->option('apply')) {
                        $job->forceFill([
                            'location_id' => $location->id,
                            'company_location' => $label,
                            'location_city' => 'Brampton',
                            'location_state' => 'ON',
                        ])->saveQuietly();
                        $connection->table('job_job_locations')->where('id', $link->id)->update(['location_id' => $location->id]);
                        $applications->update(['location_id' => $location->id]);
                    }
                }

                $this->table(['Job ID', 'Job', 'Current location', 'New location', 'Applications'], $rows);
                $this->info($this->option('apply') ? 'Updated locations for the three jobs and their applications.' : 'Preview only. Use --apply to save.');

                return self::SUCCESS;
            });
        } catch (\RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            $context->reset();
        }
    }
}
