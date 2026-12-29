<?php

declare(strict_types=1);

namespace Ludo\Game;

/**
 * Événement « partie terminée » (transition P7), envoyé après le COMMIT du dernier coup.
 * Le classement est déjà figé en base : qui en a besoin le lit là (webhook `game.finished`).
 */
final class GameFinished
{
    public function __construct(
        public readonly int $gameId,
        public readonly \DateTimeImmutable $finishedAt,
    ) {
    }
}
