<?php

namespace Tests\Unit;

use App\Services\Trustii;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrustiiTest extends TestCase
{
    public function test_invite_and_refresh_only_exchange_screening_fields(): void
    {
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
        $this->assertSame($id, $client->invite('Test Candidate', 'test@example.test'));
        $this->assertSame('Completed', $client->status($id));
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer fake')
            && $request->data() === [
                'packageId' => $package, 'name' => 'Test Candidate', 'email' => 'test@example.test',
                'notificationType' => 'Email', 'language' => 'FR',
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
        $this->assertStringContainsString('connect this workspace', $html);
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

    private function useWorkspace(): void
    {
        config([
            'database.default' => 'trustii_test',
            'database.connections.trustii_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'trustii.tenant' => '11', 'trustii.users' => ['5'], 'trustii.token' => 'fake',
            'trustii.package' => '00000000-1234-4234-8234-123456789012',
            'trustii.url' => 'https://example.test/hr', 'trustii.language' => 'EN',
        ]);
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
