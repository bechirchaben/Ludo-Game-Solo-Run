<?php

declare(strict_types=1);

namespace Nyx\Tests\Database;

use Nyx\Database\Connection;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/database-classes.php';

/**
 * PHP-DAL-03 : critère du ticket « rollback automatique si exception », transactions
 * imbriquées par points de sauvegarde, et afterCommit() (concurrence.md, étape ⑦).
 *
 * Le même scénario tourne sur SQLite et sur PostgreSQL (dans le conteneur php). Sur
 * PostgreSQL, une erreur SQL met toute la transaction en échec : seul le point de
 * sauvegarde permet à la transaction englobante de continuer.
 */
final class TransactionTest extends TestCase
{
    use UsesTestDatabases;

    /** @case PHP-DAL-03 */
    public function testTransactionsOnSqlite(): void
    {
        $db = $this->sqlite();
        $this->createTables($db);
        $this->scenario($db);
    }

    /** @case PHP-DAL-03 */
    public function testTransactionsOnPostgresql(): void
    {
        $db = $this->postgres();
        $this->createTables($db);
        try {
            $this->scenario($db);
        } finally {
            $this->dropTables($db);
        }
    }

    /**
     * @case PHP-DAL-03
     * Un délai d'attente de verrou ne se règle que sur PostgreSQL, et doit être positif.
     */
    public function testLockTimeoutNeedsPostgresql(): void
    {
        $db = $this->sqlite();
        $this->assertThrows(\LogicException::class, fn () => $db->transaction(static fn (): int => 1, 2000));
        $this->assertFalse($db->inTransaction(), 'rien ne reste ouvert après le refus');
        $this->assertThrows(\InvalidArgumentException::class, fn () => $db->transaction(static fn (): int => 1, 0));
    }

    private function scenario(Connection $db): void
    {
        $items = static fn (): array => array_column($db->select('SELECT title FROM nyx_test_items ORDER BY id'), 'title');
        $log = [];

        // 1. Succès : la valeur de retour est rendue ; les fonctions afterCommit() ne partent
        // qu'après le COMMIT, dans l'ordre d'enregistrement.
        $result = $db->transaction(function (Connection $tx) use (&$log, $db): string {
            $this->assertSame($db, $tx);
            $this->assertTrue($tx->inTransaction());
            $tx->table('nyx_test_items')->insert(['title' => 'A', 'status' => 'draft']);
            $tx->afterCommit(static function () use (&$log): void {
                $log[] = 'après A';
            });
            $tx->afterCommit(static function () use (&$log): void {
                $log[] = 'après A bis';
            });
            $this->assertSame([], $log, 'rien avant le COMMIT');

            return 'fait';
        });
        $this->assertSame('fait', $result);
        $this->assertSame(['après A', 'après A bis'], $log);
        $this->assertFalse($db->inTransaction());
        $this->assertSame(['A'], $items());

        // 2. Exception : tout est annulé, l'exception d'origine remonte, afterCommit() abandonné.
        $log = [];
        $error = $this->assertThrows(\DomainException::class, fn () => $db->transaction(static function (Connection $tx) use (&$log): void {
            $tx->table('nyx_test_items')->insert(['title' => 'B', 'status' => 'draft']);
            $tx->afterCommit(static function () use (&$log): void {
                $log[] = 'après B';
            });
            throw new \DomainException('refus métier');
        }));
        $this->assertSame('refus métier', $error->getMessage());
        $this->assertSame([], $log);
        $this->assertSame(['A'], $items());
        $this->assertFalse($db->inTransaction(), 'la connexion reste utilisable');

        // 3. Imbrication : l'échec du niveau intérieur, rattrapé, n'annule que ce niveau
        // (ROLLBACK TO SAVEPOINT), même après une vraie erreur SQL (titre en double) ;
        // son afterCommit() est abandonné, ceux du niveau extérieur et d'un niveau intérieur
        // réussi partent au COMMIT final.
        $log = [];
        $db->transaction(function (Connection $tx) use (&$log, $items): void {
            $tx->table('nyx_test_items')->insert(['title' => 'C', 'status' => 'draft']);
            $tx->afterCommit(static function () use (&$log): void {
                $log[] = 'extérieur';
            });

            try {
                $tx->transaction(static function (Connection $inner) use (&$log): void {
                    $inner->table('nyx_test_items')->insert(['title' => 'D', 'status' => 'draft']);
                    $inner->afterCommit(static function () use (&$log): void {
                        $log[] = 'intérieur annulé';
                    });
                    $inner->table('nyx_test_items')->insert(['title' => 'A', 'status' => 'draft']);
                });
                $this->fail('le titre en double aurait dû échouer');
            } catch (\RuntimeException) {
                // L'appelant décide de continuer : la transaction extérieure reste valide.
            }

            $tx->transaction(static function (Connection $inner) use (&$log): void {
                $inner->table('nyx_test_items')->insert(['title' => 'E', 'status' => 'draft']);
                $inner->afterCommit(static function () use (&$log): void {
                    $log[] = 'intérieur réussi';
                });
                $inner->transaction(static fn (Connection $deeper): int => $deeper->table('nyx_test_items')->insert(['title' => 'F', 'status' => 'draft']));
            });
            $this->assertSame([], $log, 'un niveau intérieur réussi attend le COMMIT extérieur');
            $this->assertSame(['A', 'C', 'E', 'F'], $items());
        });
        $this->assertSame(['extérieur', 'intérieur réussi'], $log);
        $this->assertSame(['A', 'C', 'E', 'F'], $items());

        // 4. Une exception intérieure non rattrapée annule aussi le niveau extérieur.
        $this->assertThrows(\DomainException::class, fn () => $db->transaction(static function (Connection $tx): void {
            $tx->table('nyx_test_items')->insert(['title' => 'G', 'status' => 'draft']);
            $tx->transaction(static function (Connection $inner): void {
                $inner->table('nyx_test_items')->insert(['title' => 'H', 'status' => 'draft']);
                throw new \DomainException('plus profond');
            });
        }));
        $this->assertSame(['A', 'C', 'E', 'F'], $items());
        $this->assertFalse($db->inTransaction());

        // 5. Hors transaction, afterCommit() s'exécute tout de suite : rien n'est en attente.
        $log = [];
        $db->afterCommit(static function () use (&$log): void {
            $log[] = 'immédiat';
        });
        $this->assertSame(['immédiat'], $log);
    }
}
