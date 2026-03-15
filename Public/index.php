<?php

use App\Utilities\HttpUtilities;

require_once __DIR__ . '/../vendor/autoload.php';
HttpUtilities::redirect(url: '/dashboard');
