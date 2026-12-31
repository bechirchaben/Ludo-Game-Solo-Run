<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\IllegalActionException;
use Ludo\Rules\Transition;

/**
 * Intention d'un joueur, déjà validée dans sa forme : ce qu'il demande, jamais un résultat.
 *
 * @pattern Command
 */
final class GameAction
{
    /** Événement produit par chaque intention : c'est lui qui porte la clé d'idempotence. */
    private const EVENT_OF = ['roll' => 'dice_rolled', 'move' => 'piece_moved', 'use_ability' => 'ability_used'];

    /**
     * @param 'roll'|'move'|'use_ability' $type
     * @param string|null                 $character       personnage à déplacer, ou qui joue sa capacité
     * @param int|null                    $targetSeat      cible d'une capacité
     * @param string|null                 $targetCharacter cible du Chevalier ou du Mage
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $character = null,
        public readonly ?int $targetSeat = null,
        public readonly ?string $targetCharacter = null,
    ) {
    }

    /** Vrai si cet événement est celui que la même intention, déjà reçue, a produit. */
    public function produced(GameEvent $event): bool
    {
        return $event->type === self::EVENT_OF[$this->type]
            && ($event->params['character'] ?? null) === $this->character
            && ($event->params['targetSeat'] ?? null) === $this->targetSeat
            && ($event->params['targetCharacter'] ?? null) === $this->targetCharacter;
    }

    /** @throws IllegalActionException */
    public function play(GameEngine $engine, GameState $state, int $seat): Transition
    {
        return match ($this->type) {
            'roll' => $engine->roll($state, $seat),
            'move' => $engine->move($state, $seat, $this->character ?? ''),
            'use_ability' => $engine->useAbility($state, $seat, $this->character ?? '', $this->targetSeat, $this->targetCharacter),
        };
    }
}
