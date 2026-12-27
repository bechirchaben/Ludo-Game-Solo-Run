<?php

declare(strict_types=1);

namespace Nyx\Tests\Database;

use Nyx\Database\Connection;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\ItemStatus;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/database-classes.php';

/**
 * PHP-DAL-01 : critère du ticket « aucune valeur concaténée dans le SQL ».
 *
 * Les valeurs voyagent toujours en paramètres liés. Ce qui ne peut pas être lié (noms de
 * tables et de colonnes, opérateurs, sens du tri) est vérifié par une liste blanche.
 */
final class QueryBuilderTest extends TestCase
{
    use UsesTestDatabases;

    private Connection $db;

    public function setUp(): void
    {
        $this->db = $this->sqlite();
    }

    /**
     * @case PHP-DAL-01
     * Chaque élément du constructeur produit son SQL ; toutes les valeurs, LIMIT et OFFSET
     * compris, sont dans les paramètres, dans l'ordre des marqueurs « ? ».
     */
    public function testValuesAreAlwaysBoundParameters(): void
    {
        $query = $this->db->table('nyx_test_items as i')
            ->select('i.id', 'i.title', 'o.name as owner_name')
            ->join('nyx_test_owners as o', 'o.id', '=', 'i.owner_id')
            ->where('i.status', '=', 'draft')
            ->where('i.price', '>=', 10)
            ->where('i.title', 'like', "%l'été%")
            ->whereIn('i.id', [3, 5, 8])
            ->whereNull('i.published_at')
            ->orderBy('i.title', 'desc')
            ->orderBy('i.id')
            ->limit(20)
            ->offset(40);

        $this->assertSame([
            'sql' => 'SELECT "i"."id", "i"."title", "o"."name" AS "owner_name" FROM "nyx_test_items" AS "i"'
                . ' INNER JOIN "nyx_test_owners" AS "o" ON "o"."id" = "i"."owner_id"'
                . ' WHERE "i"."status" = ? AND "i"."price" >= ? AND "i"."title" LIKE ? AND "i"."id" IN (?, ?, ?)'
                . ' AND "i"."published_at" IS NULL ORDER BY "i"."title" DESC, "i"."id" ASC LIMIT ? OFFSET ?',
            'params' => ['draft', 10, "%l'été%", 3, 5, 8, 20, 40],
        ], $query->toSql());

        $this->assertSame(
            ['sql' => 'SELECT * FROM "nyx_test_items" LEFT JOIN "nyx_test_owners" ON "nyx_test_owners"."id" = "nyx_test_items"."owner_id" WHERE "nyx_test_items"."owner_id" IS NOT NULL FOR UPDATE', 'params' => []],
            $this->db->table('nyx_test_items')
                ->leftJoin('nyx_test_owners', 'nyx_test_owners.id', '=', 'nyx_test_items.owner_id')
                ->whereNotNull('nyx_test_items.owner_id')
                ->forUpdate()
                ->toSql(),
        );

        // « IN » passé à where() est l'équivalent de whereIn() ; une liste vide ne trouve rien
        // (au lieu d'un « IN () » que les bases refusent).
        $this->assertSame(['sql' => 'SELECT * FROM "nyx_test_items" WHERE "id" IN (?, ?)', 'params' => [1, 2]], $this->db->table('nyx_test_items')->where('id', 'IN', [1, 2])->toSql());
        $this->assertSame(['sql' => 'SELECT * FROM "nyx_test_items" WHERE 1 = 0', 'params' => []], $this->db->table('nyx_test_items')->whereIn('id', [])->toSql());

        // Le constructeur ne change jamais : chaque appel renvoie une copie (une requête de
        // base peut servir deux fois, pour compter puis pour lire une page).
        $base = $this->db->table('nyx_test_items');
        $filtered = $base->where('status', '=', 'draft');
        $this->assertSame('SELECT * FROM "nyx_test_items"', $base->toSql()['sql']);
        $this->assertNotSame($base, $filtered);
    }

