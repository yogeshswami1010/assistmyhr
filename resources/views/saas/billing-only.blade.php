<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription | AssistMyHR</title>
    @include('saas.account-design-styles')
    <style>
        * { box-sizing: border-box }
        body { margin: 0; background: #f4f6fa; font: 16px system-ui, sans-serif }
        main { max-width: 1080px; margin: auto; padding: 24px 16px }
    </style>
</head>
<body>
    <main class="platform-content subscription-page">
        <p role="status">Some dashboard details are temporarily unavailable.</p>
        @if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
        @if(isset($errors) && $errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        @include('saas.subscription-content')
    </main>
</body>
</html>
