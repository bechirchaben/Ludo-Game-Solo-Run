<?php

declare(strict_types=1);

namespace Ludo\Account;

/**
 * Jeton qui vient d'être créé : la seule fois où il existe en clair (réponse `Session`).
 */
final class IssuedToken
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $token,
        public readonly \DateTimeImmutable $expiresAt,
    ) {
    }
}
