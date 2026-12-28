<?php

namespace App\Saas;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class HelcimBilling
{
    public function initialize(SubscriptionPayment $payment): string
    {
        $response = $this->request('POST', '/helcim-pay/initialize', [
            'paymentType' => 'purchase',
            'paymentMethod' => 'cc',
            'amount' => $payment->amount_cents / 100,
            'currency' => $payment->currency,
            'confirmationScreen' => false,
            'invoiceRequest' => $this->invoice($payment),
        ]);

        $token = $response['checkoutToken'] ?? null;
        if (!is_string($token) || $token === '') {
            Log::warning('Helcim checkout response did not contain a checkout token.');
            abort(503, 'The payment provider could not open checkout. Contact support if this continues.');
        }

        return $token;
    }

    public function chargeRenewal(SubscriptionPayment $payment, SubscriptionRenewal $renewal, string $ip): void
    {
        $transaction = $this->request('POST', '/payment/purchase', [
            'amount' => $payment->amount_cents / 100,
            'currency' => $payment->currency,
            'ipAddress' => $ip,
            'customerCode' => $renewal->customer_code,
            'cardData' => ['cardToken' => $renewal->card_token],
            'invoice' => $this->invoice($payment),
        ], ['idempotency-key' => $payment->invoice_number]);

        if (($transaction['invoiceNumber'] ?? null) !== $payment->invoice_number
            || !$this->applyTransaction($transaction, (int) $payment->tenant_id)?->applied_at) {
            Log::warning('Automatic renewal transaction needs review.', ['payment_id' => $payment->id]);
        }
    }

    private function invoice(SubscriptionPayment $payment): array
    {
        $quantity = $payment->plan?->package() ? 1 : $payment->seat_count;
        return [
            'invoiceNumber' => $payment->invoice_number,
            'lineItems' => [[
                'sku' => 'AMH-SUBSCRIPTION',
                'description' => 'AssistMyHR subscription ('.$payment->duration_days.' days)',
                'quantity' => $quantity,
                'price' => intdiv($payment->amount_cents, $quantity) / 100,
                'total' => $payment->amount_cents / 100,
            ]],
        ];
    }

    public function confirm(string $transactionId, ?int $tenantId = null): ?SubscriptionPayment
    {
        $transaction = $this->request('GET', '/card-transactions/'.$transactionId);
        return $this->applyTransaction($transaction, $tenantId, $transactionId);
    }

