<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use App\Models\User;
use App\Services\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonitorEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_signal_follows_only_committed_readings_and_heartbeat_changes(): void
    {
        config(['mqtt.prefix' => 'farm', 'mqtt.live_slots' => 1]);
        $owner = User::factory()->create();
        $a = Device::create(['code' => 'first', 'name' => 'A']);
        $b = Device::create(['code' => 'second', 'name' => 'B']);
        $owner->devices()->attach([$a->id, $b->id]);
        $this->actingAs($owner)->withSession(['monitor.context.'.$owner->id => 'session'])
            ->withHeader('X-Monitor-Context', 'session');
        $latest = '/api/sensors/latest?device_id='.$a->id;
        $events = '/api/sensors/events?device_id='.$a->id;
        $version = fn () => $this->getJson($latest)->assertOk()
            ->assertHeader('X-Monitor-Version')->headers->get('X-Monitor-Version');
        $send = fn ($code) => (new Telemetry)->ingest("farm/$code/telemetry", json_encode([
            'device_id' => $code, 'message_id' => 'id-1', 'schema_version' => 2, 'relay' => true,
        ] + array_fill_keys(Sensor::FIELDS, 0)));

        $initial = $version();
        $this->assertTrue($send('second'));
        $this->assertSame($initial, $version());
        DB::beginTransaction();
        $this->assertTrue($send('first'));
        $this->assertSame($initial, $version());
        DB::rollBack();
        $this->assertSame($initial, $version());
        $this->assertTrue($send('first'));
        $updated = $version();
        $this->assertNotSame($initial, $updated);
        $this->assertFalse($send('first'));
        $this->assertSame($updated, $version());
        $response = $this->getJson($events, ['X-Monitor-Version' => $initial])->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');
        $this->assertSame("data: refresh\n\n", $response->streamedContent());
        Cache::put('mqtt:heartbeat', true, 8);
        $this->assertNotSame($updated, $version());
        $this->assertSame("data: refresh\n\n", $this->getJson($events, ['X-Monitor-Version' => $updated])->streamedContent());
        $busy = Cache::lock('monitor:stream:0', 7);
        $this->assertTrue($busy->get());
        $this->getJson($events, ['X-Monitor-Version' => $initial])->assertNoContent();
        $busy->release();
        config(['mqtt.live_slots' => 0]);
        $this->getJson($latest)->assertOk()->assertHeaderMissing('X-Monitor-Version');
        $this->getJson($events, ['X-Monitor-Version' => $updated])->assertNoContent();
    }

    public function test_monitor_events_require_current_session_and_device_grant(): void
    {
        $device = Device::create(['code' => 'first', 'name' => 'A']);
        $owner = User::factory()->create();
        $url = '/api/sensors/events?device_id='.$device->id;
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($owner)->withSession(['monitor.context.'.$owner->id => 'ok']);
        $this->getJson($url, ['X-Monitor-Context' => 'ok'])->assertForbidden();
        $owner->devices()->attach($device);
        $this->getJson($url)->assertForbidden();
        $this->getJson($url, ['X-Monitor-Context' => 'old'])->assertForbidden();
        $owner->devices()->detach($device);
        $this->getJson($url, ['X-Monitor-Context' => 'ok'])->assertForbidden();
    }
}
