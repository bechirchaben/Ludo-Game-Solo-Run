<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Transition;

/**
 * Partie lancée : cartes, état courant et historique (S2-05, S2-08).
 *
 * `moves` est la source de vérité ; `game_states` n'en est qu'un résumé, réécrit dans la même
 * transaction et supprimé à la fin de la partie (ADR 006).
 *
 * @phpstan-import-type Decks from InitialDealer
 * @phpstan-type SeatStatistics array{seat: int, captures: int, cardsPlayed: int, abilitiesUsed: int}
 * @phpstan-type FinalRank array{rank: int, seat: int, piecesArrived: int, finalProgress: int}
 * @phpstan-type PublicEvent array{seq: int, round: int, seat: int|null, type: string, isAutomatic: bool, params: object}
 *
 * @pattern Repository
 */
interface GameRepositoryInterface
{
    /**
     * Les deux paquets complets du catalogue, un code par exemplaire, dans l'ordre du catalogue.
     *
     * @return Decks
     */
    public function decks(): array;

    /**
     * Passe la partie `in_progress` et enregistre ses premiers événements. À appeler sous le
     * verrou de la partie, comme `record`.
     */
    public function start(int $gameId, Transition $opening, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void;

    /**
     * Enregistre une action : événements, nouvel état et version + 1. Si la partie est finie,
     * fige aussi le classement et supprime l'état courant. Un joueur parti (abandon, exclusion)
     * est marqué comme tel : il peut aussitôt rejoindre une autre partie.
     *
     * @param string|null             $idempotencyKey clé de l'intention, portée par le premier événement
     * @param \DateTimeImmutable|null $deadline       échéance de la prochaine décision ; ignorée si la partie est finie
     */
    public function record(int $gameId, Transition $transition, ?string $idempotencyKey, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void;

    /**
     * Parties dont l'échéance est dépassée, la plus ancienne d'abord. Lecture sans verrou :
     * l'échéance doit être revérifiée sous le verrou de chaque partie.
     *
     * @return list<int>
     */
    public function overdue(\DateTimeImmutable $now): array;

    /**
     * État complet, ou null si la partie n'est pas en cours. **Contient les mains et l'ordre
     * des paquets** : seul `GameViewBuilder` décide de ce qui en sort.
     */
    public function state(int $gameId): ?GameState;

    /** Place du joueur dans la partie, même s'il l'a quittée ; null s'il n'en est pas membre. */
    public function seatOf(int $gameId, int $userId): ?int;

    /** Événement déjà enregistré avec cette clé d'idempotence. */
    public function eventByKey(int $gameId, string $idempotencyKey): ?GameEvent;

    /**
     * Historique complet, tirages compris, à donner à `GameReducer::replay`. **Donnée privée.**
     *
     * @return list<GameEvent>
     */
    public function history(int $gameId): array;

    /**
     * Motif de fin, date, durée et classement figé ; null si la partie n'est pas terminée.
     *
     * @return array{endReason: string, rounds: int, finishedAt: \DateTimeImmutable, durationSeconds: int, ranking: list<FinalRank>}|null
     */
    public function result(int $gameId): ?array;

    /**
     * Ce que chaque joueur a fait, compté dans l'historique (`moves`) et jamais stocké. Une
     * capture est un déplacement sur la case d'un adversaire.
     *
     * @return list<SeatStatistics> dans l'ordre des places
     */
    public function statistics(int $gameId): array;

    /**
     * Derniers événements, du plus ancien au plus récent, sans leurs tirages (`randomness`).
     *
     * @return list<PublicEvent>
     */
    public function recentEvents(int $gameId, int $limit): array;
}
