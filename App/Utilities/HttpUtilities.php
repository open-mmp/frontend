<?php

namespace App\Utilities;

class HttpUtilities
{
    public static function json_response(int $status, array $data): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_THROW_ON_ERROR);
        die();
    }

    public static function redirect_to_login(string $error = '', string $username = ''): never
    {
        $qs = http_build_query(array_filter(['error' => $error, 'username' => $username]));
        self::redirect('/login' . ($qs ? "?$qs" : ''));
    }

    public static function redirect(string $url): never
    {
        header("Location: {$url}");
        die();
    }
}
