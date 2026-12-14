<?php

namespace App\Services;

use App\Saas\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ZohoSignCredits
{
    public function available(): bool
    {
        return Schema::connection('saas_landlord')->hasTable('saas_sign_credit_usage');
    }

    public function summary(int $tenantId): ?array
    {
        if (! $this->available()) {
            return null;
        }

        $db = DB::connection('saas_landlord');
        $capacity = $db->table('saas_sign_credit_pool')->where('id', 1)->value('capacity');
        $allocations = $db->table('saas_sign_credit_allocations');
        $allocated = (int) (clone $allocations)->where('tenant_id', $tenantId)->value('capacity');
        $usage = $db->table('saas_sign_credit_usage');
        $workspaceUsage = (clone $usage)->where('tenant_id', $tenantId);
        $used = (clone $workspaceUsage)->whereNotNull('sent_at')->count();
        $reserved = $workspaceUsage->whereNull('sent_at')->count();
        $poolUsed = (clone $usage)->whereNotNull('sent_at')->count();
        $poolReserved = $usage->whereNull('sent_at')->count();

        return [
            'capacity' => $capacity,
            'unallocated' => $capacity === null ? null : $capacity - $this->committedCapacity($tenantId) - $allocated,
            'poolUsed' => $poolUsed,
            'poolReserved' => $poolReserved,
            'poolRemaining' => $capacity === null ? null : $capacity - $poolUsed - $poolReserved,
            'allocated' => $allocated,
            'used' => $used,
            'reserved' => $reserved,
            'remaining' => $allocated - $used - $reserved,
        ];
    }

    public function configure(int $tenantId, int $capacity, int $allocation): array
    {
        $db = DB::connection('saas_landlord');
        return $db->transaction(function () use ($db, $tenantId, $capacity, $allocation) {
            $pool = $db->table('saas_sign_credit_pool')->where('id', 1);
            $pool->lockForUpdate()->first();
            $before = $this->summary($tenantId);
            $usedOrReserved = $db->table('saas_sign_credit_usage')->where('tenant_id', $tenantId)->count();
            if ($allocation < $usedOrReserved) {
                throw ValidationException::withMessages(['allocation' => 'The allocation must cover envelopes already sent or reserved.']);
            }
            if ($capacity < $this->committedCapacity($tenantId) + $allocation) {
                throw ValidationException::withMessages(['capacity' => 'The shared allowance must cover all client allocations and prior usage.']);
            }

            $pool->update(['capacity' => $capacity]);
            $db->table('saas_sign_credit_allocations')->upsert(
                ['tenant_id' => $tenantId, 'capacity' => $allocation],
                ['tenant_id'],
                ['capacity'],
            );

            return [$before, $this->summary($tenantId)];
        });
    }

    public function reserve(string $requestId): void
    {
        $tenantId = $this->billableTenant();
        if ($tenantId === null) {
            return;
        }

        $db = DB::connection('saas_landlord');
        $db->transaction(function () use ($db, $tenantId, $requestId) {
            $pool = $db->table('saas_sign_credit_pool')->where('id', 1)->lockForUpdate()->first();
            if ($pool->capacity === null) {
                return;
            }

            $usage = $db->table('saas_sign_credit_usage');
            if ((clone $usage)->where('request_id', $requestId)->where('tenant_id', $tenantId)->exists()) {
                return;
            }

            $allocation = (int) $db->table('saas_sign_credit_allocations')->where('tenant_id', $tenantId)->value('capacity');
            if ($usage->where('tenant_id', $tenantId)->count() >= $allocation) {
                throw new ZohoSignException('This workspace has no signing envelopes available. Ask your super admin to increase its allocation.');
            }

            $db->table('saas_sign_credit_usage')->insert(['request_id' => $requestId, 'tenant_id' => $tenantId]);
        });
    }

    public function markSent(string $requestId, string $status): void
    {
        if (! in_array($status, [
            'inprogress', 'viewed', 'completed', 'declined', 'rejected', 'expired', 'recalled',
        ], true)) {
            return;
        }
        $tenantId = $this->billableTenant();
        if ($tenantId !== null) {
            DB::connection('saas_landlord')->table('saas_sign_credit_usage')
                ->where('request_id', $requestId)->where('tenant_id', $tenantId)
                ->whereNull('sent_at')->update(['sent_at' => now()]);
        }
    }

    private function billableTenant(): ?int
    {
        if (! config('saas.enabled') || config('zoho-sign.testing') || ! $this->available()) {
            return null;
        }

        return app(TenantContext::class)->current()?->id;
    }

    private function committedCapacity(int $exceptTenant): int
    {
        $db = DB::connection('saas_landlord');
        $allocations = $db->table('saas_sign_credit_allocations');
        $otherAllocations = (clone $allocations)->where('tenant_id', '!=', $exceptTenant)->sum('capacity');
        $orphanedUsage = $db->table('saas_sign_credit_usage')
            ->where('tenant_id', '!=', $exceptTenant)
            ->whereNotIn('tenant_id', $allocations->select('tenant_id'))->count();

        return (int) $otherAllocations + $orphanedUsage;
    }
}