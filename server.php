<?php

/*
 * Router for `php artisan serve` (PHP's built-in server), which Laravel uses instead of its
 * own when this file exists. Same as Laravel's, plus: the built CSS/JS/font files in
 * public/build have a content hash in their names, so browsers may keep them for a year.
 * Without this they came with no caching header and were downloaded again on every visit.
 */

$publicPath = getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

$types = [
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'woff2' => 'font/woff2',
    'woff' => 'font/woff',
    'ttf' => 'font/ttf',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'webp' => 'image/webp',
];

$extension = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
$file = realpath($publicPath.$uri);

if (str_starts_with($uri, '/build/assets/')
    && isset($types[$extension])
    && $file !== false
    && str_starts_with($file, realpath($publicPath.'/build/assets').DIRECTORY_SEPARATOR)
    && is_file($file)) {
    header('Content-Type: '.$types[$extension]);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Content-Length: '.filesize($file));
    readfile($file);

    return true;
}

// Everything else: as Laravel's own router (vendor/laravel/framework/.../resources/server.php)
if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false;
}

$formattedDateTime = date('D M j H:i:s Y');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$remoteAddress = $_SERVER['REMOTE_ADDR'].':'.$_SERVER['REMOTE_PORT'];

file_put_contents('php://stdout', "[$formattedDateTime] $remoteAddress [$requestMethod] URI: $uri\n");

require_once $publicPath.'/index.php';
