<?php

declare(strict_types=1);

namespace Ludo\Chat;

use Nyx\Database\Connection;

/**
 * Discussion et signalements sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type Message from MessageRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseMessageRepository implements MessageRepositoryInterface
{
    /** Le texte d'un message masqué ne sort pas de la base (contrat, schéma Message). */
    private const COLUMNS = 'm.id, m.created_at, m.hidden_at IS NOT NULL AS is_hidden,
                    CASE WHEN m.hidden_at IS NULL THEN m.body END AS body,
                    u.id AS user_id, u.nickname, a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label';

    public function __construct(private readonly Connection $db)
    {
    }

    public function access(int $gameId, int $userId): ?array
    {
        $row = $this->db->selectOne(
            'SELECT g.status AS game_status, gp.status AS member_status
               FROM games g
               LEFT JOIN game_players gp ON gp.game_id = g.id AND gp.user_id = :user
              WHERE g.id = :game',
            ['game' => $gameId, 'user' => $userId],
        );

        return $row === null ? null : [
            'gameStatus' => self::string($row['game_status'] ?? null),
            'memberStatus' => isset($row['member_status']) ? self::string($row['member_status']) : null,
        ];
    }

    public function latest(int $gameId, int $limit): array
    {
        $rows = $this->db->select(
            'SELECT ' . self::COLUMNS . '
               FROM messages m
               JOIN users u ON u.id = m.user_id
               JOIN avatars a ON a.id = u.avatar_id
              WHERE m.game_id = :game
              ORDER BY m.created_at DESC, m.id DESC
              LIMIT :limit',
            ['game' => $gameId, 'limit' => $limit],
        );

        return array_reverse(array_map(self::message(...), $rows));
    }

    public function add(int $gameId, int $userId, string $body, \DateTimeImmutable $now): array
    {
        $row = $this->db->selectOne(
            'WITH m AS (
                INSERT INTO messages (game_id, user_id, body, created_at) VALUES (:game, :user, :body, :now)
                RETURNING id, user_id, body, hidden_at, created_at
             )
             SELECT ' . self::COLUMNS . '
               FROM m
               JOIN users u ON u.id = m.user_id
               JOIN avatars a ON a.id = u.avatar_id',
            ['game' => $gameId, 'user' => $userId, 'body' => $body, 'now' => $now],
        );

        return self::message($row ?? throw new \UnexpectedValueException('Message non enregistré.'));
    }

    public function lock(int $messageId, int $userId): ?array
    {
        $row = $this->db->selectOne(
            'SELECT m.game_id, m.user_id, m.ai_verdict,
                    EXISTS (SELECT 1 FROM game_players gp WHERE gp.game_id = m.game_id AND gp.user_id = :user) AS is_member
               FROM messages m
              WHERE m.id = :id
                FOR UPDATE OF m',
            ['id' => $messageId, 'user' => $userId],
        );

        return $row === null ? null : [
            'gameId' => self::int($row['game_id'] ?? null),
            'authorId' => self::int($row['user_id'] ?? null),
            'isMember' => ($row['is_member'] ?? false) === true,
            'aiVerdict' => match ($row['ai_verdict'] ?? null) {
                'acceptable' => 'acceptable',
                'doubtful' => 'doubtful',
                'toxic' => 'toxic',
                default => null,
            },
        ];
    }

    public function addReport(int $messageId, int $userId, string $reason, \DateTimeImmutable $now): bool
    {
        return $this->db->execute(
            'INSERT INTO message_reports (message_id, reporter_id, reason, created_at) VALUES (:message, :user, :reason, :now)
             ON CONFLICT (message_id, reporter_id) DO NOTHING',
            ['message' => $messageId, 'user' => $userId, 'reason' => $reason, 'now' => $now],
        ) === 1;
    }

    public function reportCount(int $messageId): int
    {
        return self::int($this->db->selectOne('SELECT COUNT(*) AS total FROM message_reports WHERE message_id = :id', ['id' => $messageId])['total'] ?? null);
    }

    /**
     * @param array<string, mixed> $row
     * @return Message
     */
    private static function message(array $row): array
    {
        return [
            'id' => self::int($row['id'] ?? null),
            'author' => [
                'id' => self::int($row['user_id'] ?? null),
                'nickname' => self::string($row['nickname'] ?? null),
                'avatar' => [
                    'id' => self::int($row['avatar_id'] ?? null),
                    'code' => self::string($row['avatar_code'] ?? null),
                    'label' => self::string($row['avatar_label'] ?? null),
                ],
            ],
            'body' => isset($row['body']) ? self::string($row['body']) : null,
            'isHidden' => ($row['is_hidden'] ?? false) === true,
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
