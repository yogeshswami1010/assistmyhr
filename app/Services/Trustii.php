<?php

namespace App\Services;

use App\Saas\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class Trustii
{
    private ?TrustiiAccount $account = null;

    public function tenantId(): ?int
    {
        return app(TenantContext::class)->current()?->id;
    }

    public function packageId(): string
    {
        return $this->account->package;
    }

    public function unavailableReason($user): ?string
    {
        $this->account = null;
        if (!$user || !$user->cans('view_job_applications') || !$user->cans('edit_job_applications')) {
            return 'Ask your administrator for permission to view and edit job applications.';
        }

        if (!$this->tenantId()) {
            return 'Open Trustii from a client workspace.';
        }

        $legacyTenant = (string) $this->tenantId() === (string) config('trustii.tenant');
        try {
            $this->account = TrustiiAccount::shared();
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return 'Ask your platform administrator to re-enter the shared Trustii account in Super Admin settings.';
        }
        $shared = $this->account !== null;
        if (!$shared && $legacyTenant) {
            $this->account = TrustiiAccount::legacy();
        }
        if (!$this->account) {
            return 'Ask your platform administrator to set up the shared account in Super Admin > Settings > Trustii Background Checks.';
        }

        // Legacy user IDs belong only to their original workspace. Never reuse them across clients.
        $users = array_filter((array) config('trustii.users'));
        if ($legacyTenant && (!$shared || $users) && !in_array((string) $user->id, $users, true)) {
            return 'Ask your platform administrator to add you to the authorized Trustii recruiters for this workspace.';
        }

        if (!Schema::hasTable('trustii_checks')) {
            return 'Ask your platform administrator to run the Trustii database migration for this workspace.';
        }

        return null;
    }

    public function invite(string $name, string $email): ?string
    {
        $response = $this->account->client()->post('inquiries/from-package', [
            'packageId' => $this->packageId(),
            'name' => $name,
            'email' => $email,
            'notificationType' => 'Email',
            'language' => TrustiiAccount::LANGUAGE,
        ]);

        if (in_array($response->status(), [400, 401, 403], true)) {
            return null;
        }

        if (!$response->created() || !Str::isUuid($response->json('id'))) {
            throw new RuntimeException('Unconfirmed invitation');
        }

        return strtolower($response->json('id'));
    }

    public function status(string $id): string
    {
        return $this->account->status($id);
    }

    /** Index only confirmed local checks. Never reassign an ID to another workspace. */
    public function trackInquiry(string $id): void
    {
        try {
            DB::connection('saas_landlord')->table('saas_trustii_inquiries')->insertOrIgnore([
                'inquiry_id' => strtolower($id), 'tenant_id' => $this->tenantId(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // The invitation was already sent. Keep manual refresh working during deployment.
            Log::warning('Trustii webhook routing unavailable. Check the central migration and refresh the check manually.');
        }
    }
}
