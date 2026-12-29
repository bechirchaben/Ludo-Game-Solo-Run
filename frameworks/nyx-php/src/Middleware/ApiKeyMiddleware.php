<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Accès d'un service (automatisation, tâche externe) par une clé dédiée, dans un en-tête.
 *
 * La clé n'est pas une identité : elle n'ouvre que les routes qui portent ce middleware.
 *
 * - Clé juste : la requête passe.
 * - Clé absente ou fausse : 401 UNAUTHENTICATED ; mais 403 FORBIDDEN si la requête porte un
 *   jeton d'utilisateur (`Authorization`) : son compte est peut-être connu, il n'a pas ce droit.
 */
final class ApiKeyMiddleware implements MiddlewareInterface
{
    private const MIN_KEY_LENGTH = 32;

    public function __construct(
        private readonly string $header,
        #[\SensitiveParameter] private readonly string $key,
    ) {
        // Une clé vide (variable oubliée) serait égale à un en-tête vide : tout le monde passerait.
        if (strlen($key) < self::MIN_KEY_LENGTH) {
            throw new \InvalidArgumentException(sprintf('La clé attendue dans %s doit compter au moins %d caractères (openssl rand -hex 32).', $header, self::MIN_KEY_LENGTH));
        }
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        // Comparaison en temps constant : sa durée ne dit pas combien de caractères sont justes.
        if (hash_equals($this->key, $request->header($this->header) ?? '')) {
            return $next->handle($request);
        }

        throw $request->header('Authorization') !== null
            ? HttpException::forbidden()
            : HttpException::unauthorized();
    }
}
