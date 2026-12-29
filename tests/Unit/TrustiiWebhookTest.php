<?php

namespace Tests\Unit;

use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Services\Trustii;
use App\Services\TrustiiAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrustiiWebhookTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789012';
    private const OTHER = '12345678-1234-4234-8234-123456789013';
    private const API = 'https://example.test/hr';
    private const EVENT = ['type' => 'InquirySubjectStatusChanged', 'inquiryId' => self::ID];

    protected function setUp(): void
    {
        parent::setUp();
        $sqlite = ['driver' => 'sqlite', 'database' => ':memory:'];
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'saas.enabled' => true, 'trustii.url' => self::API,
            'database.default' => 'hook_test',
            'database.connections.hook_test' => $sqlite,
            'database.connections.saas_landlord' => $sqlite,
            'session.driver' => 'array', 'cache.default' => 'array',
        ]);
        DB::purge('saas_landlord');
        $db = DB::connection('saas_landlord');
        $db->statement('CREATE TABLE saas_tenants (id INTEGER PRIMARY KEY, status TEXT)');
        $db->statement('CREATE TABLE tenant_features (tenant_id INTEGER, feature_key TEXT, is_enabled INTEGER)');
        $db->statement('CREATE TABLE saas_subscriptions (tenant_id INTEGER, status TEXT, expires_at TEXT)');
        $db->statement('CREATE TABLE saas_platform_settings (id INTEGER PRIMARY KEY, key TEXT UNIQUE, value TEXT, created_at TEXT, updated_at TEXT)');
        (require database_path('migrations/2026_12_30_000001_create_saas_trustii_inquiries.php'))->up();
        (require database_path('migrations/2026_12_16_000001_create_trustii_checks_table.php'))->up();
        foreach ([11, 12] as $tenantId) {
            $db->table('saas_tenants')->insert(['id' => $tenantId, 'status' => 'active']);
            $db->table('tenant_features')->insert(['tenant_id' => $tenantId, 'feature_key' => 'trustii', 'is_enabled' => true]);
            $db->table('saas_subscriptions')->insert(['tenant_id' => $tenantId, 'status' => 'active']);
            DB::table('trustii_checks')->insert([
                'application_id' => 1, 'tenant_id' => $tenantId, 'package_id' => self::OTHER,
                'requested_by' => 5, 'inquiry_id' => self::ID, 'status' => 'Pending',
            ]);
        }

        $context = $this->mock(TenantContext::class);
        $context->shouldReceive('reset')->zeroOrMoreTimes();
        $context->shouldReceive('current')->andReturn(Tenant::find(11));
        $context->shouldReceive('activate')->with(\Mockery::on(fn ($tenant) => $tenant->id === 11));
        Http::preventStrayRequests();
        Http::fake([
            self::API.'/packages' => Http::response([['id' => self::OTHER]]),
            self::API.'/inquiries/'.self::ID => Http::sequence()
                ->push(['id' => self::ID, 'status' => 'Submitted'])
                ->push(['id' => self::ID, 'status' => 'Submitted'])
                ->push(['id' => self::ID, 'status' => 'Completed']),
        ]);
        TrustiiAccount::verify(['trustii_token' => 'test-token'])->save();
        (new Trustii())->trackInquiry(self::ID);
        (new Trustii())->trackInquiry(self::ID);
    }

    public function test_real_invitation_and_manual_refresh_register_the_inquiry_for_callbacks(): void
    {
        DB::statement('CREATE TABLE job_applications (id INTEGER, full_name TEXT, email TEXT, deleted_at TEXT)');
        DB::table('job_applications')->insert(['id' => 2, 'full_name' => 'Test', 'email' => 'test@example.test']);
        Http::fake([
            self::API.'/inquiries/from-package' => Http::response(['id' => self::OTHER], 201),
            self::API.'/inquiries/'.self::OTHER => Http::response(['id' => self::OTHER, 'status' => 'InProgress']),
        ]);
        $user = \Mockery::mock(\App\User::class)->makePartial();
        $user->id = 5;
        $user->shouldReceive('cans')->andReturn(true);
        $controller = new class($user) extends \App\Http\Controllers\Admin\AdminTrustiiController {
            public function __construct($user) { $this->user = $user; }
        };
        $run = fn ($action) => $controller->check(\Illuminate\Http\Request::create('/check', 'POST',
            ['action' => $action, 'email' => 'test@example.test']), 2, new Trustii());
        $routing = DB::connection('saas_landlord')->table('saas_trustii_inquiries')->where('inquiry_id', self::OTHER);
        $this->assertSame('Pending', $run('invite')->getData()->status);
        $this->assertSame(11, (clone $routing)->value('tenant_id'));
        (clone $routing)->delete();
        $this->assertSame('InProgress', $run('refresh')->getData()->status);
        $this->assertSame(11, (clone $routing)->value('tenant_id'));
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->url() === self::API.'/inquiries/from-package');
        Http::assertSent(fn ($request) => $request->method() === 'GET' && $request->url() === self::API.'/inquiries/'.self::OTHER);
    }

    public function test_public_route_refreshes_only_the_recorded_tenant_from_the_authenticated_api(): void
    {
        $this->assertSame('/trustii-webhook', route('trustii.webhook', [], false));
        $event = self::EVENT + ['newStatus' => 'Completed', 'tenant_id' => 12];
        $this->postJson('/trustii-webhook?workspace=other', $event)->assertOk();
        $this->assertSame('Submitted', DB::table('trustii_checks')->where('tenant_id', 11)->value('status'));
        Http::assertSent(fn ($request) => $request->url() === self::API.'/inquiries/'.self::ID
            && $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer test-token'));

        DB::table('trustii_checks')->where('tenant_id', 11)->update(['updated_at' => '2026-01-01 00:00:00']);
        $this->postJson('/trustii-webhook', $event)->assertOk();
        $this->assertSame('2026-01-01 00:00:00', DB::table('trustii_checks')->where('tenant_id', 11)->value('updated_at'));
        $this->postJson('/trustii-webhook', self::EVENT)->assertOk();
        $this->postJson('/trustii-webhook', self::EVENT)->assertOk();
        $this->assertSame('Completed', DB::table('trustii_checks')->where('tenant_id', 11)->value('status'));
        $this->assertSame('Pending', DB::table('trustii_checks')->where('tenant_id', 12)->value('status'));
        Http::assertSentCount(4);
    }

    public function test_unrelated_invalid_or_disabled_deliveries_cannot_trigger_provider_calls(): void
    {
        $this->postJson('/trustii-webhook', ['type' => 'InquiryCreated', 'inquiryId' => self::ID])->assertOk();
        $this->postJson('/trustii-webhook', ['inquiryId' => 'bad'] + self::EVENT)->assertStatus(400);
        $this->postJson('/trustii-webhook', ['inquiryId' => self::OTHER] + self::EVENT)->assertOk();
        $db = DB::connection('saas_landlord');
        $db->table('tenant_features')->where('tenant_id', 11)->update(['is_enabled' => false]);
        $this->postJson('/trustii-webhook', self::EVENT)->assertOk();
        $db->table('tenant_features')->where('tenant_id', 11)->update(['is_enabled' => true]);
        $db->table('saas_subscriptions')->where('tenant_id', 11)->update(['status' => 'expired']);
        $this->postJson('/trustii-webhook', self::EVENT)->assertOk();
        Http::assertSentCount(1);
        $this->assertSame(2, DB::table('trustii_checks')->where('status', 'Pending')->count());
    }

    public function test_mismatched_provider_response_and_failed_lookup_leave_status_unchanged(): void
    {
        DB::connection('saas_landlord')->table('saas_trustii_inquiries')->update(['inquiry_id' => self::OTHER]);
        DB::table('trustii_checks')->where('tenant_id', 11)->update(['inquiry_id' => self::OTHER]);
        Http::fake([self::API.'/inquiries/'.self::OTHER => Http::sequence()
            ->push(['id' => self::ID, 'status' => 'Completed'])->push([], 502)]);
        $event = ['inquiryId' => self::OTHER] + self::EVENT;
        $this->postJson('/trustii-webhook', $event)->assertStatus(503);
        $this->postJson('/trustii-webhook', $event)->assertStatus(503);
        $this->assertSame(2, DB::table('trustii_checks')->where('status', 'Pending')->count());
    }
}
