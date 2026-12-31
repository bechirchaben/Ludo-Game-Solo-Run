<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Nyx\Database\Connection;

/**
 * Invitations sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type Invitation from InvitationRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseInvitationRepository implements InvitationRepositoryInterface
{
    private const SELECT = 'SELECT i.id, i.game_id, i.user_id, i.status, i.created_at,
                    u.id AS host_id, u.nickname, a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label
               FROM invitations i
               JOIN users u ON u.id = i.invited_by
               JOIN avatars a ON a.id = u.avatar_id';

    public function __construct(private readonly Connection $db)
    {
    }

    public function inviteParticipants(int $finishedGameId, int $roomId, int $hostUserId, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'INSERT INTO invitations (game_id, user_id, invited_by, created_at)
             SELECT CAST(:room AS bigint), gp.user_id, CAST(:host AS bigint), CAST(:now AS timestamptz)
               FROM game_players gp
               JOIN users u ON u.id = gp.user_id
              WHERE gp.game_id = :finished AND gp.user_id <> CAST(:host AS bigint) AND u.deleted_at IS NULL
              ORDER BY gp.seat',
            ['room' => $roomId, 'host' => $hostUserId, 'now' => $now->format(DATE_ATOM), 'finished' => $finishedGameId],
        );
    }

    public function pendingFor(int $userId): array
    {
        return array_map(self::invitation(...), $this->db->select(
            self::SELECT . ' WHERE i.user_id = :user AND i.status = \'pending\' ORDER BY i.id DESC',
            ['user' => $userId],
        ));
    }

    public function find(int $invitationId): ?array
    {
        $row = $this->db->selectOne(self::SELECT . ' WHERE i.id = :id', ['id' => $invitationId]);

        return $row === null ? null : ['userId' => self::int($row['user_id'] ?? null), 'invitation' => self::invitation($row)];
    }

    public function answer(int $roomId, int $userId, string $status, \DateTimeImmutable $now): bool
    {
        return $this->db->execute(
            'UPDATE invitations SET status = :status, responded_at = :now
              WHERE game_id = :room AND user_id = :user AND status = \'pending\'',
            ['status' => $status, 'now' => $now->format(DATE_ATOM), 'room' => $roomId, 'user' => $userId],
        ) === 1;
    }

    public function expire(int $roomId): void
    {
        $this->db->execute('UPDATE invitations SET status = \'expired\' WHERE game_id = :room AND status = \'pending\'', ['room' => $roomId]);
    }

    /**
     * @param array<string, mixed> $row
     * @return Invitation
     */
    private static function invitation(array $row): array
    {
        return [
            'id' => self::int($row['id'] ?? null),
            'gameId' => self::int($row['game_id'] ?? null),
            'invitedBy' => [
                'id' => self::int($row['host_id'] ?? null),
                'nickname' => self::string($row['nickname'] ?? null),
                'avatar' => [
                    'id' => self::int($row['avatar_id'] ?? null),
                    'code' => self::string($row['avatar_code'] ?? null),
                    'label' => self::string($row['avatar_label'] ?? null),
                ],
            ],
            'status' => self::string($row['status'] ?? null),
            'createdAt' => (new \DateTimeImmutable(self::string($row['created_at'] ?? null)))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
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
