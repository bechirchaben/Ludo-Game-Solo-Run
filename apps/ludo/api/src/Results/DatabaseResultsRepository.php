<?php

declare(strict_types=1);

namespace Ludo\Results;

use Ludo\Lobby\GameRoomRepositoryInterface;
use Nyx\Database\Connection;

/**
 * Historique et classement sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type PublicUser from GameRoomRepositoryInterface
 * @phpstan-import-type RankedPlayer from ResultsRepositoryInterface
 * @phpstan-import-type LeaderboardEntry from ResultsRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseResultsRepository implements ResultsRepositoryInterface
{
    /**
     * Ordres possibles, écrits ici en entier : la valeur reçue du client choisit une ligne, elle
     * n'entre jamais dans le SQL. Le pseudonyme (unique) rend chaque ordre total : deux pages ne
     * montrent jamais le même joueur.
     */
    private const ORDERS = [
        'rank' => 'l.rank, u.nickname',
        'gamesPlayed' => 'l.games_played DESC, l.rank, u.nickname',
        'wins' => 'l.wins DESC, l.rank, u.nickname',
        'winRate' => 'l.win_rate DESC, l.rank, u.nickname',
    ];

    private const LEADERBOARD = 'SELECT l.rank, l.wins, l.games_played, l.win_rate,
                    u.id, u.nickname, a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label
               FROM v_leaderboard l
               JOIN users u ON u.id = l.user_id
               JOIN avatars a ON a.id = u.avatar_id';

    public function __construct(private readonly Connection $db)
    {
    }

    /** Une seule requête pour la page : le classement de chaque partie est agrégé en JSON. */
    public function history(int $userId, int $page, int $pageSize): array
    {
        $rows = $this->db->select(
            'SELECT g.id, g.finished_at, mine.final_rank, last.round, last.params->>\'endReason\' AS end_reason,
                    (SELECT json_agg(json_build_object(
                                \'rank\', gp.final_rank, \'seat\', gp.seat,
                                \'pieces_arrived\', gp.pieces_arrived, \'final_progress\', gp.final_progress,
                                \'id\', u.id, \'nickname\', u.nickname,
                                \'avatar_id\', a.id, \'avatar_code\', a.code, \'avatar_label\', a.label
                            ) ORDER BY gp.final_rank)
                       FROM game_players gp
                       JOIN users u ON u.id = gp.user_id
                       JOIN avatars a ON a.id = u.avatar_id
                      WHERE gp.game_id = g.id) AS ranking
               FROM game_players mine
               JOIN games g ON g.id = mine.game_id
               JOIN moves last ON last.game_id = g.id AND last.type = \'game_finished\'
              WHERE mine.user_id = :user AND g.status = \'finished\'
              ORDER BY g.finished_at DESC, g.id DESC
              LIMIT :limit OFFSET :offset',
            ['user' => $userId, 'limit' => $pageSize, 'offset' => ($page - 1) * $pageSize],
        );
        $total = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM game_players gp JOIN games g ON g.id = gp.game_id
              WHERE gp.user_id = :user AND g.status = \'finished\'',
            ['user' => $userId],
        );

        $data = [];
        foreach ($rows as $row) {
            $ranking = self::ranking($row['ranking'] ?? null);
            $data[] = [
                'gameId' => self::int($row['id'] ?? null),
                'finishedAt' => (new \DateTimeImmutable(self::string($row['finished_at'] ?? null)))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
                'endReason' => self::string($row['end_reason'] ?? null),
                'rounds' => self::int($row['round'] ?? null),
                'rank' => self::int($row['final_rank'] ?? null),
                'playerCount' => count($ranking),
                'ranking' => $ranking,
            ];
        }

        return ['data' => $data, 'totalItems' => self::int($total['total'] ?? null)];
    }

    public function leaderboard(string $sort, int $page, int $pageSize): array
    {
        $rows = $this->db->select(
            self::LEADERBOARD . ' ORDER BY ' . self::ORDERS[$sort] . ' LIMIT :limit OFFSET :offset',
            ['limit' => $pageSize, 'offset' => ($page - 1) * $pageSize],
        );
        $total = $this->db->selectOne('SELECT COUNT(*) AS total FROM v_leaderboard');

        return ['data' => array_map(self::entry(...), $rows), 'totalItems' => self::int($total['total'] ?? null)];
    }

    public function standing(int $userId): ?array
    {
        $row = $this->db->selectOne(self::LEADERBOARD . ' WHERE l.user_id = :user', ['user' => $userId]);

        return $row === null ? null : self::entry($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return LeaderboardEntry
     */
    private static function entry(array $row): array
    {
        $rate = $row['win_rate'] ?? null;

        return [
            'rank' => self::int($row['rank'] ?? null),
            'user' => self::publicUser($row),
            'wins' => self::int($row['wins'] ?? null),
            'gamesPlayed' => self::int($row['games_played'] ?? null),
            // `numeric` : PDO le rend sous forme de texte.
            'winRate' => is_numeric($rate) ? (float) $rate : throw new \UnexpectedValueException('Nombre attendu.'),
        ];
    }

    /** @return list<RankedPlayer> */
    private static function ranking(mixed $json): array
    {
        $decoded = json_decode(self::string($json), true, 4, JSON_THROW_ON_ERROR);
        $ranking = [];
        foreach (is_array($decoded) ? $decoded : [] as $entry) {
            if (!is_array($entry)) {
                throw new \UnexpectedValueException('Objet attendu.');
            }
            $ranking[] = [
                'rank' => self::int($entry['rank'] ?? null),
                'seat' => self::int($entry['seat'] ?? null),
                'user' => self::publicUser($entry),
                'piecesArrived' => self::int($entry['pieces_arrived'] ?? null),
                'finalProgress' => self::int($entry['final_progress'] ?? null),
            ];
        }

        return $ranking;
    }

    /**
     * @param array<mixed> $row colonnes id, nickname, avatar_id, avatar_code, avatar_label
     * @return PublicUser
     */
    private static function publicUser(array $row): array
    {
        return [
            'id' => self::int($row['id'] ?? null),
            'nickname' => self::string($row['nickname'] ?? null),
            'avatar' => [
                'id' => self::int($row['avatar_id'] ?? null),
                'code' => self::string($row['avatar_code'] ?? null),
                'label' => self::string($row['avatar_label'] ?? null),
            ],
        ];
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Entier attendu.');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu.');
    }
}
