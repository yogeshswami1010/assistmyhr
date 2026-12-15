<?php

namespace App\Saas;

use Illuminate\Database\Eloquent\Builder;

class Tenant extends LandlordModel
{
    public const WORKSPACE_CATEGORIES = [
        'staffing-agencies' => 'Staffing Agencies',
        'corporate-hr' => 'Corporate HR',
    ];
    public const DEFAULT_PACKAGE = 'professional';

    protected $table = 'saas_tenants';
    protected $hidden = ['database_name', 'google_subject'];

    public function platformReplyAddress(): ?string
    {
        $domain = strtolower(trim((string) config('mail.platform_reply_domain')));
        if (!$this->id || $domain === '') {
            return null;
        }

        if ($domain === 'assistmyhr.com') {
            $localPart = PlatformSetting::valueFor('smtp_reply_local_part.'.$this->id);
            $address = $localPart ? $localPart.'@'.$domain : null;

            return $address && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
        }


        $slug = trim(substr(preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $this->slug)), 0, 40), '-');
        $suffix = str_pad(base_convert((string) $this->id, 10, 36), 6, '0', STR_PAD_LEFT);
        $address = ($slug ?: 'workspace').'-'.$suffix.'@'.$domain;

        return filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }


    public static function normalizeWorkspaceCategory(mixed $category): ?string
    {
        return is_string($category) && isset(self::WORKSPACE_CATEGORIES[$category]) ? $category : null;
    }

    public function scopeWithEnabledFeature(Builder $query, string $feature): Builder
    {
        return $query->whereExists(function ($features) use ($feature) {
            $features->selectRaw('1')
                ->from('tenant_features')
                ->whereColumn('tenant_features.tenant_id', 'saas_tenants.id')
                ->where('tenant_features.feature_key', $feature)
                ->where('tenant_features.is_enabled', true);
        });
    }

    public function linkGoogleSubject(string $subject): bool
    {
        try {
            $this->newQuery()->whereKey($this->id)->whereNull('google_subject')->update(['google_subject' => $subject]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return false;
        }

        return $this->refresh()->google_subject === $subject;
    }

    public function subscription() { return $this->hasOne(Subscription::class, 'tenant_id'); }
    public function auditLogs() { return $this->hasMany(AuditLog::class, 'tenant_id')->latest('id'); }
    public function hasAccess(): bool
    {
        return $this->status === 'active' && $this->subscription?->hasAccess() === true;
    }
}
