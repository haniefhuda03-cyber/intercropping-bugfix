<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SensorHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_measurement_clock_is_independent_of_delivery_and_checked_on_all_monitors(): void
    {
        $this->travelTo(now()->startOfSecond());
        $device = Device::create(['name' => 'A', 'code' => 'plot-a']);
        $user = User::factory()->create();
        $user->devices()->attach($device);
        $this->actingAs($user);
        DB::table('sensors')->insert(array_fill_keys(Sensor::FIELDS, 0) + [
            'device_id' => $device->id, 'relay' => true, 'received_at' => now(),
        ]);
        foreach ([[null, 'unknown'], [-21, 'delayed'], [-20, 'fresh'], [0, 'fresh'], [21, 'future']] as [$offset, $state]) {
            DB::table('sensors')->where('device_id', $device->id)
                ->update(['measured_at' => $offset === null ? null : now()->addSeconds($offset)]);
            foreach (['/api/mqtt/status', '/api/sensors/latest', '/relay-status'] as $path) {
                $this->getJson($path.'?device_id='.$device->id)->assertOk()
                    ->assertJsonPath('stale', false)->assertJsonPath('measurement_status', $state);
            }
        }
    }

    public function test_health_uses_server_receipt_time_and_a_strict_twenty_second_threshold(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 30)->startOfDay());
        $device = Device::create(['name' => 'A', 'code' => 'plot-a']);
        $empty = Device::create(['name' => 'B', 'code' => 'plot-b']);
        $user = User::factory()->create();
        $user->devices()->attach([$device->id, $empty->id]);
        $this->actingAs($user);
        $received = now()->subSeconds(20);
        DB::table('sensors')->insert(array_fill_keys(Sensor::FIELDS, 0) + [
            'device_id' => $device->id, 'relay' => false,
            'received_at' => $received, 'measured_at' => now()->subDay(),
        ]);
        $this->assertHealth($device, 'disconnected', false, 20, $received->toISOString());
        Cache::put('mqtt:heartbeat', true, 8);
        $this->assertHealth($empty, 'connected', true, null, null);
        $this->assertHealth($device, 'connected', true, null, null, '&date=2026-12-25');
        $this->travel(1)->microseconds();
        $this->assertHealth($device, 'connected', true, 20, $received->toISOString());
        $this->travel(8)->seconds();
        $this->assertHealth($device, 'disconnected', true, 28, $received->toISOString());
        $this->travelTo($received->copy()->subSecond());
        $this->assertHealth($device, 'disconnected', false, 0, $received->toISOString());
    }

    private function assertHealth(Device $device, string $status, bool $stale, ?int $age, ?string $stamp, string $filter = ''): void
    {
        foreach (['/api/mqtt/status', '/api/sensors/latest', '/relay-status'] as $path) {
            $result = $this->getJson($path.'?device_id='.$device->id.$filter)->assertOk()
                ->assertJsonStructure(['status', 'stale', 'received_at', 'age_seconds'])
                ->assertJsonPath('status', $status)->assertJsonPath('stale', $stale)
                ->assertJsonPath('received_at', $stamp)->assertJsonPath('age_seconds', $age);
            if ($path !== '/api/mqtt/status') {
                $result->assertJsonCount($stamp === null ? 0 : 1, 'data');
            }
        }
    }
}
