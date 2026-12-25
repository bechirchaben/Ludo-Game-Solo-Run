<?php

declare(strict_types=1);

namespace Nyx\Support;

/** Heure réelle, toujours en UTC (le contrat d'API date tout en UTC). */
final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
