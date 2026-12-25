<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\EmptyResponse;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * ETag et 304 (synchronisation.md : le salon interroge toutes les 10 s).
 *
 * Seulement pour une réponse 200 à un GET :
 * - l'empreinte est celle posée par le contrôleur s'il en a mis une (numéro de version),
 *   sinon le sha1 du corps, entre guillemets (ETag « fort », RFC 9110) ;
 * - si If-None-Match la contient (liste, « * », préfixe faible W/ accepté), la réponse
 *   devient 304 sans corps : le client garde sa copie, le réseau ne transporte rien.
 *
 * Il se place en dernier parmi les middlewares de route, au plus près du contrôleur.
 */
final class ETagMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $response = $next->handle($request);
        if (!$request->isMethod('GET') || $response->status !== 200) {
            return $response;
        }

        $etag = $response->header('ETag') ?? '"' . sha1($response->body) . '"';
        $response = $response->withHeader('ETag', $etag);

        $ifNoneMatch = $request->header('If-None-Match');
        if ($ifNoneMatch === null || !self::matches($ifNoneMatch, $etag)) {
            return $response;
        }

        // Un 304 garde les en-têtes de cache (ETag, Cache-Control, Vary), pas ceux du corps.
        $headers = $response->headers();
        unset($headers['content-type'], $headers['content-length']);

        return EmptyResponse::notModified($headers);
    }

    private static function matches(string $ifNoneMatch, string $etag): bool
    {
        $wanted = self::opaque($etag);
        foreach (explode(',', $ifNoneMatch) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*' || self::opaque($candidate) === $wanted) {
                return true;
            }
        }

        return false;
    }

    /** Comparaison faible (RFC 9110 § 13.1.2) : W/"x" et "x" désignent la même version. */
    private static function opaque(string $tag): string
    {
        return str_starts_with($tag, 'W/') ? substr($tag, 2) : $tag;
    }
}
