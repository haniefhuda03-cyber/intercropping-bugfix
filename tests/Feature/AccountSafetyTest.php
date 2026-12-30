<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_command_creates_only_a_new_account_and_requires_verification(): void
    {
        Notification::fake();
        $this->artisan('admin:create', ['username' => 'owner', 'email' => 'owner@example.test'])
            ->expectsQuestion('Password', 'test-passphrase-1')
            ->expectsQuestion('Repeat password', 'test-passphrase-1')
            ->assertSuccessful();
        $admin = User::whereUsername('owner')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertNull($admin->email_verified_at);
        $this->assertDatabaseHas('access_events', ['actor_id' => $admin->id, 'action' => 'admin.created']);
        Notification::assertSentTo($admin, VerifyEmail::class);
        $this->actingAs($admin)->get('/admin')->assertRedirect('/verify-email');
        $admin->markEmailAsVerified();
        $this->get('/admin')->assertOk();
        $this->delete('/profile', ['password' => 'test-passphrase-1'])->assertForbidden();
    }

    public function test_legacy_user_has_to_supply_and_verify_their_own_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => null]);
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/verify-email');
        $this->get('/verify-email')->assertSee('Lengkapi alamat email');
        $this->post('/email/verification-notification')->assertRedirect('/profile');
        $data = ['name' => 'Ahmad', 'username' => $user->username, 'email' => 'field@example.test'];
        $this->patch('/profile', $data)->assertSessionHasErrors('current_password');
        $this->patch('/profile', $data + ['current_password' => 'password'])->assertRedirect('/profile');
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertNull($user->refresh()->email_verified_at);
        $this->assertSame($data['email'], $user->email);
    }

    public function test_login_rate_limit_is_enforced_even_with_correct_password(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'invalid'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
