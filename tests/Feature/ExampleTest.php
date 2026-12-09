<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The dashboard is private. Unauthenticated visitors must be sent
     * to the login page rather than receiving a public HTTP 200.
     */
    public function testGuestIsRedirectedToLoginFromDashboard()
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
