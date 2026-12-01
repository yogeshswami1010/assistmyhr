<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $expired ? 'Plan expired' : 'Workspace access paused' }} | AssistMyHR</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #eef2f8; color: #10264b; font: 16px system-ui, sans-serif; }
        .locked-workspace { position: fixed; inset: 0; display: grid; grid-template-columns: 216px minmax(0, 1fr); overflow: hidden; pointer-events: none; }
        .locked-sidebar { background: #10203c; color: #c3cee1; padding: 24px 12px; }
        .locked-brand { margin: 0 10px 26px; color: #fff; font-size: 20px; font-weight: 750; }
        .locked-tab { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 8px; font-size: 14px; }
        .locked-tab:first-child { background: #233a5d; color: #fff; }
        .locked-workspace .ra-sidebar-icon { flex: 0 0 17px; width: 17px; height: 17px; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .locked-topbar { display: flex; align-items: center; gap: 10px; height: 64px; padding: 0 24px; border-bottom: 1px solid #dce4ef; background: white; font-weight: 650; }
        .locked-dashboard { padding: 24px; }
        .locked-dashboard h2 { margin: 0 0 20px; font-size: 24px; }
        .locked-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 16px; }
        .locked-card { min-height: 100px; padding: 18px; border: 1px solid #dce4ef; border-radius: 12px; background: white; font-size: 14px; font-weight: 650; }
        .locked-overview { min-height: 210px; margin-top: 16px; }
        .locked-veil { position: fixed; inset: 0; background: rgb(230 237 248 / 30%); }
        .renewal-panel { position: relative; width: min(100% - 32px, 420px); margin: 82px 24px 24px auto; padding: 24px; border: 1px solid rgb(255 255 255 / 82%); border-radius: 16px; background: rgb(250 252 255 / 88%); backdrop-filter: blur(16px); box-shadow: 0 16px 44px rgb(16 38 75 / 18%); }
        h1 { margin: 0 0 10px; font-size: 24px; }
        p { margin: 0 0 14px; line-height: 1.5; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        select, input { width: 100%; padding: 10px; border: 1px solid #b8c6da; border-radius: 8px; font: inherit; }
        .button { display: inline-block; margin-top: 12px; padding: 10px 16px; border: 0; border-radius: 8px; background: #2563eb; color: white; text-decoration: none; font: inherit; cursor: pointer; }
        .sign-out { margin-top: 20px; }
        .sign-out button { background: none; color: #1e40af; padding: 0; border: 0; text-decoration: underline; font: inherit; cursor: pointer; }
        @media (max-width: 640px) {
            .locked-workspace { grid-template-columns: 52px minmax(0, 1fr); }
            .locked-sidebar { padding: 18px 8px; }
            .locked-brand { margin: 0 0 18px; font-size: 12px; }
            .locked-tab { justify-content: center; padding: 10px 0; }
            .locked-tab span { display: none; }
            .locked-topbar, .locked-dashboard { padding-inline: 14px; }
            .renewal-panel { margin: 76px 16px 16px auto; }
        }
    </style>
</head>
<body>
    <div class="locked-workspace" inert aria-hidden="true">
        <aside class="locked-sidebar">
            <div class="locked-brand">AssistMyHR</div>
            <div>
                @foreach([
                    'dashboard' => 'Dashboard',
                    'jobs' => 'Jobs',
                    'job-applications' => 'Job Applications',
                    'candidate-database' => 'Candidate Database',
                    'job-onboard' => 'Candidate Marketing',
                    'skills' => 'AI Search',
                    'interview-schedule' => 'Interview Schedule',
                    'team' => 'Team',
                    'job-alert' => 'Internal Messages',
                    'settings' => 'Settings',
                ] as $icon => $label)
                    <div class="locked-tab"><x-ra-sidebar-icon :name="$icon" /><span>{{ $label }}</span></div>
                @endforeach
            </div>
        </aside>
        <div>
            <header class="locked-topbar"><x-ra-sidebar-icon name="dashboard" /> Dashboard</header>
            <div class="locked-dashboard">
                <h2>Dashboard</h2>
                <div class="locked-cards">
                    @foreach(['Open Jobs', 'Job Applications', 'Candidates', 'Interviews'] as $label)
                        <div class="locked-card">{{ $label }}</div>
                    @endforeach
                </div>
                <div class="locked-card locked-overview">Jobs Overview</div>
            </div>
        </div>
    </div>
    <div class="locked-veil" aria-hidden="true"></div>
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
</body>
</html>
