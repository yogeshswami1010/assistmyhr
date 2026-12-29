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
    public const LANGUAGE = 'EN';
    private const DEMO_URL = 'https://api.trustii.co/demo/hr/v1';

    private function __construct(
        public readonly string $url,
        private readonly string $token,
        public readonly string $package,
        public readonly ?string $name = null,
    ) {}

    public static function shared(): ?self
    {
        $value = PlatformSetting::valueFor(self::KEY);
        if ($value === null) {
            return null;
        }

        $data = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
        return new self($data['url'], $data['token'], $data['package'], $data['name'] ?? null);
    }

    // Existing single-workspace deployments stay restricted until an admin saves a shared account.
    public static function legacy(): ?self
    {
        $url = (string) config('trustii.url');
        if (!filled(config('trustii.token')) || !Str::isUuid(config('trustii.package'))
            || !filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
            return null;
        }

        return new self(rtrim($url, '/'), config('trustii.token'), config('trustii.package'));
    }

    public function client(): PendingRequest
    {
        return self::request($this->url, $this->token);
    }

    private static function request(string $url, string $token): PendingRequest
    {
        return Http::baseUrl($url)->acceptJson()->withToken($token)
            ->withoutRedirecting()->connectTimeout(5)->timeout(15);
    }

    /** @return self|array<string, string> Verified account, or packages requiring a choice. */
    public static function verify(array $input): self|array
    {
        try {
            $saved = self::shared();
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            $saved = null;
        }

        $token = trim($input['trustii_token'] ?? '') ?: $saved?->token;
        if (!$token || str_contains($token, '*')) {
            throw ValidationException::withMessages(['trustii_token' => 'Enter the full Trustii API token, without the Bearer prefix or masking characters.']);
        }

        // A demo key must never go to the live API. Keep existing connections pinned.
        $demo = str_starts_with($token, 'verif_demo_');
        $url = $saved?->url ?? ($demo ? self::DEMO_URL : rtrim(trim((string) config('trustii.url')), '/'));
        if ($demo && $url !== self::DEMO_URL) {
            throw ValidationException::withMessages(['trustii_token' => 'This connection uses a different Trustii environment. Use a token for the connected account.']);
        }
        if (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')
            || strpbrk($url, '?#@\\') !== false) {
            throw ValidationException::withMessages(['trustii' => 'Trustii is not configured on the server. Ask your server administrator to set TRUSTII_HR_BASE_URL.']);
        }

        try {
            $response = self::request($url, $token)->get('packages');
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw ValidationException::withMessages(['trustii' => 'Could not reach Trustii. Try again later or contact your server administrator.']);
        }

        $rows = $response->json();
        if (!$response->ok() || !is_array($rows) || !array_is_list($rows)) {
            throw ValidationException::withMessages(['trustii_token' => 'Could not list Trustii packages. Check the API token and package access.']);
        }
        if (!$rows) {
            throw ValidationException::withMessages(['trustii' => 'No screening packages are available. Create a package in Trustii or ask Trustii to grant access, then try again.']);
        }

        $packages = [];
        foreach ($rows as $row) {
            if (!Str::isUuid($row['id'] ?? null)) {
                throw ValidationException::withMessages(['trustii' => 'Trustii returned an incomplete package list. Try again later.']);
            }
            $id = strtolower($row['id']);
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $packages[$id] = $name;
        }

        $choice = $input['trustii_choice'] ?? null;
        if ($choice !== null && !isset($packages[$choice])) {
            throw ValidationException::withMessages(['trustii' => 'This package is no longer available. Verify the token again.']);
        }
        $id = $choice ?? $saved?->package;
        if (!$id && count($packages) === 1) {
            $id = array_key_first($packages);
        }
        if (!isset($packages[$id])) {
            // Never silently replace a saved package or guess between different checks.
            if (in_array('', $packages, true) || count(array_unique($packages)) !== count($packages)) {
                throw ValidationException::withMessages(['trustii' => 'Give each screening package a unique name in Trustii, then verify again.']);
            }
            return $packages;
        }

        return new self($url, $token, $id, $packages[$id]);
    }

    /** Only Trustii's authenticated inquiry response can supply a status. */
    public function status(string $id): string
    {
        $response = $this->client()->get('inquiries/'.$id);
        $status = $response->json('status');
        if (!$response->ok() || !Str::isUuid($response->json('id'))
            || strcasecmp($response->json('id'), $id) !== 0
            || !in_array($status, ['Pending', 'InProgress', 'Suspended', 'Submitted', 'Completed', 'Cancelled'], true)) {
            throw new \RuntimeException('Invalid Trustii inquiry response');
        }

        return $status;
    }

    public static function metadata(): ?array
    {
        try {
            $saved = self::shared();
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return null;
        }

        return $saved ? ['package' => $saved->package, 'name' => $saved->name] : null;
    }

    public function save(): void
    {
        $encrypted = Crypt::encryptString(json_encode([
            'url' => $this->url, 'token' => $this->token,
            'package' => $this->package, 'name' => $this->name, 'language' => self::LANGUAGE,
        ], JSON_THROW_ON_ERROR));
        PlatformSetting::updateOrCreate(['key' => self::KEY], ['value' => $encrypted]);
    }
}
