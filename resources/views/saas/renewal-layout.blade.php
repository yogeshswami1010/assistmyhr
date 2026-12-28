<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plan expired | AssistMyHR</title>
    @stack('head-script')
    <style>
        * { box-sizing: border-box }
        body { margin: 0; background: #f4f6fa; color: #10264b; font: 16px system-ui,sans-serif }
        main { max-width: 850px; margin: auto; padding: 5vh 16px }
        .subscription-page .subscription-grid { grid-template-columns: 1fr }
        footer { display: flex; justify-content: center }
        footer button { border: 0; background: transparent; color: #2454ab; cursor: pointer; padding: 12px }
    </style>
</head>
<body>
    <main>
        @yield('content')
        <footer>
            <form method="post" action="{{ session()->has('support_access') ? route('superadmin.exit-client') : route('logout') }}">
                @csrf
                <button type="submit">{{ session()->has('support_access') ? 'Return to Super Admin' : 'Sign out' }}</button>
            </form>
        </footer>
    </main>
</body>
</html>
