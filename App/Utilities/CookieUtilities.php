<?php

namespace App\Utilities;

use App\Enumerators\CookieKeyEnum;

class CookieUtilities
{
    public static function set_cookie(CookieKeyEnum $key, string $value, int $expire = 0): void
    {
        setcookie(
            $key->value,
            $value,
            [
                'expires' => $expire,
                'path' => '/',
                'httponly' => true,
                'secure' => filter_var($_ENV['SECURE_COOKIES'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
                'samesite' => 'Strict',
            ]
        );
    }

    public static function get_cookie(CookieKeyEnum $key): ?string
    {
        if(!isset($_COOKIE[$key->value]))
        {
            return null;
        }
        return $_COOKIE[$key->value] ?? null;
    }

    public static function delete_cookie(CookieKeyEnum $key): void
    {
        setcookie(
            $key->value,
            '',
            [
                'expires' => 1,
                'path' => '/',
                'httponly' => true,
                'secure' => filter_var($_ENV['SECURE_COOKIES'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
                'samesite' => 'Strict',
            ]
        );
    }

    public static function delete_all_cookies(): void
    {
        foreach (CookieKeyEnum::cases() as $key)
        {
            self::delete_cookie(key: $key);
        }
    }
}
