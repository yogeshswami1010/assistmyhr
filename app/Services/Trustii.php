<?php

namespace App\Services;

use App\Saas\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class Trustii
{
    public function unavailableReason($user): ?string
    {
        if (!$user || !$user->cans('view_job_applications') || !$user->cans('edit_job_applications')) {
            return 'Ask your administrator for permission to view and edit job applications.';
        }

        $tenant = app(TenantContext::class)->current();
        if (!$tenant || (string) $tenant->id !== (string) config('trustii.tenant')) {
            return 'Ask your platform administrator to connect this workspace to a Trustii account.';
        }

        $url = (string) config('trustii.url');
        if (!filled(config('trustii.token')) || !Str::isUuid(config('trustii.package'))
            || !in_array(config('trustii.language'), ['EN', 'FR'], true)
            || !filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
            return 'Ask your platform administrator to finish setting up the Trustii connection and screening package.';
        }

        if (!in_array((string) $user->id, (array) config('trustii.users'), true)) {
            return 'Ask your platform administrator to add you to the authorized Trustii recruiters for this workspace.';
        }

        if (!Schema::hasTable('trustii_checks')) {
            return 'Ask your platform administrator to run the Trustii database migration for this workspace.';
        }

        return null;
    }

    private function client()
    {
        return Http::baseUrl(rtrim(config('trustii.url'), '/'))
            ->acceptJson()->withToken(config('trustii.token'))
            ->withoutRedirecting()->connectTimeout(5)->timeout(15);
    }

    public function invite(string $name, string $email): ?string
    {
        $response = $this->client()->post('inquiries/from-package', [
            'packageId' => config('trustii.package'),
            'name' => $name,
            'email' => $email,
            'notificationType' => 'Email',
            'language' => config('trustii.language'),
        ]);

        if (in_array($response->status(), [400, 401, 403], true)) {
            return null;
        }

        if (!$response->created() || !Str::isUuid($response->json('id'))) {
            throw new RuntimeException('Unconfirmed invitation');
        }

        return $response->json('id');
    }

    public function status(string $id): string
    {
        $response = $this->client()->get('inquiries/'.$id);
        $status = $response->json('status');
        if (!$response->ok() || $response->json('id') !== $id
            || !is_string($status) || !preg_match('/^[A-Za-z]{1,40}$/D', $status)) {
            throw new RuntimeException('Invalid inquiry response');
        }

        return $status;
    }
}
