<?php

namespace App\Services;

use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TeamConversationAlert
{
    public function dispatch(int $applicationId, string $tab, string $subject, ?string $sender = null): void
    {
        $tenantId = app(TenantContext::class)->current()?->id;
        $deliver = function () use ($applicationId, $tab, $subject, $sender, $tenantId) {
            $context = app(TenantContext::class);
            $restoreTenant = $tenantId !== null && $context->current() === null;
            try {
                if ($restoreTenant) $context->activate(Tenant::findOrFail($tenantId));
                if ($tenantId !== $context->current()?->id) return;
                $this->send($applicationId, $tab, $subject, $sender);
            } catch (\Throwable $error) {
                report($error);
            } finally {
                if ($restoreTenant) $context->reset();
            }
        };

        if (app()->runningInConsole()) $deliver();
        else app()->terminating($deliver);
    }

    public function send(int $applicationId, string $tab, string $subject, ?string $sender = null): int
    {
        if (config('saas.enabled') && !app(TenantContext::class)->current()) {
            throw new \RuntimeException('An ATS workspace is required to send conversation alerts.');
        }
        $settings = config('mail.ai_search_smtp');
        $mailer = $settings ? Mail::build($settings) : Mail::mailer();
        if ($settings && !empty($settings['from']['address'])) $mailer->alwaysFrom($settings['from']['address'], $settings['from']['name'] ?? null);
        $url = tenant_route('admin.job-applications.table', ['open' => $applicationId, 'tab' => $tab]);
        $sent = 0;
        $addresses = [];
        $sender = strtolower(trim((string) $sender));

        foreach (User::query()->select('id', 'email')->lazyById() as $user) {
            $address = strtolower(trim((string) $user->email));
            if (!filter_var($address, FILTER_VALIDATE_EMAIL) || $address === $sender || isset($addresses[$address])) continue;
            $addresses[$address] = true;
            try {
                $mailer->raw($subject."\n\nOpen the conversation in the ATS:\n".$url, fn ($mail) => $mail->to($address)->subject($subject));
                $sent++;
            } catch (\Throwable $error) {
                Log::warning('ATS conversation alert delivery failed.', ['user_id' => $user->id, 'application_id' => $applicationId, 'exception' => $error::class]);
            }
        }

        if ($addresses && $sent === 0) throw new \RuntimeException('No ATS conversation alerts could be sent.');

        return $sent;
    }
}
