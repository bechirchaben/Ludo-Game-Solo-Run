<?php

declare(strict_types=1);

namespace Nyx\Tests\Database;

use Nyx\Database\HydrationException;
use Nyx\Database\Page;
use Nyx\Database\ReflectionHydrator;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\HiddenState;
use Nyx\Tests\Fixtures\Item;
use Nyx\Tests\Fixtures\ItemRank;
use Nyx\Tests\Fixtures\ItemRepository;
use Nyx\Tests\Fixtures\ItemStatus;
use Nyx\Tests\Fixtures\ObjectTyped;
use Nyx\Tests\Fixtures\PrivateConstructor;
use Nyx\Tests\Fixtures\RankedItem;
use Nyx\Tests\Fixtures\UnionTyped;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/database-classes.php';

/**
 * PHP-DAL-02 : critère du ticket « hydratation vers des objets typés ».
 *
 * Une ligne SQL devient un objet en passant par son constructeur : colonne `snake_case` →
 * paramètre `camelCase`, chaque valeur convertie vers le type déclaré, ou refusée.
 */
final class HydrationTest extends TestCase
{
    use UsesTestDatabases;

    private ReflectionHydrator $hydrator;

    public function setUp(): void
    {
        $this->hydrator = new ReflectionHydrator();
    }

    /**
     * @case PHP-DAL-02
     * Les formes que renvoient PostgreSQL et SQLite pour un même type donnent le même objet :
     * booléen natif, 0/1 ou « t »/« f » ; JSON en texte ou déjà décodé ; date en texte.
     */
    public function testRowBecomesTypedObject(): void
    {
        $item = $this->hydrator->hydrate(Item::class, [
            'id' => 7,
            'title' => "L'été",
            'status' => 'published',
            'is_pinned' => 't',
            'published_at' => '2027-01-19 10:00:00+00',
            'tags' => '["a","b"]',
            'price' => '12.50',
            'owner_id' => null,
            'colonne_en_plus' => 'ignorée',
        ]);

        $this->assertInstanceOf(Item::class, $item);
        $this->assertSame(7, $item->id);
        $this->assertSame("L'été", $item->title);
        $this->assertSame(ItemStatus::Published, $item->status);
        $this->assertTrue($item->isPinned);
        $this->assertInstanceOf(\DateTimeImmutable::class, $item->publishedAt);
        $this->assertSame('2027-01-19T10:00:00+00:00', $item->publishedAt?->format(DATE_ATOM));
        $this->assertSame(['a', 'b'], $item->tags);
        $this->assertSame(12.5, $item->price);
        $this->assertNull($item->ownerId);

        $variants = [
            [true, true], [false, false], [1, true], [0, false], ['1', true], ['0', false], ['f', false], ['true', true], ['false', false],
        ];
        foreach ($variants as [$raw, $expected]) {
            $row = ['id' => '8', 'title' => 'x', 'status' => 'draft', 'is_pinned' => $raw, 'published_at' => null, 'tags' => ['c']];
            $this->assertSame($expected, $this->hydrator->hydrate(Item::class, $row)->isPinned, 'booléen ' . var_export($raw, true));
        }

        // Colonnes absentes : la valeur par défaut du constructeur s'applique (price, owner_id).
        $minimal = $this->hydrator->hydrate(Item::class, ['id' => 9, 'title' => 'y', 'status' => 'draft', 'is_pinned' => 0, 'published_at' => null, 'tags' => '[]']);
        $this->assertSame(0.0, $minimal->price);
        $this->assertSame(8, $this->hydrator->hydrate(Item::class, $row)->id, 'entier en texte converti');
        $this->assertSame(ItemRank::High, $this->hydrator->hydrate(RankedItem::class, ['rank' => '2'])->rank, 'énumération entière');
        $this->assertSame(['libre'], $this->hydrator->hydrate(RankedItem::class, ['rank' => 1, 'extra' => ['libre']])->extra, 'mixed reçoit la valeur brute');
    }

    /**
     * @case PHP-DAL-02
     * Une valeur qui ne correspond pas au type déclaré est refusée, avec un message qui nomme
     * la classe, le paramètre et la colonne, jamais la valeur (elle peut être personnelle).
     */
    public function testMismatchesAreRefused(): void
    {
        $valid = ['id' => 1, 'title' => 'x', 'status' => 'draft', 'is_pinned' => false, 'published_at' => null, 'tags' => '[]'];
        $refused = [
            'colonne obligatoire absente' => array_diff_key($valid, ['title' => true]),
            'null non permis' => ['title' => null] + $valid,
            'entier invalide' => ['id' => '12abc'] + $valid,
            'entier décimal' => ['id' => 1.5] + $valid,
            'texte attendu' => ['title' => 42] + $valid,
            'booléen ambigu' => ['is_pinned' => 'oui'] + $valid,
            'booléen 2' => ['is_pinned' => 2] + $valid,
            'valeur d\'énumération inconnue' => ['status' => 'archived'] + $valid,
            'date invalide' => ['published_at' => 'pas une date'] + $valid,
            'JSON invalide' => ['tags' => '{x'] + $valid,
            'JSON qui n\'est pas un tableau' => ['tags' => '"texte"'] + $valid,
            'décimal invalide' => ['price' => 'cher'] + $valid,
        ];
        foreach ($refused as $label => $row) {
            $error = $this->assertThrows(HydrationException::class, fn () => $this->hydrator->hydrate(Item::class, $row), $label);
            $this->assertStringContainsString(Item::class, $error->getMessage(), $label);
        }

        $error = $this->assertThrows(HydrationException::class, fn () => $this->hydrator->hydrate(Item::class, ['title' => 'secret@example.test', 'id' => 'x1'] + $valid));
        $this->assertStringContainsString('$id', $error->getMessage());
        $this->assertStringContainsString('« id »', $error->getMessage());
        $this->assertStringNotContainsString('x1', $error->getMessage(), 'la valeur reçue reste hors du message');

        $unsupported = [
            'type union' => fn () => $this->hydrator->hydrate(UnionTyped::class, ['value' => 1]),
            'objet quelconque' => fn () => $this->hydrator->hydrate(ObjectTyped::class, ['value' => '{}']),
            'constructeur privé' => fn () => $this->hydrator->hydrate(PrivateConstructor::class, []),
            'classe inconnue' => fn () => $this->hydrator->hydrate('Nyx\\Tests\\Fixtures\\Absente', []),
            'propriété absente (extract)' => fn () => $this->hydrator->extract(new HiddenState(3)),
        ];
        foreach ($unsupported as $label => $code) {
            $this->assertThrows(HydrationException::class, $code, $label);
        }
    }

