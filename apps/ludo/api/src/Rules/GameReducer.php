<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Applique un événement à un état. **Aucun hasard et aucune décision** : tout ce qui a été tiré
 * est dans l'événement. Rejouer l'historique redonne donc exactement la même partie.
 *
 * Le moteur passe lui aussi par cette classe : un coup joué et un coup rejoué suivent le même code.
 *
 * @phpstan-import-type Turn from GameState
 * @phpstan-import-type Result from GameState
 *
 * @pattern Event Sourcing
 */
final class GameReducer
{
    /** Personnages à amener à l'arrivée pour gagner (règles § 9.3, changé de 4 à 2 le 29/12/2026). */
    public const PIECES_TO_WIN = 2;

    public function __construct(private readonly MoveRules $rules, private readonly Track $track)
    {
    }

    /** @param iterable<GameEvent> $events historique, `game_started` en premier */
    public function replay(iterable $events): GameState
    {
        $state = null;
        foreach ($events as $event) {
            $state = $this->apply($state, $event);
        }

        return $state ?? throw new \LogicException('Historique vide : rien à rejouer.');
    }

    /** @param GameState|null $state null seulement avant `game_started` */
    public function apply(?GameState $state, GameEvent $event): GameState
    {
        if ($event->type === 'game_started') {
            return $this->started(new StateReader($event->randomness ?? []));
        }
        $next = clone ($state ?? throw new \LogicException('L\'historique doit commencer par game_started.'));
        $params = new StateReader($event->params);
        match ($event->type) {
            'card_drawn' => $this->cardDrawn($next, self::seat($event), new StateReader($event->randomness ?? [])),
            'card_played' => $this->cardPlayed($next, $params, self::seat($event)),
            'ability_used' => $this->abilityUsed($next, $params, $event),
            'dice_rolled' => $this->diceRolled($next, $params, $event->isAutomatic),
            'piece_moved' => $this->pieceMoved($next, $params, $event->isAutomatic),
            'player_abandoned' => $this->left($next, self::seat($event), 'abandoned'),
            'player_excluded' => $this->left($next, self::seat($event), 'excluded'),
            'turn_ended' => $this->turnEnded($next),
            'turn_skipped' => $this->turnSkipped($next),
            'game_finished' => $this->finished($next, $params->string('endReason')),
            default => throw new \LogicException('Événement inconnu : ' . $event->type),
        };

        return $next;
    }

    /** Tirages du lancement (S2-05) : premier joueur, mains, ordre des paquets. */
    private function started(StateReader $deal): GameState
    {
        $players = [];
        $pieces = [];
        $hands = $deal->child('hands');
        foreach ($hands->intKeys() as $seat) {
            $players[$seat] = ['status' => 'active', 'hand' => $hands->strings((string) $seat), 'cursed' => false, 'autoTurns' => 0, 'stolenCard' => null, 'skip' => false];
            foreach (MoveRules::CHARACTERS as $character) {
                $pieces[] = ['seat' => $seat, 'character' => $character, 'progress' => Track::BASE];
            }
        }
        $firstSeat = $deal->int('firstSeat');
        $decks = $deal->child('decks');

        return new GameState(1, $firstSeat, self::newTurn($firstSeat), $players, $pieces, [
            'day' => ['draw' => $decks->strings('day'), 'discard' => []],
            'dark' => ['draw' => $decks->strings('dark'), 'discard' => []],
        ]);
    }

    private function cardDrawn(GameState $state, int $seat, StateReader $randomness): void
    {
        // Paquet vide : la défausse a été remélangée, son nouvel ordre est dans l'événement (§ 6.1).
        $reshuffled = $randomness->strings('reshuffled');
        if ($reshuffled !== []) {
            $state->decks['day'] = ['draw' => $reshuffled, 'discard' => []];
        }
        $card = array_shift($state->decks['day']['draw']);
        if ($card === null || $card !== $randomness->string('card')) {
            throw new \LogicException('La carte piochée n\'est pas celle du dessus du paquet : historique incohérent.');
        }
        $state->players[$seat]['hand'][] = $card;
    }

