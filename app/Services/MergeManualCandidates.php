<?php

namespace App\Services;

use App\ApplicationStatus;
use App\JobApplication;
use Illuminate\Support\Facades\Storage;

class MergeManualCandidates
{
    public function candidates()
    {
        return JobApplication::query()
            ->whereNull('moved_to_trash_at')
            ->whereNotNull('email')
            ->whereRaw("TRIM(email) <> ''");
    }

    public function matchingCandidates(string $email)
    {
        return $this->candidates()->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower(trim($email))]);
    }

    public function merge(string $email, bool $dryRun = false, ?int $applicationId = null, ?array $approvedSources = null): array
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || !(new JobApplication)->getConnection()->getSchemaBuilder()
            ->hasColumn('candidate_profile_activities', 'source_application_id')) {
            return ['count' => 0, 'id' => $applicationId];
        }

        return (new JobApplication)->getConnection()->transaction(function () use ($email, $dryRun, $applicationId, $approvedSources) {
            $matches = $this->matchingCandidates($email)
                ->when($approvedSources !== null, fn ($query) => $query->whereKey([...$approvedSources, $applicationId]))
                ->orderBy('id')->lockForUpdate()->get();
            $jobIds = $matches->pluck('job_id')->filter()->unique();
            // A database profile can be associated with an application only when there is a single possible job.
            $groups = $jobIds->count() > 1 ? $matches->groupBy(fn ($row) => $row->job_id ?? 'database') : collect([$matches]);
            $result = ['count' => 0, 'id' => $applicationId];

            foreach ($groups as $group) {
                if (!$group->contains(fn ($candidate) => $candidate->candidate_origin === 'internal'
                    || ($candidate->candidate_origin === null && $candidate->is_candidate && !$candidate->job_id))) {
                    continue;
                }

                $target = $group->pop();
                if (!$target) {
                    continue;
                }
                $sources = $group->reverse();
                if ($applicationId !== null) {
                    if ($target->id !== $applicationId && !$sources->contains('id', $applicationId)) {
                        continue;
                    }
                    $result['id'] = $target->id;
                }
                $result['count'] += $sources->count();
                if ($dryRun || $sources->isEmpty()) {
                    continue;
                }
                foreach ($sources as $source) {
                    $this->mergeInto($target, $source);
                }
            }

            return $result;
        }, 3);
    }

    private function mergeInto(JobApplication $target, JobApplication $source): void
    {
        if ($source->job_id) {
            if (!$target->job_id) {
                $target->job_id = $source->job_id;
                $target->is_candidate = false;
                $target->job_board_source = $source->job_board_source;
            }
            $initial = ApplicationStatus::initialForJob((int) $target->job_id)?->id;
            if ($source->status_id && (!$target->status_id || $target->status_id == $initial)) {
                $target->status_id = $source->status_id;
            }
        }

        foreach (['phone', 'address', 'city', 'country', 'state', 'zip_code', 'gender', 'dob', 'photo', 'cover_letter', 'location_id'] as $field) {
            if (blank($target->{$field}) && filled($source->{$field})) {
                $target->{$field} = $source->{$field};
            }
        }
        $skills = array_values(array_unique(array_merge($target->skills ?? [], $source->skills ?? [])));
        if ($skills) {
            $target->skills = $skills;
        }

        if (!$target->resumeDocument()->exists() && $this->copyResume($target, $source)) {
            $target->fill(array_intersect_key($source->getAttributes(), array_flip([
                'cv_text', 'parsed_cv_data', 'cv_experience_years', 'cv_job_titles', 'cv_skills_text',
                'cv_location_text', 'cv_indexed_at', 'cv_index_failed',
            ])));
        }
        $target->saveQuietly();

        $connection = $target->getConnection();
        $schema = $connection->getSchemaBuilder();
        foreach (['applicant_notes', 'job_application_status_histories', 'candidate_profile_activities',
            'candidate_email_messages', 'applicant_sms_messages'] as $table) {
            if ($schema->hasColumn($table, 'job_application_id')) {
                $connection->table($table)->where('job_application_id', $source->id)
                    ->update(['job_application_id' => $target->id]);
            }
        }

        $target->recordProfileActivity('merged', $source->id);
        // Keep original job-specific records and files accessible through the merge entry.
        $source->delete();
    }

    private function copyResume(JobApplication $target, JobApplication $source): bool
    {
        $resume = $source->resumeDocument()->first();
        if (!$resume || !$resume->hashname) {
            return false;
        }
        $name = basename($resume->hashname);
        $from = 'documents/'.$source->id.'/'.$name;
        $to = 'documents/'.$target->id.'/'.$name;
        $disk = Storage::disk(config('filesystems.default') === 'local' ? 'local' : 's3');
        if ($disk->exists($from)) {
            if (!$disk->exists($to) && !$disk->copy($from, $to)) {
                throw new \RuntimeException('Could not copy the résumé during candidate merge.');
            }
        } elseif (is_file(tenant_upload_path($from))) {
            $file = fopen(tenant_upload_path($from), 'rb');
            try {
                if (!$disk->put($to, $file)) {
                    throw new \RuntimeException('Could not copy the résumé during candidate merge.');
                }
            } finally {
                fclose($file);
            }
        } else {
            return false;
        }

        $target->documents()->create(['name' => 'Resume', 'hashname' => $name, 'original_name' => $resume->original_name]);

        return true;
    }
}
