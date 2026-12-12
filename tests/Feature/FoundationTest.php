<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_available(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Home');
        $this->get('/programmes')->assertOk();
    }

    public function test_health_route_reports_readiness(): void
    {
        $this->getJson('/up')
            ->assertOk()
            ->assertJson(['status' => 'up']);
    }

    public function test_health_route_reports_down_when_a_dependency_check_fails(): void
    {
        config(['app.debug' => false]);
        DB::shouldReceive('select')
            ->once()
            ->with('select 1')
            ->andThrow(new RuntimeException('Database unavailable.'));

        $this->getJson('/up')
            ->assertInternalServerError()
            ->assertJson(['status' => 'down']);
    }

    public function test_public_responses_include_baseline_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');
    }

    public function test_protected_route_groups_require_authentication(): void
    {
        foreach (['/admin', '/instructor', '/student'] as $uri) {
            $this->get($uri)->assertRedirect();
        }
    }

    public function test_nigeria_defaults_are_configured(): void
    {
        $this->assertSame('Africa/Lagos', config('app.timezone'));
        $this->assertSame('NGN', config('academy.currency'));
    }
}
