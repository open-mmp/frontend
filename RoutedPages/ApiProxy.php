<?php

use App\Enumerators\CookieKeyEnum;
use App\Utilities\ApiUtilities;
use App\Utilities\CookieUtilities;
use App\Utilities\HttpUtilities;
use App\Utilities\ProxyUtilities;

$accessToken = CookieUtilities::get_cookie(key: CookieKeyEnum::ACCESS);

if(!$accessToken)
{
    HttpUtilities::json_response(401, ['detail' => 'Not authenticated', 'redirect' => '/login']);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$base = rtrim($_ENV['FASTAPI_URL'] ?? 'http://localhost:8000/api', '/');
$upstream = $base . substr($path, 4) . ($queryString ? "?$queryString" : '');

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? null;
$body = in_array($method, ['POST', 'PUT', 'PATCH']) ? file_get_contents('php://input') : null;

$headers = array_filter([
    "Authorization: Bearer $accessToken",
    'Accept: application/json',
    $contentType ? "Content-Type: $contentType" : null,
]
);

[$status, $respBody, $respType] = ProxyUtilities::request($method, $upstream, $headers, $body);

if($status === 401)
{
    $refreshToken = CookieUtilities::get_cookie(key: CookieKeyEnum::REFRESH);

    if($refreshToken)
    {
        $refreshed = ApiUtilities::call_api('POST', '/auth/refresh', [
            'body' => json_encode(['refresh_token' => $refreshToken]),
            'headers' => ['Content-Type: application/json'],
        ]
        );

        if($refreshed && $refreshed['status'] === 200)
        {
            $newToken = $refreshed['body']['access_token'];
            CookieUtilities::set_cookie(key: CookieKeyEnum::ACCESS, value: $newToken, expire: 0);
            CookieUtilities::set_cookie(key: CookieKeyEnum::REFRESH, value: $refreshed['body']['refresh_token'], expire: 0);

            [$status, $respBody, $respType] = ProxyUtilities::request(
                $method,
                $upstream,
                ProxyUtilities::replace_bearer($headers, $newToken),
                $body
            );
        }
        else
        {
            CookieUtilities::delete_all_cookies();
            HttpUtilities::json_response(401, ['detail' => 'Session expired', 'redirect' => '/login']);
        }
    }
    else
    {
        CookieUtilities::delete_all_cookies();
        HttpUtilities::json_response(401, ['detail' => 'Session expired', 'redirect' => '/login']);
    }
}

http_response_code($status);
header('Content-Type: ' . ($respType ?: 'application/json'));
echo $respBody;
die();
