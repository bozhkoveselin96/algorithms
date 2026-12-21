<?php

declare(strict_types=1);

// Router for PHP's built-in server in the one-container image:
// /api/* goes to the API, existing files are served as they are,
// and every other path falls back to the React app.

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/public/index.php';
    return true;
}

$file = realpath($_SERVER['DOCUMENT_ROOT'] . $path);
if ($path !== '/' && $file !== false && is_file($file) && str_starts_with($file, realpath($_SERVER['DOCUMENT_ROOT']))) {
    if (str_starts_with($path, '/assets/')) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }
    return false;
}

header('Content-Type: text/html; charset=utf-8');
readfile($_SERVER['DOCUMENT_ROOT'] . '/index.html');
return true;
