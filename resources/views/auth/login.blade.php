@extends('layouts.marketing-auth')

@php
    $rememberDevice = (bool) old('remember', config('saas.enabled'));
@endphp

@section('auth-theme', 'is-home workspace-signin')
@section('workspace-login')
    <main class="workspace-login">
        <div class="workspace-login-inner">
            <aside class="workspace-intro" aria-labelledby="workspace-title">
                @include('marketing.login-image')
                <div class="workspace-copy">
                    <p class="workspace-label">{{ __('Recruitment workspace') }}</p>
                    <h2 id="workspace-title">{{ __('Your team.') }} <span>{{ __('One workspace.') }}</span></h2>
                    <p>{{ __('Review applications, plan interviews and keep your next hire moving forward.') }}</p>
                </div>
            </aside>
            <div class="workspace-access">
                <div class="workspace-card">
                    <form action="{{ route('login') }}" id="loginform" method="post">
                        @csrf
                        <div class="workspace-heading">
                            <h1>{{ __('Welcome back') }}</h1>
                            @if(config('saas.enabled') && app(\App\Saas\TenantContext::class)->current())
                                <p>{{ __('Sign in to your workspace at') }} <strong>{{ $setting->company_name }}</strong></p>
                            @else
                                <p>{{ __('Sign in to your AssistMyHR workspace.') }}</p>
                            @endif
                        </div>

                        @if ($errors->any())
                            <div class="workspace-error" role="alert">
                                <svg class="h-4 w-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <p class="text-[13px] font-semibold text-red-600">{{ $errors->first() }}</p>
                            </div>
                        @endif

                        @if(config('saas.enabled') && is_string(request()->query('workspace')))
                            <input type="hidden" name="workspace" value="{{ request()->query('workspace') }}">
                        @endif

                        <div class="workspace-field">
                            <label for="login_email">{{ __('Email address') }}</label>
                            <div class="workspace-input">
                                <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <input type="email" name="email" id="login_email" value="{{ old('email') }}"
                                    @error('email') aria-invalid="true" @enderror
                                    placeholder="you@company.com" autofocus autocomplete="username">
                            </div>
                        </div>

                        <div class="workspace-field">
                            <label for="password">{{ __('Password') }}</label>
                            <div class="workspace-input">
                                <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <input id="password" type="password" name="password" autocomplete="current-password"
                                    @error('password') aria-invalid="true" @enderror
                                    placeholder="{{ __('Enter your password') }}">
                                <button type="button" id="toggle-password" aria-label="{{ __('Show password') }}" aria-controls="password" aria-pressed="false" data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}">
                                    <svg id="eyeIcon" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>
                        </div>

                        @if ($credentials->login_page == 'active' && $credentials->status == 'active')
                            <div class="workspace-field">
                                <input type="hidden" name="recaptcha" id="recaptcha" value="">
                                <div id="captcha_container"></div>
                            </div>
                        @endif

                        <div class="workspace-options">
                            <div class="workspace-remember">
                                <input type="hidden" name="remember" value="0">
                                <input type="checkbox" name="remember" id="remember" value="1" hidden @checked($rememberDevice)>
                                <button type="button" id="rememberToggle" data-on="{{ $rememberDevice ? 'true' : 'false' }}" role="switch" aria-checked="{{ $rememberDevice ? 'true' : 'false' }}" tabindex="0" aria-labelledby="remember-label">
                                    <span aria-hidden="true"></span>
                                </button>
                                <label for="remember" id="remember-label">{{ __('Remember me') }}</label>
                            </div>
                            <a href="{{ tenant_route('password.request') }}">{{ __('Forgot password?') }}</a>
                        </div>

                        @if(config('saas.enabled'))
                            <p class="workspace-hint">{{ __('Stay signed in for 30 days. Turn this off on a shared device.') }}</p>
                        @endif
                        <button type="submit" id="login-submit-btn" class="workspace-submit">
                            <svg id="login-submit-spinner" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span id="login-submit-text">{{ __('Sign in') }}</span>
                            <svg id="login-submit-arrow" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </button>

                        @if(config('saas.enabled'))
                            <p class="workspace-signup">{{ __('New to AssistMyHR?') }} <a href="{{ route('register') }}">{{ __('Create a company account') }}</a></p>
                        @endif
                    </form>
                </div>
                <div class="workspace-support">
                    <a href="mailto:support@assistmyhr.com">{{ __('Need help?') }}</a>
                    <a href="{{ route('privacy-policy') }}">{{ __('Privacy policy') }}</a>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
