<?php

namespace App\Console\Commands;

use App\Saas\HelcimBilling;
use App\Saas\SubscriptionPayment;
use App\Saas\SubscriptionRenewal;
use App\Saas\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RenewSaasSubscriptions extends Command
{
    protected $signature = 'saas:renew-subscriptions';
    protected $description = 'Charge authorized SaaS renewals that are due';

    public function handle(HelcimBilling $billing): int
    {
        if (!config('saas.enabled') || !config('helcim.auto_renewal') || !config('helcim.api_token')) {
            return self::SUCCESS;
        }

        SubscriptionRenewal::whereExists(function ($query) {
            $query->selectRaw('1')->from('saas_subscriptions')
                ->whereColumn('saas_subscriptions.tenant_id', 'saas_subscription_renewals.tenant_id')
                ->where('expires_at', '<=', now())
                ->where(fn ($due) => $due->whereNull('attempted_expiry')
                    ->orWhereColumn('attempted_expiry', '<>', 'expires_at'));
        })->select(['id', 'tenant_id'])->chunkById(50, function ($renewals) use ($billing) {
            foreach ($renewals as $renewal) {
                try {
                    $claim = $this->claim($renewal);
                    if ($claim) {
                        $billing->chargeRenewal(...$claim);
                    }
                } catch (\Throwable $exception) {
                    Log::warning('Automatic subscription renewal could not be confirmed.', [
                        'tenant_id' => $renewal->tenant_id,
                        'error_type' => $exception::class,
                    ]);
                }
            }
        });

        return self::SUCCESS;
    }

    private function claim(SubscriptionRenewal $candidate): ?array
    {
        return DB::connection('saas_landlord')->transaction(function () use ($candidate) {
            $tenant = Tenant::whereKey($candidate->tenant_id)->lockForUpdate()->first();
            $subscription = $tenant?->subscription()->lockForUpdate()->first();
            if ($tenant?->status !== 'active' || !$subscription?->expires_at || $subscription->expires_at->isFuture()
                || !in_array($subscription->status, ['active', 'expired'], true)) {
                return null;
            }

            $renewal = SubscriptionRenewal::with('consentPayment')->find($candidate->id);
            $consent = $renewal?->consentPayment;
            if (!$consent?->renewal_consent_ip || !$consent->plan_id
                || (int) $consent->plan_id !== (int) $subscription->plan_id
                || $consent->seat_count !== $subscription->seat_count
                || $renewal->attempted_expiry?->eq($subscription->expires_at)) {
                return null;
            }

            // Record the attempt before sending it. An uncertain response is reconciled by the webhook.
            $renewal->update(['attempted_expiry' => $subscription->expires_at]);
            $payment = SubscriptionPayment::create($consent->only([
                'tenant_id', 'plan_id', 'amount_cents', 'currency', 'seat_count', 'duration_days', 'requested_by_user_id',
            ]) + [
                'invoice_number' => bin2hex(random_bytes(16)),
                'checkout_expires_at' => now(),
                'automatic_renewal' => true,
            ]);

            return [$payment, $renewal, $consent->renewal_consent_ip];
        });
    }
}
