<?php

declare(strict_types=1);

namespace Ludo\Game;

use Nyx\Database\Connection;

/**
 * Parties sur PostgreSQL, en requêtes préparées uniquement.
 *
 * @phpstan-import-type Decks from InitialDealer
 * @phpstan-import-type InitialDeal from InitialDealer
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

    public function start(int $gameId, array $deal, \DateTimeImmutable $now): void
    {
        $this->db->execute(
            'UPDATE games SET status = \'in_progress\', started_at = :now, updated_at = :now, version = version + 1 WHERE id = :game',
            ['game' => $gameId, 'now' => $now],
        );
        // Le premier joueur est public ; les mains et l'ordre des paquets restent dans randomness.
        $this->db->execute(
            'INSERT INTO moves (game_id, seq, round, type, params, randomness, created_at)
             VALUES (:game, 1, 0, \'game_started\', :params, :randomness, :now)',
            ['game' => $gameId, 'params' => ['firstSeat' => $deal['firstSeat']], 'randomness' => $deal, 'now' => $now],
        );
    }

    public function startingHands(int $gameId): array
    {
        $row = $this->db->selectOne(
            'SELECT randomness->\'hands\' AS hands FROM moves WHERE game_id = :game AND seq = 1 AND type = \'game_started\'',
            ['game' => $gameId],
        );
        $decoded = $row === null ? [] : json_decode(self::string($row['hands'] ?? null), true, 4, JSON_THROW_ON_ERROR);
        $hands = [];
        foreach (is_array($decoded) ? $decoded : [] as $seat => $hand) {
            $hands[(int) $seat] = array_map(self::string(...), array_values(is_array($hand) ? $hand : []));
        }

        return $hands;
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

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Entier attendu.');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu.');
    }
}
