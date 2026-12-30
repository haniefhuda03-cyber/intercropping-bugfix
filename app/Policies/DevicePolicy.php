<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function view(User $user, Device $device): bool
    {
        return $user->hasVerifiedEmail() && ($user->is_admin
            || Device::accessibleTo($user)->whereKey($device->id)->exists());
    }
}
