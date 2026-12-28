<?php

namespace App\Http\Middleware;

use App\Saas\ApiKey;
use App\Saas\PlatformSetting;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Services\TelnyxSmsService;
use App\Services\TelnyxWebhookSignature;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Cache\RateLimiter;

class InitializeSaasTenant
{
    public function handle($request, Closure $next)
    {
        if (!config('saas.enabled')) {
            abort_if($request->is('superadmin*', 'saas-files/*', 'account/subscription*', 'register', 'pricing', 'email/verify*', 'email/verification-notification', 'webhooks/billing'), 404);
            return $next($request);
        }
        abort_if($request->is('admin/settings/security-setting', 'admin/settings/security-setting/*'), 404);
        abort_if($request->is('admin/settings/theme-settings', 'admin/settings/theme-settings/*'), 404);
        abort_if($request->isMethod('GET') && $request->is('admin/settings/application-setting'), 404);
        $context = app(TenantContext::class);
        $context->reset();
        if ($request->is('superadmin*', 'account/integrations/microsoft/callback', 'register', 'auth/google', 'auth/google/*', 'pricing', 'privacy-policy', 'why-choose-us', 'request-demo', 'website/enquiries', 'saas/workspace/*', 'ats-app/*', 'job-feeds/jooble.xml', 'job-feeds/assistmyhr.xml', 'job-feeds/postjobfree.xml', 'job-feeds/jobillico.xml', 'job-feeds/talent.xml', 'job-feeds/drjob.xml', 'zoho-sign-webhook', 'webhooks/billing', 'sitemap.xml', 'solutions/employers', 'features/ai-candidate-search', 'guides/organize-hiring-without-spreadsheets', 'guides/choosing-hiring-software')
            || $request->path() === '/') {
            try { return $this->privateResponse($next($request)); } finally { $context->reset(); }
        }
        $api = $request->is('api/jobs', 'api/jobs/*');
        $supportAccess = false;
        if ($request->is('telnyx-webhook')) {
            $tenant = $this->smsWebhookTenant($request);
            if (!($tenant instanceof Tenant)) return $this->privateResponse($tenant);
        } elseif ($api) {
            $token = $request->bearerToken();
            $tenant = $token ? ApiKey::where('token_hash', hash('sha256', $token))->first()?->tenant : null;
            if (!$tenant && is_string($token) && preg_match('/\Ajobs_[a-f0-9]{64}\z/', $token)) {
                $workspace = $request->header('X-ATS-Workspace') ?? $request->query('workspace', 'main');
                if (is_string($workspace) && preg_match('/\A[a-z0-9][a-z0-9-]{1,49}\z/', $workspace)) {
                    $tenant = Tenant::where('slug', $workspace)->first();
                }
            }
            // The Jobs API middleware still verifies that the bearer key belongs to the selected workspace.
            if (!$tenant || !$tenant->hasAccess()) { return response()->json(['status' => false, 'message' => 'Invalid key or unavailable subscription.'], 401); }
        } else {
            $login = $request->is('login') && $request->isMethod('POST');
            if ($login && is_string($request->input('email'))) {
                $request->merge(['email' => strtolower(trim($request->input('email')))]);
            }
            $slug = $request->is('saas-files/*') ? $request->segment(2) : $request->input('workspace');
            if ($login && $slug === '') $slug = null;
            if ($slug !== null && (!is_string($slug) || !preg_match('/\A[a-z0-9][a-z0-9-]{1,49}\z/', $slug))) { if ($request->is('login') && $request->isMethod('POST')) { return $this->failedLogin($request); } abort(404); }
            if ($login && $slug === null) {
                $email = $request->input('email');
                $password = $request->input('password');
                if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || !is_string($password) || $password === '') {
                    return $this->failedLogin($request);
                }
                $limiter = new RateLimiter(app('cache')->store());
                $tenant = $limiter->attempt('saas-public-login:'.$request->ip(), 15,
                    fn () => $limiter->attempt('saas-public-login-email:'.hash('sha256', $email), 5,
                        fn () => $this->findLoginWorkspace($context, $email, $password), 60), 60);
            } else {
                $tenant = $slug !== null ? Tenant::where('slug', $slug)->first() : Tenant::find($request->session()->get('saas_tenant_id'));
                $tenant ??= $slug === null ? Tenant::where('slug', 'main')->first() : null;
            }
            if (!($tenant instanceof Tenant) || in_array($tenant->status, ['provisioning', 'failed'], true)) {
                if ($request->is('login') && $request->isMethod('POST')) { return $this->failedLogin($request); }
                abort(404);
            }
            $guard = Auth::guard('web');
            if ($access = $request->session()->get('support_access')) {
                $supportAccess = (int) ($access['admin_id'] ?? 0) === (int) Auth::guard('platform')->id()
                    && Auth::guard('platform')->check()
                    && (int) ($access['tenant_id'] ?? 0) === (int) $tenant->id
                    && (int) ($access['expires_at'] ?? 0) > now()->timestamp;
                if (!$supportAccess) {
                    $request->session()->forget([$guard->getName(), 'support_access', 'saas_tenant_id', 'user', 'storage_setting']);
                    $request->session()->regenerate();
                    return redirect('/superadmin');
                }
            }
            $recaller = $guard->getRecallerName();
            // Retire the old shared cookie. TenantSessionGuard only recalls the
            // selected client's cookie after context activation below.
            $request->cookies->remove($recaller);
            Cookie::queue(Cookie::forget($recaller));
            if ($request->session()->get('saas_tenant_id') !== $tenant->id) {
                $request->session()->forget([$guard->getName(), 'user', 'storage_setting', 'password_hash_web', 'url.intended', 'auth.password_confirmed_at']);
                // Select the database before controllers run, preserving the form's CSRF token.
                // Authentication rotates the token after CSRF validation succeeds.
                $request->session()->migrate(true);
                $request->session()->put('saas_tenant_id', $tenant->id);
            }
            $planExpired = $tenant->subscription?->isExpired() === true;
            if (($planExpired || (!$supportAccess && !$tenant->hasAccess()))
                && !$request->is('login', 'logout', 'account/subscription', 'account/subscription/request-plan', 'account/subscription/checkout', 'account/subscription/confirm-payment', 'account/subscription/stop-renewal', 'email/*', 'password/*')) {
                if ($request->is('admin', 'admin/*') || $tenant->status === 'suspended') {
                    if ($request->is('admin', 'admin/*') && $request->isMethod('GET')
                        && !$request->expectsJson() && !$request->ajax() && $planExpired) {
                        $context->activate($tenant);
                        try {
                            $user = Auth::guard('web')->user();
                            if ($user && ($supportAccess || $user->hasVerifiedEmail())) {
                                return $this->privateResponse(redirect(tenant_route('saas.subscription')));
                            }
                            if ($user) {
                                return $this->privateResponse(redirect(tenant_route('verification.notice')));
                            }
                        } finally {
                            $context->reset();
                        }
                    }
                    $response = ($request->expectsJson() || $request->ajax())
                        ? response()->json([
                            'code' => $planExpired ? 'plan_expired' : 'workspace_unavailable',
                            'message' => 'Renew your plan to regain access to AssistMyHR.',
                            'renewal_url' => '/account/subscription',
                        ], 403)
                        : redirect('/account/subscription');
                } else {
                    $response = response('This workspace subscription is unavailable.', 410);
                }

                return $this->privateResponse($response);
            }
        }
        $context->activate($tenant);
        try {
            // Enforce verification before any ATS controller or write can run,
            // including remembered logins and direct AJAX/download requests.
            // Machine integrations authenticate independently of browser users.
            if (!$api && !$supportAccess && !$request->is('telnyx-webhook', 'login', 'logout', 'email/verify', 'email/verify/*', 'email/verification-notification', 'password/*')
                && ($user = Auth::guard('web')->user()) && !$user->hasVerifiedEmail()) {
                $verificationUrl = tenant_route('verification.notice');
                return $this->privateResponse($request->expectsJson()
                    ? response()->json(['message' => 'Verify your email address before accessing the ATS.', 'verification_url' => $verificationUrl], 403)
                    : redirect($verificationUrl));
            }
            if ($request->is('admin/settings/language-settings*', 'admin/settings/update-application*') && !$request->isMethod('GET')) { abort(403, 'Shared application files are managed by the platform administrator.'); }
            if (!$request->isMethodSafe()) {
                // Serialize tenant writes so concurrent signups/imports cannot bypass model quotas.
                return DB::connection('saas_landlord')->transaction(function () use ($tenant, $request, $next, $supportAccess) {
                    $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                    if (!$request->is('login', 'logout', 'account/subscription', 'account/subscription/request-plan', 'account/subscription/checkout', 'account/subscription/confirm-payment', 'account/subscription/stop-renewal', 'email/*', 'password/*')) {
                        $hasAccess = $supportAccess ? $locked->subscription?->isExpired() !== true : $locked->hasAccess();
                        abort_unless($hasAccess, 403, 'This subscription is unavailable.');
                    }
                    return $this->privateResponse($next($request));
                });
            }
            $response = $next($request);
            // A failed dashboard widget must not prevent a verified client from renewing.
            if ($response->getStatusCode() === 500 && $request->isMethod('GET')
                && $request->is('account/subscription') && !$request->expectsJson()
                && ($viewer = Auth::guard('web')->user()) && ($supportAccess || $viewer->hasVerifiedEmail())) {
                Log::warning('Subscription dashboard failed, rendering billing only.', ['tenant_id' => $tenant->id]);
                $response = response()->view('saas.billing-only', [
                    'tenant' => $tenant,
                    'plans' => \App\Saas\Plan::clientOffers()->orderBy('price')->get(),
                    'usage' => ['users' => DB::table('users')->count()],
                ]);
            }
            return $this->privateResponse($response);
        } finally { $context->reset(); }
    }

    private function findLoginWorkspace(TenantContext $context, string $email, string $password): ?Tenant
    {
        $connection = 'saas_login_lookup';
        $configuration = 'database.connections.'.$connection;
        $previous = config($configuration);
        $accounts = [];

        try {
            foreach (Tenant::whereNotIn('status', ['provisioning', 'failed'])->lazyById() as $tenant) {
                try {
                    config([$configuration => $context->connectionConfig($tenant)]);
                    $hash = DB::connection($connection)->table('users')
                        ->whereRaw('LOWER(email) = ?', [$email])->value('password');
                } catch (QueryException|\PDOException $exception) {
                    Log::warning('Workspace database unavailable during public login lookup.', [
                        'tenant_id' => $tenant->id,
                        'code' => $exception->getCode(),
                    ]);
                    continue;
                } finally {
                    DB::purge($connection);
                }
                if (is_string($hash) && $hash !== '') {
                    $accounts[] = [$tenant, $hash];
                }
            }
        } finally {
            config([$configuration => $previous]);
        }

        if (count($accounts) < 2) {
            return $accounts[0][0] ?? null;
        }

        $matches = array_values(array_filter($accounts, fn ($account) => Hash::check($password, $account[1])));

        return count($matches) === 1 ? $matches[0][0] : null;
    }

    private function smsWebhookTenant(Request $request): Tenant|\Symfony\Component\HttpFoundation\Response
    {
        // Telnyx has no browser session. Authenticate the raw payload before
        // resolving the workspace from the number that received this SMS.
        if (!TelnyxWebhookSignature::verify($request, (string) PlatformSetting::valueFor('telnyx_public_key'))) {
            Log::warning('Rejected an unsigned or invalid Telnyx webhook.');
            return response('Invalid signature', 401);
        }
        if ($request->input('data.event_type') !== 'message.received') return response('OK');

        $phones = app(TelnyxSmsService::class);
        try { $recipient = $phones->normalizePhone((string) $request->input('data.payload.to.0.phone_number')); }
        catch (\RuntimeException $e) { return response('Invalid recipient', 422); }

        $matches = [];
        foreach (PlatformSetting::where('key', 'like', 'telephony.%')->get(['key', 'value']) as $setting) {
            if (!preg_match('/\Atelephony\.([0-9]+)\z/', $setting->key, $id)) continue;
            $data = json_decode($setting->value, true);
            if (!is_array($data) || empty($data['sms_enabled'])) continue;
            try { $number = $phones->normalizePhone((string) ($data['sms_number'] ?? '')); }
            catch (\RuntimeException $e) { continue; }
            if ($number === $recipient) $matches[] = (int) $id[1];
        }
        if (count($matches) !== 1) {
            Log::notice('Telnyx webhook has no unique SMS recipient.', ['event_id' => $request->input('data.id'), 'matches' => count($matches)]);
            return response('Recipient is unavailable', 403);
        }
        $tenant = Tenant::find($matches[0]);
        if (!$tenant || !$tenant->hasAccess()) return response('Recipient is unavailable', 403);
        $workspace = $request->query('workspace');
        if ($workspace !== null && $workspace !== $tenant->slug) return response('Recipient workspace does not match', 403);

        return $tenant;
    }

    private function failedLogin($request)
    {
        $message = 'The email address or password is incorrect.';
        $response = $request->expectsJson()
            ? response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422)
            : redirect()->route('login')->withErrors(['email' => $message])->withInput($request->only('email', 'workspace'));
        return $this->privateResponse($response);
    }
    private function privateResponse($response)
    {
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
