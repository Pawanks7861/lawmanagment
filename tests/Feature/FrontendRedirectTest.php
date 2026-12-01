<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendRedirectTest extends TestCase
{
    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_page_is_served_by_inertia(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }
}
