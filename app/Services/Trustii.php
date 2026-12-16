<?php

namespace App\Services;

use App\Saas\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class Trustii
{
    public function allowed($user): bool
    {
        $tenant = app(TenantContext::class)->current();
        $url = (string) config('trustii.url');

        return $tenant && (string) $tenant->id === (string) config('trustii.tenant')
            && $user && in_array((string) $user->id, config('trustii.users'), true)
            && $user->cans('view_job_applications') && $user->cans('edit_job_applications')
            && filled(config('trustii.token')) && Str::isUuid(config('trustii.package'))
            && in_array(config('trustii.language'), ['EN', 'FR'], true)
            && filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://');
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
