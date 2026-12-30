<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use App\Services\Telemetry;
use App\Services\TelemetryInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TelemetryTest extends TestCase
{
    use RefreshDatabase;

    private Telemetry $service;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mqtt.prefix' => 'farm', 'mqtt.legacy_topic' => 'old', 'mqtt.legacy_device' => 'plot-a']);
        Device::create(['name' => 'A', 'code' => 'plot-a']);
        $this->service = new Telemetry;
    }

    private function payload(array $overrides = []): string
    {
        return json_encode($overrides + array_fill_keys(Sensor::FIELDS, 0) + [
            'device_id' => 'plot-a', 'message_id' => 'abc', 'schema_version' => 2, 'relay' => false,
        ], JSON_THROW_ON_ERROR);
    }

    public function test_message_identity_is_local_to_the_matching_device(): void
    {
        Device::create(['name' => 'B', 'code' => 'plot-b']);
        $this->assertTrue($this->service->ingest('farm/plot-a/telemetry', $this->payload()));
        $this->assertFalse($this->service->ingest('farm/plot-a/telemetry', $this->payload()));
        $this->assertTrue($this->service->ingest('farm/plot-b/telemetry', $this->payload([
            'device_id' => 'plot-b', 'measured_at' => null,
        ])));
        $this->assertDatabaseCount('sensors', 2);
        $this->assertSame(2, Sensor::whereNull('measured_at')->count());

        $this->expectException(InvalidArgumentException::class);
        $this->service->ingest('farm/plot-b/telemetry', $this->payload());
    }

    public function test_pending_reading_survives_restart_without_becoming_fresh_or_duplicated(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'inbox-');
        try {
            $inbox = new TelemetryInbox($path);
            $this->freezeTime();
            $arrival = now()->utc();
            $topic = 'farm/plot-a/telemetry';
            $inbox->accept($topic, '{');
            $inbox->accept($topic, $this->payload());
            $inbox->accept($topic, $this->payload());
            unset($inbox);

            $this->travel(1)->minutes();
            $inbox = new TelemetryInbox($path);
            $inbox->drain($this->service);
            $this->assertSame(0, $inbox->pending());
            $this->assertDatabaseCount('sensors', 1);
            $this->assertTrue(Sensor::sole()->received_at->equalTo($arrival));
        } finally {
            unset($inbox);
            unlink($path);
        }
    }

    public function test_legacy_relay_and_inclusive_sensor_limits(): void
    {
        $values = [
            'temperature' => -50, 'humidity' => 100, 'soil_moisture' => 100, 'ph' => 14,
            'light_intensity' => 200000, 'gas_level' => 65535, 'tvoc' => 65535,
        ];
        $this->assertTrue($this->service->ingest('old', json_encode($values + ['relay' => 'OFF'])));
        $this->assertDatabaseHas('sensors', $values + [
            'schema_version' => 1, 'relay' => false, 'measured_at' => null, 'message_id' => null,
        ]);
    }

    #[DataProvider('invalidReadings')]
    public function test_rejects_invalid_readings(array $overrides): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->ingest('farm/plot-a/telemetry', $this->payload($overrides));
    }

    public static function invalidReadings(): iterable
    {
        yield 'below minimum' => [['temperature' => -50.1]];
        yield 'above maximum' => [['ph' => 14.1]];
        yield 'numeric string' => [['humidity' => '40']];
        yield 'boolean' => [['gas_level' => true]];
        yield 'null' => [['soil_moisture' => null]];
    }

    public function test_blank_measurement_time_cannot_become_server_time(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->ingest('farm/plot-a/telemetry', $this->payload(['measured_at' => ' ']));
    }
}
