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
    private const EVENT_OF = ['roll' => 'dice_rolled', 'move' => 'piece_moved', 'use_ability' => 'ability_used', 'play_card' => 'card_played'];

    /** Ce que le joueur a choisi, comparé à l'événement quand la même clé revient. */
    private const CHOICES_OF = [
        'roll' => [],
        'move' => ['character'],
        'use_ability' => ['character', 'targetSeat', 'targetCharacter'],
        'play_card' => ['card', 'value', 'square', 'ownCharacter', 'targetSeat', 'targetCharacter'],
    ];

    /**
     * @param 'roll'|'move'|'use_ability'|'play_card' $type
     * @param string|null                             $character       personnage à déplacer, ou qui joue sa capacité
     * @param int|null                                $targetSeat      joueur visé par une capacité ou une carte
     * @param string|null                             $targetCharacter personnage visé, avec sa place
     * @param string|null                             $card            carte jouée (CardCode)
     * @param int|null                                $value           valeur choisie avec Dé Pipé
     * @param int|null                                $square          case d'un piège
     * @param string|null                             $ownCharacter    personnage que Renfort fait sortir
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $character = null,
        public readonly ?int $targetSeat = null,
        public readonly ?string $targetCharacter = null,
        public readonly ?string $card = null,
        public readonly ?int $value = null,
        public readonly ?int $square = null,
        public readonly ?string $ownCharacter = null,
    ) {
    }

    /** Vrai si cet événement est celui que la même intention, déjà reçue, a produit. */
    public function produced(GameEvent $event): bool
    {
        $same = array_filter(self::CHOICES_OF[$this->type], fn (string $choice): bool => ($event->params[$choice] ?? null) === $this->{$choice});

        return $event->type === self::EVENT_OF[$this->type] && $same === self::CHOICES_OF[$this->type];
    }

    /** @throws IllegalActionException */
    public function play(GameEngine $engine, GameState $state, int $seat): Transition
    {
        return match ($this->type) {
            'roll' => $engine->roll($state, $seat),
            'move' => $engine->move($state, $seat, $this->character ?? ''),
            'use_ability' => $engine->useAbility($state, $seat, $this->character ?? '', $this->targetSeat, $this->targetCharacter),
            'play_card' => $engine->playCard($state, $seat, $this->card ?? '', [
                'value' => $this->value,
                'square' => $this->square,
                'ownCharacter' => $this->ownCharacter,
                'targetSeat' => $this->targetSeat,
                'targetCharacter' => $this->targetCharacter,
            ]),
        };
    }
}