    private function diceRolled(GameState $state, StateReader $params, bool $isAutomatic): void
    {
        $seat = $state->turn['seat'];
        $after = $this->rules->afterRoll($state->pieces, $seat, $params->int('raw'), $state->players[$seat]['cursed'], $state->turn['consecutiveSixes'], jump: $state->turn['jump']);
        $state->players[$seat]['cursed'] = false;
        $state->turn['state'] = $after['outcome'] === 'move' ? 'move' : 'end';
        $state->turn['decided'] = $state->turn['decided'] || !$isAutomatic;
        $state->turn['consecutiveSixes'] = $after['value'] === 6 ? $state->turn['consecutiveSixes'] + 1 : 0;
        $state->turn['dice'] = ['raw' => $params->int('raw'), 'value' => $after['value'], 'forced' => $params->flag('forced')];
        $state->turn['forced'] = null;
    }

    /** Carte jouée (T5, § 6) : elle quitte la main pour la défausse, puis fait son effet. */
    private function cardPlayed(GameState $state, StateReader $params, int $seat): void
    {
        $card = $params->string('card');
        $index = array_search($card, $state->players[$seat]['hand'], true);
        if ($index === false) {
            throw new \LogicException('Carte absente de la main : historique incohérent.');
        }
        $hand = $state->players[$seat]['hand'];
        unset($hand[$index]);
        $state->players[$seat]['hand'] = array_values($hand);
        $state->decks['day']['discard'][] = $card;
        $state->turn['decided'] = true;
        $state->turn['cardPlayed'] = true;
        match ($card) {
            'LOADED_DIE' => $state->turn['forced'] = $params->int('value'),
            'DOUBLE_SPRINT' => $state->turn['sprint'] = true,
            'CURSED_ROLL' => $this->curse($state, $params->int('targetSeat')),
            'PIT_TRAP', 'SPIKE_TRAP' => $state->traps[] = ['square' => $params->int('square'), 'ownerSeat' => $seat, 'card' => $card],
            default => null,
        };
        foreach ($params->children('moves') as $move) {
            $this->place($state, $move->int('seat'), $move->string('character'), $move->int('to'));
        }
    }

    private function curse(GameState $state, int $seat): void
    {
        $state->players[$seat] = array_merge($state->players[$seat], ['cursed' => true]);
    }

    /** Capacité (T6) : les déplacements sont dans l'événement ; le tour reste en phase Action. */
    private function abilityUsed(GameState $state, StateReader $params, GameEvent $event): void
    {
        $state->turn['decided'] = true;
        $state->turn['abilityUsed'] = true;
        // Le saut attend le Cheval ; il n'est pas perdu si un autre personnage joue d'abord.
        $state->turn['jump'] = $params->string('character') === 'horse';
        foreach ($params->children('moves') as $move) {
            $this->place($state, $move->int('seat'), $move->string('character'), $move->int('to'));
        }
        if ($event->randomness !== null) {
            $this->steal($state, self::seat($event), $params->int('targetSeat'), (new StateReader($event->randomness))->int('index'));
        }
    }

    /** Vol à la Tire : la carte change de main ; seuls les deux joueurs concernés la connaissent (§ 10). */
    private function steal(GameState $state, int $thief, int $victim, int $index): void
    {
        $hand = $state->players[$victim]['hand'];
        $card = $hand[$index] ?? throw new \LogicException('Aucune carte à cet index : historique incohérent.');
        unset($hand[$index]);
        $state->players[$victim] = array_merge($state->players[$victim], ['hand' => array_values($hand), 'stolenCard' => $card]);
        $state->players[$thief] = array_merge($state->players[$thief], ['hand' => [...$state->players[$thief]['hand'], $card], 'stolenCard' => $card]);
    }

