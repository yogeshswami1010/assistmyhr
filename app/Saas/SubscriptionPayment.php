<?php

namespace App\Saas;

class SubscriptionPayment extends LandlordModel
{
    protected $table = 'saas_subscription_payments';

    protected $hidden = ['checkout_token'];

    protected $casts = [
        'amount_cents' => 'integer',
        'seat_count' => 'integer',
        'duration_days' => 'integer',
        'checkout_token' => 'encrypted',
        'checkout_expires_at' => 'datetime',
        'applied_at' => 'datetime',
    ];
}
