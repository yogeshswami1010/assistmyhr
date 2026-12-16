<?php

namespace App\Services;

use App\Saas\PlatformSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TrustiiAccount
{
    public const KEY = 'trustii.shared';

    private function __construct(
        public readonly string $url,
        private readonly string $token,
        public readonly string $package,
        public readonly string $language,
    ) {}

    public static function shared(): ?self
    {
        $value = PlatformSetting::valueFor(self::KEY);
        if ($value === null) {
            return null;
        }

        $data = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
        return new self($data['url'], $data['token'], $data['package'], $data['language']);
    }

    // Existing single-workspace deployments stay restricted until an admin saves a shared account.
    public static function legacy(): ?self
    {
        $url = (string) config('trustii.url');
        if (!filled(config('trustii.token')) || !Str::isUuid(config('trustii.package'))
            || !in_array(config('trustii.language'), ['EN', 'FR'], true)
            || !filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
            return null;
        }

        return new self(rtrim($url, '/'), config('trustii.token'), config('trustii.package'), config('trustii.language'));
    }

    public function client(): PendingRequest
    {
        return Http::baseUrl($this->url)->acceptJson()->withToken($this->token)
            ->withoutRedirecting()->connectTimeout(5)->timeout(15);
    }

    public static function verify(array $input): self
    {
        try {
            $saved = self::shared();
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            $saved = null;
        }

        // Keep the existing connection pinned to its verified endpoint.
        $url = $saved?->url ?? rtrim(trim((string) config('trustii.url')), '/');
        if (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')
            || strpbrk($url, '?#@\\') !== false) {
            throw ValidationException::withMessages(['trustii' => 'Trustii is not configured on the server. Ask your server administrator to set TRUSTII_HR_BASE_URL.']);
        }

        $token = trim($input['trustii_token'] ?? '') ?: $saved?->token;
        if (!$token) {
            throw ValidationException::withMessages(['trustii_token' => 'Enter the Trustii API token.']);
        }

        $account = new self($url, $token, strtolower($input['trustii_package']), $input['trustii_language']);
        try {
            $response = $account->client()->get('packages');
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw ValidationException::withMessages(['trustii' => 'Could not reach Trustii. Try again later or contact your server administrator.']);
        }

        if (!$response->ok() || !is_array($response->json())) {
            throw ValidationException::withMessages(['trustii_token' => 'Could not list Trustii packages. Check the API token and package access.']);
        }

        foreach ($response->json() as $package) {
            if (is_string($package['id'] ?? null) && strtolower($package['id']) === $account->package) {
                return $account;
            }
        }
        throw ValidationException::withMessages(['trustii_package' => 'This package ID is unavailable for the supplied Trustii account.']);
    }

    public static function metadata(): ?array
    {
        try {
            $saved = self::shared();
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return null;
        }

        return $saved ? ['package' => $saved->package, 'language' => $saved->language] : null;
    }

    public function save(): void
    {
        $encrypted = Crypt::encryptString(json_encode([
            'url' => $this->url, 'token' => $this->token,
            'package' => $this->package, 'language' => $this->language,
        ], JSON_THROW_ON_ERROR));
        PlatformSetting::updateOrCreate(['key' => self::KEY], ['value' => $encrypted]);
    }
}
