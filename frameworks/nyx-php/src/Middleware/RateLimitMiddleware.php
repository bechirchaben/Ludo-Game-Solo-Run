<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;
use Nyx\Routing\RouteMatch;

/**
 * Limitation du débit : 429 RATE_LIMITED avec `Retry-After` au-delà de la limite.
 *
 * Compteur choisi :
 * - **qui** : l'identité si AuthMiddleware est passé avant (`id:…`), sinon l'IP (`ip:…`) ;
 * - **quoi** : une route qui fixe sa limite avec `rateLimit()` a son propre compteur
 *   (connexion : 10 par minute et par IP) ; toutes les autres partagent le compteur général.
 *
 * La limite générale vaut 120 par défaut (RATE_LIMIT_PER_MINUTE de l'application).
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    private const SHARED_BUCKET = '*';

    /** @param positive-int $perMinute vérifiée ci-dessous pour un appelant non typé */
    public function __construct(
        private readonly RateLimiterInterface $limiter,
        private readonly int $perMinute = 120,
    ) {
        if ($perMinute < 1) {
            throw new \InvalidArgumentException(sprintf('Limite de débit invalide : %d (au moins 1).', $perMinute));
        }
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $match = $request->attribute(RouteMatch::ATTRIBUTE);
        $routeLimit = $match instanceof RouteMatch ? $match->route->rateLimitPerMinute() : null;
        $bucket = $routeLimit !== null && $match instanceof RouteMatch ? $match->route->describe() : self::SHARED_BUCKET;

        $identity = $request->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);
        $client = $identity instanceof IdentityInterface ? 'id:' . $identity->identifier() : 'ip:' . $request->ip();

        $result = $this->limiter->hit($bucket . '|' . $client, $routeLimit ?? $this->perMinute);
        if (!$result->allowed) {
            throw HttpException::tooManyRequests($result->retryAfter);
        }

        return $next->handle($request);
    }
}
