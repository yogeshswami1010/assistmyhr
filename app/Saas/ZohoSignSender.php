<?php

namespace App\Saas;

use Illuminate\Support\Facades\Schema;

class ZohoSignSender extends LandlordModel
{
    protected $table = 'saas_zoho_sign_senders';
    protected $hidden = ['credentials'];
    protected $casts = ['credentials' => 'encrypted:array'];

    public static function forTenant(int $tenantId): ?self
    {
        if (!Schema::connection('saas_landlord')->hasTable('saas_zoho_sign_senders')) {
            return null;
        }

        return static::where('tenant_id', $tenantId)->first();
    }
}
