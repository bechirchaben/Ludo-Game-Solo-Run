<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Horloge arrêtée, que le test avance à la main : « 31 secondes plus tard, le minuteur
 * a expiré » se vérifie sans attendre et donne toujours le même résultat.
 */
final class FrozenClock implements ClockInterface
{
    private \DateTimeImmutable $now;

    public function __construct(\DateTimeImmutable|string $now = '2027-01-01T00:00:00Z')
    {
        $this->now = is_string($now)
            ? new \DateTimeImmutable($now, new \DateTimeZone('UTC'))
            : $now;
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    /** @param string $interval par exemple « +30 seconds » ou « -1 day » */
    public function advance(string $interval): void
    {
        $next = $this->now->modify($interval);
        if ($next === false) {
            throw new \InvalidArgumentException(sprintf('Intervalle invalide : « %s ».', $interval));
        }
        $this->now = $next;
    }

    public function set(\DateTimeImmutable $now): void
    {
        $this->now = $now;
    }
}
