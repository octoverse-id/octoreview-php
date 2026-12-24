<?php

declare(strict_types=1);

// A router for `php -S`: logs each request, then answers like the server and its media storage.
// ProxyTest runs it twice, as the real destination and as an attacker's proxy.

$uri = (string) $_SERVER['REQUEST_URI'];
$method = (string) $_SERVER['REQUEST_METHOD'];
$log = (string) getenv('REQUEST_LOG');
file_put_contents($log, $method . ' ' . (parse_url($uri, PHP_URL_PATH) ?: $uri) . "\n", FILE_APPEND);

$fixture = static fn(string $id): string => (string) file_get_contents(dirname(__DIR__, 2) . "/testdata/fixtures/{$id}.json");

if ($method === 'PUT') {
    http_response_code(204);

    return;
}
header('Content-Type: application/json');
if ($method === 'POST' && str_ends_with((string) parse_url($uri, PHP_URL_PATH), '/media')) {
    $intent = json_decode($fixture('createMediaUpload'), true);
    $intent['data']['upload']['url'] = 'http://' . $_SERVER['HTTP_HOST'] . '/storage/key.png?signature=secret';
    $intent['data']['upload']['expires_at'] = gmdate(DATE_ATOM, time() + 900);
    http_response_code(201);
    echo json_encode($intent);

    return;
}
echo $fixture($method === 'POST' ? 'completeMediaUpload' : 'getEntity');
