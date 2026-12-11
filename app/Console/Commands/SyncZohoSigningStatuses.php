<?php

namespace App\Console\Commands;

use App\CandidateSigningDocument;
use App\Onboard;
use App\Saas\TenantContext;
use App\Services\ZohoSign;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncZohoSigningStatuses extends Command
{
    protected $signature = 'zoho-sign:sync-statuses';
    protected $description = 'Refresh pending Zoho Sign documents and offers';

    public function handle(ZohoSign $zoho, TenantContext $context): int
    {
        if (!$zoho->enabled() || (config('saas.enabled') && !$context->featureEnabled('document_sign'))) {
            return self::SUCCESS;
        }

        $documents = CandidateSigningDocument::whereNotNull('zoho_sign_request_id')
            ->whereNotIn('zoho_sign_status', ['completed', 'declined', 'rejected', 'expired', 'recalled']);
        $offers = Onboard::whereNotNull('zoho_sign_request_id')->where('hired_status', 'offered');

        $failed = false;
        foreach (['documents' => $documents, 'offers' => $offers] as $type => $query) {
            $key = 'zoho-sign.sync-cursor.'.$type.':'.($context->current()?->id ?? 'standalone');
            $cursor = (int) Cache::get($key, 0);
            $batch = $query->where('id', '>', $cursor)->orderBy('id')->limit(5)->get();
            foreach ($batch as $record) {
                try {
                    $status = $zoho->status($record);
                    if ($record instanceof CandidateSigningDocument) {
                        $record->applyStatus($status);
                    } else {
                        $zoho->applyStatus($record, $status);
                    }
                } catch (\Throwable $exception) {
                    report($exception);
                    $failed = true;
                    break;
                } finally {
                    Cache::put($key, $record->id, now()->addDay());
                }
            }
            if ($batch->isEmpty()) {
                Cache::forget($key);
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
