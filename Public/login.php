<?php

use App\Enumerators\CookieKeyEnum;
use App\TwigHandling\PageBuilder;
use App\Utilities\ApiUtilities;
use App\Utilities\CookieUtilities;
use App\Utilities\HttpUtilities;

if(CookieUtilities::get_cookie(key: CookieKeyEnum::ACCESS) !== null)
{
    HttpUtilities::redirect('/dashboard');
}


if($_SERVER['REQUEST_METHOD'] === 'GET')
{
    PageBuilder::render(
        template : '/Pages/login.html.twig',
        variables: [
            'LoginError' => $_GET['error'] ?? null,
            'LastUsername' => $_GET['username'] ?? '',
        ],
        useAuth  : false,
    );
}

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if(!$username || !$password)
    {
        HttpUtilities::redirect_to_login('Username and password are required.', $username);
    }

    $response = ApiUtilities::call_api(
        method: 'POST',
        path: '/auth/token',
        options: [
            'body' => http_build_query(['username' => $username, 'password' => $password]),
            'headers' => ['Content-Type: application/x-www-form-urlencoded'],
        ]
    );

    if($response === null)
    {
        HttpUtilities::redirect_to_login('Could not reach the API server. Is it running?', $username);
    }

    match ($response['status'])
    {
        401 => HttpUtilities::redirect_to_login('Invalid username or password.', $username),
        400 => HttpUtilities::redirect_to_login($response['body']['detail'] ?? 'Account is disabled.', $username),
        200 => null,
        default => HttpUtilities::redirect_to_login('Unexpected server error - please try again.', $username),
    };

    $tokens = $response['body'];

    CookieUtilities::set_cookie(key: CookieKeyEnum::ACCESS, value: $tokens['access_token'], expire: time() + 3600);
    CookieUtilities::set_cookie(key: CookieKeyEnum::REFRESH, value: $tokens['refresh_token'], expire: time() + 2592000);

    $intended = $_GET['redirect'] ?? '';
    $safe = $intended && str_starts_with($intended, '/') && !str_starts_with($intended, '//');
    HttpUtilities::redirect($safe ? $intended : '/dashboard');
}
