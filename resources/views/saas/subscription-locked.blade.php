<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $expired ? 'Plan expired' : 'Workspace access paused' }} | AssistMyHR</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #eef2f8; color: #10264b; font: 16px system-ui, sans-serif; }
        main { width: min(100%, 480px); padding: 32px; background: white; border: 1px solid #dce4ef; border-radius: 16px; }
        h1 { margin: 0 0 12px; font-size: 28px; }
        p { margin: 0 0 18px; line-height: 1.5; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        select, input { width: 100%; padding: 10px; border: 1px solid #b8c6da; border-radius: 8px; font: inherit; }
        .button { display: inline-block; margin-top: 12px; padding: 10px 16px; border: 0; border-radius: 8px; background: #2563eb; color: white; text-decoration: none; font: inherit; cursor: pointer; }
        .sign-out { margin-top: 20px; }
        .sign-out button { background: none; color: #1e40af; padding: 0; border: 0; text-decoration: underline; font: inherit; cursor: pointer; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $expired ? 'Plan expired' : 'Workspace access paused' }}</h1>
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
