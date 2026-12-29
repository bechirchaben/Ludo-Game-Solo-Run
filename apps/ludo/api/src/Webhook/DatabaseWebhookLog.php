<?php

declare(strict_types=1);

namespace Ludo\Webhook;

use Nyx\Database\Connection;

/**
 * Journal `webhook_logs` sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type Envelope from WebhookLogInterface
 *
 * @pattern Repository
 */
final class DatabaseWebhookLog implements WebhookLogInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function record(array $envelope, int $attempt, ?int $status, ?int $durationMs, ?string $error, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'INSERT INTO webhook_logs (event, payload, http_status, attempt, duration_ms, error, sent_at)
             VALUES (:event, :payload, :status, :attempt, :duration, :error, :now)',
            ['event' => $envelope['event'], 'payload' => $envelope, 'status' => $status, 'attempt' => $attempt, 'duration' => $durationMs, 'error' => $error, 'now' => $now],
        );
    }

    public function due(\DateTimeImmutable $now, int $limit): array
    {
        // Attente après la tentative 1, 2, 3 puis 4 : 1, 5, 15 et 60 minutes. Après la 5e,
        // l'envoi est abandonné ; il reste visible dans le journal.
        $rows = $this->db->select(
            'SELECT payload, attempt FROM (
                 SELECT DISTINCT ON (payload->>\'id\') payload, attempt, http_status, sent_at
                   FROM webhook_logs
                  WHERE sent_at > CAST(:now AS timestamptz) - INTERVAL \'1 day\'
                  ORDER BY payload->>\'id\', attempt DESC
             ) AS last_attempt
              WHERE attempt < 5
                AND (http_status IS NULL OR http_status NOT BETWEEN 200 AND 299)
                AND sent_at + (ARRAY[1, 5, 15, 60])[attempt] * INTERVAL \'1 minute\' <= CAST(:now AS timestamptz)
              ORDER BY sent_at, payload->>\'id\'
              LIMIT :limit',
            ['now' => $now, 'limit' => $limit],
        );

        $due = [];
        foreach ($rows as $row) {
            /** @var Envelope $envelope écrit par record() */
            $envelope = json_decode(is_string($row['payload'] ?? null) ? $row['payload'] : '', true, 16, JSON_THROW_ON_ERROR);
            $due[] = ['envelope' => $envelope, 'attempt' => is_numeric($row['attempt'] ?? null) ? (int) $row['attempt'] : 1];
        }

        return $due;
    }

    public function messageBody(int $messageId): ?string
    {
        $body = $this->db->selectOne('SELECT body FROM messages WHERE id = :id', ['id' => $messageId])['body'] ?? null;

        return is_string($body) ? $body : null;
    }
}
