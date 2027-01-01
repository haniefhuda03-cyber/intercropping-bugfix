<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    // Blade forms submit the token directly, including during partial navigation.
    protected $addHttpCookie = false;
}
