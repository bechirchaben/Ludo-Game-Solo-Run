<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Dépôt d'entités : le contrôleur demande des objets, jamais du SQL.
 *
 * Une classe fille fournit sa table et sa classe d'entité (patron Template Method), puis
 * ajoute ses requêtes propres en partant de query(). Une requête optimisée ne change ainsi
 * qu'à un seul endroit.
 *
 * @template T of object
 *
 * @pattern Repository
 * @pattern Template Method
 */
abstract class Repository
{
    public function __construct(
        protected readonly Connection $db,
        protected readonly HydratorInterface $hydrator,
    ) {
    }

    abstract protected function table(): string;

    /** @return class-string<T> */
    abstract protected function entityClass(): string;

    protected function primaryKey(): string
    {
        return 'id';
    }

    /** @return T|null */
    public function find(int|string $id): ?object
    {
        $row = $this->query()->where($this->primaryKey(), '=', $id)->first();

        return $row === null ? null : $this->hydrator->hydrate($this->entityClass(), $row);
    }

    /**
     * Entités qui répondent à toutes les conditions : valeur → `=`, null → `IS NULL`,
     * tableau → `IN`.
     *
     * @param array<string, mixed>  $criteria
     * @param array<string, string> $orderBy  colonne → `ASC` ou `DESC`
     *
     * @return list<T>
     */
    public function findBy(array $criteria, array $orderBy = [], ?int $limit = null): array
    {
        $query = $this->query();
        foreach ($criteria as $column => $value) {
            $query = match (true) {
                $value === null => $query->whereNull($column),
                is_array($value) => $query->whereIn($column, $value),
                default => $query->where($column, '=', $value),
            };
        }
        foreach ($orderBy as $column => $direction) {
            $query = $query->orderBy($column, $direction);
        }
        if ($limit !== null) {
            $query = $query->limit($limit);
        }

        return $this->hydrateAll($query->get());
    }

    /**
     * Une page de la requête donnée (ses conditions et son tri), avec le total pour la pagination.
     *
     * @return Page<T>
     */
    public function paginate(QueryBuilder $query, int $page, int $pageSize): Page
    {
        if ($page < 1 || $pageSize < 1) {
            throw new \InvalidArgumentException('Le numéro et la taille de page commencent à 1.');
        }
        $total = $query->count();
        $offset = ($page - 1) * $pageSize;
        $items = $offset < $total ? $this->hydrateAll($query->limit($pageSize)->offset($offset)->get()) : [];

        return new Page($items, $page, $pageSize, $total);
    }

    /** Point de départ des requêtes du dépôt : sa table. */
    protected function query(): QueryBuilder
    {
        return $this->db->table($this->table());
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<T>
     */
    protected function hydrateAll(array $rows): array
    {
        return array_map(fn (array $row): object => $this->hydrator->hydrate($this->entityClass(), $row), $rows);
    }
}
