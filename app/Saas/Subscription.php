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

    protected static function booted(): void
    {
        static::saved(function (self $subscription) {
            if ($subscription->wasChanged('plan_id') || $subscription->wasRecentlyCreated) {
                $package = Plan::find($subscription->plan_id)?->package();
                if ($package) {
                    Tenant::whereKey($subscription->tenant_id)->update($package);
                }
            }
        });
    }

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
        if ($this->status === 'trialing') {
            return self::TRIAL_USER_LIMIT;
        }
        $approved = $this->seat_count ?? self::TRIAL_USER_LIMIT;
        return $this->plan?->package() ? max($approved, (int) $this->plan->max_users) : $approved;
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
