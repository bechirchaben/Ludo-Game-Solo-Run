<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Authentification par jeton : `Authorization: Bearer <jeton>`.
 *
 * Le jeton est soumis au vérificateur de l'application ; l'identité obtenue est attachée à
 * la requête (attribut `identity`). Sinon, 401 UNAUTHENTICATED avec `WWW-Authenticate: Bearer`
 * (RFC 6750), que l'en-tête manque, soit mal formé ou que le jeton soit refusé : le client
 * n'apprend pas pourquoi.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public const IDENTITY_ATTRIBUTE = 'identity';

    /** Jeton au format b64token de la RFC 6750 ; le schéma « Bearer » est insensible à la casse. */
    private const BEARER = '/^Bearer +([A-Za-z0-9\-._~+\/]+=*)$/i';

    public function __construct(private readonly TokenVerifierInterface $verifier)
    {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $header = trim($request->header('Authorization') ?? '');
        if (preg_match(self::BEARER, $header, $match) !== 1) {
            throw self::unauthenticated();
        }

        $identity = $this->verifier->verify($match[1]);
        if ($identity === null) {
            throw self::unauthenticated();
        }

        return $next->handle($request->withAttribute(self::IDENTITY_ATTRIBUTE, $identity));
    }

    private static function unauthenticated(): HttpException
    {
        return new HttpException(401, 'UNAUTHENTICATED', 'Authentification requise.', [], ['WWW-Authenticate' => 'Bearer']);
    }
}
