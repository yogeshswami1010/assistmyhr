<?php

namespace Tests\Unit;

use App\Services\Trustii;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrustiiTest extends TestCase
{
    public function test_invite_and_refresh_only_exchange_screening_fields(): void
    {
        $this->useWorkspace();
        $this->createChecks();
        $id = '12345678-1234-4234-8234-123456789012';
        $package = '00000000-1234-4234-8234-123456789012';
        config(['trustii.url' => 'https://example.test/hr/', 'trustii.token' => 'fake',
            'trustii.language' => 'FR', 'trustii.package' => $package]);
        Http::preventStrayRequests();
        Http::fake([
            'https://example.test/hr/inquiries/from-package' => Http::response(['id' => $id], 201),
            "https://example.test/hr/inquiries/$id" => Http::response(['id' => $id, 'status' => 'Completed']),
        ]);
        $client = new Trustii();
        $this->assertNull($client->unavailableReason($this->recruiter(true)));
        $this->assertSame($id, $client->invite('Test Candidate', 'test@example.test'));
        $this->assertSame('Completed', $client->status($id));
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer fake')
            && $request->data() === [
                'packageId' => $package, 'name' => 'Test Candidate', 'email' => 'test@example.test',
                'notificationType' => 'Email', 'language' => 'EN',
            ]);
        Http::assertSentCount(2);
    }

    public function test_feature_switch_controls_the_route(): void
    {
        $this->assertSame('Trustii Background Checks', config('tenant_features.trustii.name'));
        $route = app('router')->getRoutes()->getByName('admin.job-applications.trustii');
        $this->assertNotNull($route);
        $guard = \App\Http\Middleware\RequireTenantFeature::class;
        $this->assertContains($guard.':trustii', $route->middleware());
        $overview = app('router')->getRoutes()->getByName('admin.trustii.index');
        $this->assertContains($guard.':trustii', $overview->middleware());
        $context = $this->mock(\App\Saas\TenantContext::class);
        $context->shouldReceive('featureEnabled')->twice()->with('trustii')->andReturn(true, false);
        $request = \Illuminate\Http\Request::create('/test', 'POST');
        $this->assertTrue((new $guard)->handle($request, fn () => true, 'trustii'));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        (new $guard)->handle($request, fn () => true, 'trustii');
    }

    public function test_enabled_workspace_shows_setup_before_it_can_send(): void
    {
        $this->useWorkspace();
        config(['trustii.tenant' => null]);
        $this->assertSame('', trim($this->profile(false)));
        $html = $this->profile(true);
        $this->assertStringContainsString('Trustii background check', $html);
        $this->assertStringContainsString('set up the shared account', $html);
        $this->assertStringNotContainsString('data-action=', $html);
        $this->assertStringNotContainsString('test@example.test', $html);

        config(['trustii.tenant' => '11', 'trustii.users' => ['9']]);
        $this->assertStringContainsString('authorized Trustii recruiters', $this->profile(true));
        $this->assertStringContainsString('permission to view and edit', $this->profile(true, false));
        config(['trustii.users' => ['5']]);
        $this->assertStringContainsString('database migration', $this->profile(true));
        $this->createChecks();
        $this->assertStringContainsString('data-action="invite"', $this->profile(true));
        $this->assertStringNotContainsString('data-action=', $this->profile(true, false));
    }

    public function test_recent_checks_are_scoped_to_the_enabled_tenant_and_active_candidates(): void
    {
        $this->useWorkspace();
        $this->createChecks();
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE job_applications (id INTEGER, full_name TEXT, deleted_at TEXT)');
        foreach ([1, 2, 3] as $id) {
            \Illuminate\Support\Facades\DB::table('job_applications')->insert([
                'id' => $id, 'full_name' => 'Candidate '.$id, 'deleted_at' => $id === 3 ? now() : null,
            ]);
            \Illuminate\Support\Facades\DB::table('trustii_checks')->insert([
                'application_id' => $id, 'tenant_id' => $id === 2 ? '12' : '11',
                'package_id' => config('trustii.package'), 'requested_by' => 5,
                'inquiry_id' => (string) \Illuminate\Support\Str::uuid(), 'status' => 'Pending',
            ]);
        }

        $controller = new class extends \App\Http\Controllers\Admin\AdminTrustiiController {
            public function __construct() {}
            public function asRecruiter($user): void { $this->user = $user; }
        };
        $controller->asRecruiter($this->recruiter(true));
        $data = $controller->index(new Trustii())->getData();
        $this->assertSame([1], $data['checks']->pluck('id')->all());
        $this->assertStringContainsString('data-action="refresh"', $this->profile(true));

        $restricted = new $controller();
        $restricted->asRecruiter($this->recruiter(false));
        $this->assertArrayNotHasKey('checks', $restricted->index(new Trustii())->getData());
    }

    public function test_platform_verifies_one_account_and_keeps_the_token_private(): void
    {
        $this->useWorkspace();
        $this->createChecks();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'trustii.tenant' => '99', 'trustii.users' => ['23']]);
        $package = 'ab000000-1234-4234-8234-123456789012';
        config(['trustii.url' => 'https://sandbox.trustii.co/hr/']);
        $input = [
            'trustii_token' => 'private-test-token',
            'trustii_package' => $package,
        ];
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.trustii.co/hr/packages' => Http::response([['id' => $package]]),
            'https://sandbox.trustii.co/hr/inquiries/from-package' => Http::response(['id' => (string) \Illuminate\Support\Str::uuid()], 201),
        ]);

        $controller = new \App\Http\Controllers\Saas\PlatformController();
        $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', $input));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer private-test-token'));
        $raw = \App\Saas\PlatformSetting::valueFor(\App\Services\TrustiiAccount::KEY);
        $this->assertStringNotContainsString('private-test-token', $raw);
        $this->assertStringNotContainsString('private-test-token', \App\Saas\AuditLog::first()->toJson());
        $this->assertArrayNotHasKey('token', \App\Services\TrustiiAccount::metadata());

        // Existing encrypted accounts may still contain a previously selected language.
        $previous = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($raw), true);
        $previous['language'] = 'FR';
        $raw = \Illuminate\Support\Facades\Crypt::encryptString(json_encode($previous));
        \App\Saas\PlatformSetting::where('key', \App\Services\TrustiiAccount::KEY)->update(['value' => $raw]);

        $client = new Trustii();
        $this->assertNull($client->unavailableReason($this->recruiter(true)));
        $this->assertSame(11, $client->tenantId());
        $this->assertSame($package, $client->packageId());
        $client->invite('Test', 'test@example.test');
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['packageId'] === $package && $request['language'] === 'EN'
            && $request->hasHeader('Authorization', 'Bearer private-test-token'));

        app(\App\Saas\TenantContext::class)->current()->id = 12;
        $other = new Trustii();
        $this->assertNull($other->unavailableReason($this->recruiter(true)));
        $this->assertSame(12, $other->tenantId());
        $this->assertSame($package, $other->packageId());
        $this->assertNotNull($other->unavailableReason($this->recruiter(false)));

        config(['trustii.url' => null]);
        $input['trustii_token'] = '';
        $this->assertSame($package, \App\Services\TrustiiAccount::verify($input)->package);
        $input['trustii_package'] = (string) \Illuminate\Support\Str::uuid();
        try {
            $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', $input));
            $this->fail('Unavailable package accepted');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('trustii_package', $e->errors());
            $this->assertSame($raw, \App\Saas\PlatformSetting::valueFor(\App\Services\TrustiiAccount::KEY));
        }
    }

    public function test_first_setup_cannot_use_an_endpoint_submitted_by_the_browser(): void
    {
        $this->useWorkspace();
        config(['trustii.url' => null]);
        Http::fake();
        try {
            \App\Services\TrustiiAccount::verify([
                'trustii_url' => 'https://other.trustii.co/hr',
                'trustii_token' => 'test-token',
                'trustii_package' => config('trustii.package'),
            ]);
            $this->fail('Expected missing server configuration to stop verification.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('trustii', $e->errors());
            Http::assertNothingSent();
        }
    }

    private function useWorkspace(): void
    {
        config([
            'database.default' => 'trustii_test',
            'database.connections.trustii_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'trustii.tenant' => '11', 'trustii.users' => ['5'], 'trustii.token' => 'fake',
            'trustii.package' => '00000000-1234-4234-8234-123456789012',
            'trustii.url' => 'https://example.test/hr',
        ]);
        config(['database.connections.saas_landlord' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        \Illuminate\Support\Facades\DB::purge('saas_landlord');
        $db = \Illuminate\Support\Facades\DB::connection('saas_landlord');
        $db->statement('CREATE TABLE saas_platform_settings (id INTEGER PRIMARY KEY, key TEXT UNIQUE, value TEXT, created_at TEXT, updated_at TEXT)');
        $db->statement('CREATE TABLE saas_audit_logs (id INTEGER PRIMARY KEY, admin_id INTEGER, action TEXT, reason TEXT, "after" TEXT, created_at TEXT, updated_at TEXT)');
        $tenant = new \App\Saas\Tenant();
        $tenant->id = 11;
        $tenant->slug = 'test';
        $this->mock(\App\Saas\TenantContext::class)->shouldReceive('current')->andReturn($tenant);
    }

    private function createChecks(): void
    {
        (require database_path('migrations/2026_12_16_000001_create_trustii_checks_table.php'))->up();
    }

    private function recruiter(bool $edit)
    {
        $user = \Mockery::mock(\App\User::class)->makePartial();
        $user->id = 5;
        $user->shouldReceive('cans')->with('view_job_applications')->andReturn(true);
        $user->shouldReceive('cans')->with('edit_job_applications')->andReturn($edit);
        return $user;
    }

    private function profile(bool $enabled, bool $edit = true): string
    {
        $application = new \App\JobApplication();
        $application->id = 1;
        $application->email = 'test@example.test';
        return view('admin.job-applications.partials.trustii', [
            'application' => $application, 'user' => $this->recruiter($edit),
            'tenantFeatures' => ['trustii' => $enabled],
        ])->render();
    }
}
