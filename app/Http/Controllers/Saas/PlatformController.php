<?php

namespace App\Http\Controllers\Saas;

use App\Saas\AuditLog;
use App\Saas\Plan;
use App\Saas\PlatformAdmin;
use App\Saas\PlatformSetting;
use App\Saas\QuotaService;
use App\Saas\Subscription;
use App\Saas\SubscriptionPayment;
use App\Saas\SubscriptionRenewal;
use App\Saas\SubscriptionService;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Saas\WebsiteEnquiry;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    private function platformView(string $view, array $data = [])
    {
        $brand = (object) ['company_name' => 'AssistMyHR', 'logo_url' => asset('logo.webp'), 'favicon_url' => asset('favicon/assistmyhr.svg')];
        $titles = ['saas.platform-profile' => 'My profile', 'saas.platform-admins' => 'Super admins', 'saas.platform-dashboard' => 'Super admin dashboard', 'saas.platform-plans' => 'Subscription plans', 'saas.platform-settings' => 'Signup and trial settings', 'saas.platform-tenant' => $data['tenant']->name ?? 'Client details'];
        return view($view, $data + ['platformLayout' => true, 'platformAdmin' => Auth::guard('platform')->user(),
            'pageTitle' => $titles[$view] ?? 'Super admin login', 'companyName' => 'AssistMyHR',
            'companySetting' => $brand, 'setting' => $brand, 'frontTheme' => (object) ['primary_color' => '#2563eb']]);
    }

    public function jobBoards()
    {
        return $this->platformView('saas.platform-job-boards', ['pageTitle' => 'Job Boards']);
    }
    public function loginForm() { abort_unless(config('saas.enabled'), 404); return $this->platformView('saas.platform-login'); }
    public function login(Request $request)
    {
        abort_unless(config('saas.enabled'), 404);
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (!Auth::guard('platform')->attempt($data)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['email' => 'The supplied credentials are incorrect.']);
        }
        $request->session()->regenerate();
        $this->recordAdminActivity(Auth::guard('platform')->user(), 'admin.signed_in', 'Super admin signed in.');
        return redirect('/superadmin');
    }
    public function logout(Request $request)
    {
        $this->recordAdminActivity(Auth::guard('platform')->user(), 'admin.signed_out', 'Super admin signed out.');
        Auth::guard('platform')->logout();
        $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect('/superadmin/login');
    }
    public function profile()
    {
        return $this->platformView('saas.platform-profile');
    }

    public function updateProfile(Request $request)
    {
        if (is_string($request->input('email'))) { $request->merge(['email' => strtolower(trim($request->input('email')))]); }
        $admin = Auth::guard('platform')->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('saas_landlord.saas_platform_admins', 'email')->ignore($admin->id)],
            'current_password' => ['required', 'current_password:platform'],
        ]);
        DB::connection('saas_landlord')->transaction(function () use ($admin, $data) {
            $account = PlatformAdmin::whereKey($admin->id)->lockForUpdate()->firstOrFail();
            $before = $account->only(['id', 'name', 'email']);
            $account->update(['name' => $data['name'], 'email' => $data['email']]);
            $this->recordAdminActivity($account, 'admin.profile_updated', 'Super admin updated their profile.', $before);
        });
        $admin->refresh();
        return back()->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:platform'],
            'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
        ]);
        $admin = Auth::guard('platform')->user();
        DB::connection('saas_landlord')->transaction(function () use ($admin, $data) {
            $admin->update(['password' => \Illuminate\Support\Facades\Hash::make($data['password']), 'remember_token' => \Illuminate\Support\Str::random(60)]);
            $this->recordAdminActivity($admin, 'admin.password_changed', 'Super admin changed their own password.');
        });
        $request->session()->regenerate();
        return back()->with('status', 'Your password has been updated.');
    }

    public function admins()
    {
        return $this->platformView('saas.platform-admins', ['admins' => PlatformAdmin::orderBy('name')->get()]);
    }

    public function createAdmin(Request $request)
    {
        if (is_string($request->input('email'))) { $request->merge(['email' => strtolower(trim($request->input('email')))]); }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('saas_landlord.saas_platform_admins', 'email')],
            'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
            'current_password' => ['required', 'current_password:platform'],
        ]);
        DB::connection('saas_landlord')->transaction(function () use ($data) {
            $account = PlatformAdmin::create(['name' => $data['name'], 'email' => $data['email'], 'password' => \Illuminate\Support\Facades\Hash::make($data['password'])]);
            $this->recordAdminActivity($account, 'admin.created', 'Super admin added a platform administrator.');
        });
        return back()->with('status', 'Super admin created. They can sign in at /superadmin/login.');
    }

    private function recordAdminActivity(PlatformAdmin $account, string $action, string $reason, ?array $before = null): void
    {
        AuditLog::create([
            'admin_id' => Auth::guard('platform')->id(),
            'action' => $action,
            'reason' => $reason,
            'before' => $before,
            'after' => $account->only(['id', 'name', 'email']),
        ]);
    }
    public function deleteTenant(Request $request, Tenant $tenant)
    {
        abort_if($tenant->slug === 'main' || $tenant->status === 'provisioning', 403, 'This workspace cannot be deleted.');
        DB::connection('saas_landlord')->transaction(function () use ($request, $tenant) {
            $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->slug === 'main' || $locked->status === 'provisioning', 403);
            $before = $locked->only(['id', 'uuid', 'slug', 'name', 'owner_email', 'status']);
            // Preserve audit history without leaving a foreign key to the removed client.
            AuditLog::where('tenant_id', $locked->id)->update(['tenant_id' => null]);
            \App\Saas\ApiKey::where('tenant_id', $locked->id)->delete();
            Subscription::where('tenant_id', $locked->id)->delete();
            AuditLog::create(['admin_id' => Auth::guard('platform')->id(), 'action' => 'tenant.deleted', 'reason' => 'Client deleted by super admin after confirmation.', 'before' => $before]);
            $locked->delete();
        });
        return redirect()->route('superadmin.clients')->with('status', 'Client deleted and access revoked. The workspace database and files have been retained for recovery.');
    }
    public function dashboard()
    {
        $asOf = now();
        $requests = AuditLog::where('action', 'subscription.change_requested');
        return $this->platformView('saas.platform-dashboard', [
            'total' => Tenant::count(),
            'activeSubscriptions' => Subscription::withDashboardStatus('active', $asOf)->count(),
            'activeTrials' => Subscription::withDashboardStatus('trialing', $asOf)->count(),
            'expired' => Subscription::withDashboardStatus('expired', $asOf)->count(),
            'totalRequests' => $requests->count(),
            'latestClients' => Tenant::with('subscription.plan')->latest()->orderByDesc('id')->limit(5)->get(),
            'latestAdminActivity' => AuditLog::with(['admin', 'tenant'])->whereNotNull('admin_id')->latest('id')->limit(5)->get(),
            'newEnquiryCount' => WebsiteEnquiry::whereNull('read_at')->count(),
        ]);
    }

    public function clients(Request $request)
    {
        $statuses = ['active' => 'Active', 'suspended' => 'Suspended', 'provisioning' => 'Provisioning', 'failed' => 'Failed'];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:254'],
            'status' => ['nullable', Rule::in(array_keys($statuses))],
            'subscription' => ['nullable', Rule::in(array_keys(Subscription::DASHBOARD_STATUSES))],
        ]);
        $search = trim($filters['q'] ?? '');
        $query = Tenant::with('subscription.plan')->latest()->orderByDesc('id');
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(fn ($clients) => $clients->where('name', 'like', $term)
                ->orWhere('slug', 'like', $term)->orWhere('owner_email', 'like', $term));
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['subscription'])) {
            $asOf = now();
            $query->whereHas('subscription', fn ($subscription) => $subscription->withDashboardStatus($filters['subscription'], $asOf));
        }
        $clients = $query->paginate(20)->withQueryString();
        foreach ($clients as $client) {
            $client->setAttribute('owner_email_verified', $this->ownerEmailVerified($client));
        }
        return $this->platformView('saas.platform-clients', [
            'pageTitle' => 'Clients', 'clients' => $clients, 'statuses' => $statuses,
            'subscriptionStatuses' => Subscription::DASHBOARD_STATUSES, 'filters' => $filters,
        ]);
    }

    public function enquiries(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:254'],
            'kind' => ['nullable', Rule::in(['demo', 'contact'])],
            'unread' => ['nullable', Rule::in(['1'])],
        ]);
        $query = WebsiteEnquiry::latest('id');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(fn ($messages) => $messages->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('company', 'like', $term)->orWhere('topic', 'like', $term));
        }
        if (!empty($filters['kind'])) $query->where('kind', $filters['kind']);
        if (!empty($filters['unread'])) $query->whereNull('read_at');
        return $this->platformView('saas.platform-enquiries', [
            'pageTitle' => 'Website enquiries', 'enquiries' => $query->paginate(25)->withQueryString(),
            'newEnquiryCount' => WebsiteEnquiry::whereNull('read_at')->count(), 'filters' => $filters,
        ]);
    }

    public function enquiry(WebsiteEnquiry $enquiry)
    {
        if (!$enquiry->read_at) $enquiry->update(['read_at' => now()]);
        return $this->platformView('saas.platform-enquiry', ['pageTitle' => $enquiry->kind_label.' #'.$enquiry->id, 'enquiry' => $enquiry]);
    }

    public function loginAsClient(Request $request, Tenant $tenant)
    {
        abort_if(in_array($tenant->status, ['provisioning', 'failed'], true), 422, 'This workspace is not ready.');
        $adminId = Auth::guard('platform')->id();
        $context = app(TenantContext::class);
        try {
            $context->activate($tenant);
            $owner = \App\User::where('email', $tenant->owner_email)->firstOrFail();
            abort_unless($owner->hasRole('admin'), 403, 'The client owner is not an administrator.');
            AuditLog::create(['tenant_id' => $tenant->id, 'admin_id' => $adminId,
                'action' => 'support.access_started', 'reason' => 'Super administrator accessed the client account for setup.',
                'after' => ['user_id' => $owner->id]]);
            $request->session()->forget(['user', 'storage_setting', 'password_hash_web', 'url.intended', 'auth.password_confirmed_at']);
            $request->session()->put('saas_tenant_id', $tenant->id);
            $request->session()->put('support_access', ['admin_id' => $adminId, 'tenant_id' => $tenant->id, 'expires_at' => now()->addHour()->timestamp]);
            Auth::guard('web')->login($owner, false);
            $request->session()->regenerate();
            return redirect(route('admin.dashboard', ['workspace' => $tenant->slug]));
        } finally { $context->reset(); }
    }

    public function exitClient(Request $request)
    {
        $access = $request->session()->get('support_access');
        if ($access && (int) $access['admin_id'] === (int) Auth::guard('platform')->id()) {
            AuditLog::create(['tenant_id' => $access['tenant_id'], 'admin_id' => $access['admin_id'],
                'action' => 'support.access_ended', 'reason' => 'Super administrator exited the client account.']);
        }
        $request->session()->forget([Auth::guard('web')->getName(), 'support_access', 'saas_tenant_id', 'user', 'storage_setting', 'password_hash_web', 'url.intended', 'auth.password_confirmed_at']);
        Auth::forgetGuards();
        $request->session()->regenerate();
        return redirect()->route('superadmin.dashboard');
    }
    private function ownerEmailVerified(Tenant $tenant): ?bool
    {
        if (in_array($tenant->status, ['provisioning', 'failed'], true)) { return null; }
        try {
            config(['database.connections.saas_owner_status' => app(TenantContext::class)->connectionConfig($tenant)]);
            DB::purge('saas_owner_status');
            $owner = DB::connection('saas_owner_status')->table('users')
                ->where('email', $tenant->owner_email)->first(['email_verified_at']);
            return $owner ? $owner->email_verified_at !== null : null;
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        } finally {
            DB::purge('saas_owner_status');
            config(['database.connections.saas_owner_status' => null]);
        }
    }
    public function activity(Request $request)
    {
        $adminId = $request->validate(['admin_id' => ['nullable', 'integer', 'min:1']])['admin_id'] ?? null;
        $logs = AuditLog::with(['admin', 'tenant'])->latest('id');
        if ($adminId !== null) {
            $logs->where('admin_id', $adminId);
        }
        return $this->platformView('saas.platform-activity', [
            'logs' => $logs->paginate(25)->appends(['admin_id' => $adminId]),
            'admins' => PlatformAdmin::orderBy('name')->get(['id', 'name', 'email']),
            'adminId' => $adminId,
            'pageTitle' => 'Platform activity',
        ]);
    }
    public function requests()
    {
        return $this->platformView('saas.platform-requests', ['requests' => AuditLog::with('tenant')->where('action', 'subscription.change_requested')->latest('id')->paginate(25), 'plans' => Plan::all()->keyBy('id'), 'pageTitle' => 'Client requests']);
    }

    public function tenant(Tenant $tenant)
    {
        $tenant->setAttribute('owner_email_verified', $this->ownerEmailVerified($tenant));
        $context = app(TenantContext::class);
        $usage = null;
        $outlookMailbox = null;
        $clientSmtp = null;
        $clientImap = null;
        try {
            $context->activate($tenant);
            $clientSmtp = \App\EmailSetting::first()?->only(['mail_host', 'mail_port', 'mail_encryption', 'mail_username', 'mail_from_name', 'mail_from_email', 'verified']);
            if (\Illuminate\Support\Facades\Schema::hasTable('candidate_reply_mailboxes')) {
                $outlookMailbox = \App\CandidateReplyMailbox::first(['email', 'last_synced_at', 'sync_error']);
            }
            $clientImap = DB::table('tenant_service_settings')->first(['imap_host', 'imap_port']);
            $usage = app(QuotaService::class)->usage();
        }
        catch (\Throwable $e) { report($e); }
        finally { $context->reset(); }
        $tenantFeatures = DB::connection('saas_landlord')->table('tenant_features')
            ->where('tenant_id', $tenant->id)
            ->pluck('is_enabled', 'feature_key')
            ->all();

        return $this->platformView('saas.platform-tenant', [
            'subscriptionPayments' => Schema::connection('saas_landlord')->hasTable('saas_subscription_payments')
                ? SubscriptionPayment::where('tenant_id', $tenant->id)
                    ->where(fn ($query) => $query->whereNotNull('transaction_id')->orWhere('automatic_renewal', true))
                    ->with('plan:id,name')->latest('id')->simplePaginate(25, [
                        'id', 'plan_id', 'transaction_id', 'automatic_renewal', 'seat_count', 'currency',
                        'amount_cents', 'applied_at', 'created_at',
                    ], 'payments_page')
                : null,
            'billingRenewal' => Schema::connection('saas_landlord')->hasTable('saas_subscription_renewals')
                ? SubscriptionRenewal::where('tenant_id', $tenant->id)->first()
                : null,
            'smtpMode' => PlatformSetting::valueFor('smtp_mode.'.$tenant->id, 'custom'),
            'platformSenderEmail' => config('mail.from.address'),
            'signingSenderReady' => Schema::connection('saas_landlord')->hasColumn('saas_zoho_sign_requests', 'sender_id'),
            'signingSenderEmail' => \App\Saas\ZohoSignSender::forTenant($tenant->id)?->email,
            'signingCredits' => app(\App\Services\ZohoSignCredits::class)->summary($tenant->id),
            'featureDefinitions' => $this->tenantFeatureDefinitions(),
            'tenantFeatures' => $tenantFeatures,'tenant' => $tenant->load('subscription.plan'), 'usage' => $usage, 'plans' => Plan::where('enabled', true)->get(), 'logs' => $tenant->auditLogs()->with(['admin', 'tenant'])->limit(50)->get(),
            'microsoftApp' => app(\App\Services\MicrosoftReplyAppSettings::class)->metadata($tenant), 'outlookMailbox' => $outlookMailbox, 'clientSmtp' => $clientSmtp, 'clientImap' => $clientImap]);
    }
    public function updateSigningSender(Request $request, Tenant $tenant, \App\Services\ZohoSign $zoho)
    {
        abort_unless(Schema::connection('saas_landlord')->hasColumn('saas_zoho_sign_requests', 'sender_id'), 503);
        $data = $request->validate([
            'zoho_sender_email' => ['required', 'email', 'max:254'],
            'zoho_refresh_token' => ['required', 'string', 'max:4096'],
            'zoho_client_id' => ['nullable', 'required_with:zoho_client_secret', 'string', 'max:512'],
            'zoho_client_secret' => ['nullable', 'required_with:zoho_client_id', 'string', 'max:1024'],
        ]);
        $email = strtolower($data['zoho_sender_email']);
        $credentials = [
            'client_id' => $data['zoho_client_id'] ?? config('zoho-sign.client_id'),
            'client_secret' => $data['zoho_client_secret'] ?? config('zoho-sign.client_secret'),
            'refresh_token' => $data['zoho_refresh_token'],
        ];
        if (blank($credentials['client_id']) || blank($credentials['client_secret'])) {
            return back()->with('client_tab', 'features')->withErrors(['zoho_sender_email' => 'Provide the Zoho OAuth client ID and secret.']);
        }
        try {
            $userId = $zoho->verifySender($credentials, $email);
            $this->auditMutation($request, $tenant, 'tenant.signing_sender_updated', 'Verified Zoho Sign sender.',
                function () use ($tenant, $credentials, $email, $userId) {
                    $sender = \App\Saas\ZohoSignSender::firstOrNew(['tenant_id' => $tenant->id]);
                    if ($sender->exists && $sender->zoho_user_id !== $userId) {
                        throw new \App\Services\ZohoSignException('Renew the token using the original Zoho user to retain access to existing documents.');
                    }
                    $before = $sender->only('email');
                    $sender->fill(['email' => $email, 'zoho_user_id' => $userId, 'credentials' => $credentials])->save();
                    return [$before, $sender->only('email')];
                });
        } catch (\App\Services\ZohoSignException $error) {
            return back()->with('client_tab', 'features')->withErrors(['zoho_sender_email' => $error->getMessage()]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->with('client_tab', 'features')->withErrors(['zoho_sender_email' => 'That Zoho user is already assigned to another workspace.']);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return back()->with('client_tab', 'features')->withErrors(['zoho_sender_email' => 'Zoho could not be reached. Try again.']);
        }

        return redirect()->route('superadmin.tenants.show', $tenant)->with('client_tab', 'features')
            ->with('status', 'Zoho Sign sender verified for '.$tenant->name.'.');
    }

    public function updateSigningCredits(Request $request, Tenant $tenant, \App\Services\ZohoSignCredits $credits)
    {
        abort_unless($credits->available(), 503);
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'allocation' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $this->auditMutation($request, $tenant, 'tenant.signing_credits_updated', 'Signing envelope allowance updated.', function () use ($credits, $tenant, $data) {
            return $credits->configure($tenant->id, (int) $data['capacity'], (int) $data['allocation']);
        });

        return redirect()->route('superadmin.tenants.show', $tenant)
            ->with('client_tab', 'features')
            ->with('status', 'Signing envelope allowance updated.');
    }

    private function tenantFeatureDefinitions(): array
    {
        // Display and save the same release's static list even with an older config cache.
        return require config_path('tenant_features.php');
    }

    public function updateTenantFeatures(Request $request, Tenant $tenant)
    {
        $features = $this->tenantFeatureDefinitions();
        $validated = $request->validate([
            'features' => ['nullable', 'array'],
            'features.*' => ['nullable', 'boolean'],
        ]);
        $submitted = $validated['features'] ?? [];
        $now = now();
        $rows = [];
        foreach (array_keys($features) as $key) {
            $rows[] = [
                'tenant_id' => $tenant->id,
                'feature_key' => $key,
                'is_enabled' => (bool) ($submitted[$key] ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->auditMutation($request, $tenant, 'tenant.features_updated', 'Client feature permissions updated.', function () use ($tenant, $rows) {
            $table = DB::connection('saas_landlord')->table('tenant_features');
            $before = (clone $table)->where('tenant_id', $tenant->id)->pluck('is_enabled', 'feature_key');
            $table->upsert($rows, ['tenant_id', 'feature_key'], ['is_enabled', 'updated_at']);
            $after = array_column($rows, 'is_enabled', 'feature_key');
            $previousPermissions = $before->map(fn ($enabled) => (bool) $enabled)->only(array_keys($after))->all();
            return [$previousPermissions + array_fill_keys(array_keys($after), false), $after];
        });

        return redirect()->route('superadmin.tenants.show', $tenant)
            ->with('client_tab', 'features')
            ->with('status', 'Client feature permissions updated successfully.');
    }

    public function updateTenant(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])], 'reason' => ['required', 'string', 'max:1000']]);
        abort_if(in_array($tenant->status, ['failed', 'provisioning']), 422, 'A failed workspace must be repaired before it can be activated.');
        $this->auditMutation($request, $tenant, 'tenant.status_changed', $data['reason'], function () use ($tenant, $data) {
            $before = ['status' => $tenant->status]; $tenant->status = $data['status']; $tenant->save();
            return [$before, ['status' => $tenant->status]];
        });
        return back()->with('status', 'Workspace status updated.');
    }
    public function extend(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'seat_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'days' => ['prohibits:expires_at', 'nullable', 'integer', 'min:1', 'max:3650'],
            'expires_at' => ['prohibits:days', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'plan_id' => ['nullable', Rule::exists('saas_landlord.saas_plans', 'id')->where('enabled', true)],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        app(SubscriptionService::class)->extend($tenant, Auth::guard('platform')->user(), $data);
        return back()->with('status', 'Subscription extended.');
    }
    public function changePlan(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['seat_count' => ['required', 'integer', 'min:1', 'max:100000'], 'plan_id' => ['required', Rule::exists('saas_landlord.saas_plans', 'id')->where('enabled', true)], 'reason' => ['required', 'string', 'max:1000']]);
        $this->auditMutation($request, $tenant, 'subscription.plan_changed', $data['reason'], function () use ($tenant, $data) {
            $subscription = Subscription::where('tenant_id', $tenant->id)->lockForUpdate()->firstOrFail();
            $before = $subscription->only(['plan_id', 'status', 'starts_at', 'expires_at', 'seat_count']);
            $subscription->plan_id = $data['plan_id'];
            $plan = Plan::findOrFail($data['plan_id']);
            $subscription->seat_count = $plan->package() ? $plan->max_users : $data['seat_count'];
            $subscription->save();
            return [$before, $subscription->only(['plan_id', 'status', 'starts_at', 'expires_at', 'seat_count'])];
        });
        return back()->with('status', 'Plan updated. Trial and expired accounts start the selected plan duration; active accounts keep their expiry.');
    }
    public function verifyOwner(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $context = app(TenantContext::class);
        try {
            $context->activate($tenant);
            DB::table('users')->where('email', $tenant->owner_email)->update(['email_verified_at' => now()]);
            AuditLog::create(['tenant_id' => $tenant->id, 'admin_id' => Auth::guard('platform')->id(), 'action' => 'owner.email_verified_by_admin', 'reason' => $data['reason']]);
        } finally { $context->reset(); }
        return back()->with('status', 'Owner email verification approved.');
    }
    public function plans() { return $this->platformView('saas.platform-plans', ['plans' => Plan::where('slug', '!=', 'existing-workspace')->orderBy('id')->get()]); }
    public function savePlan(Request $request, ?Plan $plan = null)
{
    $data = $request->validate([
        'name' => ['required', 'string', 'max:100'],
        'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
        'price' => ['required', 'numeric', 'min:0', 'max:99999999'], 'currency' => ['required', 'regex:/\A[A-Z]{3}\z/'],
        'max_users' => ['nullable', 'integer', 'min:1'], 'max_jobs' => ['nullable', 'integer', 'min:1'],
        'max_candidates' => ['nullable', 'integer', 'min:1'], 'storage_mb' => ['nullable', 'integer', 'min:1'],
        'enabled' => ['required', 'boolean'], 'public' => ['required', 'boolean'],
    ]);
    if ($plan?->package()) {
        $data = array_replace($data, $request->validate([
            'max_users' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_jobs' => ['required', 'integer', 'min:1'],
            'max_candidates' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'in:CAD'],
            'duration_days' => ['required', 'in:'.$plan->durationDays()],
        ]));
    }
    if (!$plan) {
        $baseSlug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($data['name'])), '-') ?: 'plan', 0, 38);
        $data['slug'] = $baseSlug;
        if (str_starts_with($baseSlug, 'account-')) { $baseSlug = $data['slug'] = 'custom-'.$baseSlug; }
        while ($data['slug'] === 'existing-workspace' || Plan::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $baseSlug.'-'.strtolower(\Illuminate\Support\Str::random(10));
        }
    }
    $plan ??= new Plan;
    $before = $plan->exists ? $plan->toArray() : null;

    DB::connection('saas_landlord')->transaction(function () use ($plan, $data) {
        $plan->fill($data)->save();
        if ($plan->package()) {
            $prefix = substr($plan->slug, 0, strrpos($plan->slug, '-') + 1);
            Plan::whereIn('slug', [$prefix.'monthly', $prefix.'annual'])
                ->update($plan->only(['max_users', 'max_jobs', 'max_candidates', 'storage_mb']));
        }
    });

    AuditLog::create(['admin_id' => Auth::guard('platform')->id(), 'action' => 'plan.saved', 'reason' => 'Platform plan configuration updated.', 'before' => $before, 'after' => $plan->toArray()]);
    return back()->with('status', 'Plan saved. Changes also apply to clients currently on this plan.');
}
    public function deletePlan(Plan $plan)
    {
        DB::connection('saas_landlord')->transaction(function () use ($plan) {
            $plan = Plan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            if ($plan->package() || $plan->slug === 'existing-workspace'
                || Subscription::where('plan_id', $plan->id)->exists()
               ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'plan' => 'This plan is assigned to clients or used for trials. Reassign it first, or disable it to stop new assignments.',
                ]);
            }
            $before = $plan->toArray();
            $plan->delete();
            AuditLog::create(['admin_id' => Auth::guard('platform')->id(), 'action' => 'plan.deleted',
                'reason' => 'Platform plan deleted.', 'before' => $before]);
        });
        return back()->with('status', 'Plan deleted.');
    }

    public function settings()
    {
        return $this->platformView('saas.platform-settings', ['trustii' => \App\Services\TrustiiAccount::metadata(), 'settings' => PlatformSetting::pluck('value', 'key'), 'plans' => Plan::where('enabled', true)->where('public', true)->get()]);
    }
    public function saveSettings(Request $request)
    {
        $data = $request->validate(['signup_enabled' => ['required', 'boolean']]);
        $before = PlatformSetting::whereIn('key', array_keys($data))->pluck('value', 'key')->all();
        foreach ($data as $key => $value) { PlatformSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]); }
        AuditLog::create(['admin_id' => Auth::guard('platform')->id(), 'action' => 'platform.settings_changed', 'reason' => 'Signup and trial settings changed.', 'before' => $before, 'after' => $data]);
        return back()->with('status', 'Platform settings saved.');
    }
    public function saveTrustii(Request $request)
    {
        $input = $request->validate([
            'trustii_token' => ['nullable', 'string', 'max:8192', 'regex:/^\S+$/D'],
            'trustii_choice' => ['nullable', 'uuid'],
        ]);

        if (!empty($input['trustii_choice'])) {
            $pending = session()->pull('trustii_pending');
            if (!$pending || $pending['admin'] !== Auth::guard('platform')->id()
                || $pending['expires'] < time() || !isset($pending['packages'][$input['trustii_choice']])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['trustii' => 'The package selection expired. Verify the token again.']);
            }
            $input['trustii_token'] = \Illuminate\Support\Facades\Crypt::decryptString($pending['token']);
        }

        $account = \App\Services\TrustiiAccount::verify($input);
        if (is_array($account)) {
            // Keep the token out of the HTML and verify the chosen package again before saving.
            return redirect()->route('superadmin.settings')->withFragment('trustii')->with('trustii_pending', [
                'packages' => $account,
                'token' => \Illuminate\Support\Facades\Crypt::encryptString($input['trustii_token'] ?? ''),
                'admin' => Auth::guard('platform')->id(),
                'expires' => time() + 300,
            ]);
        }

        DB::connection('saas_landlord')->transaction(function () use ($account) {
            $account->save();
            AuditLog::create([
                'admin_id' => Auth::guard('platform')->id(),
                'action' => 'trustii.provider_updated',
                'reason' => 'Shared Trustii package verified and settings saved.',
                'after' => ['package' => $account->package, 'language' => \App\Services\TrustiiAccount::LANGUAGE],
            ]);
        });

        return redirect()->route('superadmin.settings')->with('status', 'Shared Trustii account verified and saved.');
    }

    public function saveTelephony(Request $request) {
        foreach (['telnyx_api_key','telnyx_public_key'] as $field) {
            if (is_string($request->input($field))) $request->merge([$field=>trim($request->input($field))]);
        }
        $data=$request->validate(['telnyx_api_key'=>[Rule::requiredIf(!PlatformSetting::valueFor('telnyx_api_key')),'nullable','string','max:8192'],'telnyx_public_key'=>['nullable','string','max:255']]);
        if (!empty($data['telnyx_api_key'])) PlatformSetting::updateOrCreate(['key'=>'telnyx_api_key'],['value'=>\Illuminate\Support\Facades\Crypt::encryptString($data['telnyx_api_key'])]);
        if (!empty($data['telnyx_public_key'])) PlatformSetting::updateOrCreate(['key'=>'telnyx_public_key'],['value'=>$data['telnyx_public_key']]);
        AuditLog::create(['admin_id'=>Auth::guard('platform')->id(),'action'=>'telephony.provider_updated',
            'reason'=>'Platform Telnyx settings updated.',
            'after'=>['api_key_updated' => !empty($data['telnyx_api_key']), 'public_key_updated' => !empty($data['telnyx_public_key'])]]);
        return back()->with('status','Platform calling and SMS provider saved.');
    }
    public function saveClientTelephony(Request $request,Tenant $tenant) {
        $data=$request->validate([
            'sms_enabled'=>['required','boolean'],'calls_enabled'=>['required','boolean'],
            'sms_number'=>['required_if:sms_enabled,1','nullable','regex:/^\+1[0-9]{10}$/'],
            'voice_number'=>['required_if:calls_enabled,1','nullable','regex:/^\+1[0-9]{10}$/'],
            'connection_id'=>['required_if:calls_enabled,1','nullable','string','max:191','regex:/^[A-Za-z0-9_-]+$/'],
        ]);
        if (!empty($data['sms_number'])) {
            foreach (PlatformSetting::where('key','like','telephony.%')->where('key','!=','telephony.'.$tenant->id)->pluck('value') as $value) {
                if ((json_decode($value,true)['sms_number'] ?? null) === $data['sms_number']) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['sms_number'=>'This SMS number is already assigned to another client.']);
                }
            }
        }
        $this->auditMutation($request, $tenant, 'telephony.client_updated', 'Client calling and SMS permissions updated.', function () use ($tenant, $data) {
            $key = 'telephony.'.$tenant->id;
            $before = json_decode(PlatformSetting::valueFor($key) ?? '{}', true);
            PlatformSetting::updateOrCreate(['key' => $key], ['value' => json_encode($data)]);
            return [$before, $data];
        });
        return back()->with('status','Client calling and SMS settings saved.');
    }

    public function saveClientImap(Request $request, Tenant $tenant)
    {
        abort_unless(Auth::guard('platform')->check(), 403);
        abort_if(in_array($tenant->status, ['failed', 'provisioning']), 422, 'Repair this workspace before configuring email.');
        $data = $request->validate([
            'imap_host' => ['nullable', 'string', 'max:253', 'regex:/\A[a-zA-Z0-9.-]+\z/'],
            'imap_port' => ['required', 'integer', 'min:1', 'max:65535'],
        ]);
        $adminId = Auth::guard('platform')->id();
        $context = app(TenantContext::class);
        $previous = $context->current();
        try {
            $context->activate($tenant);
            DB::transaction(function () use ($data, $tenant, $adminId) {
                $table = DB::table('tenant_service_settings');
                $current = $table->lockForUpdate()->first(['id', 'imap_host', 'imap_port']);
                $id = $current?->id;
                $id ? $table->where('id', $id)->update($data + ['updated_at' => now()])
                    : $table->insert($data + ['created_at' => now(), 'updated_at' => now()]);
                AuditLog::create(['tenant_id' => $tenant->id, 'admin_id' => $adminId,
                    'action' => 'email.imap_updated', 'reason' => 'Client reply inbox configuration updated.',
                    'before' => $current ? ['imap_host' => $current->imap_host, 'imap_port' => $current->imap_port] : null,
                    'after' => $data]);
            });
            return redirect()->route('superadmin.tenants.show', $tenant)->with('client_tab', 'imap')
                ->with('status', 'Client IMAP inbox settings saved.');
        } finally {
            $previous ? $context->activate($previous) : $context->reset();
        }
    }

    public function saveClientSmtp(Request $request, Tenant $tenant)
    {
        abort_unless(Auth::guard('platform')->check(), 403);
        abort_if(in_array($tenant->status, ['failed', 'provisioning']), 422, 'Repair this workspace before configuring email.');
        $mode = $request->validate(['smtp_mode' => ['sometimes', 'in:platform,custom']])['smtp_mode'] ?? 'custom';
        $modeKey = 'smtp_mode.'.$tenant->id;
        if ($mode === 'platform') {
            $this->auditMutation($request, $tenant, 'email.smtp_updated', 'Client switched to platform SMTP.', function () use ($modeKey) {
                $previousMode = PlatformSetting::valueFor($modeKey, 'custom');
                PlatformSetting::updateOrCreate(['key' => $modeKey], ['value' => 'platform']);

                return [['mode' => $previousMode], ['mode' => 'platform']];
            });

            return redirect()->route('superadmin.tenants.show', $tenant)->with('client_tab', 'smtp')
                ->with('status', 'Client is using the platform SMTP settings.');
        }

        $request->merge(['mail_driver' => 'smtp']);
        $data = $request->validate((new \App\Http\Requests\SmtpSetting\UpdateSmtpSetting())->rules());
        $data['mail_encryption'] = \App\Services\SmtpConfiguration::encryption($data['mail_encryption'] ?? null, (int) $data['mail_port']);
        if (empty($data['mail_password'])) unset($data['mail_password']);
        $data['verified'] = 0;
        $adminId = Auth::guard('platform')->id();
        $context = app(TenantContext::class);
        $previous = $context->current();
        try {
            $context->activate($tenant);
            $smtp = \App\EmailSetting::firstOrFail();
            $fields = ['mail_host', 'mail_port', 'mail_encryption', 'mail_from_name', 'mail_from_email'];
            $before = $smtp->only($fields);
            $smtp->update($data);
            PlatformSetting::updateOrCreate(['key' => $modeKey], ['value' => 'custom']);
            cache()->forget('smtp_setting');
            session()->forget('smtp_setting');
            AuditLog::create(['tenant_id' => $tenant->id, 'admin_id' => $adminId,
                'action' => 'email.smtp_updated', 'reason' => 'Client SMTP configuration updated.',
                'before' => $before,
                'after' => $smtp->only($fields) + ['password_updated' => isset($data['mail_password'])]]);
            $result = $smtp->verifySmtp();
            return redirect()->route('superadmin.tenants.show', $tenant)->with('client_tab', 'smtp')
                ->with('status', $result['success'] ? 'Client SMTP settings saved and connection verified.' : 'Settings saved. SMTP connection failed; check the host, port, encryption and credentials.');
        } finally {
            $previous ? $context->activate($previous) : $context->reset();
        }
    }

    public function saveClientMicrosoftInbox(Request $request, Tenant $tenant)
    {
        abort_unless(Auth::guard('platform')->check(), 403);
        abort_if(in_array($tenant->status, ['failed', 'provisioning']), 422, 'This workspace must be repaired before configuring Outlook.');
        foreach (['microsoft_client_id', 'microsoft_client_secret'] as $field) {
            if (is_string($request->input($field))) $request->merge([$field => trim($request->input($field))]);
        }
        if (is_string($request->input('microsoft_client_id'))) {
            $request->merge(['microsoft_client_id' => strtolower($request->input('microsoft_client_id'))]);
        }
        $adminId = Auth::guard('platform')->id();
        $context = app(TenantContext::class);
        $previous = $context->current();
        $lock = null;
        $locked = false;
        try {
            $context->activate($tenant);
            $lock = \Illuminate\Support\Facades\Cache::lock('candidate-outlook-inbox', 300);
            if (!($locked = $lock->get())) {
                throw \Illuminate\Validation\ValidationException::withMessages(['microsoft_client_id' => 'An Outlook sync is in progress for this client. Try saving again shortly.']);
            }
            $requiresReconnect = DB::connection('saas_landlord')->transaction(function () use ($request, $tenant, $adminId) {
                Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                $settings = app(\App\Services\MicrosoftReplyAppSettings::class);
                $before = $settings->forTenant($tenant);
                $metadata = $settings->metadata($tenant);
                $data = $request->validate([
                    'microsoft_client_id' => ['required', 'uuid'],
                    'microsoft_client_secret' => [Rule::requiredIf(!$metadata['has_secret'] || $before['client_secret'] === '' || $request->input('microsoft_client_id') !== $metadata['client_id']), 'nullable', 'string', 'max:8192'],
                ]);
                $appChanged = strtolower($before['client_id']) !== $data['microsoft_client_id'];
                $reconnect = false;
                if ($appChanged && \Illuminate\Support\Facades\Schema::hasTable('candidate_reply_mailboxes')) {
                    $reconnect = \App\CandidateReplyMailbox::whereKey(1)->delete() > 0;
                }
                PlatformSetting::updateOrCreate(['key' => 'microsoft_reply.'.$tenant->id], ['value' => json_encode([
                    'client_id' => $data['microsoft_client_id'],
                    'client_secret' => \Illuminate\Support\Facades\Crypt::encryptString(($data['microsoft_client_secret'] ?? null) ?: $before['client_secret']),
                ])]);
                AuditLog::create([
                    'tenant_id' => $tenant->id, 'admin_id' => $adminId, 'action' => 'email.microsoft_app_updated',
                    'reason' => 'Microsoft inbox app settings updated for this client.',
                    'before' => ['client_id' => $before['client_id']],
                    'after' => ['client_id' => $data['microsoft_client_id'], 'secret_updated' => !empty($data['microsoft_client_secret']), 'reconnect_required' => $reconnect],
                ]);
                return $reconnect;
            });
            return redirect()->route('superadmin.tenants.show', $tenant)->with('client_tab', 'outlook')
                ->with('status', $requiresReconnect
                    ? 'Microsoft app settings saved. Reconnect Outlook here to use the new application.'
                    : 'Microsoft app settings saved for this client. Connect Outlook from the Outlook Inbox tab for this client.');
        } finally {
            if ($lock && $locked) $lock->release();
            $previous ? $context->activate($previous) : $context->reset();
        }
    }

    private function auditMutation(Request $request, Tenant $tenant, string $action, string $reason, callable $mutation): void
    {
        DB::connection('saas_landlord')->transaction(function () use ($tenant, $action, $reason, $mutation) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            [$before, $after] = $mutation();
            AuditLog::create(['tenant_id' => $tenant->id, 'admin_id' => Auth::guard('platform')->id(), 'action' => $action, 'reason' => $reason, 'before' => $before, 'after' => $after]);
        });
    }
}
