<?php
// Public/logout.php

use App\Enumerators\CookieKeyEnum;
use App\TwigHandling\PageBuilder;
use App\Utilities\ApiUtilities;
use App\Utilities\CookieUtilities;

$refreshToken = CookieUtilities::get_cookie(key: CookieKeyEnum::REFRESH);
if($refreshToken)
{
    ApiUtilities::call_api('POST', '/auth/logout', [
        'body' => json_encode(['refresh_token' => $refreshToken], JSON_THROW_ON_ERROR),
        'headers' => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . (CookieUtilities::get_cookie(key: CookieKeyEnum::ACCESS)),
        ],
    ]
    );
}

CookieUtilities::delete_all_cookies();
