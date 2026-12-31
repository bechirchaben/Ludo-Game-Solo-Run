<?php

declare(strict_types=1);

namespace Ludo\Tests\Results;

use Ludo\Account\AccountRepositoryInterface;
use Ludo\Tests\Support\RoomTestCase;

/**
 * Historique du joueur et classement général (S3-06, US-23). Les parties terminées sont écrites
 * directement en base : leur déroulement est vérifié ailleurs.
 */
final class ResultsTest extends RoomTestCase
{
    /** INT-GAME-09 : mes parties terminées, les plus récentes d'abord, avec leur classement. @case INT-GAME-09 */
    public function testHistoryListsMyFinishedGames(): void
    {
        $this->players('lina_3', 'sami_7', 'noe_4', 'zoe_5');
        $old = $this->finished(['sami_7', 'lina_3', 'noe_4'], '2027-01-10T20:00:00Z', 12);
        $recent = $this->finished(['lina_3', 'zoe_5', 'sami_7', 'noe_4'], '2027-01-12T21:30:00Z', 40, 'round_limit');
        $this->finished(['sami_7', 'noe_4', 'zoe_5'], '2027-01-13T20:00:00Z');
        $this->room('lina_3');

        $response = $this->call('GET', '/api/me/games', null, $this->as('lina_3'));

        $this->assertSame([200, 'private, no-cache'], [$response['status'], $response['headers']['cache-control'] ?? null]);
        $this->assertSame(['page' => 1, 'pageSize' => 20, 'totalItems' => 2, 'totalPages' => 1], $this->path($response['json'], 'pagination'), 'Ni les parties des autres, ni une salle ouverte.');
        $data = $this->path($response['json'], 'data');
        $this->assertTrue(is_array($data));
        $this->assertSame([$recent, $old], array_column($data, 'gameId'));
        $this->assertSame(['2027-01-12T21:30:00+00:00', 'round_limit', 40, 1, 4], [
            $this->path($response['json'], 'data.0.finishedAt'), $this->path($response['json'], 'data.0.endReason'),
            $this->path($response['json'], 'data.0.rounds'), $this->path($response['json'], 'data.0.rank'), $this->path($response['json'], 'data.0.playerCount'),
        ]);
        $this->assertSame([
            'rank' => 2, 'seat' => 2, 'piecesArrived' => 1, 'finalProgress' => 80,
            'user' => ['id' => $this->ids['lina_3'], 'nickname' => 'lina_3', 'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard']],
        ], $this->sorted($this->path($response['json'], 'data.1.ranking.1')));

