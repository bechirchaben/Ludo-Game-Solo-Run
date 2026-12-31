<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Transition;
use Nyx\Database\Connection;

/**
 * Parties sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type Decks from InitialDealer
 * @phpstan-import-type PublicEvent from GameRepositoryInterface
 *
 * @pattern Repository
 */
final class DatabaseGameRepository implements GameRepositoryInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function decks(): array
    {
        $decks = ['day' => [], 'dark' => []];
        foreach ($this->db->select('SELECT code, deck, quantity FROM cards ORDER BY id') as $card) {
            $deck = $card['deck'] === 'dark' ? 'dark' : 'day';
            for ($copy = 0; $copy < self::int($card['quantity']); ++$copy) {
                $decks[$deck][] = self::string($card['code']);
            }
        }

        return $decks;
    }

    public function start(int $gameId, Transition $opening, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void
    {
        $this->db->execute('UPDATE games SET status = \'in_progress\', started_at = :now WHERE id = :game', ['game' => $gameId, 'now' => $now]);
        $this->record($gameId, $opening, null, $deadline, $now);
    }

    public function record(int $gameId, Transition $transition, ?string $idempotencyKey, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void
    {
        $users = array_flip($this->seats($gameId));
        $last = $this->db->selectOne('SELECT COALESCE(MAX(seq), 0) AS seq FROM moves WHERE game_id = :game', ['game' => $gameId]);
        $seq = self::int($last['seq'] ?? null);
        $rows = [];
        foreach ($transition->events as $index => $event) {
            $rows[] = [
                'game_id' => $gameId,
                'seq' => $seq + $index + 1,
                'round' => $event->round,
                'user_id' => $event->seat === null ? null : $users[$event->seat],
                'type' => $event->type,
                // Un tableau vide deviendrait `[]` : la colonne exige un objet.
                'params' => $event->params === [] ? '{}' : $event->params,
                'randomness' => $event->randomness,
                'is_automatic' => $event->isAutomatic,
                'idempotency_key' => $index === 0 ? $idempotencyKey : null,
                'created_at' => $now,
            ];
        }
        $this->db->table('moves')->insert($rows);
        foreach ($transition->events as $event) {
            $left = ['player_abandoned' => 'abandoned', 'player_excluded' => 'excluded'][$event->type] ?? null;
            if ($left !== null) {
                $this->db->execute(
                    'UPDATE game_players SET status = :status, left_at = :now WHERE game_id = :game AND seat = :seat',
                    ['status' => $left, 'now' => $now, 'game' => $gameId, 'seat' => $event->seat],
                );
            }
        }

        $result = $transition->state->result;
        if ($result === null) {
            $this->db->execute(
                'INSERT INTO game_states (game_id, state, updated_at) VALUES (:game, :state, :now)
                 ON CONFLICT (game_id) DO UPDATE SET state = EXCLUDED.state, updated_at = EXCLUDED.updated_at',
                ['game' => $gameId, 'state' => $transition->state->toArray(), 'now' => $now],
            );
            $this->db->execute(
                'UPDATE games SET turn_deadline = :deadline, version = version + 1, updated_at = :now WHERE id = :game',
                ['game' => $gameId, 'deadline' => $deadline, 'now' => $now],
            );

            return;
        }
        foreach ($result['ranking'] as $entry) {
            $this->db->execute(
                'UPDATE game_players SET final_rank = :rank, pieces_arrived = :pieces, final_progress = :progress WHERE game_id = :game AND seat = :seat',
                ['rank' => $entry['rank'], 'pieces' => $entry['piecesArrived'], 'progress' => $entry['finalProgress'], 'game' => $gameId, 'seat' => $entry['seat']],
            );
        }
        $this->db->execute('DELETE FROM game_states WHERE game_id = :game', ['game' => $gameId]);
        $this->db->execute(
            'UPDATE games SET status = \'finished\', turn_deadline = NULL, version = version + 1, updated_at = :now, finished_at = :now WHERE id = :game',
            ['game' => $gameId, 'now' => $now],
        );
    }

    public function overdue(\DateTimeImmutable $now): array
    {
        $rows = $this->db->select(
            'SELECT id FROM games WHERE status = \'in_progress\' AND turn_deadline <= :now ORDER BY turn_deadline, id',
            ['now' => $now],
        );

        return array_map(static fn (array $row): int => self::int($row['id'] ?? null), $rows);
    }

    public function state(int $gameId): ?GameState
    {
        $row = $this->db->selectOne('SELECT state FROM game_states WHERE game_id = :game', ['game' => $gameId]);

        return $row === null ? null : GameState::fromArray(self::json($row['state'] ?? null) ?? []);
    }

    public function seatOf(int $gameId, int $userId): ?int
    {
        return $this->seats($gameId)[$userId] ?? null;
    }

    public function eventByKey(int $gameId, string $idempotencyKey): ?GameEvent
    {
        return $this->events($gameId, 'AND m.idempotency_key = :key', ['key' => $idempotencyKey])[0] ?? null;
    }

    public function history(int $gameId): array
    {
        return $this->events($gameId);
    }

    public function result(int $gameId): ?array
    {
        $end = $this->db->selectOne(
            'SELECT m.params->>\'endReason\' AS reason, m.round, g.finished_at, EXTRACT(EPOCH FROM g.finished_at - g.started_at) AS seconds
               FROM moves m JOIN games g ON g.id = m.game_id
              WHERE m.game_id = :game AND m.type = \'game_finished\'',
            ['game' => $gameId],
        );
        if ($end === null) {
            return null;
        }
        $rows = $this->db->select(
            'SELECT final_rank, seat, pieces_arrived, final_progress FROM game_players WHERE game_id = :game ORDER BY final_rank',
            ['game' => $gameId],
        );

        return ['endReason' => self::string($end['reason'] ?? null), 'rounds' => self::int($end['round'] ?? null), 'finishedAt' => new \DateTimeImmutable(self::string($end['finished_at'] ?? null)), 'durationSeconds' => self::int($end['seconds'] ?? null), 'ranking' => array_map(static fn (array $row): array => [
            'rank' => self::int($row['final_rank'] ?? null),
            'seat' => self::int($row['seat'] ?? null),
            'piecesArrived' => self::int($row['pieces_arrived'] ?? null),
            'finalProgress' => self::int($row['final_progress'] ?? null),
        ], $rows)];
    }

    /** Une seule requête : `FILTER` compte chaque sorte d'événement dans le même parcours. */
    public function statistics(int $gameId): array
    {
        $rows = $this->db->select(
            'SELECT gp.seat,
                    COUNT(*) FILTER (WHERE m.type = \'piece_moved\' AND jsonb_typeof(m.params->\'captured\') = \'object\') AS captures,
                    COUNT(*) FILTER (WHERE m.type = \'card_played\') AS cards_played,
                    COUNT(*) FILTER (WHERE m.type = \'ability_used\') AS abilities_used
               FROM game_players gp
               LEFT JOIN moves m ON m.game_id = gp.game_id AND m.user_id = gp.user_id
              WHERE gp.game_id = :game
              GROUP BY gp.seat
              ORDER BY gp.seat',
            ['game' => $gameId],
        );

        return array_map(static fn (array $row): array => [
            'seat' => self::int($row['seat'] ?? null),
            'captures' => self::int($row['captures'] ?? null),
            'cardsPlayed' => self::int($row['cards_played'] ?? null),
            'abilitiesUsed' => self::int($row['abilities_used'] ?? null),
        ], $rows);
    }

    public function recentEvents(int $gameId, int $limit): array
    {
        $rows = $this->db->select(
            'SELECT m.seq, m.round, gp.seat, m.type, m.is_automatic, m.params
               FROM moves m
               LEFT JOIN game_players gp ON gp.game_id = m.game_id AND gp.user_id = m.user_id
              WHERE m.game_id = :game
              ORDER BY m.seq DESC
              LIMIT :limit',
            ['game' => $gameId, 'limit' => $limit],
        );

        $events = [];
        foreach (array_reverse($rows) as $row) {
            $events[] = [
                'seq' => self::int($row['seq'] ?? null),
                'round' => self::int($row['round'] ?? null),
                'seat' => isset($row['seat']) ? self::int($row['seat']) : null,
                'type' => self::string($row['type'] ?? null),
                'isAutomatic' => ($row['is_automatic'] ?? false) === true,
                // Objet et non tableau : des paramètres vides restent `{}` dans la réponse.
                'params' => (object) (array) json_decode(self::string($row['params'] ?? null), false, 16, JSON_THROW_ON_ERROR),
            ];
        }

        return $events;
    }

    /**
     * @param string               $filter condition SQL en plus, écrite ici et jamais reçue du client
     * @param array<string, mixed> $params
     * @return list<GameEvent>
     */
    private function events(int $gameId, string $filter = '', array $params = []): array
    {
        $rows = $this->db->select(
            'SELECT m.type, m.round, gp.seat, m.params, m.randomness, m.is_automatic
               FROM moves m
               LEFT JOIN game_players gp ON gp.game_id = m.game_id AND gp.user_id = m.user_id
              WHERE m.game_id = :game ' . $filter . '
              ORDER BY m.seq',
            ['game' => $gameId] + $params,
        );

        return array_map(static fn (array $row): GameEvent => new GameEvent(
            self::string($row['type'] ?? null),
            self::int($row['round'] ?? null),
            isset($row['seat']) ? self::int($row['seat']) : null,
            self::json($row['params'] ?? null) ?? [],
            self::json($row['randomness'] ?? null),
            ($row['is_automatic'] ?? false) === true,
        ), $rows);
    }

    /** @return array<int, int> identifiant du joueur → place, départs compris */
    private function seats(int $gameId): array
    {
        $seats = [];
        foreach ($this->db->select('SELECT user_id, seat FROM game_players WHERE game_id = :game', ['game' => $gameId]) as $row) {
            $seats[self::int($row['user_id'] ?? null)] = self::int($row['seat'] ?? null);
        }

        return $seats;
    }

    /** @return array<string, mixed>|null */
    private static function json(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        $data = json_decode(self::string($value), true, 16, JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $data */
        return is_array($data) ? $data : throw new \UnexpectedValueException('Objet JSON attendu.');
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
