<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * L'heure est une dépendance comme une autre : la recevoir par injection permet
 * de la figer dans un test (FrozenClock). Aucun test ne dépend de l'heure réelle (ADR 008).
 */
interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
