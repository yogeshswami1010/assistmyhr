<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDefaultConnection() === 'saas_tenant') {
            return;
        }

        $db = DB::connection('saas_landlord');
        $db->transaction(function () use ($db) {
            $plans = $db->table('saas_plans');
            $annual = (clone $plans)->where('duration_days', '>=', 365)->pluck('id');
            (clone $plans)->where('public', true)->update(['public' => false]);
            foreach ([
                ['staffing-agencies', 'Staffing Agencies', 'standard', 250, 2700, 15],
                ['staffing-agencies', 'Staffing Agencies', 'professional', 350, 3900, 40],
                ['corporate-hr', 'Corporate HR', 'standard', 150, 1500, 10],
                ['corporate-hr', 'Corporate HR', 'professional', 250, 2700, 30],
            ] as [$category, $label, $tier, $monthly, $yearly, $jobs]) {
                foreach (['monthly' => $monthly, 'annual' => $yearly] as $cycle => $price) {
                    $ids[$category][$tier][$cycle] = (clone $plans)->insertGetId([
                        'slug' => "account-$category-$tier-$cycle",
                        'name' => $label.' '.ucfirst($tier).' - '.ucfirst($cycle),
                        'price' => $price, 'currency' => 'CAD', 'duration_days' => $cycle === 'annual' ? 365 : 30,
                        'max_users' => $tier === 'professional' ? 5 : 3, 'max_jobs' => $jobs,
                        'max_candidates' => $tier === 'professional' ? 10000 : 5000,
                        'enabled' => true, 'public' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            // Only reassign the package. Never activate, extend or reprice an existing payment.
            $target = $ids['staffing-agencies']['professional'];
            $db->table('saas_tenants as t')->leftJoin('saas_subscriptions as s', 's.tenant_id', '=', 't.id')
                ->select('t.id', 't.workspace_category', 't.package_tier', 's.plan_id', 's.expires_at', 's.id as subscription_id')
                ->chunkById(200, function ($rows) use ($db, $target, $annual) {
                    $db->table('saas_audit_logs')->insert($rows->map(function ($row) use ($target, $annual) {
                        $cycle = $annual->contains($row->plan_id) ? 'annual' : 'monthly';
                        return [
                            'tenant_id' => $row->id, 'action' => 'subscription.package_migrated',
                            'reason' => 'Existing workspace assigned Staffing Agencies Professional.',
                            'before' => json_encode($row, JSON_THROW_ON_ERROR),
                            'after' => json_encode(['workspace_category' => 'staffing-agencies', 'package_tier' => 'professional',
                                'plan_id' => $row->subscription_id ? $target[$cycle] : null, 'expires_at' => $row->expires_at], JSON_THROW_ON_ERROR),
                            'created_at' => now(), 'updated_at' => now(),
                        ];
                    })->all());
                }, 't.id', 'id');
            $db->table('saas_tenants')->update(['workspace_category' => 'staffing-agencies', 'package_tier' => 'professional']);
            $db->table('saas_subscriptions')->whereIn('plan_id', $annual)->update(['plan_id' => $target['annual']]);
            $db->table('saas_subscriptions')->where(function ($q) use ($target) {
                $q->whereNull('plan_id')->orWhere('plan_id', '!=', $target['annual']);
            })->update(['plan_id' => $target['monthly']]);
        });
    }

    public function down(): void
    {
        if (DB::getDefaultConnection() !== 'saas_tenant') {
            throw new RuntimeException('Restore the pre-migration package assignments from backup before rollback.');
        }
    }
};
