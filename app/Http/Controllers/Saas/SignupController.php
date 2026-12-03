<?php

namespace App\Http\Controllers\Saas;

use App\Saas\Plan;
use App\Saas\PlatformSetting;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Saas\TenantProvisioner;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SignupController extends Controller
{
    public function pricing()
    {
        abort_unless(config('saas.enabled'), 404);
        $plans = Plan::where('enabled', true)->where('public', true)
            ->where('slug', '!=', 'existing-workspace')->orderBy('duration_days')->orderBy('price')->get();
        $pricing = ['trial_days' => \App\Saas\Subscription::TRIAL_DAYS];

        return view('saas.pricing', compact('plans', 'pricing'));
    }
    public function form(Request $request)
    {
        abort_unless(config('saas.enabled') && PlatformSetting::valueFor('signup_enabled', '0') === '1', 403, 'New registrations are currently closed.');
        return view('saas.signup', [
            'googleProfile' => $request->session()->get('google_signup_profile'),
            'workspaceCategories' => Tenant::WORKSPACE_CATEGORIES,
            'workspaceCategory' => Tenant::normalizeWorkspaceCategory($request->query('workspace_category'))
                ?? Tenant::normalizeWorkspaceCategory($request->session()->get('signup_workspace_category')),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(config('saas.enabled') && PlatformSetting::valueFor('signup_enabled', '0') === '1', 403);
        $googleProfile = $request->session()->get('google_signup_profile');
        $request->merge(['email' => $googleProfile['email'] ?? strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'privacy_policy' => ['required', 'accepted'],
            'workspace_category' => ['required', 'string', Rule::in(array_keys(Tenant::WORKSPACE_CATEGORIES))],
            'company_name' => ['required', 'string', 'max:150'], 'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('saas_landlord.saas_tenants', 'owner_email')->where(fn ($query) => $query->where('status', '!=', 'failed'))], 'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed', 'regex:/[^\p{L}\p{N}\s]/u'],
        ], ['privacy_policy.required' => 'Please accept the Privacy Policy to create your workspace.', 'privacy_policy.accepted' => 'Please accept the Privacy Policy to create your workspace.', 'password.regex' => 'Include at least one special character, such as !, @ or #.'], ['workspace_category' => 'team type']);
        if (isset($googleProfile['subject'])) {
            $data['google_subject'] = $googleProfile['subject'];
        }
        do {
            $data['slug'] = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($data['company_name'])), '-') ?: 'company', 0, 32).'-'.strtolower(\Illuminate\Support\Str::random(10));
        } while (\App\Saas\Tenant::where('slug', $data['slug'])->exists());
        try {
            $tenant = app(TenantProvisioner::class)->create($data);
        } catch (\Throwable $e) {
            report($e);
            throw \Illuminate\Validation\ValidationException::withMessages([
                'company_name' => 'We could not create your workspace. Contact the platform administrator and try again once the server setup is corrected.',
            ]);
        }
        app(TenantContext::class)->activate($tenant);
        $request->session()->forget(['user', 'storage_setting', 'url.intended', 'google_signup_profile', 'signup_workspace_category']);
        $request->session()->regenerate();
        $request->session()->put('saas_tenant_id', $tenant->id);
        $user = User::findOrFail(1);

        Auth::guard('web')->login($user, true);
        try { $user->sendEmailVerificationNotification(); }
        catch (\Throwable $e) { report($e); $request->session()->flash('status', 'Your workspace was created, but the verification email could not be sent. Please resend it below or contact support@assistmyhr.com.'); }
        return redirect(tenant_route('verification.notice'))->with('trial_signup_success', true);
    }

    public function workspace(string $slug)
    {
        abort_unless(config('saas.enabled'), 404);
        abort_unless(\App\Saas\Tenant::where('slug', $slug)->where('status', 'active')->exists(), 404);
        return redirect('/login?workspace='.rawurlencode($slug));
    }
}
