<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Signature HMAC-SHA256 horodatée d'un corps HTTP : `sha256=<hex>` sur `"<horodatage>.<corps>"`.
 *
 * - Le secret partagé prouve l'origine ; la moindre modification du corps change la signature.
 * - L'horodatage est signé avec le corps : un tiers ne peut pas le rajeunir. Le destinataire
 *   refuse un envoi de plus de 5 minutes, ce qui limite le rejeu d'une requête interceptée.
 */
final class HmacSigner
{
    private const PREFIX = 'sha256=';

    private const MIN_SECRET_LENGTH = 32;

    public function __construct(
        #[\SensitiveParameter] private readonly string $secret,
        private readonly ClockInterface $clock,
    ) {
        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new \InvalidArgumentException(sprintf('Le secret de signature doit compter au moins %d caractères (openssl rand -hex 32).', self::MIN_SECRET_LENGTH));
        }
    }

    /** @param string $timestamp secondes depuis 1970, tel qu'il est envoyé dans l'en-tête */
    public function sign(string $timestamp, string $body): string
    {
        return self::PREFIX . hash_hmac('sha256', $timestamp . '.' . $body, $this->secret);
    }

    /** Vrai si la signature est la bonne et l'horodatage à moins de $toleranceSeconds de maintenant. */
    public function verify(string $timestamp, string $body, string $signature, int $toleranceSeconds = 300): bool
    {
        // Comparaison en temps constant : sa durée ne dit pas combien de caractères sont justes.
        return hash_equals($this->sign($timestamp, $body), $signature)
            && preg_match('/^\d{1,12}$/D', $timestamp) === 1
            && abs($this->clock->now()->getTimestamp() - (int) $timestamp) <= $toleranceSeconds;
    }
}
