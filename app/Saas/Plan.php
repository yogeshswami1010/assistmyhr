<?php

namespace App\Saas;

class Plan extends LandlordModel
{
    protected $table = 'saas_plans';
    protected $casts = ['enabled' => 'boolean', 'public' => 'boolean', 'duration_days' => 'integer'];

    public function package(): ?array
    {
        if (!preg_match('/^account-(staffing-agencies|corporate-hr)-(standard|professional)-(monthly|annual)$/D', $this->slug ?? '', $parts)) {
            return null;
        }
        return ['workspace_category' => $parts[1], 'package_tier' => $parts[2]];
    }

    public function scopeClientOffers($query)
    {
        return $query->where('enabled', true)->where('public', true)->whereIn('slug', [
            'account-staffing-agencies-standard-monthly',
            'account-staffing-agencies-professional-monthly',
            'account-staffing-agencies-standard-annual',
            'account-staffing-agencies-professional-annual',
        ]);
    }

    public function checkoutSeats(int $requested): int
    {
        return $this->package() ? (int) $this->max_users : $requested;
    }

    public function durationDays(): int
    {
        return $this->duration_days ?? 30;
    }
}
