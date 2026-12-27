<?php

declare(strict_types=1);

namespace Nyx\Tests\Console;

use Nyx\Console\ConsoleApplication;
use Nyx\Console\MigrateCommand;
use Nyx\Console\MigrateStatusCommand;
use Nyx\Database\Connection;
use Nyx\Database\MigrationException;
use Nyx\Database\Migrator;
use Nyx\Support\FrozenClock;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CapturedOutput;
use Nyx\Tests\Fixtures\TemporaryDirectory;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/console-classes.php';
require_once dirname(__DIR__) . '/Fixtures/database-classes.php';

/**
 * PHP-CLI-02 : critères du ticket « migrations idempotentes et ordonnées » et « lancer
 * migrate deux fois sans erreur ».
 *
 * Deux dossiers, comme dans l'application : celui du framework, puis celui de l'application.
 * Le même scénario tourne sur SQLite et sur PostgreSQL (dans le conteneur php).
 */
final class MigratorTest extends TestCase
{
    use UsesTestDatabases;

    /** Table de suivi propre au test : une vraie nyx_migrations de la base de test reste intacte. */
    private const TRACKING = 'nyx_test_migrations';

    private const TABLES = ['nyx_test_alpha', 'nyx_test_beta', 'nyx_test_gamma', 'nyx_test_delta', self::TRACKING];

    /** @case PHP-CLI-02 */
    public function testMigrationsOnSqlite(): void
    {
        $this->scenario($this->sqlite());
    }

    /** @case PHP-CLI-02 */
    public function testMigrationsOnPostgresql(): void
    {
        $db = $this->postgres();
        $this->dropAll($db);
        try {
            $this->scenario($db);
        } finally {
            $this->dropAll($db);
        }
    }

    /**
     * @case PHP-CLI-02
     * Configuration fausse : étiquette invalide, dossier absent, fichier .sql mal nommé.
     * Les autres fichiers (.gitkeep, notes) sont ignorés.
     */
    public function testInvalidConfigurationIsRefused(): void
    {
        $db = $this->sqlite();
        $dir = new TemporaryDirectory();
        try {
            $clock = new FrozenClock();
            $this->assertThrows(\InvalidArgumentException::class, fn () => new Migrator($db, ['Nyx' => $dir->path], $clock), 'étiquette en majuscules');
            $this->assertThrows(\InvalidArgumentException::class, fn () => new Migrator($db, ['app' => $dir->path . '/absent'], $clock), 'dossier absent');

            $dir->write('.gitkeep', '');
            $dir->write('LISEZMOI.md', 'notes');
            $this->assertSame([], (new Migrator($db, ['app' => $dir->path], $clock))->migrate(), 'rien à appliquer');

            $dir->write('create_items.sql', 'SELECT 1;');
            $error = $this->assertThrows(MigrationException::class, fn () => (new Migrator($db, ['app' => $dir->path], $clock))->migrate());
            $this->assertStringContainsString('create_items.sql', $error->getMessage());
            $this->assertStringContainsString('0001_nom.sql', $error->getMessage(), 'le format attendu est rappelé');
        } finally {
            $dir->remove();
        }
    }

