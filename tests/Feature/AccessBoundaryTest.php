<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_validates_input_and_cannot_self_assign_privileges(): void
    {
        Notification::fake();
        $this->postJson('/register', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'username', 'password']);
        $this->postJson('/register', [
            'name' => ' ', 'username' => str_repeat('a', 256), 'email' => 'invalid',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'username', 'password']);
        $this->assertDatabaseCount('users', 0);
        $this->post('/register', [
            'name' => 'Owner', 'username' => 'owner', 'email' => 'owner@example.test',
            'password' => 'testing-password', 'password_confirmation' => 'testing-password',
            'is_admin' => true, 'email_verified_at' => now(),
        ])->assertRedirect('/dashboard');
        $user = User::sole();
        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertFalse($user->devices()->exists());
    }

    public function test_only_verified_admin_can_change_grants_and_events_track_real_changes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $pending = User::factory()->unverified()->create();
        $device = Device::create(['code' => 'orchard', 'name' => 'A & B <plot>']);
        $url = route('devices.access', [$device, $owner]);
        $this->actingAs($owner)->post('/admin/devices', ['code' => 'extra', 'name' => 'B'])->assertForbidden();
        $this->put($url)->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->assertDatabaseCount('devices', 1);
        $this->actingAs($admin)->put(route('devices.access', [$device, $pending]))->assertUnprocessable();
        $this->put(route('devices.access', [$device, $admin]))->assertUnprocessable();
        $this->assertDatabaseCount('access_events', 0);
        $this->get('/admin')->assertOk()->assertSee($device->name)->assertDontSee('<plot>', false);
        $keys = ['user_id' => $owner->id, 'device_id' => $device->id];
        foreach (['put' => 'granted', 'delete' => 'revoked'] as $method => $action) {
            $this->$method($url)->assertRedirect();
            $this->$method($url)->assertRedirect();
            $this->assertDatabaseHas('access_events', $keys + ['actor_id' => $admin->id, 'action' => 'access.'.$action]);
        }
        $this->assertDatabaseCount('access_events', 2);
        $this->assertDatabaseMissing('device_user', $keys);
    }

    public function test_revoke_denies_all_reads_including_exports_without_affecting_other_owner(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $a = Device::create(['code' => 'a', 'name' => 'Plot A']);
        $b = Device::create(['code' => 'b', 'name' => 'Plot B']);
        $first->devices()->attach($a);
        $second->devices()->attach($b);
        $this->actingAs($admin)->delete(route('devices.access', [$a, $first]))->assertRedirect();
        $this->actingAs($first);
        foreach (['/dashboard', '/status-siram', '/tabelhistori', '/api/sensors', '/api/sensors/latest',
            '/api/mqtt/status', '/relay-status', '/export-histori/all', '/export-histori/100'] as $path) {
            $this->getJson($path.'?device_id='.$a->id)->assertForbidden()
                ->assertHeaderMissing('Content-Disposition')->assertJsonMissingPath('data');
        }
        $this->actingAs($second)->getJson('/api/sensors?device_id='.$b->id)->assertOk();
        $this->getJson('/api/sensors?device_id='.$a->id)->assertForbidden();
    }
}
