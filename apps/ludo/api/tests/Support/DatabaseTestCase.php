<?php

declare(strict_types=1);

namespace Ludo\Tests\Support;

use Nyx\Config\Config;
use Nyx\Container\Container;
use Nyx\Database\Connection;
use Nyx\Database\Migrator;
use Nyx\Support\LoggerInterface;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;

/**
 * Base des tests qui touchent PostgreSQL : avant chaque test, la base de test (DB_TEST_NAME)
 * est vidée (schéma public recréé) puis migrée avec toutes les migrations, framework et jeu.
 *
 * Le câblage est celui de l'API (config/services.php), pointé sur la base de test : les tests
 * vérifient aussi la déclaration des dossiers de migrations. Sans PostgreSQL (lanceur hors du
 * conteneur php), les tests sont ignorés et le signalent.
 *
 * Abstraite et hors du motif *Test.php : le lanceur ne la prend pas pour un test.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Container $container;

    protected Connection $db;

    public function setUp(): void
    {
        parent::setUp();
        $env = getenv();
        $database = $env['DB_TEST_NAME'] ?? '';
        if (($env['DB_HOST'] ?? '') === '' || $database === '') {
            $this->markSkipped('PostgreSQL absent (DB_HOST, DB_TEST_NAME) : lancer les tests dans le conteneur php.');
        }
        // Garde-fou : la remise à neuf efface tout, elle ne doit jamais viser la base de l'application.
        if ($database === ($env['DB_NAME'] ?? '')) {
            $this->fail('DB_TEST_NAME doit désigner une autre base que DB_NAME : les tests la vident.');
        }

        $container = new Container();
        $container->instance(Config::class, Config::fromEnvironment(['DB_NAME' => $database] + $env));
        $container->instance(LoggerInterface::class, new MemoryLogger());
        (require dirname(__DIR__, 2) . '/config/services.php')($container);
        $this->configure($container);

        $this->container = $container;
        $this->db = $container->get(Connection::class);
        $this->db->executeScript('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        $container->get(Migrator::class)->migrate();
    }

    /**
     * Point d'extension : remplacer un service (horloge figée…) avant la première résolution,
     * donc avant la remise à neuf de la base.
     */
    protected function configure(Container $container): void
    {
    }

    /**
     * Valeurs entières d'une colonne (identifiants, comptes) : PDO les rend en int avec
     * PostgreSQL, mais le typage de select() ne le garantit pas.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<int>
     */
    protected function ints(array $rows, string $column): array
    {
        $values = [];
        foreach ($rows as $row) {
            $value = $row[$column] ?? null;
            $values[] = is_numeric($value) ? (int) $value : throw new \UnexpectedValueException(sprintf('Colonne %s non entière.', $column));
        }

        return $values;
    }

    /**
     * Une seule valeur entière (COUNT, SUM…).
     *
     * @param array<int|string, mixed> $params
     */
    protected function scalar(string $sql, array $params = []): int
    {
        $row = $this->db->selectOne($sql, $params) ?? [];

        return $this->ints([$row], (string) array_key_first($row))[0];
    }
}
