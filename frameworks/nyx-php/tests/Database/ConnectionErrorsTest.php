<?php

declare(strict_types=1);

namespace Nyx\Tests\Database;

use Nyx\Config\Config;
use Nyx\Database\Connection;
use Nyx\Database\LockTimeoutException;
use Nyx\Database\QueryException;
use Nyx\Database\ReflectionHydrator;
use Nyx\Database\UniqueViolationException;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\Item;
use Nyx\Tests\Fixtures\ItemRepository;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/database-classes.php';

/**
 * PHP-DAL-04 : la connexion PDO (exceptions, requêtes préparées réelles) et la traduction
 * des erreurs de la base en exceptions génériques, que l'application traduira ensuite en
 * codes métier (503 pour un verrou occupé, 409 pour une valeur déjà prise…).
 */
final class ConnectionErrorsTest extends TestCase
{
    use UsesTestDatabases;

    /**
     * @case PHP-DAL-04
     * SQLite : doublon → UniqueViolationException ; autre erreur → QueryException avec son
     * SQLSTATE. Une connexion impossible lève aussi une QueryException, au premier usage
     * seulement : créer la connexion ne contacte pas la base.
     */
    public function testErrorsAreTranslatedOnSqlite(): void
    {
        $db = $this->sqlite();
        $this->assertSame('sqlite', $db->driver());
        $this->createTables($db);
        $db->table('nyx_test_items')->insert(['title' => 'Unique', 'status' => 'draft']);

        $error = $this->assertThrows(UniqueViolationException::class, fn () => $db->table('nyx_test_items')->insert(['title' => 'Unique', 'status' => 'draft']));
        $this->assertInstanceOf(QueryException::class, $error);
        $this->assertSame('23000', $error->sqlState);
        $this->assertSame('nyx_test_items.title', $error->constraint);

        $syntax = $this->assertThrows(QueryException::class, fn () => $db->select('SELEKT 1'));
        $this->assertSame('HY000', $syntax->sqlState);
        $this->assertFalse($syntax instanceof UniqueViolationException);
        $this->assertThrows(QueryException::class, fn () => $db->table('table_absente')->count());

        $lazy = Connection::fromConfig(Config::fromEnvironment([
            'DB_HOST' => '127.0.0.1', 'DB_PORT' => '1', 'DB_NAME' => 'aucune', 'DB_USER' => 'personne', 'DB_PASSWORD' => 'mot-de-passe-secret',
        ]));
        $this->assertSame('pgsql', $lazy->driver(), 'le pilote se lit sans se connecter');
        $refused = $this->assertThrows(QueryException::class, fn () => $lazy->selectOne('SELECT 1'));
        $this->assertStringNotContainsString('mot-de-passe-secret', $refused->getMessage());
    }

    /**
     * @case PHP-DAL-04
     * PostgreSQL : requêtes préparées côté serveur (pas d'émulation), types natifs relus vers
     * l'entité, doublon 23505 avec le nom de la contrainte et **sans** la valeur en double
     * (ligne DETAIL retirée : elle peut contenir une adresse e-mail).
     */
    public function testPostgresqlTypesAndUniqueViolation(): void
    {
        $db = $this->postgres();
        $this->createTables($db);
        try {
            $this->assertSame('pgsql', $db->driver());
            $this->assertFalse($db->emulatesPrepares(), 'requêtes préparées par le serveur');

            $id = $db->table('nyx_test_items')->insertGetId([
                'title' => 'secret@example.test', 'status' => 'published', 'is_pinned' => false,
                'published_at' => new \DateTimeImmutable('2027-01-19T10:00:00+01:00'), 'tags' => ['a' => 1], 'price' => 12.5,
            ]);
            $this->assertSame(1, $id);
            $item = (new ItemRepository($db, new ReflectionHydrator()))->find($id);
            $this->assertInstanceOf(Item::class, $item);
            $this->assertFalse($item?->isPinned);
            $this->assertSame(['a' => 1], $item?->tags);
            $this->assertSame(12.5, $item?->price);
            $this->assertSame('2027-01-19T09:00:00+00:00', $item?->publishedAt?->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM));
            $this->assertSame(1, $db->table('nyx_test_items')->where('is_pinned', '=', false)->count(), 'booléen lié');

            $error = $this->assertThrows(UniqueViolationException::class, fn () => $db->table('nyx_test_items')->insert(['title' => 'secret@example.test', 'status' => 'draft']));
            $this->assertSame('23505', $error->sqlState);
            $this->assertSame('nyx_test_items_title_key', $error->constraint);
            $this->assertStringNotContainsString('secret@example.test', $error->getMessage(), 'la valeur en double reste hors du message');

            $this->assertSame('42P01', $this->assertThrows(QueryException::class, fn () => $db->select('SELECT * FROM table_absente'))->sqlState);
        } finally {
            $this->dropTables($db);
        }
    }

    /**
     * @case PHP-DAL-04
     * Deux connexions : la première verrouille une ligne (SELECT … FOR UPDATE) ; la seconde,
     * avec un délai de 200 ms, abandonne (55P03 → LockTimeoutException) au lieu d'attendre.
     * Le délai ne vaut que pour sa transaction (SET LOCAL).
     */
    public function testLockTimeoutOnPostgresql(): void
    {
        $holder = $this->postgres();
        $waiter = $this->postgres();
        $this->createTables($holder);
        try {
            $id = $holder->table('nyx_test_items')->insertGetId(['title' => 'verrouillée', 'status' => 'draft']);

            $holder->transaction(function (Connection $tx) use ($waiter, $id): void {
                $this->assertSame('verrouillée', $tx->table('nyx_test_items')->where('id', '=', $id)->forUpdate()->first()['title'] ?? null);

                $start = hrtime(true);
                $error = $this->assertThrows(LockTimeoutException::class, fn () => $waiter->transaction(
                    static fn (Connection $other): ?array => $other->table('nyx_test_items')->where('id', '=', $id)->forUpdate()->first(),
                    200,
                ));
                $elapsedMs = (hrtime(true) - $start) / 1e6;
                $this->assertSame('55P03', $error->sqlState);
                $this->assertTrue($elapsedMs >= 150 && $elapsedMs < 2000, sprintf('abandon après %.0f ms', $elapsedMs));
                $this->assertFalse($waiter->inTransaction());
            }, 2000);

            // Après la transaction, le réglage a disparu (SET LOCAL) : valeur par défaut, 0.
            $this->assertSame(['lock_timeout' => '0'], $waiter->selectOne("SELECT current_setting('lock_timeout') AS lock_timeout"));
            $this->assertSame('verrouillée', $waiter->table('nyx_test_items')->where('id', '=', $id)->first()['title'] ?? null);
        } finally {
            $this->dropTables($holder);
        }
    }
}
