<?php

namespace App\Saas;

class SubscriptionPayment extends LandlordModel
{
    protected $table = 'saas_subscription_payments';

    protected $hidden = ['checkout_token', 'renewal_consent_ip'];

    protected $casts = [
        'amount_cents' => 'integer',
        'seat_count' => 'integer',
        'duration_days' => 'integer',
        'checkout_token' => 'encrypted',
        'renewal_consent_ip' => 'encrypted',
        'automatic_renewal' => 'boolean',
        'checkout_expires_at' => 'datetime',
        'applied_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
