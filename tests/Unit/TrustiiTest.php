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
        $context = $this->mock(\App\Saas\TenantContext::class);
        $context->shouldReceive('featureEnabled')->twice()->with('trustii')->andReturn(true, false);
        $request = \Illuminate\Http\Request::create('/test', 'POST');
        $this->assertTrue((new $guard)->handle($request, fn () => true, 'trustii'));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        (new $guard)->handle($request, fn () => true, 'trustii');
    }
}