    private function pieceMoved(GameState $state, StateReader $params, bool $isAutomatic): void
    {
        $seat = $state->turn['seat'];
        $captured = $params->optional('captured');
        $character = $params->string('character');
        $this->place($state, $seat, $character, $params->int('to'));
        $state->turn['jump'] = $state->turn['jump'] && $character !== 'horse';
        if ($captured !== null) {
            $this->place($state, $captured->int('seat'), $captured->string('character'), Track::BASE);
        }
        if ($params->has('trap')) {
            $this->springTrap($state, $character, $params->int('to'), $params->child('trap'));
        }
        // Si ce coup donne la victoire, `game_finished` suit et ferme le tour.
        $state->turn['state'] = $this->rules->grantsExtraRoll($state->turn['dice']['value'] ?? 0, $captured !== null, $state->turn['dice']['forced'] ?? false) ? 'bonus_roll' : 'end';
        $state->turn['decided'] = $state->turn['decided'] || !$isAutomatic;
    }

    /** Piège déclenché (§ 6.1) : il est retiré, puis fait reculer le personnage ou passer un tour. */
    private function springTrap(GameState $state, string $character, int $progress, StateReader $trap): void
    {
        $seat = $state->turn['seat'];
        $square = $this->track->squareOf($seat, $progress);
        $state->traps = array_values(array_filter($state->traps, static fn (array $posed): bool => $posed['square'] !== $square));
        $this->place($state, $seat, $character, $trap->int('to'));
        if ($trap->string('card') === 'PIT_TRAP') {
            $state->players[$seat]['skip'] = true;
        }
    }

    /** Abandon ou exclusion (§ 9.2) : personnages et pièges retirés, cartes défaussées. */
    private function left(GameState $state, int $seat, string $status): void
    {
        $state->pieces = array_values(array_filter($state->pieces, static fn (array $piece): bool => $piece['seat'] !== $seat));
        $state->traps = array_values(array_filter($state->traps, static fn (array $trap): bool => $trap['ownerSeat'] !== $seat));
        // Seules des cartes Jour existent en main avant le Tour Nocturne (S3-08).
        $player = $state->players[$seat];
        array_push($state->decks['day']['discard'], ...$player['hand']);
        $state->players[$seat] = ['status' => $status, 'hand' => [], 'cursed' => false, 'autoTurns' => $player['autoTurns'], 'stolenCard' => null, 'skip' => false];
        $state->departures[] = $seat;
        if ($state->turn['seat'] === $seat) {
            $state->turn['state'] = 'end';
        }
    }

    /** Compteur de tours automatiques, puis joueur suivant (transition T20). */
    private function turnEnded(GameState $state): void
    {
        $seat = $state->turn['seat'];
        $state->players[$seat]['autoTurns'] = $state->turn['decided'] ? 0 : $state->players[$seat]['autoTurns'] + 1;
        $this->startNextTurn($state);
    }

    /** Fosse Piégée : tour passé en entier, sans pioche ; il ne compte pas comme automatique (T1). */
    private function turnSkipped(GameState $state): void
    {
        $state->players[$state->turn['seat']]['skip'] = false;
        $this->startNextTurn($state);
    }

    private function startNextTurn(GameState $state): void
    {
        [$next, $isNewRound] = $this->nextSeat($state);
        $state->round += $isNewRound ? 1 : 0;
        $state->turn = self::newTurn($next, $this->isReplayed($state));
    }

    /** Sprint Double : le joueur rejoue, s'il est encore dans la partie. */
    private function isReplayed(GameState $state): bool
    {
        return $state->turn['sprint'] && $state->players[$state->turn['seat']]['status'] === 'active';
    }

    private function finished(GameState $state, string $endReason): void
    {
        $state->turn['state'] = 'end';
        $state->result = ['endReason' => $endReason, 'ranking' => $this->ranking($state)];
    }

