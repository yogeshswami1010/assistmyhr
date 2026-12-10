<?php

namespace App\Console\Commands;

use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Services\MergeManualCandidates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class MergeDuplicateCandidates extends Command
{
    protected $signature = 'candidates:merge-duplicates {--workspace= : Workspace slug in SaaS mode} {--email= : Preview or merge one exact email address} {--repair-statuses : Restore stages on profiles already merged} {--apply : Save the changes}';
    protected $description = 'Preview or merge duplicate candidates by exact email';

    public function handle(MergeManualCandidates $merger, TenantContext $context): int
    {
        try {
            if (config('saas.enabled')) {
                $tenant = Tenant::where('slug', $this->option('workspace'))->first();
                if (!$tenant) {
                    $this->error('Provide a valid workspace slug with --workspace.');

                    return self::FAILURE;
                }
                $context->activate($tenant);
            }
            if (!Schema::hasColumn('candidate_profile_activities', 'source_application_id')) {
                $this->error('Apply the candidate merge migration to this workspace first.');

                return self::FAILURE;
            }

            $dryRun = !$this->option('apply');
            if ($this->option('repair-statuses')) {
                $profiles = $merger->candidates()->whereHas('profileActivities', fn ($query) => $query->where('action', 'merged'));
                if ($this->option('email') !== null) {
                    $profiles->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower(trim((string) $this->option('email')))]);
                }
                $count = 0;
                foreach ($profiles->lazyById(100, 'id') as $profile) {
                    $count += (int) $merger->repairStage($profile->id, $dryRun);
                }
                $this->info($dryRun ? "Preview: {$count} stages can be restored." : "Restored {$count} stages.");

                return self::SUCCESS;
            }
            if ($this->option('email') !== null) {
                $email = trim((string) $this->option('email'));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $this->error('Provide a valid email address with --email.');

                    return self::FAILURE;
                }
                $matches = $merger->matchingCandidates($email)->with('job:id,title')
                    ->latest('id')->get(['id', 'job_id', 'candidate_origin', 'is_candidate']);
                $this->table(['Profile ID', 'Job', 'Origin'], $matches->map(fn ($candidate) => [
                    $candidate->id,
                    $candidate->job?->title ?? ($candidate->job_id ? 'Job #'.$candidate->job_id : 'Candidate Database'),
                    $candidate->candidate_origin ?: 'Legacy',
                ])->all());
                $count = $merger->merge($email, $dryRun)['count'];
                $this->info($dryRun ? "Preview: {$count} duplicate records can be merged." : "Merged {$count} duplicate records.");
                if ($count === 0) {
                    $this->line('Fewer than two active profiles match this email.');
                }

                return self::SUCCESS;
            }

            $duplicates = $merger->candidates()->selectRaw('LOWER(TRIM(email)) AS normalized_email')
                ->groupByRaw('LOWER(TRIM(email))')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('normalized_email');

            $count = 0;
            foreach ($duplicates as $email) {
                $count += $merger->merge($email, $dryRun)['count'];
            }
            $this->info($dryRun ? "Preview: {$count} duplicate records can be merged." : "Merged {$count} duplicate records.");

            return self::SUCCESS;
        } finally {
            if ($context->current()) {
                $context->reset();
            }
        }
    }
}
