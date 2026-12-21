<?php

/**
 * Front controller for the JSON API.
 *
 * Development:  php -S 0.0.0.0:8000 public/index.php
 * The React dev server proxies every /api request here.
 */

declare(strict_types=1);

use Algorithms\Http\Api;

require dirname(__DIR__) . '/vendor/autoload.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$response = new Api()->handle(
    method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
    path: $path,
    query: array_filter($_GET, is_string(...)),
    body: (string) file_get_contents('php://input'),
);

http_response_code($response->status);
header('Content-Type: application/json; charset=utf-8');
echo $response->encode();
