<?php

namespace App\Http\Controllers\Admin;

use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Saas\ZohoSignSender;
use App\Services\ZohoSign;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ZohoSenderController
{
    private const SESSION = 'zoho_sender_oauth';

    public static function canConnect(Request $request, ?Tenant $tenant): bool
    {
        return $tenant && !$request->session()->has('support_access')
            && $request->user()?->cans('view_job_applications')
            && filled($tenant->owner_email)
            && strcasecmp($tenant->owner_email, $request->user()->email) === 0;
    }

    public static function configured(): bool
    {
        return filled(config('zoho-sign.oauth_id')) && filled(config('zoho-sign.oauth_secret'))
            && Schema::connection('saas_landlord')->hasColumn('saas_zoho_sign_requests', 'sender_id');
    }

    public function connect(Request $request, TenantContext $context, ZohoSign $zoho)
    {
        $tenant = $context->current();
        abort_unless(self::canConnect($request, $tenant), 403);
        if (!self::configured()) {
            return $this->failure('Ask Super Admin to enable Zoho Sign connections.');
        }
        $pending = [
            'state' => Str::random(64), 'verifier' => Str::random(96),
            'tenant' => $tenant->id, 'user' => $request->user()->id,
            'expires' => now()->addMinutes(10)->timestamp,
        ];
        $request->session()->put(self::SESSION, $pending);
        return redirect()->away($zoho->authorizationUrl($pending['state'], $pending['verifier']));
    }

    public function callback(Request $request, TenantContext $context, ZohoSign $zoho)
    {
        $tenant = $context->current();
        abort_unless(self::canConnect($request, $tenant), 403);
        $pending = $request->session()->get(self::SESSION);
        $state = $request->query('state');
        if (!$pending || !is_string($state) || !hash_equals($pending['state'], $state)
            || $pending['tenant'] !== $tenant->id || $pending['user'] !== $request->user()->id
            || $pending['expires'] <= now()->timestamp || !self::configured()) {
            return $this->failure('This connection request is invalid or expired. Connect again.');
        }
        $request->session()->forget(self::SESSION);
        $code = $request->query('code');
        if ($request->has('error') || !is_string($code) || blank($code) || strlen($code) > 8192) {
            return $this->failure('Zoho authorization was cancelled or denied. Your sender is unchanged.');
        }
        try {
            $data = $zoho->authorizedSender($code, $pending['verifier']);
            $sender = ZohoSignSender::firstOrNew(['tenant_id' => $tenant->id]);
            if ($sender->exists && $sender->zoho_user_id !== $data['zoho_user_id']) {
                return $this->failure('Reconnect the original Zoho account to keep access to existing documents.');
            }
            $sender->fill($data)->saveOrFail();
        } catch (UniqueConstraintViolationException) {
            return $this->failure('This Zoho account is already connected to another workspace.');
        } catch (\Throwable $e) {
            logger()->warning('Zoho sender connection failed', ['tenant' => $tenant->id, 'type' => $e::class]);
            return $this->failure('Could not verify Zoho Sign. Check your account region and document permissions, then retry.');
        }
        return redirect(tenant_route('admin.document-sign.index'))->with('sender_connected', true);
    }

    private function failure(string $message)
    {
        return redirect(tenant_route('admin.document-sign.index'))->with('sender_error', $message);
    }
}
