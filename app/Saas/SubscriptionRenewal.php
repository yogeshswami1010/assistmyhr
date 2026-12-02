<?php

namespace App\Saas;

class SubscriptionRenewal extends LandlordModel
{
    protected $table = 'saas_subscription_renewals';
    protected $hidden = ['card_token'];
    protected $casts = ['card_token' => 'encrypted', 'attempted_expiry' => 'datetime'];

    public function consentPayment()
    {
        return $this->belongsTo(SubscriptionPayment::class, 'consent_payment_id');
    }
}
