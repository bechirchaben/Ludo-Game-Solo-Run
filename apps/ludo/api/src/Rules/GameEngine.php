<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Game\InitialDealer;
use Random\Randomizer;

/**
 * Moteur de règles : vérifie une action, tire les aléas, produit les événements (règles v1,
 * machines-a-etats.md § 2). Domaine pur : ni HTTP, ni SQL, ni horloge.
 *
 * Il ne modifie jamais l'état lui-même : chaque événement passe par `GameReducer`, comme au
 * rejeu. Le hasard vient du `Randomizer` reçu (moteur sûr dans l'API, comme `random_int`).
 *
 * @phpstan-import-type InitialDeal from InitialDealer
 * @phpstan-import-type LegalMove from MoveRules
 */
final class GameEngine
{
    private const MAX_AUTO_TURNS = 3;

    /** @param int $maxRounds limite de durée (§ 9.3) ; allongée par un test pour aller jusqu'à la victoire */
    public function __construct(
        private readonly MoveRules $rules,
        private readonly AbilityRules $abilities,
        private readonly GameReducer $reducer,
        private readonly Randomizer $random,
        private readonly int $maxRounds = 40,
    ) {
    }

    /** @param InitialDeal $deal tirages du lancement */
    public function start(array $deal): Transition
    {
        $event = new GameEvent('game_started', 0, null, ['firstSeat' => $deal['firstSeat']], $deal);

        return $this->drawCard(new Transition($this->reducer->apply(null, $event), [$event]), $deal['firstSeat']);
    }

    /** @throws IllegalActionException */
    public function roll(GameState $state, int $seat): Transition
    {
        $this->assertTurn($state, $seat, ['action', 'bonus_roll']);

        return $this->rollDie($state, false);
    }

    /** @throws IllegalActionException */
    public function move(GameState $state, int $seat, string $character): Transition
    {
        $this->assertTurn($state, $seat, ['move']);

        return $this->movePiece($state, $character, false);
    }

    /**
     * Capacité d'un personnage, avant le lancer (§ 3.2, transition T6). Elle ne termine rien : le
     * joueur doit encore lancer le dé.
     *
     * @param int|null    $targetSeat      null pour le Cheval
     * @param string|null $targetCharacter null pour le Cheval et le Voleur
     * @throws IllegalActionException
     */
    public function useAbility(GameState $state, int $seat, string $character, ?int $targetSeat = null, ?string $targetCharacter = null): Transition
    {
        $this->assertTurn($state, $seat, ['action']);
        if ($state->turn['abilityUsed']) {
            throw new IllegalActionException('ABILITY_ALREADY_USED', 'Une seule capacité par tour.');
        }
        $hands = array_map(static fn (array $player): int => count($player['hand']), $state->players);
        foreach ($this->abilities->targets($state->pieces, $seat, $character, $hands) as $target) {
            if ($target['seat'] === $targetSeat && $target['character'] === $targetCharacter) {
                // La carte volée est tirée ici ; son index n'est jamais public.
                $randomness = $character === 'thief' && $targetSeat !== null ? ['index' => $this->random->getInt(0, $hands[$targetSeat] - 1)] : null;

                return $this->emit($state, [], 'ability_used', $seat, [
                    'character' => $character, 'targetSeat' => $targetSeat, 'targetCharacter' => $targetCharacter, 'moves' => $target['moves'],
                ], $randomness);
            }
        }

        throw new IllegalActionException('INVALID_TARGET', 'Cette capacité est impossible : personnage hors du circuit, ou cible hors de portée ou protégée.');
    }

    /**
     * Quitter la partie, à tout moment (§ 9.2).
     *
     * @throws IllegalActionException
     */
    public function abandon(GameState $state, int $seat): Transition
    {
        $this->assertActive($state, $seat);
        $after = $this->emit($state, [], 'player_abandoned', $seat);

        return $this->isLastStanding($after->state) || $state->turn['seat'] === $seat ? $this->endTurn($after, 'left') : $after;
    }

    /**
     * Action automatique à l'expiration du minuteur (§ 8) : lancer, ou coup du personnage le
     * plus avancé. Une seule décision à la fois : la suivante a son propre délai.
     *
     * @throws IllegalActionException si la partie est finie
     */
    public function timeout(GameState $state): Transition
    {
        $seat = $state->turn['seat'];
        $this->assertActive($state, $seat);
        $moves = $this->legalMoves($state);

        return $state->turn['state'] === 'move' && $moves !== []
            ? $this->movePiece($state, $this->rules->automaticMove($state->pieces, $seat, $moves), true)
            : $this->rollDie($state, true);
    }

    private function rollDie(GameState $state, bool $isAutomatic): Transition
    {
        $seat = $state->turn['seat'];
        $raw = $this->random->getInt(1, 6);
        $after = $this->rules->afterRoll($state->pieces, $seat, $raw, $state->players[$seat]['cursed'], $state->turn['consecutiveSixes'], jump: $state->turn['jump']);
        $rolled = $this->emit($state, [], 'dice_rolled', $seat, ['raw' => $raw, 'value' => $after['value']], ['raw' => $raw], $isAutomatic);

        return $after['outcome'] === 'move' ? $rolled : $this->endTurn($rolled, $after['outcome']);
    }

