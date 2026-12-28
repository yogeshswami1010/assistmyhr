<?php

namespace App\Http\Controllers\Saas;

use App\Saas\HelcimBilling;
use App\Saas\Plan;
use App\Saas\SubscriptionPayment;
use App\Saas\SubscriptionRenewal;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BillingController
{
    public function checkout(Request $request, HelcimBilling $billing)
    {
        $tenant = $this->billingTenant($request);
        abort_unless($tenant->status === 'active' && $tenant->subscription, 403, 'Online payment is unavailable for this workspace.');
        abort_unless(Schema::connection('saas_landlord')->hasTable('saas_subscription_payments'), 503,
            'Online checkout setup is incomplete. Contact support to enable billing.');
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'seat_count' => ['required', 'integer', 'min:'.max(1, DB::table('users')->count()), 'max:100000'],
            'auto_renew' => ['sometimes', 'boolean'],
        ]);
        $plan = Plan::forWorkspace($tenant)->where('enabled', true)->where('public', true)->findOrFail($data['plan_id']);
        $unitPrice = HelcimBilling::cents($plan->price);
        if (!$unitPrice || !in_array($plan->currency, ['CAD', 'USD'], true)) {
            throw ValidationException::withMessages(['plan_id' => 'This plan is unavailable for online card payment.']);
        }
        $seats = $plan->checkoutSeats((int) $data['seat_count'], DB::table('users')->count());
        $amount = $unitPrice * ($plan->package() ? 1 : $seats);
        $autoRenew = config('helcim.auto_renewal') && $request->boolean('auto_renew');
        $quote = [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'amount_cents' => $amount,
            'currency' => $plan->currency,
            'seat_count' => $seats,
            'duration_days' => $plan->durationDays(),
            'requested_by_user_id' => $request->user()->id,
        ];

        // The tenant middleware holds the workspace row lock for this POST.
        $payment = SubscriptionPayment::where($quote)->whereNotNull('checkout_token')
            ->where('automatic_renewal', false)
            ->whereNull('transaction_id')
            ->when($autoRenew, fn ($query) => $query->whereNotNull('renewal_consent_ip'),
                fn ($query) => $query->whereNull('renewal_consent_ip'))
            ->where('checkout_expires_at', '>', now())
            ->latest('id')
            ->first();
        if ($payment) {
            return response()->json(['checkoutToken' => $payment->checkout_token]);
        }

        $payment = new SubscriptionPayment($quote + ['invoice_number' => 'AMH'.bin2hex(random_bytes(8))]);
        if ($autoRenew) {
            abort_unless(filter_var($request->ip(), FILTER_VALIDATE_IP), 422, 'Could not record the automatic renewal authorization.');
            $payment->renewal_consent_ip = $request->ip();
        }
        $payment->checkout_token = $billing->initialize($payment);
        $payment->checkout_expires_at = now()->addHour();
        $payment->save();

        return response()->json(['checkoutToken' => $payment->checkout_token]);
    }

    public function stopRenewal(Request $request)
    {
        $tenant = $this->billingTenant($request);
        SubscriptionRenewal::where('tenant_id', $tenant->id)->delete();
        SubscriptionPayment::where('tenant_id', $tenant->id)->whereNull('transaction_id')
            ->update(['renewal_consent_ip' => null]);

        return redirect(tenant_route('saas.subscription'))->with('status', 'Automatic renewal is off.');
    }

    public function confirm(Request $request, HelcimBilling $billing)
    {
        $tenant = $this->billingTenant($request);
        $data = $request->validate(['transaction_id' => ['required', 'string', 'regex:/\A[1-9][0-9]{0,19}\z/']]);
        $payment = $billing->confirm($data['transaction_id'], $tenant->id);
        abort_unless($payment, 422, 'The payment could not be verified. If you were charged, contact support before paying again.');

        if (!$payment->applied_at) {
            return response()->json(['message' => 'Your payment was received and needs review. Contact support before paying again.'], 409);
        }

        $request->session()->flash('status', 'Payment confirmed. Your subscription is active.');

        return response()->json(['redirect' => tenant_route('saas.subscription')]);
    }

    public function webhook(Request $request, HelcimBilling $billing)
    {
        $key = base64_decode((string) config('helcim.webhook_verifier_token'), true);
        abort_unless($key, 503);
        $id = (string) $request->header('webhook-id');
        $timestamp = (string) $request->header('webhook-timestamp');
        abort_unless($id !== '' && ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 172800, 401);

        $body = $request->getContent();
        $signature = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$timestamp.$body", $key, true));
        $signatures = preg_split('/\s+/', trim((string) $request->header('webhook-signature')));
        abort_unless(collect($signatures)->contains(fn ($value) => hash_equals($signature, $value)), 401);

        $event = json_decode($body, true);
        abort_unless(is_array($event), 400);
        if (($event['type'] ?? null) === 'cardTransaction') {
            $transactionId = $event['id'] ?? null;
            abort_unless((is_int($transactionId) || is_string($transactionId))
                && preg_match('/\A[1-9][0-9]{0,19}\z/', (string) $transactionId), 400);
            $billing->confirm((string) $transactionId);
        }

        return response()->noContent();
    }

    private function billingTenant(Request $request): Tenant
    {
        $tenant = app(TenantContext::class)->current();
        abort_unless($tenant && $request->user()->cans('manage_settings')
            && !$request->session()->has('support_access'), 403);

        return $tenant;
    }
}
