<?php

declare(strict_types=1);

namespace Ludo\Results;

use Ludo\Lobby\GameRoomRepositoryInterface;

/**
 * Parties terminées vues par les joueurs : historique et classement général (S3-06).
 *
 * @phpstan-import-type PublicUser from GameRoomRepositoryInterface
 * @phpstan-type RankedPlayer array{rank: int, seat: int, user: PublicUser, piecesArrived: int, finalProgress: int}
 * @phpstan-type HistoryItem array{gameId: int, finishedAt: string, endReason: string, rounds: int, rank: int, playerCount: int, ranking: list<RankedPlayer>}
 * @phpstan-type LeaderboardEntry array{rank: int, user: PublicUser, wins: int, gamesPlayed: int, winRate: float|int}
 *
 * @pattern Repository
 */
interface ResultsRepositoryInterface
{
    /**
     * Parties terminées du joueur, les plus récentes d'abord.
     *
     * @return array{data: list<HistoryItem>, totalItems: int}
     */
    public function history(int $userId, int $page, int $pageSize): array;

    /**
     * Une page du classement. Le tri change l'ordre des lignes, jamais le rang.
     *
     * @param 'rank'|'gamesPlayed'|'wins'|'winRate' $sort
     * @return array{data: list<LeaderboardEntry>, totalItems: int}
     */
    public function leaderboard(string $sort, int $page, int $pageSize): array;

    /** @return LeaderboardEntry|null null si le joueur n'a terminé aucune partie */
    public function standing(int $userId): ?array;
}
