<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription | AssistMyHR</title>
    @vite(['resources/css/app.css'])
    @stack('head-script')
    <style>
        .ra-topbar button { color: #2454ab; font-size: 14px }
        .ra-scroll .subscription-page .subscription-grid { grid-template-columns: 1fr }
        .ra-scroll .subscription-page { max-width: 1080px; margin: auto }
        @media (max-width: 640px) {
            .ra-topbar, .ra-scroll { padding: 12px }
        }
    </style>
</head>
<body class="ra-admin-body">
<div id="ra-app" class="ra-app">
    <aside id="ra-sidebar" class="ra-sidebar" aria-label="Dashboard">
        <div class="ra-logo-wrap"><span class="ra-logo-txt">AssistMyHR</span></div>
        <nav class="ra-nav-scroll">
            <div class="ra-sec-title">Workspace</div>
            <a class="ra-nav-link on" aria-current="page" href="{{ tenant_route('saas.subscription') }}">Subscription</a>
        </nav>
    </aside>
    <div class="ra-main">
        <header class="ra-topbar">
            <strong>Subscription</strong>
            <form method="post" action="{{ session()->has('support_access') ? route('superadmin.exit-client') : route('logout') }}">
                @csrf
                <button type="submit">{{ session()->has('support_access') ? 'Return to Super Admin' : 'Sign out' }}</button>
            </form>
        </header>
        <main class="ra-scroll">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
