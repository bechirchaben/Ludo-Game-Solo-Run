<?php

declare(strict_types=1);

namespace Ludo\Tests\Seed;

use Ludo\Seed\DemoSeeder;
use Ludo\Tests\Support\DatabaseTestCase;
use Nyx\Support\FrozenClock;

/**
 * Jeu de démonstration (S2-01) : volumes demandés, résultats conformes aux règles § 9.3,
 * historique des parties, comptes de test et chargement reproductible.
 *
 * Le classement attendu est recalculé ici, indépendamment du code du jeu de données.
 */
final class DemoSeederTest extends DatabaseTestCase
{
    private const NOW = '2027-01-15T18:00:00Z';

    /** @case INT-DATA-05 */
    public function testSeedLoadsTheRequiredVolumesInUnderAMinute(): void
    {
        $started = hrtime(true);
        $this->seed();
        $seconds = (hrtime(true) - $started) / 1e9;

        $this->assertTrue($seconds < 60, sprintf('chargement en %.1f s (critère : moins d\'une minute)', $seconds));
        $this->assertTrue($this->scalar('SELECT COUNT(*) FROM users') >= 50, '≥ 50 joueurs');
        $this->assertTrue($this->scalar("SELECT COUNT(*) FROM games WHERE status = 'finished'") >= 1000, '≥ 1 000 parties terminées');
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM (SELECT game_id FROM game_players GROUP BY game_id HAVING COUNT(*) NOT BETWEEN 3 AND 4) AS t'), '3 à 4 joueurs par partie');
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM games g WHERE NOT EXISTS (SELECT 1 FROM game_players p WHERE p.game_id = g.id AND p.user_id = g.host_user_id)'), 'l\'hôte joue la partie');
        $private = $this->scalar("SELECT COUNT(*) FROM games WHERE visibility = 'private'");
        $this->assertTrue($private > 0 && $private < 1000, 'des parties publiques et privées');
        $this->assertTrue($this->scalar("SELECT COUNT(*) FROM game_players WHERE status <> 'active'") > 0, 'des abandons et des exclusions');
    }

    /** @case INT-DATA-06 */
    public function testResultsFollowTheRankingRules(): void
    {
        $this->seed();
        $rows = $this->db->select(
            "SELECT p.game_id, p.seat, p.status, p.left_at, p.final_rank, p.pieces_arrived, p.final_progress,
                    (s.randomness->>'firstSeat')::int AS first_seat, f.round AS last_round
             FROM game_players p
             JOIN moves s ON s.game_id = p.game_id AND s.seq = 1
             JOIN moves f ON f.game_id = p.game_id AND f.type = 'game_finished'
             ORDER BY p.game_id, p.seat",
        );
        $games = [];
        foreach ($rows as $row) {
            $games[$row['game_id']][] = $row;
        }

        foreach ($games as $gameId => $players) {
            $count = count($players);
            $expected = $this->expectedRanking($players, $count);
            $this->assertSame($expected, array_column($players, 'final_rank', 'seat'), sprintf('classement de la partie %d', $gameId));

            foreach ($players as $player) {
                $pieces = (int) $player['pieces_arrived'];
                $progress = (int) $player['final_progress'];
                // 56 par personnage arrivé, 55 au plus pour chacun des autres.
                $this->assertTrue($progress >= 56 * $pieces && $progress <= 56 * $pieces + 55 * (4 - $pieces), sprintf('progression possible (partie %d)', $gameId));
            }
            $winner = array_values(array_filter($players, static fn (array $p): bool => $p['final_rank'] === 1))[0];
            // Fin de partie (règles § 9.3) : victoire du gagnant, ou limite des 40 tours sans aucun joueur à 2 arrivés.
            $limit = (int) $winner['last_round'] === 40 && (int) $winner['pieces_arrived'] < 2;
            $this->assertTrue($limit || (int) $winner['pieces_arrived'] === 2, sprintf('fin de la partie %d', $gameId));
        }
        $this->assertTrue(count($games) >= 1000);
        // Des égalités parfaites existent : sans elles, le 3e critère ne serait jamais vérifié.
        $this->assertTrue($this->scalar(
            "SELECT COUNT(*) FROM (SELECT game_id FROM game_players WHERE status = 'active'
             GROUP BY game_id, pieces_arrived, final_progress HAVING COUNT(*) > 1) AS t",
        ) > 0, 'des égalités départagées par l\'ordre de passage');
    }

    /** @case INT-DATA-07 */
    public function testEveryGameHasAReplayableStartAndEnd(): void
    {
        $this->seed();
        // Numéros d'événements sans trou, du lancement à la fin.
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM (SELECT game_id FROM moves GROUP BY game_id HAVING MIN(seq) <> 1 OR MAX(seq) <> COUNT(*)) AS t'));
        $this->assertSame(0, $this->scalar("SELECT COUNT(*) FROM games g WHERE NOT EXISTS (SELECT 1 FROM moves m WHERE m.game_id = g.id AND m.seq = 1 AND m.type = 'game_started')"));
        $this->assertSame(0, $this->scalar("SELECT COUNT(*) FROM games g WHERE (SELECT type FROM moves m WHERE m.game_id = g.id ORDER BY seq DESC LIMIT 1) <> 'game_finished'"));
        // Un départ dans l'historique pour chaque joueur parti, du bon type.
        $this->assertSame(0, $this->scalar(
            "SELECT COUNT(*) FROM game_players p WHERE p.status <> 'active' AND NOT EXISTS (
                SELECT 1 FROM moves m WHERE m.game_id = p.game_id
                AND m.type = CASE p.status WHEN 'abandoned' THEN 'player_abandoned' ELSE 'player_excluded' END)",
        ));

        // Lancement : deux cartes Jour par joueur, le reste des deux paquets dans la pioche (30 et 12 cartes).
        foreach ($this->db->select("SELECT m.randomness, (SELECT COUNT(*) FROM game_players p WHERE p.game_id = m.game_id) AS players FROM moves m WHERE m.type = 'game_started'") as $row) {
            $start = json_decode((string) $row['randomness'], true, 512, JSON_THROW_ON_ERROR);
            $this->assertTrue(is_array($start));
            $players = (int) $row['players'];
            $hands = array_merge(...array_values($start['hands']));
            $this->assertCount($players, $start['hands']);
            foreach ($start['hands'] as $hand) {
                $this->assertCount(2, $hand, 'deux cartes Jour au départ (règles § 1)');
            }
            $this->assertCount(30, [...$hands, ...$start['decks']['day']]);
            $this->assertCount(12, $start['decks']['dark']);
            $this->assertTrue($start['firstSeat'] >= 1 && $start['firstSeat'] <= $players);
        }
    }

    /** @case INT-DATA-08 */
    public function testTestAccountsCanSignInWithTheirDocumentedPasswords(): void
    {
        $this->seed();
        foreach (DemoSeeder::TEST_ACCOUNTS as $account) {
            $user = $this->db->selectOne('SELECT email, password_hash, role, deleted_at FROM users WHERE nickname = ?', [$account['nickname']]);
            $this->assertTrue($user !== null, $account['nickname'] . ' existe');
            $this->assertSame($account['email'], $user['email']);
            $this->assertSame($account['role'], $user['role']);
            $this->assertNull($user['deleted_at']);
            $this->assertTrue(password_verify($account['password'], (string) $user['password_hash']), $account['nickname'] . ' : mot de passe documenté');
            $this->assertTrue(strlen($account['password']) >= 12 && strlen($account['password']) <= 64, 'longueur du registre RGPD § 5');
        }
        $this->assertSame(['admin', 'moderator', 'player'], array_column($this->db->select('SELECT DISTINCT role FROM users ORDER BY role'), 'role'));
        $this->assertTrue($this->scalar('SELECT COUNT(DISTINCT game_id) FROM game_players p JOIN users u ON u.id = p.user_id WHERE u.nickname = ?', ['demo_rouge']) > 0, 'les comptes de test ont un historique');
        // Aucune donnée personnelle réelle : toutes les adresses sont sur le domaine réservé exemple.test.
        $this->assertSame(0, $this->scalar("SELECT COUNT(*) FROM users WHERE email NOT LIKE '%@exemple.test'"));
    }

    /** @case INT-DATA-09 */
    public function testSeedRefusesADatabaseThatAlreadyHasAccounts(): void
    {
        $this->db->execute("INSERT INTO users (email, nickname, password_hash) VALUES ('deja@exemple.test', 'deja', 'x')");

        $error = $this->assertThrows(\RuntimeException::class, fn () => $this->seed());
        $this->assertStringContainsString('base neuve', $error->getMessage());
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM games'), 'rien n\'est chargé');
    }

    /** @case INT-DATA-10 */
    public function testSameSeedAndClockGiveTheSameData(): void
    {
        $this->seed();
        $first = $this->fingerprint();
        $this->setUp();
        $this->seed();

        $this->assertSame($first, $this->fingerprint());
        $this->setUp();
        (new DemoSeeder(new FrozenClock(self::NOW), DemoSeeder::DEFAULT_SEED + 1))->run($this->db);
        $this->assertNotSame($first, $this->fingerprint(), 'un autre germe donne d\'autres données');
    }

    private function seed(): void
    {
        $this->db->transaction(fn () => (new DemoSeeder(new FrozenClock(self::NOW)))->run($this->db));
    }

    /** Empreinte des données chargées, hors hachages des mots de passe (sel aléatoire). */
    private function fingerprint(): string
    {
        $row = $this->db->selectOne(
            "SELECT md5(
                (SELECT string_agg(concat_ws('|', id, email, nickname, avatar_id, role, created_at), ',' ORDER BY id) FROM users)
                || (SELECT string_agg(concat_ws('|', id, code, host_user_id, version, created_at, finished_at), ',' ORDER BY id) FROM games)
                || (SELECT string_agg(concat_ws('|', game_id, user_id, seat, status, final_rank, final_progress), ',' ORDER BY game_id, seat) FROM game_players)
                || (SELECT string_agg(concat_ws('|', game_id, seq, type, round, params::text, randomness::text), ',' ORDER BY game_id, seq) FROM moves)
            ) AS fingerprint",
        );

        return (string) ($row['fingerprint'] ?? '');
    }

    /**
     * Rang attendu par place, d'après les règles § 9.3 : les joueurs restés, par personnages
     * arrivés, puis progression, puis ordre de passage depuis le premier joueur ; les joueurs
     * partis ensuite, le plus tôt parti en dernier.
     *
     * @param list<array<string, mixed>> $players
     * @return array<int, int>
     */
    private function expectedRanking(array $players, int $count): array
    {
        $stayed = array_values(array_filter($players, static fn (array $p): bool => $p['status'] === 'active'));
        $left = array_values(array_filter($players, static fn (array $p): bool => $p['status'] !== 'active'));
        usort($stayed, static function (array $a, array $b) use ($count): int {
            $order = static fn (array $p): int => ((int) $p['seat'] - (int) $p['first_seat'] + $count) % $count;
            if ($a['pieces_arrived'] !== $b['pieces_arrived']) {
                return $b['pieces_arrived'] <=> $a['pieces_arrived'];
            }
            if ($a['final_progress'] !== $b['final_progress']) {
                return $b['final_progress'] <=> $a['final_progress'];
            }

            return $order($a) <=> $order($b);
        });
        usort($left, static fn (array $a, array $b): int => strcmp((string) $b['left_at'], (string) $a['left_at']));

        $ranks = [];
        foreach ([...$stayed, ...$left] as $position => $player) {
            $ranks[(int) $player['seat']] = $position + 1;
        }
        ksort($ranks);

        return $ranks;
    }
}
