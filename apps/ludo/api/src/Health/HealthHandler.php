<?php

declare(strict_types=1);

namespace Ludo\Health;

use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * GET /api/health (contrat d'API, opération 31).
 *
 * PROVISOIRE pour sa partie « aiguillage » : tant que le routeur n'existe pas (S1-03),
 * ce gestionnaire refuse lui-même les autres adresses (404) et les autres méthodes (405).
 * Au ticket S1-03, il deviendra un simple contrôleur derrière le routeur. Les refus passent
 * déjà par des HttpException : le format d'erreur est celui du noyau de nyx-php.
 */
final class HealthHandler implements RequestHandlerInterface
{
    public function __construct(private readonly DatabaseProbeInterface $database)
    {
    }

    public function handle(Request $request): Response
    {
        if ($request->path !== '/api/health') {
            throw HttpException::notFound('ROUTE_NOT_FOUND', 'Cette adresse n\'existe pas.');
        }
        if (!$request->isMethod('GET')) {
            throw HttpException::methodNotAllowed(['GET']);
        }
        if (!$this->database->isReachable()) {
            throw HttpException::serviceUnavailable('SERVICE_UNAVAILABLE', 'Le service est momentanément indisponible.', 5);
        }

        return JsonResponse::fromData(['status' => 'ok', 'database' => 'ok'], 200, ['Cache-Control' => 'no-store']);
    }
}
