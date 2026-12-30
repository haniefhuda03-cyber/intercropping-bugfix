<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class AccountMail
{
    public static function send(Closure $deliver): bool
    {
        try {
            $deliver();

            return true;
        } catch (TransportExceptionInterface) {
            Log::warning('Account mail delivery failed');

            return false;
        }
    }
}