    /**
     * @case PHP-DAL-02
     * extract() fait le chemin inverse (objet → colonnes) ; le dépôt lit des objets typés
     * (find, findBy, pagination), sans qu'aucun SQL n'apparaisse chez l'appelant.
     */
    public function testRepositoryReturnsTypedEntities(): void
    {
        $db = $this->sqlite();
        $this->createTables($db);
        $repository = new ItemRepository($db, $this->hydrator);

        $entity = new Item(1, 'Alpha', ItemStatus::Published, true, new \DateTimeImmutable('2027-01-19T10:00:00+00:00'), ['x'], 3.5);
        $this->assertSame(
            ['id' => 1, 'title' => 'Alpha', 'status' => ItemStatus::Published, 'is_pinned' => true, 'published_at' => $entity->publishedAt, 'tags' => ['x'], 'price' => 3.5, 'owner_id' => null],
            $this->hydrator->extract($entity),
        );
        $db->table('nyx_test_items')->insert($this->hydrator->extract($entity));
        foreach (['Bravo', 'Charlie', 'Delta', 'Echo'] as $title) {
            $db->table('nyx_test_items')->insert(['title' => $title, 'status' => 'draft']);
        }

        $found = $repository->find(1);
        $this->assertInstanceOf(Item::class, $found);
        $this->assertSame('Alpha', $found?->title);
        $this->assertTrue($found?->isPinned);
        $this->assertSame(['x'], $found?->tags);
        $this->assertSame('2027-01-19T10:00:00+00:00', $found?->publishedAt?->format(DATE_ATOM));
        $this->assertNull($repository->find(999));

        $drafts = $repository->findBy(['status' => 'draft', 'published_at' => null], ['title' => 'desc'], 2);
        $this->assertSame(['Echo', 'Delta'], array_map(static fn (Item $item): string => $item->title, $drafts));
        $this->assertCount(2, $repository->findBy(['id' => [1, 3]]), 'un tableau donne IN');
        $this->assertSame(1, $repository->publishedCount());

        $page = $repository->paginate($db->table('nyx_test_items')->orderBy('title'), 2, 2);
        $this->assertSame(['Charlie', 'Delta'], array_map(static fn (Item $item): string => $item->title, $page->items));
        $this->assertSame(['page' => 2, 'pageSize' => 2, 'totalItems' => 5, 'totalPages' => 3], $page->toArray()['pagination']);
        $this->assertSame(['Charlie', 'Delta'], $page->toArray(static fn (Item $item): string => $item->title)['data']);
        $this->assertSame([], $repository->paginate($db->table('nyx_test_items'), 4, 2)->items, 'page au-delà de la dernière : vide');

        $this->assertThrows(\InvalidArgumentException::class, fn () => $repository->paginate($db->table('nyx_test_items'), 0, 2), 'page 0');
        $this->assertThrows(\InvalidArgumentException::class, fn () => $repository->paginate($db->table('nyx_test_items'), 1, 0), 'taille 0');
    }

    /**
     * @case PHP-DAL-02
     * Format de pagination du contrat : {data, pagination: {page, pageSize, totalItems, totalPages}}.
     */
    public function testPageFollowsTheContract(): void
    {
        $empty = new Page([], 1, 20, 0);
        $this->assertSame(['data' => [], 'pagination' => ['page' => 1, 'pageSize' => 20, 'totalItems' => 0, 'totalPages' => 0]], $empty->toArray());
        $this->assertSame(1, (new Page(['a'], 1, 20, 20))->totalPages());
        $this->assertSame(2, (new Page(['a'], 1, 20, 21))->totalPages());

        $this->assertThrows(\InvalidArgumentException::class, fn () => new Page([], 0, 20, 0), 'page 0');
        $this->assertThrows(\InvalidArgumentException::class, fn () => new Page([], 1, 0, 0), 'taille 0');
        $this->assertThrows(\InvalidArgumentException::class, fn () => new Page([], 1, 20, -1), 'total négatif');
    }
}
