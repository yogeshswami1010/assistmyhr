<div class="card">
    <h2>Subscription payment history</h2>
    @if($billingRenewal ?? null)
        @if($tenant->subscription?->expires_at && $billingRenewal->attempted_expiry?->eq($tenant->subscription->expires_at))
            <p>Automatic renewal requires review. The latest attempt has not been confirmed.</p>
        @else
            <p>Automatic renewal is configured for this client.</p>
        @endif
    @endif
    @if(!empty($subscriptionPayments) && $subscriptionPayments->isNotEmpty())
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr><th>Date (UTC)</th><th>Plan</th><th>Type</th><th>Seats</th><th>Amount</th><th>Helcim transaction ID</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach($subscriptionPayments as $payment)
                        <tr>
                            <td>{{ ($payment->applied_at ?? $payment->created_at)?->format('d M Y H:i') }}</td>
                            <td>{{ $payment->plan?->name ?? 'Removed plan' }}</td>
                            <td>{{ $payment->automatic_renewal ? 'Automatic renewal' : 'Checkout' }}</td>
                            <td>{{ $payment->seat_count }}</td>
                            <td>{{ $payment->currency }} {{ number_format($payment->amount_cents / 100, 2) }}</td>
                            <td>{{ $payment->transaction_id ?? '—' }}</td>
                            <td>{{ $payment->applied_at ? 'Paid' : ($payment->transaction_id ? 'Paid · needs review' : 'Unconfirmed') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $subscriptionPayments->links() }}
    @else
        <p class="muted">No subscription payments recorded for this client.</p>
    @endif
</div>
