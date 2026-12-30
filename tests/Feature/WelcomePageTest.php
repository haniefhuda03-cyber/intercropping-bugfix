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
}
