<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Sensor extends Model
{
    public const FIELDS = ['temperature', 'humidity', 'soil_moisture', 'ph', 'light_intensity', 'gas_level', 'tvoc'];

    protected $casts = ['relay' => 'boolean', 'received_at' => 'immutable_datetime', 'measured_at' => 'immutable_datetime'];

    public function scopeHistory(Builder $query, array $filters): Builder
    {
        $query->select(['id', ...self::FIELDS, 'relay', 'received_at', 'measured_at'])
            ->where('device_id', $filters['device_id']);

        if (! empty($filters['date'])) {
            $day = CarbonImmutable::parse($filters['date'], 'Asia/Jakarta');
            $from = $day->setTimeFromTimeString($filters['start_time'] ?? '00:00');
            $until = $day->setTimeFromTimeString($filters['end_time'] ?? '23:59')->addMinute();
            $query->where('received_at', '>=', $from->utc())->where('received_at', '<', $until->utc());
        }

        return $query->orderByDesc('received_at')->orderByDesc('id');
    }
}
