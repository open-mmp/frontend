<?php

namespace App\Utilities;

class UUIDUtilities
{
    public static string $Regex = '[0-9a-fA-F]{8}\b-[0-9a-fA-F]{4}\b-[0-9a-fA-F]{4}\b-[0-9a-fA-F]{4}\b-[0-9a-fA-F]{12}';


    public static function is_valid(string $uuid): bool
    {
        return preg_match('/^' . self::$Regex . '$/', $uuid) === 1;
    }
}
