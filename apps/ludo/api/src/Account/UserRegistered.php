<?php

declare(strict_types=1);

namespace Ludo\Account;

/**
 * Événement « nouveau joueur », envoyé après le COMMIT de l'inscription.
 *
 * Il deviendra le webhook `user.registered` vers n8n (S2-12, contrat d'API W1). Données
 * minimales : jamais l'e-mail (registre RGPD, contrat d'API § 8).
 */
final class UserRegistered
{
    public function __construct(
        public readonly int $userId,
        public readonly string $nickname,
        public readonly \DateTimeImmutable $registeredAt,
    ) {
    }
}
