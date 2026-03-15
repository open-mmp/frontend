<?php

use App\Utilities\UUIDUtilities;

require_once __DIR__ . '/../vendor/autoload.php';

$path      = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$publicDir = __DIR__ . '/../Public';

if ($path === '/') {
    require_once "$publicDir/index.php";
    return true;
}

$phpFile = "$publicDir$path.php";
if (is_file($phpFile)) {
    require_once $phpFile;
    return true;
}

$rawFile = "$publicDir$path";
if (is_file($rawFile)) {
    return false;
}

$routes = [
    '#^/api/.+$#' => __DIR__ . '/../RoutedPages/ApiProxy.php',
    '#^/device/' . UUIDUtilities::$Regex . '$#' => __DIR__ . '/../RoutedPages/SpecificDevice.php',
];

foreach ($routes as $pattern => $file) {
    if (preg_match($pattern, $path)) {
        require_once $file;
        return true;
    }
}

echo 404;
die();
