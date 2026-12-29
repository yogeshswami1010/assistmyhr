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
        $input['trustii_choice'] = (string) \Illuminate\Support\Str::uuid();
        try {
            $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', $input));
            $this->fail('Unavailable package accepted');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('trustii', $e->errors());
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
            ]);
            $this->fail('Expected missing server configuration to stop verification.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('trustii', $e->errors());
            Http::assertNothingSent();
        }
    }

    public function test_masked_tokens_are_rejected_without_contacting_trustii(): void
    {
        $this->useWorkspace();
        Http::fake();
        try {
            \App\Services\TrustiiAccount::verify(['trustii_token' => 'verif_demo_example*****']);
            $this->fail('Masked token accepted');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('trustii_token', $e->errors());
            Http::assertNothingSent();
        }
    }

    public function test_demo_token_alone_discovers_the_package_on_the_sandbox(): void
    {
        $this->useWorkspace();
        config(['trustii.url' => 'https://api.trustii.co/hr/v1', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $package = (string) \Illuminate\Support\Str::uuid();
        Http::preventStrayRequests();
        Http::fake(['https://api.trustii.co/demo/hr/v1/packages' => Http::response([['id' => $package, 'name' => 'Canada']])]);
        $controller = new \App\Http\Controllers\Saas\PlatformController();
        $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', ['trustii_token' => 'verif_demo_fake']));
        $this->assertSame(['package' => $package, 'name' => 'Canada'], \App\Services\TrustiiAccount::metadata());
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer verif_demo_fake'));
    }

    public function test_package_choice_is_verified_before_saving_and_retained_on_reverification(): void
    {
        $this->useWorkspace();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $first = (string) \Illuminate\Support\Str::uuid();
        $second = (string) \Illuminate\Support\Str::uuid();
        $packages = [['id' => $first, 'name' => 'Basic'], ['id' => $second, 'name' => 'Extended']];
        Http::preventStrayRequests();
        Http::fake(['https://example.test/hr/packages' => Http::response($packages)]);
        $controller = new \App\Http\Controllers\Saas\PlatformController();
        $submit = fn ($data) => $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', $data));
        $submit(['trustii_token' => 'test-secret']);
        $this->assertNull(\App\Services\TrustiiAccount::shared());
        $this->assertSame([$first => 'Basic', $second => 'Extended'], session('trustii_pending.packages'));
        $this->assertStringNotContainsString('test-secret', json_encode(session('trustii_pending')));
        $this->assertSame(0, \App\Saas\AuditLog::count());
        $submit(['trustii_choice' => $second]);
        $this->assertSame($second, \App\Services\TrustiiAccount::shared()->package);
        $this->assertNull(session('trustii_pending'));
        $submit(['trustii_token' => '']);
        $this->assertSame($second, \App\Services\TrustiiAccount::shared()->package);
        Http::assertSentCount(3);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET' || !$request->hasHeader('Authorization', 'Bearer test-secret'));
    }

    public function test_failed_discovery_and_removed_packages_do_not_replace_the_saved_account(): void
    {
        $this->useWorkspace();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $id = (string) \Illuminate\Support\Str::uuid();
        $replacement = (string) \Illuminate\Support\Str::uuid();
        Http::preventStrayRequests();
        Http::fake(['https://example.test/hr/packages' => Http::sequence()
            ->push([['id' => $id, 'name' => 'Original']])
            ->push([], 401)->push([])->push([['id' => $id], ['id' => 'invalid']])
            ->push([['id' => $replacement, 'name' => 'Changed']])
            ->push([['id' => $id, 'name' => 'Original']])]);
        $controller = new \App\Http\Controllers\Saas\PlatformController();
        $submit = fn ($data) => $controller->saveTrustii(\Illuminate\Http\Request::create('/settings/trustii', 'POST', $data));
        $submit(['trustii_token' => 'test-original']);
        foreach (['unauthorized', 'empty', 'malformed'] as $token) {
            try {
                $submit(['trustii_token' => $token]);
                $this->fail('Invalid response accepted');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertSame($id, \App\Services\TrustiiAccount::shared()->package);
            }
        }
        $submit(['trustii_token' => 'changed']);
        $this->assertSame([$replacement => 'Changed'], session('trustii_pending.packages'));
        try {
            $submit(['trustii_choice' => $replacement]);
            $this->fail('Stale choice accepted');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertSame($id, \App\Services\TrustiiAccount::shared()->package);
            $this->assertSame(1, \App\Saas\AuditLog::count());
        }
    }

    private function documentController(bool $edit = true)
    {
        $this->useWorkspace();
        $this->createChecks();
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE job_applications (id INTEGER, full_name TEXT, deleted_at TEXT)');
        \Illuminate\Support\Facades\DB::table('job_applications')->insert(['id' => 1, 'full_name' => 'Test Candidate']);
        \Illuminate\Support\Facades\DB::table('trustii_checks')->insert([
            'tenant_id' => 11, 'application_id' => 1, 'requested_by' => 5,
            'package_id' => config('trustii.package'), 'inquiry_id' => self::INQUIRY,
            'status' => 'Submitted', 'updated_at' => '2026-12-29 19:45:09',
        ]);
        Http::preventStrayRequests();

        return new class($this->recruiter($edit)) extends \App\Http\Controllers\Admin\AdminTrustiiController {
            public function __construct($user) {
                $this->user = $user;
                $this->global = (object) ['timezone' => 'America/Toronto'];
            }
        };
    }

    private const INQUIRY = '12345678-1234-4234-8234-123456789012';
    private const RESULTS = 'https://example.test/hr/inquiries/'.self::INQUIRY.'/results';

    public function test_recent_checks_list_only_supplied_documents_and_stream_verified_files(): void
    {
        $controller = $this->documentController();
        $record = $controller->index(new Trustii())->getData()['checks']->first();
        $this->assertSame('Dec 29, 2026 2:45 PM EST', $record->checked_at);
        $this->assertSame(self::INQUIRY, $record->inquiry_id);
        $results = ['firstName' => 'Confidential', 'documents' => [
            ['key' => 'Work Permit', 'provided' => true],
            ['key' => 'Not supplied', 'provided' => false],
            ['key' => '../other', 'provided' => true],
        ]];
        Http::fake([
            self::RESULTS => Http::response($results),
            self::RESULTS.'/documents/Work%20Permit' => Http::response('%PDF-test', 200, ['Content-Type' => 'application/pdf']),
            self::RESULTS.'/id-document' => Http::response('image-data', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $list = $controller->documents(1, new Trustii());
        $files = $list->getData(true)['files'];
        $this->assertSame(['Work Permit'], array_column($files, 'label'));
        $this->assertStringNotContainsString('Confidential', $list->getContent());
        $this->assertStringNotContainsString(self::INQUIRY, $files[0]['url']);
        $file = basename(parse_url($files[0]['url'], PHP_URL_PATH));
        $response = $controller->document(1, $file, new Trustii());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        ob_start();
        $response->sendContent();
        $this->assertSame('%PDF-test', ob_get_clean());
        $this->assertSame('image/jpeg', $controller->document(1, 'identity', new Trustii())->headers->get('Content-Type'));
        $this->assertSame(404, $controller->document(1, str_repeat('f', 64), new Trustii())->getStatusCode());
        Http::assertSentCount(5);
    }

    public function test_documents_wait_for_release_and_handle_provider_failures(): void
    {
        $controller = $this->documentController();
        Http::fake([
            self::RESULTS => Http::sequence()->push([], 400)->push(['documents' => []])->push(['private' => 'hidden'], 403),
            self::RESULTS.'/id-document' => Http::response([], 404),
        ]);
        $this->assertFalse($controller->documents(1, new Trustii())->getData()->available);
        $this->assertSame(404, $controller->document(1, 'identity', new Trustii())->getStatusCode());
        $this->assertSame([], $controller->documents(1, new Trustii())->getData()->files);
        $response = $controller->documents(1, new Trustii());
        $this->assertSame(502, $response->getStatusCode());
        $this->assertStringNotContainsString('hidden', $response->getContent());
    }

    public function test_file_access_is_guarded_for_both_routes_and_checks_the_active_workspace(): void
    {
        $controller = $this->documentController();
        foreach (['admin.trustii.documents', 'admin.trustii.document'] as $route) {
            $this->assertContains(\App\Http\Middleware\RequireTenantFeature::class.':trustii',
                app('router')->getRoutes()->getByName($route)->middleware());
        }
        foreach ([[12, 'Submitted'], [11, 'Pending']] as [$owner, $status]) {
            \Illuminate\Support\Facades\DB::table('trustii_checks')->update(['tenant_id' => $owner, 'status' => $status]);
            try {
                $controller->document(1, 'identity', new Trustii());
                $this->fail('Unexpected document access');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
        Http::assertNothingSent();
    }

    public function test_deleted_candidate_cannot_be_used_to_open_former_documents(): void
    {
        $controller = $this->documentController();
        \Illuminate\Support\Facades\DB::table('job_applications')->update(['deleted_at' => now()]);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $controller->document(1, 'identity', new Trustii());
    }

    public function test_word_uploads_download_and_unexpected_content_is_blocked(): void
    {
        $controller = $this->documentController();
        Http::fake([
            self::RESULTS => Http::response(['documents' => [['key' => 'Resume', 'provided' => true]]]),
            self::RESULTS.'/documents/Resume' => Http::sequence()
                ->push('sample', 200, ['Content-Type' => 'application/msword'])
                ->push('unexpected', 200, ['Content-Type' => 'text/html']),
        ]);
        $url = $controller->documents(1, new Trustii())->getData()->files[0]->url;
        $file = basename(parse_url($url, PHP_URL_PATH));
        $response = $controller->document(1, $file, new Trustii());
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        try {
            $controller->document(1, $file, new Trustii());
            $this->fail('Unsupported content was returned to the browser');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(415, $e->getStatusCode());
        }
    }

    public function test_view_only_recruiter_cannot_list_documents(): void
    {
        $controller = $this->documentController(false);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->documents(1, new Trustii());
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