    private function applyTransaction(array $transaction, ?int $tenantId, ?string $expectedId = null): ?SubscriptionPayment
    {
        $transactionId = (string) ($transaction['transactionId'] ?? '');
        if (!in_array($transaction['status'] ?? null, ['APPROVED', 'APPROVAL'], true)
            || strtolower((string) ($transaction['type'] ?? '')) !== 'purchase'
            || !preg_match('/\A[1-9][0-9]{0,19}\z/', $transactionId)
            || ($expectedId !== null && $transactionId !== $expectedId)
            || !is_string($transaction['invoiceNumber'] ?? null)) {
            return null;
        }

        return DB::connection('saas_landlord')->transaction(function () use ($transaction, $transactionId, $tenantId) {
            $payment = SubscriptionPayment::where('invoice_number', $transaction['invoiceNumber'])
                ->when($tenantId !== null, fn ($query) => $query->where('tenant_id', $tenantId))
                ->first();
            if (!$payment) {
                return null;
            }

            // Tenant writes and billing finalization acquire locks in the same order.
            $tenant = $payment->tenant_id ? Tenant::whereKey($payment->tenant_id)->lockForUpdate()->first() : null;
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->transaction_id === $transactionId) {
                return $payment;
            }
            if ($payment->transaction_id
                || $payment->currency !== ($transaction['currency'] ?? null)
                || $payment->amount_cents !== self::cents($transaction['amount'] ?? null)) {
                Log::warning('Helcim charge needs review.', ['payment_id' => $payment->id, 'transaction_id' => $transactionId]);
                return null;
            }

            $plan = $payment->plan_id ? Plan::whereKey($payment->plan_id)->lockForUpdate()->first() : null;
            $subscription = $tenant?->subscription()->lockForUpdate()->first();
            $payment->fill(['transaction_id' => $transactionId, 'checkout_token' => null]);
            if ($tenant?->status === 'active' && $plan && $subscription
                && (!$payment->automatic_renewal || ((int) $subscription->plan_id === (int) $payment->plan_id
                    && $subscription->seat_count === $payment->seat_count))) {
                $base = $subscription->expires_at?->isFuture() ? $subscription->expires_at->copy() : now();
                $before = $subscription->only(['status', 'expires_at', 'plan_id', 'seat_count']);
                $subscription->update([
                    'status' => 'active',
                    'plan_id' => $plan->id,
                    'seat_count' => $payment->seat_count,
                    'expires_at' => $base->addDays($payment->duration_days),
                ]);
                $payment->applied_at = now();
                if (!$payment->automatic_renewal && Schema::connection('saas_landlord')->hasTable('saas_subscription_renewals')) {
                    $card = $transaction['cardToken'] ?? null;
                    $customer = $transaction['customerCode'] ?? null;
                    if ($payment->renewal_consent_ip && is_string($card) && $card !== '' && is_string($customer) && $customer !== '') {
                        SubscriptionRenewal::updateOrCreate(['tenant_id' => $tenant->id], [
                            'consent_payment_id' => $payment->id,
                            'card_token' => $card,
                            'customer_code' => $customer,
                            'attempted_expiry' => null,
                        ]);
                    } else {
                        SubscriptionRenewal::where('tenant_id', $tenant->id)->delete();
                    }
                }
                AuditLog::create([
                    'tenant_id' => $tenant->id,
                    'action' => 'subscription.payment_applied',
                    'reason' => 'Approved Helcim payment '.$transactionId,
                    'before' => $before,
                    'after' => $subscription->only(['status', 'expires_at', 'plan_id', 'seat_count'])
                        + ['requested_by_user_id' => $payment->requested_by_user_id, 'invoice_number' => $payment->invoice_number],
                ]);
            } else {
                Log::warning('Helcim charge could not be applied.', ['payment_id' => $payment->id, 'transaction_id' => $transactionId]);
            }
            $payment->save();

            return $payment;
        });
    }

    public static function cents(mixed $amount): ?int
    {
        if ((!is_string($amount) && !is_int($amount) && !is_float($amount))
            || !preg_match('/\A(\d{1,13})(?:\.(\d{1,2}))?\z/', (string) $amount, $parts)) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    private function request(string $method, string $path, array $body = [], array $headers = []): array
    {
        $token = config('helcim.api_token');
        abort_unless(is_string($token) && $token !== '', 503, 'Card payments are unavailable.');

        try {
            $response = Http::acceptJson()->withHeaders(['api-token' => $token] + $headers)
                ->connectTimeout(4)->timeout(10)
                ->send($method, 'https://api.helcim.com/v2'.$path, $body ? ['json' => $body] : []);
        } catch (ConnectionException) {
            Log::warning('Helcim billing API connection failed.', ['method' => $method, 'endpoint' => $path]);
            abort(503, 'The billing server could not reach Helcim. Try again shortly.');
        }

        if (!$response->successful() || !is_array($response->json())) {
            $reason = match ($response->json('errors')) {
                'Unauthorized' => 'token_rejected',
                'No access permission' => 'permission_denied',
                default => 'unclassified',
            };
            Log::warning('Helcim billing API request failed.', [
                'method' => $method,
                'endpoint' => $path,
                'status' => $response->status(),
                'reason' => $reason,
            ]);
            if (in_array($response->status(), [401, 403], true)) {
                abort(503, match ($reason) {
                    'token_rejected' => 'Helcim rejected the configured API token. Contact support to check the billing credentials.',
                    'permission_denied' => 'Helcim denied permission for this billing operation. Contact support to check the API access settings.',
                    default => 'Helcim did not authorize the billing request. Contact support to check the payment configuration.',
                });
            }
            abort(503, 'Helcim could not complete the billing request. Contact support if this continues.');
        }

        return $response->json();
    }
}
