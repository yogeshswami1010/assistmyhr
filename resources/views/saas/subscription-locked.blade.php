<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $expired ? 'Plan expired' : 'Workspace access paused' }} | AssistMyHR</title>
    @vite(['resources/css/app.css'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #eef2f8; color: #10264b; font: 16px system-ui, sans-serif; }
        .locked-app { min-height: 100vh; }
        .locked-content { min-width: 0; overflow: auto; }
        .locked-topbar { display: flex; align-items: center; gap: 12px; min-height: 64px; padding: 12px 24px; border-bottom: 1px solid #dce4ef; background: white; font-weight: 650; }
        .locked-menu-toggle { padding: 4px 8px; border: 1px solid #dce4ef; border-radius: 6px; background: white; color: #10264b; cursor: pointer; }
        .renewal-panel { position: relative; width: min(calc(100% - 32px), 420px); margin: 24px 24px 24px auto; padding: 24px; border: 1px solid rgb(255 255 255 / 82%); border-radius: 16px; background: rgb(250 252 255 / 88%); backdrop-filter: blur(16px); box-shadow: 0 16px 44px rgb(16 38 75 / 18%); }
        h1 { margin: 0 0 10px; font-size: 24px; }
        p { margin: 0 0 14px; line-height: 1.5; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        select, input { width: 100%; padding: 10px; border: 1px solid #b8c6da; border-radius: 8px; font: inherit; }
        .button { display: inline-block; margin-top: 12px; padding: 10px 16px; border: 0; border-radius: 8px; background: #2563eb; color: white; text-decoration: none; font: inherit; cursor: pointer; }
        .sign-out { margin-top: 20px; }
        .sign-out button { background: none; color: #1e40af; padding: 0; border: 0; text-decoration: underline; font: inherit; cursor: pointer; }
        @media (max-width: 640px) {
            .locked-app { display: block; overflow: auto; }
            .locked-app > .ra-sidebar { display: none; }
            .locked-app.locked-menu-open > .ra-sidebar { display: flex; position: fixed; inset: 0 auto 0 0; }
            .locked-app.locked-menu-open .locked-menu-toggle { position: relative; z-index: 46; margin-left: 216px; }
            .renewal-panel { margin: 16px auto; }
        }
    </style>
</head>
<body>
    <div id="ra-app" class="ra-app locked-app">
        @include('sections.left-sidebar', ['subscriptionLocked' => true])
        <div class="ra-main locked-content">
            <header class="locked-topbar">
                <button class="locked-menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="ra-sidebar" onclick="raToggleSidebar()">☰</button>
                <span id="locked-tab-title">AssistMyHR</span>
            </header>
            <main class="renewal-panel" aria-labelledby="renewal-heading">
                <h1 id="renewal-heading">{{ $expired ? 'Plan expired' : 'Workspace access paused' }}</h1>
                @if(session('status'))
                    <p role="status">{{ session('status') }}</p>
                @else
                    <p>{{ $canRenew ? 'Renew your plan to regain access to AssistMyHR.' : 'Ask your workspace administrator to renew the plan.' }}</p>
                @endif
                @if($canRenew && !session('status'))
                    @if($plans === null)
                        <a class="button" href="{{ tenant_route('saas.subscription', ['renew' => 1]) }}">Renew plan</a>
                    @elseif($plans->isEmpty())
                        <p>Contact support to renew your plan.</p>
                    @else
                        @if($errors->any())
                            <p role="alert">{{ $errors->first() }}</p>
                        @endif
                        <form method="post" action="{{ tenant_route('saas.request-plan') }}">
                            @csrf
                            <label for="plan_id">Plan</label>
                            <select id="plan_id" name="plan_id" required>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                        {{ $plan->name }} · {{ $plan->currency }} {{ number_format($plan->price, 2) }} per user / {{ $plan->durationDays() }} days
                                    </option>
                                @endforeach
                            </select>
                            <label for="seat_count">Total user seats</label>
                            <input type="number" id="seat_count" name="seat_count" min="{{ $minimumSeats }}" max="100000"
                                value="{{ old('seat_count', $minimumSeats) }}" required>
                            <input type="hidden" name="reason" value="Renew my workspace plan.">
                            <button type="submit" class="button">Request renewal</button>
                        </form>
                    @endif
                @endif
                <form class="sign-out" method="post" action="{{ tenant_route('logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </main>
        </div>
    </div>
    <script>
        window.raToggleSidebar = function () {
            const app = document.getElementById('ra-app');
            const compact = window.matchMedia('(max-width: 640px)').matches;
            const toggled = app.classList.toggle(compact ? 'locked-menu-open' : 'ra-sidebar-mini');
            document.querySelector('.locked-menu-toggle').setAttribute('aria-expanded', String(compact ? toggled : !toggled));
        };
        const activeTab = document.querySelector('.ra-nav-sublink.on, .ra-nav-link.on .ra-nl');
        if (activeTab) document.getElementById('locked-tab-title').textContent = activeTab.textContent.trim();
    </script>
</body>
</html>
