<?php

declare(strict_types=1);

namespace Ludo\Health;

use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;

/**
 * GET /api/health (contrat d'API, opération 31) : l'API répond et la base est joignable.
 *
 * Depuis S1-03, le routeur se charge des 404 et 405 : ce contrôleur ne traite que son cas.
 */
final class HealthController
{
    public function __construct(private readonly DatabaseProbeInterface $database)
    {
    }

    public function show(Request $request): Response
    {
        if (!$this->database->isReachable()) {
            throw HttpException::serviceUnavailable('SERVICE_UNAVAILABLE', 'Le service est momentanément indisponible.', 5);
        }

        return JsonResponse::fromData(['status' => 'ok', 'database' => 'ok'], 200, ['Cache-Control' => 'no-store']);
    }
}
