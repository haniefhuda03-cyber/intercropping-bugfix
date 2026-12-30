<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Sensor;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

final class Telemetry
{
    public const MAX_BYTES = 2048;

    private const BOUNDS = [
        'temperature' => [-50, 125], 'humidity' => [0, 100], 'soil_moisture' => [0, 100],
        'ph' => [0, 14], 'light_intensity' => [0, 200000], 'gas_level' => [0, 65535], 'tvoc' => [0, 65535],
    ];

    public function ingest(string $topic, string $payload, ?CarbonImmutable $received = null): bool
    {
        if (strlen($payload) > self::MAX_BYTES) {
            throw new InvalidArgumentException;
        }
        $data = json_decode($payload, true, 4, JSON_THROW_ON_ERROR);
        if (! is_array($data)) {
            throw new InvalidArgumentException;
        }

        $legacy = $topic !== '' && $topic === config('mqtt.legacy_topic');
        if ($legacy && $received !== null) {
            throw new InvalidArgumentException;
        }
        $code = $this->validateSource($topic, $data, $legacy);
        $values = $this->readings($data);
        $id = Device::where('code', $code)->value('id');
        if (! $id) {
            throw new InvalidArgumentException;
        }

        $now = CarbonImmutable::now('UTC');
        try {
            $stored = DB::table('sensors')->insert($values + [
                'device_id' => $id,
                'schema_version' => $legacy ? 1 : 2,
                'message_id' => $data['message_id'] ?? null,
                'measured_at' => isset($data['measured_at']) ? CarbonImmutable::parse($data['measured_at']) : null,
                'received_at' => ($received ?? $now)->utc()->format('Y-m-d H:i:s.u'),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Only device_id + message_id is externally supplied and unique.
            return false;
        }

        if ($stored) {
            DB::afterCommit(fn () => MonitorSignal::changed($id));
        }

        return $stored;
    }

    private function validateSource(string $topic, array $data, bool $legacy): string
    {
        $code = $legacy ? config('mqtt.legacy_device') : ($data['device_id'] ?? '');
        if (! is_string($code) || ! preg_match(Device::CODE, $code)) {
            throw new InvalidArgumentException;
        }
        if ($legacy) {
            if (array_diff(array_keys($data), [...Sensor::FIELDS, 'relay'])) {
                throw new InvalidArgumentException;
            }
        } else {
            if ($topic !== config('mqtt.prefix')."/$code/telemetry" || ($data['schema_version'] ?? null) !== 2) {
                throw new InvalidArgumentException;
            }
            Validator::validate($data, [
                'message_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{1,80}$/D'],
                'measured_at' => [isset($data['measured_at']) ? 'required' : 'nullable', 'date_format:Y-m-d\TH:i:s\Z'],
                'relay' => ['required', 'boolean'],
            ]);
        }

        return $code;
    }

    private function readings(array $data): array
    {
        $values = [];
        foreach (self::BOUNDS as $key => [$min, $max]) {
            $value = $data[$key] ?? null;
            if ((! is_float($value) && ! is_int($value)) || $value < $min || $value > $max) {
                throw new InvalidArgumentException;
            }
            $values[$key] = $value;
        }
        $values['relay'] = match ($data['relay'] ?? null) {
            true, 1, 'ON' => true,
            false, 0, 'OFF' => false,
            default => throw new InvalidArgumentException,
        };

        return $values;
    }
}
