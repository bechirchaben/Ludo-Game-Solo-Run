<?php

declare(strict_types=1);

namespace Nyx\Tests\Middleware;

use Nyx\Database\Connection;
use Nyx\Middleware\SlidingWindowRateLimiter;
use Nyx\Support\FrozenClock;
use Nyx\Testing\TestCase;

/**
 * PHP-MW-03 : la fenêtre glissante en base (table technique nyx_rate_limits).
 *
 * Le même scénario tourne sur SQLite en mémoire (toujours disponible) et sur PostgreSQL,
 * la base de production, quand les variables DB_* sont présentes (dans le conteneur php,
 * base des tests DB_TEST_NAME). Sans elles, le test PostgreSQL est ignoré, et le dit.
 */
final class SlidingWindowRateLimiterTest extends TestCase
{
    private const SECRET = 'secret-de-test-0123456789abcdef';
    private const MIGRATION = __DIR__ . '/../../migrations/0001_nyx_rate_limits.sql';

    /** @case PHP-MW-03 */
    public function testSlidingWindowOnSqlite(): void
    {
        $pdo = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $this->migrate($pdo);
        $this->scenario($pdo);
    }

    /** @case PHP-MW-03 */
    public function testSlidingWindowOnPostgresql(): void
    {
        $host = getenv('DB_HOST');
        $database = getenv('DB_TEST_NAME');
        if (!is_string($host) || $host === '' || !is_string($database) || $database === '') {
            $this->markSkipped('PostgreSQL absent (DB_HOST, DB_TEST_NAME) : lancer les tests dans le conteneur php.');
        }

        $pdo = new \PDO(
            sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, (int) (getenv('DB_PORT') ?: 5432), $database),
            (string) getenv('DB_USER'),
            (string) getenv('DB_PASSWORD'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 2],
        );
        $pdo->exec('DROP TABLE IF EXISTS nyx_rate_limits');
        $this->migrate($pdo);
        try {
            $this->scenario($pdo);
        } finally {
            $pdo->exec('DROP TABLE nyx_rate_limits');
        }
    }

    /** @case PHP-MW-03 */
    public function testInvalidConfigurationIsRefused(): void
    {
        $pdo = Connection::fromPdo(new \PDO('sqlite::memory:'));
        $clock = new FrozenClock();

        $this->assertThrows(\InvalidArgumentException::class, fn () => new SlidingWindowRateLimiter($pdo, $clock, ''));
        $this->assertThrows(\InvalidArgumentException::class, fn () => new SlidingWindowRateLimiter($pdo, $clock, self::SECRET, 0));
        $limiter = new SlidingWindowRateLimiter($pdo, $clock, self::SECRET);
        $this->assertThrows(\InvalidArgumentException::class, fn () => $limiter->hit('ip:1', 0));
    }

    /**
     * Limite 3 par fenêtre de 60 s :
     * - les 3 premiers passages sont admis (restant 2, 1, 0) ;
     * - le 4e est refusé, avec l'attente jusqu'à la sortie du plus ancien ; un refus n'est pas compté ;
     * - à 60 s pile, le plus ancien sort de la fenêtre : un passage est de nouveau admis ;
     * - chaque clé a son compteur ; seule l'empreinte HMAC est enregistrée ;
     * - toute ligne sortie de la fenêtre est supprimée au passage suivant, quelle que soit sa clé.
     */
    private function scenario(\PDO $pdo): void
    {
        $clock = new FrozenClock('2027-01-19T10:00:00Z');
        $limiter = new SlidingWindowRateLimiter(Connection::fromPdo($pdo), $clock, self::SECRET, 60);
        $key = 'ip:203.0.113.9';

        $remaining = [];
        foreach ([0, 10, 10] as $step) {
            $clock->advance("+{$step} seconds");
            $result = $limiter->hit($key, 3);
            $this->assertTrue($result->allowed);
            $remaining[] = $result->remaining;
        }
        $this->assertSame([2, 1, 0], $remaining);

        $clock->advance('+10 seconds');                     // t = 30 s
        $refused = $limiter->hit($key, 3);
        $this->assertSame([false, 30], [$refused->allowed, $refused->retryAfter]);
        $this->assertSame(3, $this->count($pdo));

        $clock->advance('+29 seconds');
        $clock->advance('+999 milliseconds');               // t = 59,999 s
        $this->assertSame([false, 1], [($r = $limiter->hit($key, 3))->allowed, $r->retryAfter]);

        $clock->advance('+1 milliseconds');                 // t = 60 s : le passage de t = 0 sort
        $again = $limiter->hit($key, 3);
        $this->assertSame([true, 0], [$again->allowed, $again->remaining]);

        $other = $limiter->hit('id:compte-7', 3);
        $this->assertSame([true, 2], [$other->allowed, $other->remaining]);

        $hashes = $pdo->query('SELECT DISTINCT key_hash FROM nyx_rate_limits ORDER BY key_hash')->fetchAll(\PDO::FETCH_COLUMN);
        $expected = [hash_hmac('sha256', $key, self::SECRET), hash_hmac('sha256', 'id:compte-7', self::SECRET)];
        sort($expected);
        $this->assertSame($expected, array_map('trim', $hashes));

        $clock->advance('+5 minutes');
        $limiter->hit('ip:198.51.100.1', 3);
        $this->assertSame(1, $this->count($pdo));
    }

    private function migrate(\PDO $pdo): void
    {
        $sql = file_get_contents(self::MIGRATION);
        $this->assertTrue(is_string($sql) && $sql !== '', 'Migration introuvable : ' . self::MIGRATION);
        foreach (array_filter(array_map('trim', explode(';', (string) preg_replace('/^--.*$/m', '', (string) $sql)))) as $statement) {
            $pdo->exec($statement);
        }
    }

    private function count(\PDO $pdo): int
    {
        return (int) $pdo->query('SELECT COUNT(*) FROM nyx_rate_limits')->fetchColumn();
    }
}
