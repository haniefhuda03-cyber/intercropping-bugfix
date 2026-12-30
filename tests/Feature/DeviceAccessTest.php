<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_requires_session_verification_and_explicit_grant(): void
    {
        $device = Device::create(['name' => 'A', 'code' => 'plot-a']);
        $viewer = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $unverified->devices()->attach($device);
        foreach (['/api/sensors', '/api/sensors/latest', '/api/mqtt/status', '/relay-status', '/export-histori/all'] as $path) {
            $url = $path.'?device_id='.$device->id;
            auth()->logout();
            $this->getJson($url)->assertUnauthorized();
            $this->actingAs($unverified)->getJson($url)->assertForbidden();
            $this->actingAs($viewer)->getJson($url)->assertForbidden();
        }
        $this->postJson('/api/sensors', [])->assertStatus(405);
        $this->get('/admin')->assertForbidden();
    }

    public function test_access_changes_are_audited_and_not_cached(): void
    {
        $device = Device::create(['name' => 'A', 'code' => 'plot-a']);
        $viewer = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $url = route('devices.access', [$device, $viewer]);
        $api = '/api/sensors/latest?device_id='.$device->id;

        $this->actingAs($viewer)->put($url)->assertForbidden();
        $this->actingAs($admin)->put($url)->assertRedirect();
        $this->assertDatabaseHas('access_events', ['actor_id' => $admin->id, 'action' => 'access.granted']);
        Cache::put('mqtt:heartbeat', true, 8);
        $this->actingAs($viewer)->getJson($api)->assertOk()->assertJsonPath('status', 'connected');
        $this->travel(10)->seconds();
        $this->getJson($api)->assertJsonPath('status', 'disconnected');
        $this->actingAs($admin)->delete($url)->assertRedirect();
        $this->actingAs($viewer)->getJson($api)->assertForbidden();
        $this->assertDatabaseCount('access_events', 2);
    }

    public function test_history_uses_wib_inclusive_minutes_and_bounded_pagination(): void
    {
        $device = Device::create(['name' => 'A', 'code' => 'plot-a']);
        $user = User::factory()->create();
        $user->devices()->attach($device);
        foreach (['2026-01-01 16:59:59', '2026-01-01 17:00:00', '2026-01-01 17:00:59'] as $stamp) {
            DB::table('sensors')->insert(array_fill_keys(Sensor::FIELDS, 0) + [
                'device_id' => $device->id, 'received_at' => $stamp, 'relay' => false,
            ]);
        }
        $url = '/api/sensors?device_id='.$device->id;
        $this->actingAs($user)->getJson($url.'&date=2026-01-02&start_time=00:00&end_time=00:00&per_page=1')
            ->assertOk()->assertJsonPath('total', 2)->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.relay', false);
        foreach (['per_page=0', 'per_page=101', 'page=-1', 'date=x', 'start_time=23:00', 'date=2026-01-01&start_time=23:00&end_time=01:00'] as $bad) {
            $this->getJson($url.'&'.$bad)->assertUnprocessable();
        }
    }

    public function test_profile_change_revokes_verification_and_privileges_are_not_fillable(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', [
            'name' => 'New', 'username' => $user->username, 'email' => 'new@example.test',
            'current_password' => 'password', 'is_admin' => true,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($user->refresh()->is_admin);
        $this->assertNull($user->email_verified_at);
        $this->get('/dashboard')->assertRedirect('/verify-email');
    }

    public function test_old_monitor_context_cannot_reuse_a_new_viewers_access(): void
    {
        $plot = Device::create(['code' => 'garden', 'name' => 'Garden']);
        $viewer = User::factory()->create();
        $second = User::factory()->create();
        $viewer->devices()->attach($plot);
        $second->devices()->attach($plot);
        $this->actingAs($viewer)->get('/dashboard')->assertOk();
        $headers = ['X-Monitor-Context' => 'old-window'];
        $url = '/api/mqtt/status?device_id='.$plot->id;
        $this->getJson($url, $headers)->assertForbidden();
        $headers['X-Monitor-Context'] = session('monitor.context.'.$viewer->id);
        $this->getJson($url, $headers)->assertOk();
        $this->actingAs($second)->getJson($url, $headers)->assertForbidden();
        $this->getJson($url)->assertOk();
    }
}
