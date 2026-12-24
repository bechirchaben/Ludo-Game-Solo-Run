<?php

declare(strict_types=1);

/**
 * Point d'entrée PROVISOIRE de l'API (S1-01, #22).
 *
 * Il prouve seulement que la chaîne nginx → PHP-FPM → PostgreSQL fonctionne, avec la
 * route GET /api/health du contrat (opération 31). Il sera remplacé par le noyau de
 * nyx-php au ticket S1-02, qui reprendra la même route et le même format de réponse.
 */

/** Envoie une réponse JSON et termine la requête. */
function sendJson(int $status, array $body, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
    echo json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Format d'erreur unique de l'API (contrat-api.md § 5). */
function sendError(int $status, string $code, string $message, array $headers = []): never
{
    sendJson($status, ['error' => ['code' => $code, 'message' => $message]], $headers);
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path !== '/api/health') {
    sendError(404, 'ROUTE_NOT_FOUND', "Cette adresse n'existe pas.");
}

if ($method !== 'GET') {
    sendError(405, 'METHOD_NOT_ALLOWED', "Cette méthode n'est pas prévue pour cette adresse.", ['Allow' => 'GET']);
}

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: 'db',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_NAME') ?: 'ludo',
);

try {
    $pdo = new PDO($dsn, (string) getenv('DB_USER'), (string) getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    // Requête constante, sans aucune donnée externe.
    $pdo->query('SELECT 1');
} catch (PDOException $exception) {
    // Le détail (hôte, utilisateur…) va dans les journaux, jamais dans la réponse.
    error_log('health: base injoignable : ' . $exception->getMessage());
    sendError(503, 'SERVICE_UNAVAILABLE', 'Le service est momentanément indisponible.', ['Retry-After' => '5']);
}

sendJson(200, ['status' => 'ok', 'database' => 'ok']);
