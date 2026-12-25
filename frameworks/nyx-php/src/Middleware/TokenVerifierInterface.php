<?php

declare(strict_types=1);

namespace Nyx\Middleware;

/**
 * Vérification d'un jeton d'accès, implémentée par l'application (table des jetons,
 * empreinte, expiration, révocation). Le framework ne sait pas comment un jeton est stocké.
 */
interface TokenVerifierInterface
{
    /** L'identité du jeton, ou null s'il est inconnu, expiré ou révoqué. */
    public function verify(string $token): ?IdentityInterface;
}
