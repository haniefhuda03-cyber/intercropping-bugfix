<?php

namespace App\Services;

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AccessLog
{
    public static function record(User $actor, string $action, ?User $user = null, ?Device $device = null): void
    {
        DB::table('access_events')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'user_id' => $user?->id,
            'device_id' => $device?->id,
        ]);
    }
}