    private function movePiece(GameState $state, string $character, bool $isAutomatic): Transition
    {
        $seat = $state->turn['seat'];
        $move = array_column($this->legalMoves($state), null, 'character')[$character]
            ?? throw new IllegalActionException('ILLEGAL_MOVE', 'Ce personnage ne peut pas se déplacer avec ce lancer.');
        $moved = $this->emit($state, [], 'piece_moved', $seat, $move, null, $isAutomatic);

        if ($this->reducer->hasWon($moved->state, $seat)) {
            return $this->finish($moved, 'pieces_arrived');
        }
        // Bonus de capture : une carte, en plus du lancer supplémentaire (§ 5.2).
        $rewarded = $move['captured'] === null ? $moved : $this->drawCard($moved, $seat);

        return $rewarded->state->turn['state'] === 'bonus_roll' ? $rewarded : $this->endTurn($rewarded, 'moved');
    }

    /** @return list<LegalMove> */
    private function legalMoves(GameState $state): array
    {
        return $this->rules->legalMoves($state->pieces, $state->turn['seat'], $state->turn['dice']['value'] ?? 0, jump: $state->turn['jump']);
    }

    /** Fin de tour (transition T20) : exclusion, fin de partie ou joueur suivant. */
    private function endTurn(Transition $current, string $reason): Transition
    {
        $seat = $current->state->turn['seat'];
        $player = $current->state->players[$seat];
        if ($player['status'] === 'active' && !$current->state->turn['decided'] && $player['autoTurns'] + 1 >= self::MAX_AUTO_TURNS) {
            $current = $this->emit($current->state, $current->events, 'player_excluded', $seat, isAutomatic: true);
        }
        if ($this->isLastStanding($current->state)) {
            return $this->finish($current, 'last_player_standing');
        }
        [$next, $isNewRound] = $this->reducer->nextSeat($current->state);
        if ($isNewRound && $current->state->round === $this->maxRounds) {
            return $this->finish($current, 'round_limit');
        }

        return $this->drawCard($this->emit($current->state, $current->events, 'turn_ended', $seat, ['reason' => $reason]), $next);
    }

    private function finish(Transition $current, string $endReason): Transition
    {
        return $this->emit($current->state, $current->events, 'game_finished', null, ['endReason' => $endReason]);
    }

    /** Pioche si la main n'est pas pleine ; défausse remélangée si le paquet est vide (§ 6.1). */
    private function drawCard(Transition $current, int $seat): Transition
    {
        ['draw' => $draw, 'discard' => $discard] = $current->state->decks['day'];
        $reshuffled = $draw === [] ? $this->random->shuffleArray($discard) : [];
        $card = $draw[0] ?? $reshuffled[0] ?? null;
        if ($card === null || !$this->rules->drawsCard(count($current->state->players[$seat]['hand']))) {
            return $current;
        }

        // La carte est secrète : elle ne figure que dans randomness, jamais dans params.
        return $this->emit($current->state, $current->events, 'card_drawn', $seat, [], ['card' => $card, 'reshuffled' => array_values($reshuffled)]);
    }

    /**
     * @param list<GameEvent>           $previous événements déjà produits par la même action
     * @param array<string, mixed>      $params
     * @param array<string, mixed>|null $randomness
     */
    private function emit(GameState $state, array $previous, string $type, ?int $seat, array $params = [], ?array $randomness = null, bool $isAutomatic = false): Transition
    {
        $event = new GameEvent($type, $state->round, $seat, $params, $randomness, $isAutomatic);

        return new Transition($this->reducer->apply($state, $event), [...$previous, $event]);
    }

    private function isLastStanding(GameState $state): bool
    {
        return count($state->activeSeats()) === 1;
    }

    private function assertActive(GameState $state, int $seat): void
    {
        if ($state->result !== null) {
            throw new IllegalActionException('GAME_NOT_IN_PROGRESS', 'La partie est terminée.');
        }
        if (($state->players[$seat]['status'] ?? null) !== 'active') {
            throw new IllegalActionException('PLAYER_NOT_ACTIVE', 'Vous ne jouez plus dans cette partie.');
        }
    }

    /** @param list<string> $expected états du tour où l'action est permise */
    private function assertTurn(GameState $state, int $seat, array $expected): void
    {
        $this->assertActive($state, $seat);
        if ($state->turn['seat'] !== $seat) {
            throw new IllegalActionException('NOT_YOUR_TURN', 'Ce n\'est pas votre tour.');
        }
        if (!in_array($state->turn['state'], $expected, true)) {
            throw new IllegalActionException('WRONG_PHASE', 'Cette action n\'est pas possible à ce moment du tour.');
        }
    }
}
