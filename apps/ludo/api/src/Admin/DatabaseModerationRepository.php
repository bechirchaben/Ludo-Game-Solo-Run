<?php

declare(strict_types=1);

namespace Ludo\Admin;

use Nyx\Database\Connection;

/**
 * Modération et statistiques sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type ReportedMessage from ModerationRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseModerationRepository implements ModerationRepositoryInterface
{
    /** La jointure écarte les messages jamais signalés. */
    private const REPORTED = 'FROM messages m
        JOIN users u ON u.id = m.user_id
        JOIN (SELECT message_id, SUM(count) AS report_count, MIN(first_at) AS first_reported_at, jsonb_object_agg(reason, count) AS reasons
                FROM (SELECT message_id, reason, COUNT(*) AS count, MIN(created_at) AS first_at
                        FROM message_reports GROUP BY message_id, reason) AS by_reason
               GROUP BY message_id) AS r ON r.message_id = m.id';

    private const COLUMNS = 'SELECT m.id, m.game_id, m.user_id, u.nickname, m.body, m.ai_verdict, m.hidden_by, r.report_count, r.first_reported_at, r.reasons ';

    /** Conditions écrites ici, jamais reçues du client. */
    private const FILTERS = ['pending' => ' WHERE m.hidden_at IS NULL', 'hidden' => ' WHERE m.hidden_at IS NOT NULL', 'all' => ''];

    public function __construct(private readonly Connection $db)
    {
    }

    public function reports(string $status, int $page, int $pageSize): array
    {
        $filter = self::FILTERS[$status];
        $rows = $this->db->select(
            self::COLUMNS . self::REPORTED . $filter . ' ORDER BY r.report_count DESC, r.first_reported_at, m.id LIMIT :limit OFFSET :offset',
            ['limit' => $pageSize, 'offset' => ($page - 1) * $pageSize],
        );
        $total = $this->db->selectOne('SELECT COUNT(*) AS total ' . self::REPORTED . $filter);

        return ['data' => array_map(self::message(...), $rows), 'totalItems' => self::int($total['total'] ?? null)];
    }

    public function report(int $messageId): ?array
    {
        $row = $this->db->selectOne(self::COLUMNS . self::REPORTED . ' WHERE m.id = :id', ['id' => $messageId]);

        return $row === null ? null : self::message($row);
    }

    public function hide(int $messageId, string $by, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'UPDATE messages SET hidden_at = :now, hidden_by = :by
              WHERE id = :id AND hidden_at IS NULL AND EXISTS (SELECT 1 FROM message_reports WHERE message_id = messages.id)',
            ['id' => $messageId, 'by' => $by, 'now' => $now],
        );
    }

    public function restore(int $messageId): void
    {
        $this->db->execute(
            'UPDATE messages SET hidden_at = NULL, hidden_by = NULL
              WHERE id = :id AND hidden_at IS NOT NULL AND EXISTS (SELECT 1 FROM message_reports WHERE message_id = messages.id)',
            ['id' => $messageId],
        );
    }

    public function stats(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        $row = $this->db->selectOne(
            'SELECT
                (SELECT COUNT(*) FROM users WHERE created_at >= :from AND created_at < :until) AS new_users,
                (SELECT COUNT(DISTINCT gp.user_id) FROM game_players gp JOIN games g ON g.id = gp.game_id
                  WHERE g.started_at >= :from AND g.started_at < :until) AS active_users,
                (SELECT COUNT(*) FROM games WHERE status = \'finished\' AND finished_at >= :from AND finished_at < :until) AS games_finished,
                (SELECT COUNT(*) FROM games WHERE status = \'cancelled\' AND updated_at >= :from AND updated_at < :until) AS games_cancelled,
                (SELECT COALESCE(ROUND(AVG(EXTRACT(EPOCH FROM finished_at - started_at)) / 60, 1), 0) FROM games
                  WHERE status = \'finished\' AND finished_at >= :from AND finished_at < :until) AS average_minutes,
                (SELECT COUNT(DISTINCT message_id) FROM message_reports WHERE created_at >= :from AND created_at < :until) AS messages_reported,
                (SELECT COUNT(*) FROM messages WHERE hidden_at >= :from AND hidden_at < :until) AS messages_hidden',
            ['from' => $from, 'until' => $until],
        ) ?? [];

        return [
            'newUsers' => self::int($row['new_users'] ?? null),
            'activeUsers' => self::int($row['active_users'] ?? null),
            'gamesFinished' => self::int($row['games_finished'] ?? null),
            'gamesCancelled' => self::int($row['games_cancelled'] ?? null),
            'averageGameMinutes' => is_numeric($row['average_minutes'] ?? null) ? (float) $row['average_minutes'] : 0.0,
            'messagesReported' => self::int($row['messages_reported'] ?? null),
            'messagesHidden' => self::int($row['messages_hidden'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return ReportedMessage
     */
    private static function message(array $row): array
    {
        $reasons = [];
        foreach ((array) json_decode(self::string($row['reasons'] ?? null), true, 4, JSON_THROW_ON_ERROR) as $reason => $count) {
            $reasons[(string) $reason] = self::int($count);
        }
        ksort($reasons);
        $hiddenBy = is_string($row['hidden_by'] ?? null) ? $row['hidden_by'] : null;

        return [
            'messageId' => self::int($row['id'] ?? null),
            'gameId' => self::int($row['game_id'] ?? null),
            'author' => ['id' => self::int($row['user_id'] ?? null), 'nickname' => self::string($row['nickname'] ?? null)],
            'body' => self::string($row['body'] ?? null),
            'aiVerdict' => is_string($row['ai_verdict'] ?? null) ? $row['ai_verdict'] : null,
            'reportCount' => self::int($row['report_count'] ?? null),
            'reasons' => $reasons,
            'isHidden' => $hiddenBy !== null,
            'hiddenBy' => $hiddenBy,
            'firstReportedAt' => (new \DateTimeImmutable(self::string($row['first_reported_at'] ?? null)))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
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
