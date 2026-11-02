<?php

namespace App\Support;

class CustomerLoginRateLimiter
{
    public static function normalizeEmail(mixed $email): string
    {
        return is_string($email) ? mb_strtolower(trim($email)) : '';
    }

    public static function key(mixed $email, ?string $ipAddress): string
    {
        return 'customer-login:'.hash(
            'sha256',
            self::normalizeEmail($email).'|'.($ipAddress ?? 'unknown'),
        );
    }
}
