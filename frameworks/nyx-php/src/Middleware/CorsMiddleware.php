<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\EmptyResponse;
use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * CORS (nyx-php.md § 3.3, étape 3), placé en tête de chaîne.
 *
 * Le front et l'API partagent la même origine (nginx sert les deux) : en usage normal, le
 * navigateur n'envoie pas d'en-tête Origin sur un GET et rien n'est ajouté. Ce middleware
 * n'ouvre l'API qu'aux origines listées (APP_URL), jamais à « * » :
 * - pré-vérification (OPTIONS + Access-Control-Request-Method) : 204 pour une origine
 *   autorisée, sans appeler la suite ; 403 FORBIDDEN pour une autre ;
 * - autre requête d'une origine autorisée : la réponse, erreurs comprises, reçoit
 *   Access-Control-Allow-Origin ; d'une autre origine, rien (le navigateur bloque la lecture).
 *
 * Pas d'Access-Control-Allow-Credentials : l'API s'authentifie par jeton Bearer, pas par cookie.
 */
final class CorsMiddleware implements MiddlewareInterface
{
    private const ALLOWED_METHODS = 'GET, POST, PUT, PATCH, DELETE';
    private const EXPOSED_HEADERS = 'ETag, Retry-After';

    /** @var list<string> origines normalisées (schéma://hôte[:port]) */
    private readonly array $allowedOrigins;

    /**
     * @param list<string> $allowedOrigins adresses complètes (APP_URL) ; seul schéma://hôte[:port] compte
     * @param list<string> $allowedHeaders en-têtes que le client a le droit d'envoyer
     */
    public function __construct(
        array $allowedOrigins,
        private readonly array $allowedHeaders = ['Authorization', 'Content-Type', 'Idempotency-Key', 'If-None-Match'],
        private readonly int $maxAgeSeconds = 600,
    ) {
        if ($allowedOrigins === []) {
            throw new \InvalidArgumentException('CorsMiddleware : au moins une origine autorisée est nécessaire (APP_URL).');
        }
        $this->allowedOrigins = array_values(array_unique(array_map(self::normalizeOrigin(...), $allowedOrigins)));
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $origin = $request->header('Origin');
        if ($origin === null) {
            return $next->handle($request);
        }

        $allowed = in_array($origin, $this->allowedOrigins, true);

        if ($request->isMethod('OPTIONS') && $request->hasHeader('Access-Control-Request-Method')) {
            if (!$allowed) {
                throw HttpException::forbidden('FORBIDDEN', 'Origine non autorisée.');
            }

            return EmptyResponse::noContent([
                'Access-Control-Allow-Origin' => $origin,
                'Access-Control-Allow-Methods' => self::ALLOWED_METHODS,
                'Access-Control-Allow-Headers' => implode(', ', $this->allowedHeaders),
                'Access-Control-Max-Age' => (string) $this->maxAgeSeconds,
                'Vary' => 'Origin',
            ]);
        }

        $response = $next->handle($request);
        if (!$allowed) {
            return $response;
        }

        $vary = $response->header('Vary');

        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Expose-Headers', self::EXPOSED_HEADERS)
            ->withHeader('Vary', $vary === null || $vary === '' ? 'Origin' : $vary . ', Origin');
    }

    /**
     * « HTTP://LocalHost:8080/app/ » devient « http://localhost:8080 », comme l'en-tête Origin
     * qu'envoie un navigateur (port par défaut omis).
     */
    private static function normalizeOrigin(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException(sprintf('CorsMiddleware : origine invalide « %s » (schéma http ou https et hôte attendus).', $url));
        }

        $port = $parts['port'] ?? null;
        $isDefaultPort = $port === null || ($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443);

        return $scheme . '://' . $host . ($isDefaultPort ? '' : ':' . $port);
    }
}
