<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * État complet d'une partie lancée, conservé dans `game_states.state` (modele-de-donnees.md § 6).
 *
 * **Contient les mains et l'ordre des paquets** : ne jamais le renvoyer tel quel (risque R08).
 *
 * Les propriétés ne contiennent que des valeurs et des tableaux : un `clone` est une copie
 * indépendante. Seul `GameReducer` les modifie, toujours sur une copie.
 *
 * @phpstan-import-type Piece from MoveRules
 * @phpstan-type Player array{status: string, hand: list<string>, cursed: bool, autoTurns: int, stolenCard: string|null}
 * @phpstan-type Turn array{seat: int, state: string, decided: bool, abilityUsed: bool, jump: bool, consecutiveSixes: int, dice: array{raw: int, value: int}|null}
 * @phpstan-type Deck array{draw: list<string>, discard: list<string>}
 * @phpstan-type RankingEntry array{rank: int, seat: int, piecesArrived: int, finalProgress: int}
 * @phpstan-type Result array{endReason: string, ranking: list<RankingEntry>}
 */
final class GameState
{
    /**
     * @param int                          $firstSeat  place tirée au sort, début de chaque tour de table
     * @param Turn                         $turn
     * @param array<int, Player>           $players    par place, dans l'ordre de jeu
     * @param list<Piece>                  $pieces     sans ceux des joueurs partis
     * @param array{day: Deck, dark: Deck} $decks
     * @param list<int>                    $departures places parties, de la première à la dernière
     * @param Result|null                  $result     null tant que la partie n'est pas finie
     */
    public function __construct(
        public int $round,
        public int $firstSeat,
        public array $turn,
        public array $players,
        public array $pieces,
        public array $decks,
        public array $departures = [],
        public ?array $result = null,
    ) {
    }

    /** @return list<int> places encore en jeu, dans l'ordre de jeu */
    public function activeSeats(): array
    {
        return array_keys(array_filter($this->players, static fn (array $player): bool => $player['status'] === 'active'));
    }

    /** @return array<string, mixed> document prêt pour json_encode */
    public function toArray(): array
    {
        return [
            'round' => $this->round,
            'firstSeat' => $this->firstSeat,
            'turn' => $this->turn,
            // Objet : sans cela, les places 1, 2, 3… pourraient devenir une liste JSON.
            'players' => (object) $this->players,
            'pieces' => $this->pieces,
            'decks' => $this->decks,
            'departures' => $this->departures,
            'result' => $this->result,
        ];
    }

    /**
     * Relit un document produit par `toArray`. JSONB ne garde pas l'ordre des clés : chaque
     * tableau est donc reconstruit dans l'ordre d'origine.
     *
     * @param array<mixed> $data json_decode(…, true)
     * @throws \UnexpectedValueException si la structure n'est pas celle attendue
     */
    public static function fromArray(array $data): self
    {
        $read = new StateReader($data);
        $turn = $read->child('turn');
        $dice = $turn->optional('dice');
        $players = [];
        foreach ($read->children('players') as $seat => $player) {
            $players[(int) $seat] = [
                'status' => $player->string('status'),
                'hand' => $player->strings('hand'),
                'cursed' => $player->bool('cursed'),
                'autoTurns' => $player->int('autoTurns'),
                'stolenCard' => $player->optionalString('stolenCard'),
            ];
        }
        ksort($players);
        $deck = static fn (StateReader $deck): array => ['draw' => $deck->strings('draw'), 'discard' => $deck->strings('discard')];
        $result = $read->optional('result');

        return new self(
            $read->int('round'),
            $read->int('firstSeat'),
            [
                'seat' => $turn->int('seat'),
                'state' => $turn->string('state'),
                'decided' => $turn->bool('decided'),
                'abilityUsed' => $turn->flag('abilityUsed'),
                'jump' => $turn->flag('jump'),
                'consecutiveSixes' => $turn->int('consecutiveSixes'),
                'dice' => $dice === null ? null : ['raw' => $dice->int('raw'), 'value' => $dice->int('value')],
            ],
            $players,
            array_map(static fn (StateReader $piece): array => [
                'seat' => $piece->int('seat'),
                'character' => $piece->string('character'),
                'progress' => $piece->int('progress'),
            ], array_values($read->children('pieces'))),
            ['day' => $deck($read->child('decks')->child('day')), 'dark' => $deck($read->child('decks')->child('dark'))],
            $read->ints('departures'),
            $result === null ? null : [
                'endReason' => $result->string('endReason'),
                'ranking' => array_map(static fn (StateReader $entry): array => [
                    'rank' => $entry->int('rank'),
                    'seat' => $entry->int('seat'),
                    'piecesArrived' => $entry->int('piecesArrived'),
                    'finalProgress' => $entry->int('finalProgress'),
                ], array_values($result->children('ranking'))),
            ],
        );
    }
}