        $second = $this->call('GET', '/api/me/games?page=2&pageSize=1', null, $this->as('lina_3'));
        $this->assertSame([$old], array_column((array) $this->path($second['json'], 'data'), 'gameId'));
        $this->assertSame(['page' => 2, 'pageSize' => 1, 'totalItems' => 2, 'totalPages' => 2], $this->path($second['json'], 'pagination'));
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->call('GET', '/api/me/games?pageSize=51', null, $this->as('lina_3')), 'Page trop grande');
        $this->assertRefused(401, 'UNAUTHENTICATED', $this->call('GET', '/api/me/games'), 'Sans jeton');
    }

    /**
     * INT-RANKING-01 : victoires, puis taux de victoire ; à égalité, même rang, et le rang suivant
     * est sauté. Un compte supprimé et un joueur sans partie terminée n'y sont pas.
     *
     * @case INT-RANKING-01
     */
    public function testRankFollowsWinsThenRate(): void
    {
        $this->players('ana_1', 'ben_2', 'cleo_3', 'dan_4', 'eva_5', 'zoe_6');
        $this->finished(['ana_1', 'ben_2', 'cleo_3']);
        $this->finished(['ana_1', 'dan_4', 'eva_5']);
        $this->finished(['ben_2', 'cleo_3', 'eva_5']);
        $this->finished(['dan_4', 'cleo_3', 'eva_5']);
        $this->room('zoe_6', 'ana_1');

        $response = $this->leaderboard('', 'dan_4');

        $this->assertSame([200, 'private, no-cache'], [$response['status'], $response['headers']['cache-control'] ?? null]);
        // ana : 2 sur 2 ; ben et dan : 1 sur 2 ; cleo et eva : 0 sur 3.
        $this->assertSame([[1, 'ana_1', 2, 2, 1.0], [2, 'ben_2', 1, 2, 0.5], [2, 'dan_4', 1, 2, 0.5], [4, 'cleo_3', 0, 3, 0.0], [4, 'eva_5', 0, 3, 0.0]], $this->lines($response));
        $this->assertSame([2, 'dan_4'], [$this->path($response['json'], 'me.rank'), $this->path($response['json'], 'me.user.nickname')]);
        $this->assertSame(null, $this->path($this->leaderboard('', 'zoe_6')['json'], 'me'), 'Aucune partie terminée.');
        $this->assertStringNotContainsString('@exemple.test', $response['raw']);

        // Une seule définition : la vue dit la même chose que les statistiques du profil.
        $stats = $this->container->get(AccountRepositoryInterface::class)->stats($this->ids['cleo_3']);
        $this->assertSame([3, 0], [$stats['gamesPlayed'], $stats['wins']]);

        $this->db->execute('UPDATE users SET email = NULL, password_hash = NULL, deleted_at = now() WHERE id = ?', [$this->ids['ana_1']]);
        $this->assertSame([[1, 'ben_2'], [1, 'dan_4'], [3, 'cleo_3'], [3, 'eva_5']], array_map(static fn (array $line): array => array_slice($line, 0, 2), $this->lines($this->leaderboard('', 'dan_4'))));
    }

    /** INT-RANKING-02 : pages sans doublon ni trou ; le tri change l'ordre, jamais le rang. @case INT-RANKING-02 */
    public function testLeaderboardPagesAndSorts(): void
    {
        $this->players('ana_1', 'ben_2', 'cleo_3', 'dan_4', 'eva_5');
        $this->finished(['ana_1', 'ben_2', 'cleo_3']);
        $this->finished(['ben_2', 'ana_1', 'cleo_3']);
        $this->finished(['ben_2', 'dan_4', 'cleo_3']);
        $this->finished(['cleo_3', 'dan_4', 'ana_1']);
        $this->finished(['eva_5', 'dan_4', 'cleo_3']);

        // ben 2/3 (1er), eva 1/1 (2e), ana 1/3 (3e), cleo 1/5 (4e), dan 0/3 (5e).
        $this->assertSame(['ben_2', 'eva_5', 'ana_1', 'cleo_3', 'dan_4'], $this->names($this->leaderboard()));
        $pages = [];
        foreach ([1, 2, 3, 4] as $page) {
            $response = $this->leaderboard("?page=$page&pageSize=2");
            $this->assertSame(['page' => $page, 'pageSize' => 2, 'totalItems' => 5, 'totalPages' => 3], $this->path($response['json'], 'pagination'));
            $pages[] = $this->names($response);
        }
        $this->assertSame([['ben_2', 'eva_5'], ['ana_1', 'cleo_3'], ['dan_4'], []], $pages);

        $this->assertSame([[4, 'cleo_3'], [1, 'ben_2'], [3, 'ana_1'], [5, 'dan_4'], [2, 'eva_5']], array_map(static fn (array $line): array => array_slice($line, 0, 2), $this->lines($this->leaderboard('?sort=gamesPlayed'))));
        $this->assertSame(['eva_5', 'ben_2', 'ana_1', 'cleo_3', 'dan_4'], $this->names($this->leaderboard('?sort=winRate')));
        $this->assertSame(['ben_2', 'eva_5', 'ana_1', 'cleo_3', 'dan_4'], $this->names($this->leaderboard('?sort=wins')));
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->leaderboard('?sort=email'), 'Tri inconnu');
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->leaderboard('?page=0'), 'Page 0');
        $this->assertRefused(401, 'UNAUTHENTICATED', $this->call('GET', '/api/leaderboard'), 'Sans jeton');
    }

    private function players(string ...$names): void
    {
        foreach ($names as $name) {
            $this->signUp($name);
        }
    }

    /**
     * Partie terminée, joueurs donnés dans l'ordre du classement ; place = rang.
     *
     * @param list<string> $names
     */
    private function finished(array $names, string $at = '2027-01-14T20:00:00Z', int $round = 20, string $reason = 'pieces_arrived'): int
    {
        $game = $this->scalar(
            'INSERT INTO games (status, host_user_id, created_at, updated_at, started_at, finished_at) VALUES (\'finished\', :host, :at, :at, :at, :at) RETURNING id',
            ['host' => $this->ids[$names[0]], 'at' => $at],
        );
        foreach ($names as $index => $name) {
            $this->db->execute(
                'INSERT INTO game_players (game_id, user_id, color, seat, final_rank, pieces_arrived, final_progress) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$game, $this->ids[$name], ['red', 'green', 'yellow', 'blue'][$index], $index + 1, $index + 1, max(0, 2 - $index), 120 - 40 * $index],
            );
        }
        $this->db->execute('INSERT INTO moves (game_id, seq, round, type, params) VALUES (?, 1, ?, \'game_finished\', ?)', [$game, $round, json_encode(['endReason' => $reason], JSON_THROW_ON_ERROR)]);

        return $game;
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function leaderboard(string $query = '', string $name = 'ana_1'): array
    {
        return $this->call('GET', '/api/leaderboard' . $query, null, $this->as($name));
    }

    /**
     * @param array{json: array<string, mixed>, ...} $response
     * @return list<list<mixed>> rang, pseudonyme, victoires, parties, taux
     */
    private function lines(array $response): array
    {
        $lines = [];
        foreach ((array) $this->path($response['json'], 'data') as $entry) {
            /** @var array<string, mixed> $entry */
            $lines[] = [$entry['rank'], $this->path($entry, 'user.nickname'), $entry['wins'], $entry['gamesPlayed'], $entry['winRate']];
        }

        return $lines;
    }

    /**
     * @param array{json: array<string, mixed>, ...} $response
     * @return list<mixed>
     */
    private function names(array $response): array
    {
        return array_column($this->lines($response), 1);
    }

    /**
     * Même contenu, clés dans l'ordre attendu par le test.
     *
     * @return array<string, mixed>
     */
    private function sorted(mixed $entry): array
    {
        $entry = is_array($entry) ? $entry : [];

        return ['rank' => $entry['rank'] ?? null, 'seat' => $entry['seat'] ?? null, 'piecesArrived' => $entry['piecesArrived'] ?? null, 'finalProgress' => $entry['finalProgress'] ?? null, 'user' => $entry['user'] ?? null];
    }
}
