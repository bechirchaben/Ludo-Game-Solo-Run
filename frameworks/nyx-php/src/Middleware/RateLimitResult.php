<?php

declare(strict_types=1);

namespace Nyx\Middleware;

/**
 * Réponse du compteur de débit : admis (avec le nombre de passages restants) ou refusé
 * (avec le nombre de secondes à attendre, au moins 1).
 */
final class RateLimitResult
{
    private function __construct(
        public readonly bool $allowed,
        public readonly int $remaining,
        public readonly int $retryAfter,
    ) {
    }

    public static function allowed(int $remaining): self
    {
        if ($remaining < 0) {
            throw new \InvalidArgumentException(sprintf('Nombre de passages restants négatif : %d.', $remaining));
        }

        return new self(true, $remaining, 0);
    }

    public static function refused(int $retryAfterSeconds): self
    {
        return new self(false, 0, max(1, $retryAfterSeconds));
    }
}
