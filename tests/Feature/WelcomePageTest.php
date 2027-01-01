<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    public function test_landing_page_links_to_the_next_step_for_each_visitor(): void
    {
        $this->get('/')->assertOk()->assertSee('href="/login"', false);
        $this->actingAs(User::factory()->make())->get('/')->assertOk()->assertSee('href="/dashboard"', false);
    }

    public function test_only_the_public_page_advertises_itself_to_search_engines(): void
    {
        $this->get('/?source=test')->assertOk()->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('rel="canonical" href="'.url('/').'"', false)
            ->assertSee('name="description"', false);

        $this->get('/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('rel="canonical"', false)->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_foreign_origins_are_not_granted_api_access(): void
    {
        $headers = ['Origin' => 'https://other.example'];
        $this->getJson('/api/sensors', $headers)->assertUnauthorized()
            ->assertHeaderMissing('Access-Control-Allow-Origin')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->options('/api/sensors', [], $headers + ['Access-Control-Request-Method' => 'GET'])
            ->assertHeaderMissing('Access-Control-Allow-Origin')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }
}