    /**
     * @case PHP-DAL-01
     * Une valeur hostile est enregistrée puis relue telle quelle : elle n'est jamais
     * interprétée comme du SQL. Les écritures passent aussi par des paramètres liés.
     */
    public function testHostileValuesAreStoredLiterally(): void
    {
        $this->createTables($this->db);
        $hostile = "x'); DROP TABLE nyx_test_items; --";
        $items = $this->db->table('nyx_test_items');

        $id = $items->insertGetId(['title' => $hostile, 'status' => 'draft', 'tags' => ['a', 'b']]);
        $this->assertSame(1, $id);
        $this->assertSame(2, $items->insert([
            ['title' => 'Deux', 'status' => 'draft'],
            ['title' => 'Trois', 'status' => 'published'],
        ]));

        $row = $items->where('title', '=', $hostile)->first();
        $this->assertSame($hostile, $row['title'] ?? null);
        $this->assertSame('["a","b"]', $row['tags'] ?? null, 'un tableau est enregistré en JSON');
        $this->assertSame(3, $items->count(), 'la table existe toujours');
        $this->assertSame(0, $items->where('title', '=', "' OR '1'='1")->count());

        $this->assertSame(1, $items->where('id', '=', $id)->update(['title' => "l'été", 'is_pinned' => true, 'published_at' => new \DateTimeImmutable('2027-01-19T10:00:00+00:00'), 'status' => ItemStatus::Published]));
        $updated = $items->where('id', '=', $id)->first();
        $this->assertSame("l'été", $updated['title'] ?? null);
        $this->assertSame(1, $updated['is_pinned'] ?? null);
        $this->assertSame('2027-01-19 10:00:00.000000+00:00', $updated['published_at'] ?? null);
        $this->assertSame('published', $updated['status'] ?? null, 'une énumération est enregistrée par sa valeur');

        $this->assertSame(2, $items->where('status', '=', 'published')->count());
        $this->assertSame(['Deux', 'Trois'], array_column($items->select('title')->where('id', '>', 1)->orderBy('title')->get(), 'title'));
        $this->assertNull($items->where('id', '=', 999)->first());
        $this->assertSame(1, $items->where('status', '=', 'draft')->delete());
        $this->assertSame(2, $items->count());

        // Les requêtes écrites à la main passent elles aussi par des paramètres liés.
        $this->assertSame(['n' => 1], $this->db->selectOne('SELECT COUNT(*) AS n FROM nyx_test_items WHERE title = :title', ['title' => 'Trois']));
        $this->assertSame([['title' => 'Trois']], $this->db->select('SELECT title FROM nyx_test_items WHERE status = ? AND id > ?', ['published', $id]));
    }

    /**
     * @case PHP-DAL-01
     * Ce qui ne peut pas être lié est refusé s'il sort de la liste blanche, avant tout
     * envoi à la base : nom, opérateur, sens du tri, bornes, valeur sans équivalent SQL.
     */
    public function testWhatCannotBeBoundIsWhitelisted(): void
    {
        $items = $this->db->table('nyx_test_items');
        $refused = [
            'table hostile' => fn () => $this->db->table('nyx_test_items; DROP TABLE x'),
            'table entre guillemets' => fn () => $this->db->table('"nyx_test_items"'),
            'table en majuscules' => fn () => $this->db->table('Items'),
            'table vide' => fn () => $this->db->table(''),
            'colonne hostile' => fn () => $items->where('id = 1 OR 1', '=', 1),
            'colonne commentée' => fn () => $items->select('id --'),
            'alias hostile' => fn () => $items->select('id as x; DROP'),
            'trop de points' => fn () => $items->where('a.b.c', '=', 1),
            'colonne de jointure' => fn () => $items->join('nyx_test_owners', 'id)', '=', 'owner_id'),
            'opérateur inconnu' => fn () => $items->where('id', '= 1 OR 1 =', 1),
            'opérateur de jointure' => fn () => $items->join('nyx_test_owners', 'id', 'LIKE', 'owner_id'),
            'sens du tri' => fn () => $items->orderBy('id', 'DESC; DROP TABLE x'),
            'limite négative' => fn () => $items->limit(-1),
            'décalage négatif' => fn () => $items->offset(-5),
            'null dans where' => fn () => $items->where('published_at', '=', null),
            'tableau dans where' => fn () => $items->where('id', '=', [1]),
            'IN sans tableau' => fn () => $items->where('id', 'IN', 1),
            'objet sans équivalent' => fn () => $items->where('id', '=', new \stdClass()),
            'insertion vide' => fn () => $items->insert([]),
            'lignes différentes' => fn () => $items->insert([['title' => 'a'], ['status' => 'b']]),
            'colonne insérée hostile' => fn () => $items->insert(['title) VALUES (1); --' => 'x']),
            'mise à jour vide' => fn () => $items->where('id', '=', 1)->update([]),
        ];
        foreach ($refused as $label => $code) {
            $this->assertThrows(\InvalidArgumentException::class, $code, $label);
        }

        // Une mise à jour ou une suppression sans condition toucherait toute la table :
        // c'est presque toujours un oubli, refusé. Jointure, tri et limite n'y ont pas de sens.
        $this->assertThrows(\LogicException::class, fn () => $items->update(['title' => 'x']), 'UPDATE sans WHERE');
        $this->assertThrows(\LogicException::class, fn () => $items->delete(), 'DELETE sans WHERE');
        $this->assertThrows(\LogicException::class, fn () => $items->where('id', '=', 1)->orderBy('id')->delete(), 'DELETE trié');
        $this->assertThrows(\LogicException::class, fn () => $items->join('nyx_test_owners', 'nyx_test_owners.id', '=', 'owner_id')->where('id', '=', 1)->update(['title' => 'x']), 'UPDATE avec jointure');
        $this->assertThrows(\LogicException::class, fn () => $items->where('id', '=', 1)->insert(['title' => 'x']), 'INSERT avec WHERE');
    }
}
