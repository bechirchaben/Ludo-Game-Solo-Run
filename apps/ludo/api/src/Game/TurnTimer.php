<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\Transition;
use Nyx\Support\ClockInterface;

/**
 * Minuteur de tour (règles § 4.3 et § 8) : 30 secondes par décision, mesurées par l'horloge du
 * serveur. L'échéance est stockée avec la partie ; rien ne « sonne » : elle est comparée à
 * l'heure à chaque interrogation, à chaque commande et par `timers:tick`.
 */
final class TurnTimer
{
    private const SECONDS = 30;

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function isDue(?\DateTimeImmutable $deadline): bool
    {
        return $deadline !== null && $deadline <= $this->clock->now();
    }

    /**
     * Échéance après une action. Elle repart à chaque nouvelle décision, mais pas quand un autre
     * joueur abandonne hors de son tour (seul événement de l'action) : le joueur au trait n'y
     * gagne pas 30 secondes.
     *
     * @param \DateTimeImmutable|null $current échéance d'avant l'action ; null au lancement
     */
    public function next(Transition $transition, ?\DateTimeImmutable $current): ?\DateTimeImmutable
    {
        if ($transition->state->result !== null) {
            return null;
        }
        $sameDecision = array_column($transition->events, 'type') === ['player_abandoned'];

        return $current !== null && $sameDecision ? $current : $this->clock->now()->modify('+' . self::SECONDS . ' seconds');
    }
}
