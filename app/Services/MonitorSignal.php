<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class MonitorSignal
{
    public static function slots(): int
    {
        $limit = config('mqtt.live_slots');
        if (PHP_SAPI === 'cli-server') {
            return min($limit, max(0, (int) getenv('PHP_CLI_SERVER_WORKERS') - 2));
        }

        return $limit;
    }

    public static function changed(int $device): void
    {
        // Losing a notification must never cause a committed reading to be retried.
        rescue(fn () => Cache::put("monitor:device:$device", (string) Str::uuid(), 3600));
    }

    public static function version(int $device): string
    {
        return Cache::get("monitor:device:$device", 'empty').'.'.(int) Cache::has('mqtt:heartbeat');
    }
}
