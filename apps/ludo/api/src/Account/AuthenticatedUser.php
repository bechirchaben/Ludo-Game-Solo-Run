<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Http\Request;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Middleware\IdentityInterface;

/**
 * Le compte connecté, attaché à la requête par AuthMiddleware (attribut `identity`).
 *
 * `tokenId` désigne la session utilisée : la déconnexion ne révoque qu'elle (INT-AUTH-03).
 *
 * @pattern Factory (of)
 */
final class AuthenticatedUser implements IdentityInterface
{
    public function __construct(
        public readonly int $userId,
        public readonly int $tokenId,
        public readonly string $role,
    ) {
    }

    /** Le compte de la requête ; une route sans AuthMiddleware est une erreur de câblage. */
    public static function of(Request $request): self
    {
        $identity = $request->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);

        return $identity instanceof self
            ? $identity
            : throw new \LogicException(sprintf('%s %s doit passer par AuthMiddleware.', $request->method, $request->path));
    }

    /** Clé du compteur de débit : le compte, pas la session (deux onglets partagent la limite). */
    public function identifier(): string
    {
        return (string) $this->userId;
    }
}
