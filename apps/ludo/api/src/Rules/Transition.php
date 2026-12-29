<?php

declare(strict_types=1);

namespace Ludo\Rules;

/** Résultat d'une action : les événements produits, dans l'ordre, et l'état après eux. */
final class Transition
{
    /** @param non-empty-list<GameEvent> $events */
    public function __construct(
        public readonly GameState $state,
        public readonly array $events,
    ) {
    }
}
