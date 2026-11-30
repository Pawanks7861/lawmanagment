<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendRedirectTest extends TestCase
{
    public function test_root_redirects_guests_to_next_login(): void
    {
        $this->get('/')
            ->assertRedirect(config('app.frontend_url').'/login');
    }

    public function test_login_route_redirects_to_next_login(): void
    {
        $this->get('/login')
            ->assertRedirect(config('app.frontend_url').'/login');
    }

    public function test_dashboard_route_redirects_to_next_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(config('app.frontend_url').'/dashboard');
    }

    public function test_legacy_inertia_paths_redirect_to_next(): void
    {
        $this->get('/clients')
            ->assertRedirect(config('app.frontend_url').'/clients');
    }
}
