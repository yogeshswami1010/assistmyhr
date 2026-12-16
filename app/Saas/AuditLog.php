<?php

namespace App\Saas;

class AuditLog extends LandlordModel
{
    protected $table = 'saas_audit_logs';
    protected $casts = ['before' => 'array', 'after' => 'array'];
    public function admin() { return $this->belongsTo(PlatformAdmin::class, 'admin_id'); }
    public function tenant() { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function getActionLabelAttribute(): string
    {
        return [
            'tenant.created' => 'Client account created',
            'support.access_started' => 'Administrator accessed client account',
            'support.access_ended' => 'Administrator exited client account',
            'tenant.provisioning_failed' => 'Client account setup failed',
            'tenant.deleted' => 'Client account deleted',
            'tenant.status_changed' => 'Client access updated',
            'tenant.signing_credits_updated' => 'Signing envelope allowance updated',
            'tenant.features_updated' => 'Client feature permissions updated',
            'owner.email_verified_by_admin' => 'Email verified by administrator',
            'subscription.change_requested' => 'Plan or renewal requested',
            'subscription.extended' => 'Subscription extended',
            'subscription.plan_changed' => 'Subscription plan changed',
            'plan.saved' => 'Plan saved',
            'plan.deleted' => 'Plan deleted',
            'admin.profile_updated' => 'Administrator profile updated',
            'admin.password_changed' => 'Administrator password changed',
            'admin.created' => 'Super administrator added',
            'admin.signed_in' => 'Super administrator signed in',
            'admin.signed_out' => 'Super administrator signed out',
            'platform.settings_changed' => 'Platform settings updated',
            'trustii.provider_updated' => 'Shared Trustii account updated',
            'telephony.provider_updated' => 'Calling and SMS provider updated',
            'telephony.client_updated' => 'Client calling and SMS settings updated',
            'email.microsoft_app_updated' => 'Client Outlook app settings updated',
        ][$this->action] ?? ucfirst(str_replace(['.', '_'], ' ', $this->action ?? 'Activity recorded'));
    }
}
