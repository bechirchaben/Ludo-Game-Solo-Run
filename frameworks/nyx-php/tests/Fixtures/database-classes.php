<?php

declare(strict_types=1);

/*
 * Classes d'essai de la couche d'accès aux données (PHP-DAL-01 à 04) : une entité typée,
 * son dépôt, et des classes volontairement impossibles à hydrater. Noms neutres : la
 * règle d'or interdit tout mot du domaine dans frameworks/.
 */

namespace Nyx\Tests\Fixtures;

use Nyx\Database\Connection;
use Nyx\Database\Repository;
use Nyx\Testing\TestCase;

enum ItemStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

enum ItemRank: int
{
    case Low = 1;
    case High = 2;
}

/** Entité d'essai : un paramètre de constructeur par type pris en charge par l'hydrateur. */
final class Item
{
    /** @param list<string> $tags */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ItemStatus $status,
        public readonly bool $isPinned,
        public readonly ?\DateTimeImmutable $publishedAt,
        public readonly array $tags,
        public readonly float $price = 0.0,
        public readonly ?int $ownerId = null,
    ) {
    }
}

/** @extends Repository<Item> */
final class ItemRepository extends Repository
{
    protected function table(): string
    {
        return 'nyx_test_items';
    }

    protected function entityClass(): string
    {
        return Item::class;
    }

    /** Une requête propre au dépôt, construite sur query() (patron Template Method). */
    public function publishedCount(): int
    {
        return $this->query()->where('status', '=', ItemStatus::Published)->count();
    }
}

final class RankedItem
{
    public function __construct(public readonly ItemRank $rank, public readonly mixed $extra = null)
    {
    }
}

final class UnionTyped
{
    public function __construct(public readonly int|string $value)
    {
    }
}

final class ObjectTyped
{
    public function __construct(public readonly \stdClass $value)
    {
    }
}

final class PrivateConstructor
{
    private function __construct()
    {
    }
}

final class HiddenState
{
    public function __construct(int $count)
    {
        unset($count);
    }
}

/**
 * Bases d'essai : SQLite en mémoire (toujours disponible) et PostgreSQL, la base de
 * production, quand DB_HOST et DB_TEST_NAME sont présentes (dans le conteneur php).
 *
 * @phpstan-require-extends TestCase
 */
trait UsesTestDatabases
{
    private function sqlite(): Connection
    {
        return Connection::fromPdo(new \PDO('sqlite::memory:'));
    }

    private function postgres(): Connection
    {
        $host = getenv('DB_HOST');
        $database = getenv('DB_TEST_NAME');
        if (!is_string($host) || $host === '' || !is_string($database) || $database === '') {
            $this->markSkipped('PostgreSQL absent (DB_HOST, DB_TEST_NAME) : lancer les tests dans le conteneur php.');
        }

        return Connection::fromPdo(new \PDO(
            sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, (int) (getenv('DB_PORT') ?: 5432), $database),
            (string) getenv('DB_USER'),
            (string) getenv('DB_PASSWORD'),
            [\PDO::ATTR_TIMEOUT => 2],
        ));
    }

    /** Crée (ou recrée) les deux tables d'essai, avec les types réels de chaque base. */
    private function createTables(Connection $db): void
    {
        $this->dropTables($db);
        if ($db->driver() === 'pgsql') {
            $db->execute('CREATE TABLE nyx_test_owners (id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY, name VARCHAR(50) NOT NULL)');
            $db->execute(
                'CREATE TABLE nyx_test_items ('
                . 'id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY, '
                . 'title VARCHAR(100) NOT NULL CONSTRAINT nyx_test_items_title_key UNIQUE, '
                . 'status VARCHAR(20) NOT NULL, '
                . 'is_pinned BOOLEAN NOT NULL DEFAULT FALSE, '
                . 'published_at TIMESTAMPTZ NULL, '
                . "tags JSONB NOT NULL DEFAULT '[]', "
                . 'price NUMERIC(8, 2) NOT NULL DEFAULT 0, '
                . 'owner_id BIGINT NULL REFERENCES nyx_test_owners (id))',
            );

            return;
        }
        $db->execute('CREATE TABLE nyx_test_owners (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $db->execute(
            'CREATE TABLE nyx_test_items ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL UNIQUE, status TEXT NOT NULL, '
            . "is_pinned INTEGER NOT NULL DEFAULT 0, published_at TEXT NULL, tags TEXT NOT NULL DEFAULT '[]', "
            . 'price REAL NOT NULL DEFAULT 0, owner_id INTEGER NULL REFERENCES nyx_test_owners (id))',
        );
    }

    private function dropTables(Connection $db): void
    {
        $db->execute('DROP TABLE IF EXISTS nyx_test_items');
        $db->execute('DROP TABLE IF EXISTS nyx_test_owners');
    }
}
