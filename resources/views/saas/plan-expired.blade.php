<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plan expired | AssistMyHR</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #eef2f8; color: #10264b; font: 16px system-ui, sans-serif; }
        main { width: min(100%, 460px); padding: 32px; border: 1px solid #dce4ef; border-radius: 16px; background: white; text-align: center; }
        h1 { margin: 0 0 12px; font-size: 28px; }
        p { margin: 0 0 22px; line-height: 1.5; }
        a { display: inline-block; padding: 10px 16px; border-radius: 8px; background: #2563eb; color: white; text-decoration: none; }
        .exit-client { margin-top: 16px; }
        .exit-client button { padding: 4px; border: 0; background: transparent; color: #1d4ed8; font: inherit; text-decoration: underline; cursor: pointer; }
    </style>
</head>
<body>
    <main aria-labelledby="expired-heading">
        <h1 id="expired-heading">Plan expired</h1>
        <p>Renew your plan to regain access to AssistMyHR.</p>
        <a href="{{ $subscriptionUrl }}">View subscription</a>
        @if($exitClientUrl)
            <form class="exit-client" method="post" action="{{ $exitClientUrl }}">
                @csrf
                <button type="submit">Return to Super Admin</button>
            </form>
        @endif
    </main>
</body>
</html>