    /**
     * Place suivante encore en jeu, et si un nouveau tour de table commence. Un tour bonus (Sprint
     * Double) garde la même place et ne compte pas dans le tour de table (§ 7). L'ordre part du
     * premier joueur, même s'il a quitté la partie : le compte des tours reste stable.
     *
     * @return array{int, bool}
     */
    public function nextSeat(GameState $state): array
    {
        if ($this->isReplayed($state)) {
            return [$state->turn['seat'], false];
        }
        $order = self::orderFrom($state->firstSeat, array_keys($state->players));
        $active = $state->activeSeats();
        $position = (int) array_search($state->turn['seat'], $order, true);
        foreach (array_slice($order, $position + 1) as $seat) {
            if (in_array($seat, $active, true)) {
                return [$seat, false];
            }
        }
        foreach ($order as $seat) {
            if (in_array($seat, $active, true)) {
                return [$seat, true];
            }
        }

        throw new \LogicException('Aucun joueur actif : la partie devrait être finie.');
    }

    public function hasWon(GameState $state, int $seat): bool
    {
        return $this->score($state, $seat)['piecesArrived'] >= self::PIECES_TO_WIN;
    }

    /**
     * Classement (§ 9.3) : personnages arrivés, somme des progressions, ordre de passage. Les
     * joueurs partis sont derniers, le premier parti tout en bas.
     *
     * @return list<array{rank: int, seat: int, piecesArrived: int, finalProgress: int}>
     */
    private function ranking(GameState $state): array
    {
        // Tri stable : à égalité parfaite, l'ordre de passage est conservé.
        $present = array_values(array_filter(
            self::orderFrom($state->firstSeat, array_keys($state->players)),
            static fn (int $seat): bool => !in_array($seat, $state->departures, true),
        ));
        $scores = array_map(fn (int $seat): array => ['seat' => $seat] + $this->score($state, $seat), $present);
        usort($scores, static fn (array $a, array $b): int => [$b['piecesArrived'], $b['finalProgress']] <=> [$a['piecesArrived'], $a['finalProgress']]);
        foreach (array_reverse($state->departures) as $seat) {
            $scores[] = ['seat' => $seat] + $this->score($state, $seat);
        }

        return array_map(static fn (array $score, int $index): array => ['rank' => $index + 1] + $score, $scores, array_keys($scores));
    }

    /** @return array{piecesArrived: int, finalProgress: int} une base compte 0 */
    private function score(GameState $state, int $seat): array
    {
        $arrived = 0;
        $progress = 0;
        foreach ($state->pieces as $piece) {
            if ($piece['seat'] === $seat) {
                $arrived += $piece['progress'] === Track::FINISH ? 1 : 0;
                $progress += max(0, $piece['progress']);
            }
        }

        return ['piecesArrived' => $arrived, 'finalProgress' => $progress];
    }

    private function place(GameState $state, int $seat, string $character, int $progress): void
    {
        foreach ($state->pieces as $index => $piece) {
            if ($piece['seat'] === $seat && $piece['character'] === $character) {
                $state->pieces[$index]['progress'] = $progress;
            }
        }
    }

    /**
     * @param list<int> $seats
     * @return list<int> ordre de jeu (sens horaire) à partir du premier joueur
     */
    private static function orderFrom(int $firstSeat, array $seats): array
    {
        return [
            ...array_filter($seats, static fn (int $seat): bool => $seat >= $firstSeat),
            ...array_filter($seats, static fn (int $seat): bool => $seat < $firstSeat),
        ];
    }

    /** @return Turn */
    private static function newTurn(int $seat, bool $isBonus = false): array
    {
        return ['seat' => $seat, 'state' => 'action', 'decided' => false, 'bonus' => $isBonus, 'cardPlayed' => false, 'forced' => null, 'sprint' => false, 'abilityUsed' => false, 'jump' => false, 'consecutiveSixes' => 0, 'dice' => null];
    }

    private static function seat(GameEvent $event): int
    {
        return $event->seat ?? throw new \LogicException('Événement sans place : ' . $event->type);
    }
}
