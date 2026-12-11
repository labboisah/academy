<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_public_pages_are_available(): void
    {
        $this->get('/')->assertOk();
        $this->get('/programmes')->assertOk();
    }

    public function test_health_route_reports_readiness(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertJson(['status' => 'ok']);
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
