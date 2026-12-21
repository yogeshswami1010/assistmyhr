<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Create your AssistMyHR workspace and bring your hiring team together.">
    <meta name="theme-color" content="#06152c">
    <title>@yield('title', 'Create your workspace | AssistMyHR')</title>
    <link rel="icon" href="{{ asset('favicon/assistmyhr.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('marketing.styles')
    <link rel="stylesheet" href="{{ asset('marketing/workspace-login.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('marketing/workspace-register.css') }}?v=1">
    <noscript><style>.site-header nav{display:flex}.header-menu-toggle,.footer-top{display:none}</style></noscript>
</head>
<body class="marketing-auth marketing-register is-home workspace-signin">
    @include('marketing.header')
    <main class="workspace-login">
        <div class="workspace-login-inner">
            <aside class="workspace-intro" aria-labelledby="workspace-title">
                @include('marketing.login-image')
                <div class="workspace-copy">
                    <p class="workspace-label">Recruitment workspace</p>
                    <h2 id="workspace-title">Build your team. <span>Start here.</span></h2>
                    <p>Bring your team together to post jobs, review candidates and plan interviews in one place.</p>
                </div>
            </aside>
            <div class="workspace-access">
                <div class="workspace-card">
                    <div class="workspace-heading">
                        <h1>Start your free trial</h1>
                        <p>Tell us about your team to create your workspace.</p>
                    </div>
                    @if(session('status'))
                        <div class="registration-status" role="status">{{ session('status') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="workspace-error" role="alert">
                            <p>Please check the highlighted fields below.</p>
                            @foreach($errors->getMessages() as $field => $messages)
                                @if(!in_array($field, ['workspace_category', 'company_name', 'name', 'email', 'password', 'password_confirmation', 'privacy_policy']))
                                    @foreach($messages as $message)
                                        <p>{{ $message }}</p>
                                    @endforeach
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @yield('content')
                </div>
                <div class="workspace-support">
                    <a href="mailto:support@assistmyhr.com">Need help?</a>
                    <a href="{{ route('privacy-policy') }}">Privacy policy</a>
                </div>
            </div>
        </div>
    </main>
    @include('marketing.footer')
    @stack('scripts')
</body>
</html>
