<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MailFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::listen(MessageSending::class, fn () => throw new TransportException('private transport detail'));
    }

    public function test_registration_and_resend_recover_without_recreating_account(): void
    {
        Log::spy();
        $this->post('/register', [
            'name' => 'A', 'username' => 'owner', 'email' => 'owner@example.test',
            'password' => 'testing-password', 'password_confirmation' => 'testing-password',
        ])->assertRedirect('/verify-email')->assertSessionHas('status', 'verification-failed');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get('/dashboard')->assertRedirect('/verify-email');
        $this->post('/email/verification-notification')->assertSessionHas('status', 'verification-failed');
        $this->get('/verify-email')->assertSee('Gagal mengirim')->assertDontSee('private transport detail');
        Log::shouldHaveReceived('warning')->with('Account mail delivery failed')->twice();
        Notification::fake();
        $this->post('/email/verification-notification')->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_profile_remains_unverified_after_failed_delivery(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name, 'username' => $user->username,
            'email' => 'changed@example.test', 'current_password' => 'password',
        ])->assertRedirect('/verify-email')->assertSessionHas('status', 'verification-failed');
        $this->assertSame('changed@example.test', $user->refresh()->email);
        $this->assertNull($user->email_verified_at);
        $this->get('/dashboard')->assertRedirect('/verify-email');
    }

    public function test_failed_delivery_does_not_disclose_registered_address(): void
    {
        $user = User::factory()->create();
        foreach ([$user->email, 'unknown@example.test'] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
                ->assertRedirect('/forgot-password')->assertSessionHas('status', __('passwords.sent'));
        }
    }

    public function test_admin_creation_reports_partial_success_with_one_audit_event(): void
    {
        $this->artisan('admin:create', ['username' => 'operator', 'email' => 'operator@example.test'])
            ->expectsQuestion('Password', 'testing-password')
            ->expectsQuestion('Repeat password', 'testing-password')
            ->expectsOutputToContain('Administrator created')
            ->expectsOutputToContain('resend')
            ->assertFailed();
        $admin = User::sole();
        $this->assertTrue($admin->is_admin);
        $this->assertNull($admin->email_verified_at);
        $this->assertDatabaseCount('access_events', 1);
        $this->assertDatabaseHas('access_events', ['actor_id' => $admin->id, 'action' => 'admin.created']);
    }
}
