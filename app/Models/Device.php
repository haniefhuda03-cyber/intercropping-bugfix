<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    public const CODE = '/^(?!legacy-)[a-z0-9][a-z0-9-]{0,47}$/D';

    protected $fillable = ['code', 'name'];

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->is_admin) {
            return $query;
        }

        return $query->join('device_user', 'device_user.device_id', '=', 'devices.id')
            ->where('device_user.user_id', $user->id);
    }
}
