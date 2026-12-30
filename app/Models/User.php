<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
    ];

    public function changePassword(#[\SensitiveParameter] string $password): void
    {
        $this->password = Hash::make($password);
        $this->setRememberToken(Str::random(60));
        $this->save();
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class);
    }
}
