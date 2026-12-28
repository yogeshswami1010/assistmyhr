<?php

namespace App\Services;

use App\CandidateSigningDocument;
use App\JobApplication;
use App\Notifications\JobOfferAccepted;
use App\Notifications\JobOfferRejected;
use App\Onboard;
use App\Saas\TenantContext;
use App\Saas\ZohoSignSender;
use App\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ZohoSign
{
    public function __construct(private ZohoSignCredits $credits)
    {
    }

    private const DOMAINS = ['com', 'eu', 'in', 'jp', 'com.au', 'zohocloud.ca', 'sa', 'uk', 'sg', 'ae'];

    public function enabled(): bool
    {
        if (config('saas.enabled') && !app(TenantContext::class)->current()) {
            return false;
        }

        return in_array(config('zoho-sign.domain'), self::DOMAINS, true)
            && ($this->workspaceSender() !== null || $this->developmentToken() !== null || (
                filled(config('zoho-sign.client_id'))
                && filled(config('zoho-sign.client_secret'))
                && filled(config('zoho-sign.refresh_token'))
            ));
    }

    public function createDraft(Onboard $offer): string
    {
        $file = $offer->files()->find($offer->zoho_sign_file_id);
        if (! $file || strtolower($file->ext) !== 'pdf') {
            throw new RuntimeException('The selected offer PDF is missing.');
        }

        $stream = Storage::readStream('onboard-files/'.$file->hash_name);
        if (! is_resource($stream)) {
            throw new RuntimeException('The selected offer PDF could not be read.');
        }

        $days = (int) ceil(now()->diffInHours($offer->accept_last_date->copy()->endOfDay()) / 24);
        try {
            $sender = $this->workspaceSender();
            $response = $this->client($sender)
                ->attach('file', $stream, 'offer-letter.pdf', ['Content-Type' => 'application/pdf'])
                ->post('requests', [
                    'data' => json_encode(['requests' => [
                        'request_name' => $this->envelopeTitle('ATS offer '.$offer->id),
                        'expiration_days' => max(1, min(365, $days)),
                        'is_sequential' => true,
                    ]], JSON_THROW_ON_ERROR),
                    'testing' => config('zoho-sign.testing') ? 'true' : 'false',
                ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $id = (string) data_get($this->json($response, 'create the PDF draft'), 'requests.request_id');
        if (! preg_match('/\A[0-9]{1,64}\z/', $id)) {
            throw new RuntimeException('Zoho Sign did not return a request ID.');
        }

        $this->registerWorkspace($id, $sender?->id);
        return $id;
    }

    public function submit(Onboard $offer): void
    {
        $path = 'requests/'.$offer->zoho_sign_request_id;
        $status = $this->status($offer);
        if ($status === 'draft') {
            $this->credits->reserve($offer->zoho_sign_request_id);
            $candidate = $offer->applications;
            $response = $this->client($this->requestSender($offer->zoho_sign_request_id))->asMultipart()->post($path.'/submit', [
                'data' => json_encode(['requests' => ['actions' => [[
                    'action_type' => 'SIGN',
                    'recipient_name' => $candidate->full_name,
                    'recipient_email' => $candidate->email,
                    'signing_order' => 0,
                    'verify_recipient' => true,
                    'verification_type' => 'EMAIL',
                ]]]], JSON_THROW_ON_ERROR),
                'testing' => config('zoho-sign.testing') ? 'true' : 'false',
            ]);
            $this->json($response);
            $status = 'inprogress';
        }

        $this->credits->markSent($offer->zoho_sign_request_id, $status);
        $this->applyStatus($offer, $status);
    }

    public function createCandidateDraft(JobApplication $application, string $pdfPath, string $filename, array $additionalSigners = [], bool $sequential = true): string
    {
        return $this->createRecipientDraft($application->full_name, $application->email, $pdfPath, $filename, additionalSigners: $additionalSigners, sequential: $sequential);
    }

    public function createRecipientDraft(string $name, string $email, string $pdfPath, string $filename, ?string $message = null, ?string $title = null, array $additionalSigners = [], bool $sequential = true): string
    {
        $signers = [['name' => $name, 'email' => $email], ...$additionalSigners];
        $actions = [];
        foreach (array_values($signers) as $order => $signer) {
            $actions[] = [
                'action_type' => $signer['role'] ?? 'SIGN',
                'recipient_name' => $signer['name'] ?? $signer['email'],
                'recipient_email' => $signer['email'],
                'signing_order' => $sequential ? $order : 0,
                ...(filled($signer['note'] ?? null) ? ['private_note' => $signer['note']] : []),
                'verify_recipient' => true,
                'verification_type' => 'EMAIL',
            ];
        }

        $stream = fopen($pdfPath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('The uploaded PDF could not be read.');
        }

        try {
            $sender = $this->workspaceSender();
            $response = $this->client($sender)
                ->attach('file', $stream, $filename, ['Content-Type' => 'application/pdf'])
                ->post('requests', [
                    'data' => json_encode(['requests' => [
                        'request_name' => $this->envelopeTitle($title ?? $filename),
                        ...($message === null ? [] : ['notes' => $message]),
                        'expiration_days' => 30,
                        'is_sequential' => $sequential,
                        'actions' => $actions,
                    ]], JSON_THROW_ON_ERROR),
                    'testing' => config('zoho-sign.testing') ? 'true' : 'false',
                ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $id = (string) data_get($this->json($response, 'create the PDF draft'), 'requests.request_id');
        if (! preg_match('/\A[0-9]{1,64}\z/', $id)) {
            throw new RuntimeException('Zoho Sign did not return a request ID.');
        }
        $this->registerWorkspace($id, $sender?->id);

        return $id;
    }

    public function editorUrl(CandidateSigningDocument $document): string
    {
        $client = $this->client($this->requestSender($document->zoho_sign_request_id));
        $this->credits->reserve($document->zoho_sign_request_id);
        $response = $client->send('POST', 'requests/'.$document->zoho_sign_request_id.'/embedsendtoken');
        $url = $this->json($response, 'open the document editor')['send_url'] ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        if (($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== 'sign.'.$this->regionalHost()
            || ($parts['path'] ?? null) !== '/embedsend'
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new ZohoSignException('Zoho Sign did not return a valid editor link.');
        }

        return $url;
    }

    public function status(Onboard|CandidateSigningDocument $offer): string
    {
        $this->registerWorkspace($offer->zoho_sign_request_id);
        $response = $this->json($this->client($this->requestSender($offer->zoho_sign_request_id))->get('requests/'.$offer->zoho_sign_request_id));
        $status = data_get($response, 'requests.request_status');
        if (! is_string($status) || ! preg_match('/\A[a-z_ ]{1,32}\z/i', $status)) {
            throw new RuntimeException('Zoho Sign did not return a valid status.');
        }

        $status = strtolower($status);
        $this->credits->markSent($offer->zoho_sign_request_id, $status);

        return $status;
    }

    public function syncIfDue(Onboard|CandidateSigningDocument $record): void
    {
        $key = 'zoho-sign.status-check.'.hash('sha256', (string) $record->zoho_sign_request_id);
        if (!Cache::add($key, true, 25)) {
            return;
        }

        $status = $this->status($record);
        if ($record instanceof CandidateSigningDocument) {
            $record->applyStatus($status);
        } else {
            $this->applyStatus($record, $status);
        }
    }

    private function registerWorkspace(string $requestId, ?int $senderId = null): void
    {
        if (! config('saas.enabled')) {
            return;
        }

        $tenant = app(TenantContext::class)->current();
        if (! $tenant) {
            throw new RuntimeException('The Zoho Sign request requires a workspace.');
        }

        $requests = DB::connection('saas_landlord')->table('saas_zoho_sign_requests');
        $requests->insertOrIgnore([
            'request_id' => $requestId,
            ...($senderId ? ['sender_id' => $senderId] : []),
            'tenant_id' => $tenant->id,
        ]);
        if ((int) $requests->where('request_id', $requestId)->value('tenant_id') !== (int) $tenant->id) {
            throw new RuntimeException('The Zoho Sign request could not be assigned to this workspace.');
        }
    }

    public function applyStatus(Onboard $offer, string $status): void
    {
        $updated = DB::transaction(function () use ($offer, $status) {
            $current = Onboard::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            if ($current->hired_status !== 'offered' || $current->zoho_sign_request_id !== $offer->zoho_sign_request_id) {
                return null;
            }

            $current->zoho_sign_status = $status;
            $current->hired_status = match ($status) {
                'completed' => 'accepted',
                'declined', 'rejected' => 'rejected',
                'expired', 'recalled' => 'canceled',
                default => 'offered',
            };
            $current->save();

            return $current->hired_status === 'offered' ? null : $current;
        });

        if ($updated && in_array($updated->hired_status, ['accepted', 'rejected'], true)) {
            $notify = function () use ($updated) {
                try {
                    $notification = $updated->hired_status === 'accepted'
                        ? new JobOfferAccepted($updated->applications)
                        : new JobOfferRejected($updated->applications);
                    Notification::send(User::allAdmins(), $notification);
                } catch (\Exception $exception) {
                    report($exception);
                }
            };
            if (DB::transactionLevel() > 0) {
                DB::afterCommit($notify);
            } else {
                $notify();
            }
        }
    }

    public function signedPdf(Onboard|CandidateSigningDocument $offer): string
    {
        $response = $this->client($this->requestSender($offer->zoho_sign_request_id))->get('requests/'.$offer->zoho_sign_request_id.'/pdf', [
            'with_coc' => 'true',
            'merge' => 'true',
        ]);
        if (! $response->successful() || ! str_starts_with($response->body(), '%PDF-')) {
            throw new RuntimeException('Zoho Sign could not provide the signed PDF.');
        }

        return $response->body();
    }

    private function workspaceSender(): ?ZohoSignSender
    {
        if (!config('saas.enabled')) {
            return null;
        }
        $tenant = app(TenantContext::class)->current();
        if (!$tenant) {
            throw new ZohoSignException('Select a workspace before using Zoho Sign.');
        }

        return ZohoSignSender::forTenant($tenant->id);
    }

    private function envelopeTitle(string $title): string
    {
        $company = config('saas.enabled') ? app(TenantContext::class)->current()?->name : null;

        return $company ? mb_substr($company.' - '.$title, 0, 200) : $title;
    }

    private function requestSender(string $requestId): ?ZohoSignSender
    {
        if (!config('saas.enabled')) {
            return null;
        }

        $tenant = app(TenantContext::class)->current();
        $request = DB::connection('saas_landlord')->table('saas_zoho_sign_requests')
            ->where('request_id', $requestId)->first();
        if (!$tenant || ($request && (int) $request->tenant_id !== (int) $tenant->id)) {
            throw new ZohoSignException('This request does not belong to this workspace.');
        }
        if (!isset($request->sender_id)) {
            return null;
        }

        return ZohoSignSender::where('tenant_id', $tenant->id)->find($request->sender_id)
            ?? throw new ZohoSignException('The original signing account is unavailable.');
    }

    public function verifySender(array $credentials, string $expectedEmail): string
    {
        return $this->senderProfile($credentials, $expectedEmail)['zoho_user_id'];
    }

    public function authorizationUrl(string $state, string $verifier): string
    {
        return 'https://accounts.'.$this->regionalHost().'/oauth/v2/auth?'.http_build_query([
            'client_id' => config('zoho-sign.oauth_id'),
            'redirect_uri' => route('admin.document-sign.zoho.callback'),
            'scope' => 'AaaServer.profile.READ,ZohoSign.documents.CREATE,ZohoSign.documents.READ,ZohoSign.documents.UPDATE',
            'response_type' => 'code', 'access_type' => 'offline', 'prompt' => 'consent',
            'state' => $state, 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ]);
    }

    public function authorizedSender(string $code, string $verifier): array
    {
        $credentials = [
            'client_id' => config('zoho-sign.oauth_id'),
            'client_secret' => config('zoho-sign.oauth_secret'),
        ];
        $response = Http::asForm()->withoutRedirecting()->connectTimeout(5)->timeout(15)
            ->post('https://accounts.'.$this->regionalHost().'/oauth/v2/token', $credentials + [
                'code' => $code, 'code_verifier' => $verifier, 'grant_type' => 'authorization_code',
                'redirect_uri' => route('admin.document-sign.zoho.callback'),
            ]);
        $refresh = $response->json('refresh_token');
        if (!$response->successful() || !is_string($refresh) || blank($refresh)) {
            throw new ZohoSignException('Zoho did not grant offline access.');
        }
        $credentials['refresh_token'] = $refresh;
        return $this->senderProfile($credentials) + ['credentials' => $credentials];
    }

    private function senderProfile(array $credentials, ?string $expectedEmail = null): array
    {
        $host = $this->regionalHost();
        $token = $this->exchangeToken($host, $credentials);
        $http = Http::withHeaders(['Authorization' => 'Zoho-oauthtoken '.$token])
            ->connectTimeout(5)->timeout(15)->withoutRedirecting();
        $profile = $http->get("https://accounts.{$host}/oauth/user/info");
        $id = (string) $profile->json('ZUID');
        if (!$profile->successful() || !preg_match('/^[0-9]{1,64}$/D', $id)
            || !filter_var($profile->json('Email'), FILTER_VALIDATE_EMAIL)
            || ($expectedEmail !== null && strcasecmp($expectedEmail, $profile->json('Email')) !== 0)) {
            throw new ZohoSignException('Check the sender email and AaaServer.profile.READ permission.');
        }

        $this->json($http->get("https://sign.{$host}/api/v1/requests", ['limit' => 1]), 'verify document access');
        return ['zoho_user_id' => $id, 'email' => strtolower($profile->json('Email'))];
    }

    private function client(?ZohoSignSender $sender): PendingRequest
    {
        $host = $this->regionalHost();
        $token = $sender ? $this->refreshAccessToken($host, $sender->credentials, $sender->tenant_id)
            : ($this->developmentToken() ?? $this->refreshAccessToken($host, config('zoho-sign')));

        return Http::baseUrl("https://sign.{$host}/api/v1")
            ->withHeaders(['Authorization' => 'Zoho-oauthtoken '.$token])
            ->connectTimeout(5)->timeout(25)->withoutRedirecting();
    }

    private function developmentToken(): ?string
    {
        $token = trim((string) config('zoho-sign.development_token'));

        return config('zoho-sign.testing') && $token !== '' ? $token : null;
    }

    private function refreshAccessToken(string $host, array $credentials, ?int $tenantId = null): string
    {
        if (blank($credentials['client_id'] ?? null) || blank($credentials['client_secret'] ?? null)
            || blank($credentials['refresh_token'] ?? null)) {
            throw new ZohoSignException('The original signing credentials are unavailable. Contact the platform administrator.');
        }
        $cacheKey = 'zoho-sign.token.'.hash('sha256', json_encode([$host, $tenantId, $credentials['client_id'], $credentials['client_secret'], $credentials['refresh_token']], JSON_THROW_ON_ERROR));
        $cache = config('saas.enabled')
            ? Cache::build(['driver' => 'file', 'path' => storage_path('framework/cache/data')])
            : Cache::store();
        try {
            $encrypted = $cache->remember($cacheKey, now()->addMinutes(45),
                fn () => encrypt($this->exchangeToken($host, $credentials)));
            return decrypt($encrypted);
        } catch (ZohoSignException $error) {
            if (!$tenantId) {
                throw $error;
            }
            throw new ZohoSignException('Your workspace Zoho Sign connection needs attention. Ask Super Admin to verify the sender.');
        }
    }

    private function exchangeToken(string $host, array $credentials): string
    {
        $response = Http::asForm()->connectTimeout(5)->timeout(15)->withoutRedirecting()
            ->post("https://accounts.{$host}/oauth/v2/token", [
                'client_id' => $credentials['client_id'],
                'client_secret' => $credentials['client_secret'],
                'refresh_token' => $credentials['refresh_token'],
                'grant_type' => 'refresh_token',
            ]);
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            $hint = match ($response->json('error')) {
                'invalid_client' => 'Check ZOHO_SIGN_CLIENT_ID and the Zoho account region.',
                'invalid_client_secret' => 'Check ZOHO_SIGN_CLIENT_SECRET for the same Zoho Self Client.',
                'invalid_code', 'invalid_grant' => 'Check ZOHO_SIGN_REFRESH_TOKEN. It must be the refresh token from the same Zoho Self Client.',
                'access_denied' => 'Wait a moment and retry. If it persists, check the Zoho Self Client access.',
                default => 'Check the Zoho OAuth credentials and try again.',
            };
            throw new ZohoSignException('Zoho Accounts could not refresh the access token. '.$hint);
        }

        return $token;
    }

    private function regionalHost(): string
    {
        $domain = config('zoho-sign.domain');
        if (!in_array($domain, self::DOMAINS, true)) {
            throw new ZohoSignException('Invalid Zoho data center.');
        }

        return $domain === 'zohocloud.ca' ? $domain : 'zoho.'.$domain;
    }

    private function json(Response $response, string $operation = 'process the request'): array
    {
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ! in_array($data['code'] ?? null, [0, '0'], true)) {
            $code = $data['code'] ?? null;
            $code = is_int($code) || (is_string($code) && ctype_digit($code) && strlen($code) <= 8)
                ? (int) $code
                : null;
            $status = $response->status();
            $hint = match ($code) {
                8026 => 'Check that your Zoho Sign plan supports this operation.',
                9018 => 'Try a smaller PDF.',
                9020 => 'Export the document as a new PDF and try again.',
                default => match ($status) {
                    401, 403 => $this->developmentToken() !== null
                        ? 'Check the Zoho region and generate a new API token under Developer settings → API token - development if it has expired.'
                        : 'Check the Zoho account region and document permissions on the OAuth token.',
                    429 => 'Wait a moment and try again.',
                    default => 'Check the document and Zoho Sign account settings.',
                },
            };
            $reference = $code === null ? "HTTP {$status}" : "HTTP {$status}, Zoho code {$code}";
            throw new ZohoSignException("Zoho Sign could not {$operation} ({$reference}). {$hint}");
        }

        return $data;
    }
}
