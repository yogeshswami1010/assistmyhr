<?php

namespace App\Http\Controllers;

use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Services\TrustiiAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TrustiiWebhookController
{
    public function __invoke(Request $request, TenantContext $context): JsonResponse
    {
        abort_unless(config('saas.enabled'), 404);
        abort_unless($request->isJson(), 415);
        abort_if(strlen($request->getContent()) > 65536, 413);

        // The public request is only a refresh signal. Never trust its status, tenant or URLs.
        $event = $request->json()->all();
        $received = response()->json(['received' => true]);
        if (!in_array($event['type'] ?? null, ['InquirySubjectStatusChanged', 'InquirySubjectUpdated'], true)) {
            return $received;
        }
        if (!Str::isUuid($event['inquiryId'] ?? null)) {
            return response()->json(['received' => false], 400);
        }

        $id = strtolower($event['inquiryId']);
        $tenantId = DB::connection('saas_landlord')->table('saas_trustii_inquiries')
            ->where('inquiry_id', $id)->value('tenant_id');
        if (!$tenantId) {
            return $received;
        }

        $tenant = Tenant::withEnabledFeature('trustii')->find($tenantId);
        if (!$tenant?->hasAccess()) {
            return $received;
        }

        $account = TrustiiAccount::shared();
        if (!$account && (string) $tenantId === (string) config('trustii.tenant')) {
            $account = TrustiiAccount::legacy();
        }
        if (!$account) {
            return $received;
        }

        try {
            $context->activate($tenant);
            $checks = DB::table('trustii_checks')
                ->where('tenant_id', $tenant->id)->where('inquiry_id', $id);
            $check = (clone $checks)->first(['id', 'status']);
            if (!$check || in_array($check->status, ['Completed', 'Cancelled'], true)) {
                return $received;
            }

            try {
                $status = $account->status($id);
            } catch (ConnectionException|\RuntimeException $e) {
                return response()->json(['received' => false], 503);
            }

            // A simultaneous manual refresh or another delivery may have finished first.
            if ($status !== $check->status && !$checks->where('id', $check->id)
                ->where('status', $check->status)->update(['status' => $status, 'updated_at' => now()])) {
                return response()->json(['received' => false], 503);
            }

            return $received;
        } finally {
            $context->reset();
        }
    }
}
