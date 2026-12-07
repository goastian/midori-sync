<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WebLogoutTest extends TestCase
{
    private const ISSUER = 'https://accounts.example.invalid/application/o/midori-sync/';

    public function test_inertia_logout_ends_the_web_session_and_navigates_to_the_provider(): void
    {
        config(['services.authentik.issuer' => self::ISSUER]);
        $user = User::factory()->make(['id' => 1, 'authentik_issuer' => self::ISSUER]);

        $this->actingAs($user)->withSession(['sync_browser_authorization' => ['pending' => true]])
            ->post('/auth/logout', [], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', self::ISSUER.'end-session/')
            ->assertSessionMissing('sync_browser_authorization');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('auth.redirect'));
    }

    public function test_logout_without_inertia_redirects_an_existing_session_to_the_provider(): void
    {
        config(['services.authentik.issuer' => rtrim(self::ISSUER, '/')]);

        $this->actingAs(User::factory()->make(['id' => 1, 'authentik_issuer' => null]))
            ->post('/auth/logout')
            ->assertRedirect(self::ISSUER.'end-session/');

        $this->assertGuest();
    }

    public function test_logout_without_an_application_issuer_stays_local(): void
    {
        config(['services.authentik.issuer' => 'https://accounts.example.invalid/']);

        $this->actingAs(User::factory()->make(['id' => 1]))->post('/auth/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_anonymous_logout_does_not_start_a_provider_logout(): void
    {
        config(['services.authentik.issuer' => self::ISSUER]);

        $this->post('/auth/logout')->assertRedirect('/');
    }
}
