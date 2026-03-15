<?php

namespace App\Utilities;

class ProxyUtilities
{
    public static function request(
        string  $method,
        string  $url,
        array   $headers,
        ?string $body = null,
        int     $timeout = 30
    ): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADER => true,
        ]
        );

        if($body !== null && $body !== '')
        {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $err = curl_error($ch);
        curl_close($ch);

        if($err || $raw === false)
        {
            return [502, json_encode(['detail' => 'API server unreachable'], JSON_THROW_ON_ERROR), 'application/json'];
        }

        $contentType = self::extract_content_type(substr($raw, 0, $headerSize));

        return [$status, substr($raw, $headerSize), $contentType];
    }

    private static function extract_content_type(string $rawHeaders): string
    {
        foreach(explode("\r\n", $rawHeaders) as $line)
        {
            if(stripos($line, 'Content-Type:') === 0)
            {
                return trim(substr($line, 13));
            }
        }
        return 'application/json';
    }

    public static function replace_bearer(array $headers, string $newToken): array
    {
        return array_map(
            static fn($h) => str_starts_with($h, 'Authorization:')
                ? "Authorization: Bearer $newToken"
                : $h,
            $headers
        );
    }
}
