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
            $target = $matches->pop();
            if (!$target || ($applicationId !== null && $target->id !== $applicationId && !$matches->contains('id', $applicationId))) {
                return ['count' => 0, 'id' => $applicationId];
            }

            if (!$dryRun) {
                foreach ($matches->reverse() as $source) {
                    $this->mergeInto($target, $source);
                }
            }

            return ['count' => $matches->count(), 'id' => $target->id];
        }, 3);
    }

    private function mergeInto(JobApplication $target, JobApplication $source): void
    {
        if ($source->job_id) {
            if (!$target->job_id) {
                $target->job_id = $source->job_id;
                $target->is_candidate = false;
                $target->job_board_source = $source->job_board_source;
                $target->location_id = $source->location_id;
                $target->status_id = $source->status_id;
            } else {
                $this->carryStage($target, $source);
            }
        }

        foreach (['phone', 'address', 'city', 'country', 'state', 'zip_code', 'gender', 'dob', 'photo', 'cover_letter'] as $field) {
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
        $relatedTables = ['applicant_notes', 'candidate_profile_activities', 'candidate_email_messages', 'applicant_sms_messages'];
        if ((int) $target->job_id === (int) $source->job_id) {
            $relatedTables[] = 'job_application_status_histories';
        }
        foreach ($relatedTables as $table) {
            if ($schema->hasColumn($table, 'job_application_id')) {
                $connection->table($table)->where('job_application_id', $source->id)
                    ->update(['job_application_id' => $target->id]);
            }
        }

        $target->recordProfileActivity('merged', $source->id);
        // Keep original job-specific records and files accessible through the merge entry.
        $source->delete();
    }

    public function repairStage(int $applicationId, bool $dryRun): bool
    {
        return (new JobApplication)->getConnection()->transaction(function () use ($applicationId, $dryRun) {
            $target = JobApplication::query()->lockForUpdate()->find($applicationId);
            if (!$target || !$target->job_id) {
                return false;
            }

            $merges = $target->profileActivities()->where('action', 'merged')->get();
            if ($merges->isEmpty() || $target->statusHistories()->where('created_at', '>', $merges->max('created_at'))->exists()) {
                return false;
            }
            $sources = JobApplication::onlyTrashed()->whereIn('id', $merges->pluck('source_application_id')->filter())
                ->orderByDesc('id')->get();
            foreach ($sources as $source) {
                if ($this->carryStage($target, $source, $dryRun)) {
                    if (!$dryRun) {
                        $target->saveQuietly();
                        $target->recordProfileActivity('merge_stage_restored', $source->id);
                    }

                    return true;
                }
            }

            return false;
        }, 3);
    }

    private function carryStage(JobApplication $target, JobApplication $source, bool $dryRun = false): bool
    {
        if (!$target->job_id || !$source->status_id) {
            return false;
        }
        $pipeline = ApplicationStatus::where('job_id', $target->job_id);
        $initialId = (clone $pipeline)->orderBy('position')->orderBy('id')->value('id');
        $current = $target->status_id ? ApplicationStatus::find($target->status_id) : null;
        if ($current && (int) $current->id !== (int) $initialId && mb_strtolower(trim($current->status)) !== 'applied') {
            return false;
        }

        $sourceStage = ApplicationStatus::find($source->status_id);
        if (!$sourceStage || blank($sourceStage->status)) {
            return false;
        }

        $stageName = mb_strtolower(trim($sourceStage->status));
        $findStage = fn () => (clone $pipeline)->whereRaw('LOWER(TRIM(status)) = ?', [$stageName])->first();
        $stage = $findStage();
        if (!$stage) {
            if ($dryRun) {
                return true;
            }
            // Serialize stages copied into the same job by concurrent merges.
            $target->job()->lockForUpdate()->firstOrFail();
            $stage = $findStage() ?? ApplicationStatus::create([
                'job_id' => $target->job_id,
                'status' => $sourceStage->status,
                'color' => $sourceStage->color ?: '#2563EB',
                'position' => (int) (clone $pipeline)->max('position') + 1,
            ]);
        }
        if ((int) $stage->id === (int) $target->status_id) {
            return false;
        }

        $target->status_id = $stage->id;

        return true;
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
