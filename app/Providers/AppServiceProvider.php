<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-devices', fn (User $user) => $user->is_admin && $user->hasVerifiedEmail());
        Password::defaults(fn () => Password::min(12)->max(72));
    }
}
