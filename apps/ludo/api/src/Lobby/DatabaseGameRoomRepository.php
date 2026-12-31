<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Nyx\Database\Connection;

/**
 * Salles et salon sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type PublicUser from GameRoomRepositoryInterface
 * @phpstan-import-type GameSummary from GameRoomRepositoryInterface
 * @phpstan-import-type LockedRoom from GameRoomRepositoryInterface
 * @phpstan-import-type Room from GameRoomRepositoryInterface
 * @phpstan-import-type Member from GameRoomRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseGameRoomRepository implements GameRoomRepositoryInterface
{
    /** Couleur liée à chaque place (contrainte de `game_players`). */
    private const COLORS = [1 => 'red', 2 => 'green', 3 => 'yellow', 4 => 'blue'];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Une seule requête pour la page : les joueurs de chaque salle sont agrégés en JSON
     * (`json_agg`, dans l'ordre des places) au lieu d'une requête par salle.
     */
    public function openPublicGames(int $page, int $pageSize): array
    {
        $rows = $this->db->select(
            'SELECT g.id, g.status, g.host_user_id, g.created_at,
                    json_agg(json_build_object(
                        \'id\', u.id, \'nickname\', u.nickname,
                        \'avatar\', json_build_object(\'id\', a.id, \'code\', a.code, \'label\', a.label)
                    ) ORDER BY gp.seat) AS players
               FROM games g
               JOIN game_players gp ON gp.game_id = g.id
               JOIN users u ON u.id = gp.user_id
               JOIN avatars a ON a.id = u.avatar_id
              WHERE g.visibility = \'public\' AND g.status IN (\'waiting\', \'ready\')
              GROUP BY g.id
              ORDER BY g.created_at DESC, g.id DESC
              LIMIT :limit OFFSET :offset',
            ['limit' => $pageSize, 'offset' => ($page - 1) * $pageSize],
        );
        $total = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM games WHERE visibility = \'public\' AND status IN (\'waiting\', \'ready\')',
        );

        $data = [];
        foreach ($rows as $row) {
            $players = self::publicUsers($row['players'] ?? null);
            $hostId = self::int($row['host_user_id'] ?? null);
            $host = null;
            foreach ($players as $player) {
                if ($player['id'] === $hostId) {
                    $host = $player;
                }
            }
            $data[] = [
                'id' => self::int($row['id'] ?? null),
                'status' => self::string($row['status'] ?? null),
                'host' => $host ?? throw new \UnexpectedValueException('L\'hôte n\'est pas dans sa salle.'),
                'playerCount' => count($players),
                'players' => $players,
                'createdAt' => self::date($row['created_at'] ?? null),
            ];
        }

        return ['data' => $data, 'totalItems' => self::int($total['total'] ?? null)];
    }

    /** `COUNT(*) OVER ()` donne le total avant la limite, dans la même requête. */
    public function onlinePlayers(\DateTimeImmutable $since, int $limit): array
    {
        $rows = $this->db->select(
            'SELECT u.id, u.nickname, a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label,
                    COUNT(*) OVER () AS total
               FROM users u
               JOIN avatars a ON a.id = u.avatar_id
              WHERE u.last_seen_at >= :since AND u.deleted_at IS NULL
              ORDER BY u.nickname, u.id
              LIMIT :limit',
            ['since' => $since->format(DATE_ATOM), 'limit' => $limit],
        );

        $players = [];
        foreach ($rows as $row) {
            $players[] = self::publicUser($row);
        }

        return ['count' => $rows === [] ? 0 : self::int($rows[0]['total'] ?? null), 'players' => $players];
    }

    /**
     * `NO KEY UPDATE` : deux demandes du même joueur s'attendent toujours, mais une clé
     * étrangère vers son compte (nouvel hôte d'une salle) ne l'attend pas. Avec `FOR UPDATE`,
     * « l'hôte quitte » (partie, puis compte du suivant) et « le suivant rejoint » (compte, puis
     * partie) pouvaient se bloquer l'un l'autre.
     */
    public function lockPlayer(int $userId): void
    {
        $this->db->select('SELECT id FROM users WHERE id = :id FOR NO KEY UPDATE', ['id' => $userId]);
    }

    public function unfinishedGameOf(int $userId): ?int
    {
        $row = $this->db->selectOne(
            'SELECT g.id FROM game_players gp JOIN games g ON g.id = gp.game_id
              WHERE gp.user_id = :id AND gp.status = \'active\' AND g.status IN (\'waiting\', \'ready\', \'in_progress\')
              ORDER BY g.id LIMIT 1',
            ['id' => $userId],
        );

        return $row === null ? null : self::int($row['id'] ?? null);
    }

    public function codeExists(string $code): bool
    {
        return $this->db->selectOne('SELECT 1 AS found FROM games WHERE code = :code', ['code' => $code]) !== null;
    }

    public function create(int $hostUserId, string $visibility, ?string $code, \DateTimeImmutable $now, ?int $rematchOf = null): int
    {
        $row = $this->db->selectOne(
            'INSERT INTO games (visibility, code, host_user_id, created_at, updated_at, rematch_of)
             VALUES (:visibility, :code, :host, :now, :now, :rematch) RETURNING id',
            ['visibility' => $visibility, 'code' => $code, 'host' => $hostUserId, 'now' => $now->format(DATE_ATOM), 'rematch' => $rematchOf],
        );
        $gameId = self::int($row['id'] ?? null);
        $this->db->execute(
            'INSERT INTO game_players (game_id, user_id, color, seat, joined_at) VALUES (:game, :user, :color, 1, :now)',
            ['game' => $gameId, 'user' => $hostUserId, 'color' => self::COLORS[1], 'now' => $now],
        );

        return $gameId;
    }

    public function rematchOf(int $gameId): ?int
    {
        $row = $this->db->selectOne('SELECT id FROM games WHERE rematch_of = :game', ['game' => $gameId]);

        return $row === null ? null : self::int($row['id'] ?? null);
    }

    public function lockById(int $gameId): ?array
    {
        return self::lockedRoom($this->db->selectOne('SELECT id, version, status, visibility, host_user_id, turn_deadline FROM games WHERE id = :id FOR UPDATE', ['id' => $gameId]));
    }

    public function lockByCode(string $code): ?array
    {
        return self::lockedRoom($this->db->selectOne('SELECT id, version, status, visibility, host_user_id, turn_deadline FROM games WHERE code = :code FOR UPDATE', ['code' => $code]));
    }

    public function isActiveMember(int $gameId, int $userId): bool
    {
        return $this->db->selectOne(
            'SELECT 1 AS found FROM game_players WHERE game_id = :game AND user_id = :user AND status = \'active\'',
            ['game' => $gameId, 'user' => $userId],
        ) !== null;
    }

    public function takenSeats(int $gameId): array
    {
        $seats = [];
        foreach ($this->db->select('SELECT seat FROM game_players WHERE game_id = :game ORDER BY seat', ['game' => $gameId]) as $row) {
            $seats[] = self::int($row['seat'] ?? null);
        }

        return $seats;
    }

    public function addPlayer(int $gameId, int $userId, int $seat, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'INSERT INTO game_players (game_id, user_id, color, seat, joined_at) VALUES (:game, :user, :color, :seat, :now)',
            ['game' => $gameId, 'user' => $userId, 'color' => self::COLORS[$seat] ?? throw new \InvalidArgumentException('Place inconnue : ' . $seat), 'seat' => $seat, 'now' => $now],
        );
        // Transition P2 : le nouveau venu n'est pas prêt, la salle repasse donc « en attente ».
        $this->db->execute(
            'UPDATE games SET status = \'waiting\', version = version + 1, updated_at = :now WHERE id = :game',
            ['game' => $gameId, 'now' => $now->format(DATE_ATOM)],
        );
    }

    public function setReady(int $gameId, int $userId, bool $isReady): bool
    {
        return $this->db->execute(
            'UPDATE game_players SET is_ready = :ready WHERE game_id = :game AND user_id = :user AND is_ready <> :ready',
            ['game' => $gameId, 'user' => $userId, 'ready' => $isReady],
        ) === 1;
    }

    public function removePlayer(int $gameId, int $userId): void
    {
        $this->db->execute('DELETE FROM game_players WHERE game_id = :game AND user_id = :user', ['game' => $gameId, 'user' => $userId]);
    }

    public function earliestMember(int $gameId): ?int
    {
        $row = $this->db->selectOne(
            'SELECT user_id FROM game_players WHERE game_id = :game ORDER BY joined_at, seat LIMIT 1',
            ['game' => $gameId],
        );

        return $row === null ? null : self::int($row['user_id'] ?? null);
    }

    public function saveRoom(int $gameId, string $status, int $hostUserId, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'UPDATE games SET status = :status, host_user_id = :host, version = version + 1, updated_at = :now WHERE id = :game',
            ['game' => $gameId, 'status' => $status, 'host' => $hostUserId, 'now' => $now],
        );
    }

    public function cancel(int $gameId, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'UPDATE games SET status = \'cancelled\', version = version + 1, updated_at = :now, finished_at = :now WHERE id = :game',
            ['game' => $gameId, 'now' => $now],
        );
    }

    /**
     * Une seule instruction : si un joueur agit au même moment, PostgreSQL attend son verrou
     * puis reteste la condition sur la ligne à jour ; la salle active n'est pas annulée. Les
     * invitations des salles annulées expirent dans la même instruction (CTE qui écrit).
     */
    public function cancelIdle(\DateTimeImmutable $idleSince, \DateTimeImmutable $now): int
    {
        $row = $this->db->selectOne(
            'WITH cancelled AS (
                 UPDATE games SET status = \'cancelled\', version = version + 1, updated_at = :now, finished_at = :now
                  WHERE status IN (\'waiting\', \'ready\') AND updated_at < :since
              RETURNING id
             ), expired AS (
                 UPDATE invitations SET status = \'expired\'
                  WHERE status = \'pending\' AND game_id IN (SELECT id FROM cancelled)
             )
             SELECT COUNT(*) AS total FROM cancelled',
            ['since' => $idleSince, 'now' => $now],
        );

        return self::int($row['total'] ?? null);
    }

    public function versionFor(int $gameId, int $userId): ?array
    {
        $row = $this->db->selectOne(
            'SELECT g.version, g.turn_deadline, gp.user_id IS NOT NULL AS is_member
               FROM games g
               LEFT JOIN game_players gp ON gp.game_id = g.id AND gp.user_id = :user
              WHERE g.id = :game',
            ['game' => $gameId, 'user' => $userId],
        );

        return $row === null ? null : ['version' => self::int($row['version'] ?? null), 'isMember' => ($row['is_member'] ?? false) === true, 'turnDeadline' => self::instant($row['turn_deadline'] ?? null)];
    }

    public function room(int $gameId): ?array
    {
        $row = $this->db->selectOne('SELECT id, version, status, visibility, code, host_user_id, turn_deadline FROM games WHERE id = :id', ['id' => $gameId]);
        if ($row === null) {
            return null;
        }

        return [
            'id' => self::int($row['id'] ?? null),
            'version' => self::int($row['version'] ?? null),
            'status' => self::string($row['status'] ?? null),
            'visibility' => self::string($row['visibility'] ?? null),
            'code' => isset($row['code']) ? self::string($row['code']) : null,
            'hostUserId' => self::int($row['host_user_id'] ?? null),
            'turnDeadline' => self::instant($row['turn_deadline'] ?? null),
        ];
    }

    public function members(int $gameId): array
    {
        $rows = $this->db->select(
            'SELECT gp.seat, gp.color, gp.is_ready, gp.status,
                    u.id, u.nickname, a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label
               FROM game_players gp
               JOIN users u ON u.id = gp.user_id
               JOIN avatars a ON a.id = u.avatar_id
              WHERE gp.game_id = :game
              ORDER BY gp.seat',
            ['game' => $gameId],
        );

        $members = [];
        foreach ($rows as $row) {
            $members[] = [
                'seat' => self::int($row['seat'] ?? null),
                'color' => self::string($row['color'] ?? null),
                'isReady' => ($row['is_ready'] ?? false) === true,
                'status' => self::string($row['status'] ?? null),
                'user' => self::publicUser($row),
            ];
        }

        return $members;
    }

    /**
     * @param array<string, mixed>|null $row
     * @return LockedRoom|null
     */
    private static function lockedRoom(?array $row): ?array
    {
        return $row === null ? null : [
            'id' => self::int($row['id'] ?? null),
            'version' => self::int($row['version'] ?? null),
            'status' => self::string($row['status'] ?? null),
            'visibility' => self::string($row['visibility'] ?? null),
            'hostUserId' => self::int($row['host_user_id'] ?? null),
            'turnDeadline' => self::instant($row['turn_deadline'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $row colonnes id, nickname, avatar_id, avatar_code, avatar_label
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

    /**
     * Joueurs agrégés par `json_agg` : PDO les rend sous forme de texte JSON.
     *
     * @return list<PublicUser>
     */
    private static function publicUsers(mixed $json): array
    {
        $decoded = json_decode(self::string($json), true, 8, JSON_THROW_ON_ERROR);
        $players = [];
        foreach (is_array($decoded) ? $decoded : [] as $player) {
            $avatar = is_array($player) && is_array($player['avatar'] ?? null) ? $player['avatar'] : [];
            $players[] = self::publicUser([
                'id' => is_array($player) ? $player['id'] ?? null : null,
                'nickname' => is_array($player) ? $player['nickname'] ?? null : null,
                'avatar_id' => $avatar['id'] ?? null,
                'avatar_code' => $avatar['code'] ?? null,
                'avatar_label' => $avatar['label'] ?? null,
            ]);
        }

        return $players;
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Entier attendu.');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu.');
    }

    private static function instant(mixed $value): ?\DateTimeImmutable
    {
        return $value === null ? null : new \DateTimeImmutable(self::string($value));
    }

    /** Date de PostgreSQL → ISO 8601 en UTC, comme ailleurs dans l'API. */
    private static function date(mixed $value): string
    {
        return (new \DateTimeImmutable(self::string($value)))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);
    }
}
