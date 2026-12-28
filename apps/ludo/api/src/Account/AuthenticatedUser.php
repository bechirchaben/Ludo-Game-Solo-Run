<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Middleware\IdentityInterface;

/**
 * Le compte connecté, attaché à la requête par AuthMiddleware (attribut `identity`).
 *
 * `tokenId` désigne la session utilisée : la déconnexion ne révoque qu'elle (INT-AUTH-03).
 */
final class AuthenticatedUser implements IdentityInterface
{
    public function __construct(
        public readonly int $userId,
        public readonly int $tokenId,
        public readonly string $role,
    ) {
    }

    /** Clé du compteur de débit : le compte, pas la session (deux onglets partagent la limite). */
    public function identifier(): string
    {
        return (string) $this->userId;
    }
}