    private function scenario(Connection $db): void
    {
        $nyx = new TemporaryDirectory();
        $app = new TemporaryDirectory();
        try {
            // Plusieurs requêtes et des commentaires par fichier ; 0010 après 0002 (ordre
            // des noms, pas ordre alphabétique naïf de « 10 » et « 2 », grâce aux zéros).
            $nyx->write('0001_alpha.sql', "-- table du framework\nCREATE TABLE nyx_test_alpha (id INTEGER NOT NULL);\nCREATE INDEX nyx_test_alpha_idx ON nyx_test_alpha (id);\n");
            $app->write('0010_gamma.sql', "CREATE TABLE nyx_test_gamma (id INTEGER NOT NULL);\n");
            $app->write('0002_beta.sql', "CREATE TABLE nyx_test_beta (id INTEGER NOT NULL);\r\nINSERT INTO nyx_test_beta (id) VALUES (1), (2);\r\n");
            $clock = new FrozenClock('2027-01-19T10:00:00Z');
            $migrator = new Migrator($db, ['nyx' => $nyx->path, 'app' => $app->path], $clock, self::TRACKING);

            // Premier passage : tout est appliqué, framework d'abord, puis l'application.
            $seen = [];
            $applied = $migrator->migrate(static function (string $name) use (&$seen): void {
                $seen[] = $name;
            });
            $order = ['nyx/0001_alpha.sql', 'app/0002_beta.sql', 'app/0010_gamma.sql'];
            $this->assertSame($order, $applied);
            $this->assertSame($order, $seen, 'chaque migration est annoncée dès qu\'elle est appliquée');
            $this->assertSame(['n' => 2], $db->selectOne('SELECT COUNT(*) AS n FROM nyx_test_beta'));
            $this->assertSame(3, $db->table(self::TRACKING)->count());

            // Second passage : rien à faire, aucune erreur (critère du ticket).
            $this->assertSame([], $migrator->migrate());
            $this->assertSame(['n' => 2], $db->selectOne('SELECT COUNT(*) AS n FROM nyx_test_beta'), 'rien n\'est rejoué');

            // Une nouvelle migration en échec : son fichier n'est pas appliqué à moitié (la table
            // créée avant l'erreur disparaît), les précédentes restent, le nom du fichier est donné.
            $app->write('0011_delta.sql', "CREATE TABLE nyx_test_delta (id INTEGER NOT NULL);\nINSERT INTO table_absente VALUES (1);\n");
            $error = $this->assertThrows(MigrationException::class, fn () => $migrator->migrate());
            $this->assertStringContainsString('app/0011_delta.sql', $error->getMessage());
            $this->assertSame(0, $db->table(self::TRACKING)->where('name', '=', 'app/0011_delta.sql')->count());
            $this->assertThrows(\RuntimeException::class, fn () => $db->select('SELECT * FROM nyx_test_delta'), 'table annulée avec le fichier');
            $this->assertFalse($db->inTransaction());

            // Corrigée, elle passe ; une migration déjà appliquée puis modifiée est refusée.
            // Les fins de ligne ne comptent pas (CRLF ↔ LF selon le poste).
            $app->write('0011_delta.sql', "CREATE TABLE nyx_test_delta (id INTEGER NOT NULL);\n");
            $this->assertSame(['app/0011_delta.sql'], $migrator->migrate());
            $app->write('0002_beta.sql', "CREATE TABLE nyx_test_beta (id INTEGER NOT NULL);\nINSERT INTO nyx_test_beta (id) VALUES (1), (2);\n");
            $this->assertSame([], $migrator->migrate(), 'CRLF → LF : même migration');
            $app->write('0002_beta.sql', "CREATE TABLE nyx_test_beta (id BIGINT NOT NULL);\n");
            $modified = $this->assertThrows(MigrationException::class, fn () => $migrator->migrate());
            $this->assertStringContainsString('app/0002_beta.sql', $modified->getMessage());
            $this->assertStringContainsString('modifiée', $modified->getMessage());

            // État : appliquée, modifiée, en attente, fichier absent.
            $app->write('0012_epsilon.sql', "SELECT 1;\n");
            unlink($app->path . '/0010_gamma.sql');
            $states = array_column($migrator->status(), 'state', 'name');
            $this->assertSame([
                'nyx/0001_alpha.sql' => 'applied',
                'app/0002_beta.sql' => 'modified',
                'app/0011_delta.sql' => 'applied',
                'app/0012_epsilon.sql' => 'pending',
                'app/0010_gamma.sql' => 'missing',
            ], $states);
            $this->assertSame('2027-01-19 10:00:00', $migrator->status()[0]['appliedAt']?->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
            $this->assertNull($migrator->status()[3]['appliedAt'], 'en attente : pas de date');

            // Commandes : migrate:status en table, migrate qui refuse tant qu'une migration est modifiée.
            $console = new ConsoleApplication('nyx');
            $console->register(new MigrateCommand($migrator), new MigrateStatusCommand($migrator));
            $captured = new CapturedOutput();
            $this->assertSame(0, $console->run(['bin/nyx', 'migrate:status'], $captured->output));
            $out = $captured->out();
            $this->assertMatchesRegularExpression('/^nyx\/0001_alpha\.sql +appliquée +2027-01-19 10:00:00/m', $out);
            $this->assertMatchesRegularExpression('/^app\/0012_epsilon\.sql +en attente +—$/m', $out);
            $this->assertMatchesRegularExpression('/^app\/0002_beta\.sql +modifiée après application/m', $out);
            $this->assertMatchesRegularExpression('/^app\/0010_gamma\.sql +fichier absent/m', $out);

            $captured = new CapturedOutput();
            $this->assertSame(1, $console->run(['bin/nyx', 'migrate'], $captured->output));
            $this->assertStringContainsString('app/0002_beta.sql', $captured->err());

            $app->write('0002_beta.sql', "CREATE TABLE nyx_test_beta (id INTEGER NOT NULL);\nINSERT INTO nyx_test_beta (id) VALUES (1), (2);\n");
            $captured = new CapturedOutput();
            $this->assertSame(0, $console->run(['bin/nyx', 'migrate'], $captured->output));
            $this->assertSame("Migration appliquée : app/0012_epsilon.sql\n1 migration(s) appliquée(s).\n", $captured->out());
            $captured = new CapturedOutput();
            $this->assertSame(0, $console->run(['bin/nyx', 'migrate'], $captured->output));
            $this->assertSame("Base à jour : aucune migration en attente.\n", $captured->out());
        } finally {
            $nyx->remove();
            $app->remove();
        }
    }

    private function dropAll(Connection $db): void
    {
        foreach (self::TABLES as $table) {
            $db->execute('DROP TABLE IF EXISTS ' . $table);
        }
    }
}
