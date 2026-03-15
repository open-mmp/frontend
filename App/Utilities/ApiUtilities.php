<?php

namespace App\Utilities;

use App\Enumerators\CookieKeyEnum;

class ApiUtilities
{
    public static function call_api(string $method, string $path, array $options = []): ?array
    {
        $base = rtrim($_ENV['FASTAPI_URL'] ?? 'http://localhost:8000/api', '/');
        $url = $base . '/' . ltrim($path, '/');
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int)($options['timeout'] ?? 10),
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $options['headers'] ?? [],
        ]
        );

        if(isset($options['body']))
        {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $options['body']);
        }

        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if($err || $raw === false)
        {
            return null;
        }

        return [
            'status' => $status,
            'body' => json_decode($raw, true, 512, JSON_THROW_ON_ERROR) ?? $raw,
        ];
    }

    public static function get_current_user(): ?array
    {
        $token = CookieUtilities::get_cookie(key: CookieKeyEnum::ACCESS);
        if($token === null)
        {
            HttpUtilities::redirect_to_login();
        }

        $payload = self::decode_token_payload($token);
        if(!$payload)
        {
            return null;
        }

        $name = $payload['username'] ?? 'User';
        $words = explode(' ', $name);
        $initials = count($words) >= 2
            ? strtoupper($words[0][0] . $words[count($words) - 1][0])
            : strtoupper(substr($name, 0, 2));

        return [
            'name' => $name,
            'initials' => $initials,
            'role' => $payload['role'] ?? 'viewer',
        ];
    }

    public static function decode_token_payload(string $token): ?array
    {
        $parts = explode('.', $token);
        if(count($parts) !== 3)
        {
            return null;
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);

        return is_array($payload) ? $payload : null;
    }
}
