<?php

namespace App\Saas;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

class Subscription extends LandlordModel
{
    public const TRIAL_USER_LIMIT = 3;
    public const TRIAL_DAYS = 30;
    public const DASHBOARD_STATUSES = [
        'active' => 'Active subscriptions',
        'expired' => 'Expired subscriptions',
        'trialing' => 'Active trials',
    ];

    protected $table = 'saas_subscriptions';
    protected $casts = ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'seat_count' => 'integer'];

    public function plan() { return $this->belongsTo(Plan::class); }
    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeWithDashboardStatus(Builder $query, string $status, DateTimeInterface $asOf): Builder
    {
        if ($status === 'expired') {
            return $query->where(fn (Builder $subscription) => $subscription
                ->where('status', 'expired')->orWhere('expires_at', '<=', $asOf));
        }

        return $query->where('status', $status)->where(fn (Builder $subscription) => $subscription
            ->whereNull('expires_at')->orWhere('expires_at', '>', $asOf));
    }

    public function userLimit(): ?int
    {
        return $this->status === 'trialing' ? self::TRIAL_USER_LIMIT : ($this->seat_count ?? self::TRIAL_USER_LIMIT);
    }

    public function hasAccess(): bool
    {
        return in_array($this->status, ['trialing', 'active'], true)
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || ($this->expires_at !== null && !$this->expires_at->isFuture());
    }
}
