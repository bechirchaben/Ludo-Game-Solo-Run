<?php

declare(strict_types=1);

/**
 * Serveur d'essai de CurlHttpClientTest (php -S) : renvoie en JSON ce qu'il a reçu.
 * /slow répond après 3 s, /moved redirige, /failure répond 500.
 */

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($path === '/slow') {
    sleep(3);
}
if ($path === '/moved') {
    header('Location: /elsewhere', true, 302);
}
if ($path === '/failure') {
    http_response_code(500);
}
header('Content-Type: application/json');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'path' => $path,
    'body' => file_get_contents('php://input'),
    'signature' => $_SERVER['HTTP_X_SIGNATURE'] ?? null,
    'type' => $_SERVER['CONTENT_TYPE'] ?? null,
], JSON_THROW_ON_ERROR);
