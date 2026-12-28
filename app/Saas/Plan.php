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

    public function scopeForWorkspace($query, Tenant $tenant)
    {
        $category = $tenant->workspace_category ?: 'staffing-agencies';
        return $query->where(fn ($q) => $q->where('slug', 'like', "account-$category-%")
            ->orWhere('slug', 'not like', 'account-%'));
    }

    public function checkoutSeats(int $requested, int $users): int
    {
        $seats = $this->package() ? (int) $this->max_users : $requested;
        if ($seats < max(1, $users)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['seat_count' => 'This plan does not include enough users for your workspace. Contact support.']);
        }
        return $seats;
    }

    public function durationDays(): int
    {
        return $this->duration_days ?? 30;
    }
}
