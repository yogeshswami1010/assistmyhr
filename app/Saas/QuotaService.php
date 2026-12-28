<?php

namespace App\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotaService
{
    public function assertCanCreate(string $table, ?string $jobStatus = null): void
    {
        $tenant = app(TenantContext::class)->current();
        if (!$tenant) { return; }
        $field = ['users' => 'max_users', 'jobs' => 'max_jobs', 'job_applications' => 'max_candidates'][$table] ?? null;
        $limit = $field ? $tenant->subscription?->plan?->$field : null;
        if ($table === 'users') { $limit = $tenant->subscription?->userLimit(); }
        $query = DB::table($table);
        if ($table === 'jobs' && $tenant->subscription?->plan?->package()) {
            if ($jobStatus !== null && !in_array($jobStatus, ['open', 'active'], true)) {
                return;
            }
            $this->onlyActiveJobs($query);
        }
        if ($limit !== null && $query->count() >= $limit) {
            if ($table === 'users') {
                throw ValidationException::withMessages(['subscription' => $tenant->subscription?->status === 'trialing'
                    ? 'Your trial allows up to 3 team members, including the account owner. Choose a package and request an upgrade from Account Subscription.'
                    : 'All approved user seats are in use. Request additional seats from Account Subscription. You can add more members after super admin approval.']);
            }
            throw ValidationException::withMessages(['subscription' => 'Your plan has reached its '.str_replace('_', ' ', $field).' limit. Contact the administrator to upgrade.']);
        }
    }

    private function onlyActiveJobs($query): void
    {
        $schema = DB::connection()->getSchemaBuilder();
        if ($schema->hasColumn('jobs', 'status')) {
            $query->whereIn('status', ['open', 'active']);
        }
        if ($schema->hasColumn('jobs', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
    }

    public function usage(): array
    {
        return [
            'users' => DB::table('users')->count(),
            'jobs' => DB::table('jobs')->when(app(TenantContext::class)->current()?->subscription?->plan?->package(),
                fn ($query) => $this->onlyActiveJobs($query))->count(),
            'candidates' => DB::table('job_applications')->count(), 'storage_bytes' => $this->storageBytes(),
        ];
    }

    public function storageBytes(): int
    {
        $root = app(TenantContext::class)->root();
        $total = 0;
        foreach (['uploads', 'private/candidate-calls'] as $directory) {
            if (!is_dir($root.'/'.$directory)) { continue; }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($directory === 'uploads' && str_starts_with(str_replace('\\', '/', $file->getPathname()), str_replace('\\', '/', $root).'/uploads/temp/')) { continue; }
                if ($file->isFile() && !$file->isLink()) { $total += $file->getSize(); }
            }
        }
        return $total;
    }

    public function assertUploadFits(int $bytes): void
    {
        $tenant = app(TenantContext::class)->current();
        $limit = $tenant?->subscription?->plan?->storage_mb;
        if ($limit !== null && $this->storageBytes() + $bytes > $limit * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'Your plan storage limit has been reached.']);
        }
    }
}