@if ($credentials->v2_status == 'active' && $credentials->status == 'active')
    <script src="https://www.google.com/recaptcha/api.js?onload=onloadCallback&render=explicit" async defer></script>
    <script>
        var gcv3;
        var onloadCallback = function() {
            gcv3 = grecaptcha.render('captcha_container', {
                'sitekey': '{{ $credentials->v2_site_key }}',
                'theme': 'light',
                'callback': function(response) {
                    if (response) {
                        document.getElementById('recaptcha').value = response;
                    }
                },
            });
        };
    </script>
@endif
@if ($credentials->v3_status == 'active' && $credentials->status == 'active')
    <script src="https://www.google.com/recaptcha/api.js?render={{ $credentials->v3_site_key }}"></script>
    <script>
        grecaptcha.ready(function() {
            grecaptcha.execute('{{ $credentials->v3_site_key }}', {
                action: 'contact'
            }).then(function(token) {
                var el = document.getElementById('recaptcha');
                if (token && el) {
                    el.value = token;
                }
            });
        });
    </script>
@endif
<script>
(function () {
    var loginForm = document.getElementById('loginform');
    var loginBtn = document.getElementById('login-submit-btn');
    var loginSpinner = document.getElementById('login-submit-spinner');
    var loginArrow = document.getElementById('login-submit-arrow');
    var loginText = document.getElementById('login-submit-text');
    if (loginForm && loginBtn && loginSpinner && loginArrow && loginText) {
        loginForm.addEventListener('submit', function () {
            if (loginBtn.disabled) return;
            loginBtn.disabled = true;
            loginBtn.setAttribute('aria-busy', 'true');
            loginBtn.classList.add('cursor-not-allowed', 'opacity-90');
            loginSpinner.classList.remove('hidden');
            loginArrow.classList.add('hidden');
            loginText.textContent = "{{ __('Signing in...') }}";
        });
    }
})();

(function () {
    var pwd = document.getElementById('password');
    var btn = document.getElementById('toggle-password');
    var icon = document.getElementById('eyeIcon');
    if (!pwd || !btn || !icon) return;
    var visible = false;
    var eyeOpen = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
    var eyeShut = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
    btn.addEventListener('click', function () {
        visible = !visible;
        pwd.type = visible ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(visible));
        btn.setAttribute('aria-label', visible ? btn.dataset.hideLabel : btn.dataset.showLabel);
        icon.innerHTML = visible ? eyeShut : eyeOpen;
        btn.classList.toggle('text-blue-600', visible);
        btn.classList.toggle('text-[#B0B8C4]', !visible);
    });
})();

(function () {
    var cb = document.getElementById('remember');
    var toggle = document.getElementById('rememberToggle');
    if (!cb || !toggle) return;
    function sync() {
        var on = cb.checked;
        toggle.dataset.on = on ? 'true' : 'false';
        toggle.setAttribute('aria-checked', on ? 'true' : 'false');
    }
    cb.addEventListener('change', sync);
    toggle.addEventListener('click', function (e) {
        e.preventDefault();
        cb.checked = !cb.checked;
        cb.dispatchEvent(new Event('change'));
    });
    toggle.addEventListener('keydown', function (e) {
        if (e.key === ' ' || e.key === 'Enter') {
            e.preventDefault();
            cb.checked = !cb.checked;
            cb.dispatchEvent(new Event('change'));
        }
    });
    sync();
})();
</script>
@endpush
