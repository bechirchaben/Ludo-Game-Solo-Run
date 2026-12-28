<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Middleware\TokenVerifierInterface;

/**
 * Sessions de l'API (ADR 003) : créer un jeton, le vérifier (AuthMiddleware), le révoquer.
 */
interface SessionTokensInterface extends TokenVerifierInterface
{
    /** Nouveau jeton pour le compte, valable AUTH_TOKEN_TTL secondes. */
    public function issue(int $userId): IssuedToken;

    public function verify(#[\SensitiveParameter] string $token): ?AuthenticatedUser;

    /** Révoque une session ; sans effet si elle l'est déjà. */
    public function revoke(int $tokenId): void;
}
