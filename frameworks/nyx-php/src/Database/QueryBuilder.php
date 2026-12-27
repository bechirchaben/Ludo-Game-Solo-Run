<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Construit une requête pas à pas, avec des valeurs **toujours** liées.
 *
 * - Les valeurs (conditions, LIMIT, OFFSET, colonnes insérées) partent en paramètres `?`.
 * - Ce qui ne peut pas être lié est vérifié par une liste blanche, avant tout envoi :
 *   noms en minuscules (`colonne`, `table.colonne`, `table.*`, `nom as alias`), opérateurs
 *   connus, sens du tri `ASC` ou `DESC`. Les noms sont ensuite mis entre guillemets doubles :
 *   un mot réservé (`user`, `order`) reste un nom.
 * - Le constructeur ne change jamais : chaque méthode renvoie une copie. Une même requête de
 *   base peut donc servir à compter puis à lire une page.
 *
 * @pattern Builder
 */
final class QueryBuilder
{
    private const NAME = '[a-z_][a-z0-9_]*';
    private const OPERATORS = ['=', '<>', '<', '>', '<=', '>=', 'LIKE'];
    private const JOIN_OPERATORS = ['=', '<>', '<', '>', '<=', '>='];

    private readonly string $from;

    /** @var list<string> */
    private array $columns = ['*'];

    /** @var list<string> */
    private array $joins = [];

    /** @var list<string> */
    private array $wheres = [];

    /** @var list<mixed> */
    private array $whereParams = [];

    /** @var list<string> */
    private array $orders = [];

    private ?int $limit = null;

    private ?int $offset = null;

    private bool $forUpdate = false;

    public function __construct(private readonly Connection $connection, string $table)
    {
        $this->from = self::table($table);
    }

    /** Colonnes lues (`*` par défaut). */
    public function select(string ...$columns): self
    {
        if ($columns === []) {
            throw new \InvalidArgumentException('select() attend au moins une colonne.');
        }
        $copy = clone $this;
        $copy->columns = array_map(self::column(...), array_values($columns));

        return $copy;
    }

    /** Condition `colonne opérateur ?`. L'opérateur `IN` attend un tableau (voir whereIn). */
    public function where(string $column, string $operator, mixed $value): self
    {
        $operator = strtoupper(trim($operator));
        if ($operator === 'IN') {
            if (!is_array($value)) {
                throw new \InvalidArgumentException('L\'opérateur IN attend un tableau de valeurs.');
            }

            return $this->whereIn($column, $value);
        }
        if (!in_array($operator, self::OPERATORS, true)) {
            throw new \InvalidArgumentException(sprintf('Opérateur SQL non autorisé : « %s ».', $operator));
        }
        if ($value === null) {
            // « = NULL » n'est jamais vrai en SQL : l'erreur serait silencieuse.
            throw new \InvalidArgumentException('Une valeur null se teste avec whereNull() ou whereNotNull().');
        }
        if (is_array($value)) {
            throw new \InvalidArgumentException('Un tableau de valeurs se teste avec whereIn().');
        }
        self::assertBindable($value);

        return $this->withWhere(sprintf('%s %s ?', self::name($column), $operator), [$value]);
    }

    /**
     * Condition `colonne IN (?, ?…)`. Une liste vide ne trouve aucune ligne (`1 = 0`).
     *
     * @param array<array-key, mixed> $values
     */
    public function whereIn(string $column, array $values): self
    {
        $name = self::name($column);
        if ($values === []) {
            return $this->withWhere('1 = 0', []);
        }
        $values = array_values($values);
        foreach ($values as $value) {
            if ($value === null || is_array($value)) {
                throw new \InvalidArgumentException('whereIn() attend des valeurs simples, sans null.');
            }
            self::assertBindable($value);
        }

        return $this->withWhere(sprintf('%s IN (%s)', $name, implode(', ', array_fill(0, count($values), '?'))), $values);
    }

    public function whereNull(string $column): self
    {
        return $this->withWhere(self::name($column) . ' IS NULL', []);
    }

    public function whereNotNull(string $column): self
    {
        return $this->withWhere(self::name($column) . ' IS NOT NULL', []);
    }

    /** Jointure interne : `join('users as u', 'u.id', '=', 'g.created_by')`. */
    public function join(string $table, string $first, string $operator, string $second): self
    {
        return $this->withJoin('INNER JOIN', $table, $first, $operator, $second);
    }

    /** Jointure externe gauche : les lignes sans correspondance sont gardées. */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->withJoin('LEFT JOIN', $table, $first, $operator, $second);
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper(trim($direction));
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException(sprintf('Sens de tri non autorisé : « %s » (ASC ou DESC).', $direction));
        }
        $copy = clone $this;
        $copy->orders[] = self::name($column) . ' ' . $direction;

        return $copy;
    }

    public function limit(int $limit): self
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('La limite ne peut pas être négative.');
        }
        $copy = clone $this;
        $copy->limit = $limit;

        return $copy;
    }

    public function offset(int $offset): self
    {
        if ($offset < 0) {
            throw new \InvalidArgumentException('Le décalage ne peut pas être négatif.');
        }
        $copy = clone $this;
        $copy->offset = $offset;

        return $copy;
    }

    /** Verrouille les lignes lues jusqu'à la fin de la transaction (`SELECT … FOR UPDATE`). */
    public function forUpdate(): self
    {
        $copy = clone $this;
        $copy->forUpdate = true;

        return $copy;
    }

    /**
     * Le SQL de lecture et ses paramètres, dans l'ordre des marqueurs `?`.
     *
     * @return array{sql: string, params: list<mixed>}
     */
    public function toSql(): array
    {
        $sql = 'SELECT ' . implode(', ', $this->columns) . ' FROM ' . $this->from . $this->joinsAndWheres();
        $params = $this->whereParams;
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ?';
            $params[] = $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ?';
            $params[] = $this->offset;
        }
        if ($this->forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /** @return list<array<string, mixed>> */
    public function get(): array
    {
        ['sql' => $sql, 'params' => $params] = $this->toSql();

        return $this->connection->select($sql, $params);
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        return $this->limit(1)->get()[0] ?? null;
    }

    /** Nombre de lignes qui répondent aux conditions (tri, limite et décalage ignorés). */
    public function count(): int
    {
        $row = $this->connection->selectOne('SELECT COUNT(*) AS "aggregate" FROM ' . $this->from . $this->joinsAndWheres(), $this->whereParams);

        $count = $row['aggregate'] ?? 0;

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * Insère une ligne (tableau associatif) ou plusieurs (liste de lignes aux mêmes colonnes,
     * en une seule requête). Renvoie le nombre de lignes insérées.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $values
     */
    public function insert(array $values): int
    {
        [$sql, $params] = $this->insertSql($values);

        return $this->connection->execute($sql, $params);
    }

    /**
     * Insère une ligne et renvoie la valeur générée de $column (`INSERT … RETURNING`).
     *
     * @param array<string, mixed> $values
     */
    public function insertGetId(array $values, string $column = 'id'): int|string
    {
        if (array_is_list($values)) {
            throw new \InvalidArgumentException('insertGetId() insère une seule ligne (tableau associatif).');
        }
        [$sql, $params] = $this->insertSql($values);
        $row = $this->connection->selectOne($sql . ' RETURNING ' . self::name($column), $params);
        $id = $row[$column] ?? null;
        if (!is_int($id) && !is_string($id)) {
            throw new QueryException(sprintf('INSERT … RETURNING n\'a pas renvoyé la colonne « %s ».', $column), 'HY000');
        }

        return $id;
    }

    /**
     * Met à jour les lignes qui répondent aux conditions ; renvoie le nombre de lignes touchées.
     *
     * @param array<string, mixed> $values
     */
    public function update(array $values): int
    {
        $this->assertTargeted('UPDATE');
        if ($values === [] || array_is_list($values)) {
            throw new \InvalidArgumentException('update() attend un tableau associatif colonne → valeur.');
        }
        $sets = [];
        $params = [];
        foreach ($values as $column => $value) {
            self::assertBindable($value);
            $sets[] = self::name((string) $column) . ' = ?';
            $params[] = $value;
        }

        return $this->connection->execute(
            'UPDATE ' . $this->from . ' SET ' . implode(', ', $sets) . $this->joinsAndWheres(),
            [...$params, ...$this->whereParams],
        );
    }

    /** Supprime les lignes qui répondent aux conditions ; renvoie le nombre de lignes supprimées. */
    public function delete(): int
    {
        $this->assertTargeted('DELETE');

        return $this->connection->execute('DELETE FROM ' . $this->from . $this->joinsAndWheres(), $this->whereParams);
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function insertSql(array $values): array
    {
        if ($this->wheres !== [] || $this->joins !== [] || $this->orders !== [] || $this->limit !== null || $this->offset !== null || $this->forUpdate) {
            throw new \LogicException('INSERT ne prend ni condition, ni jointure, ni tri, ni limite.');
        }
        if ($values === []) {
            throw new \InvalidArgumentException('insert() attend au moins une colonne.');
        }
        $rows = array_is_list($values) ? $values : [$values];
        $first = $rows[0];
        if (!is_array($first) || $first === [] || array_is_list($first)) {
            throw new \InvalidArgumentException('insert() attend une ligne colonne → valeur, ou une liste de telles lignes.');
        }
        $columns = array_map('strval', array_keys($first));
        $names = array_map(self::name(...), $columns);
        $tuple = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        $params = [];
        foreach ($rows as $row) {
            if (!is_array($row) || count($row) !== count($columns) || array_diff_key($row, $first) !== []) {
                throw new \InvalidArgumentException('Toutes les lignes insérées doivent avoir les mêmes colonnes.');
            }
            foreach ($columns as $column) {
                self::assertBindable($row[$column]);
                $params[] = $row[$column];
            }
        }

        return [
            sprintf('INSERT INTO %s (%s) VALUES %s', $this->from, implode(', ', $names), implode(', ', array_fill(0, count($rows), $tuple))),
            $params,
        ];
    }

    /** UPDATE et DELETE : au moins une condition, et rien qui n'y ait de sens. */
    private function assertTargeted(string $statement): void
    {
        if ($this->wheres === []) {
            throw new \LogicException(sprintf('%s sans condition toucherait toute la table : ajouter where(), ou écrire la requête avec Connection::execute().', $statement));
        }
        if ($this->joins !== [] || $this->orders !== [] || $this->limit !== null || $this->offset !== null || $this->forUpdate) {
            throw new \LogicException(sprintf('%s ne prend ni jointure, ni tri, ni limite, ni verrou.', $statement));
        }
    }

    private function joinsAndWheres(): string
    {
        $sql = $this->joins === [] ? '' : ' ' . implode(' ', $this->joins);

        return $this->wheres === [] ? $sql : $sql . ' WHERE ' . implode(' AND ', $this->wheres);
    }

    /** @param list<mixed> $params */
    private function withWhere(string $condition, array $params): self
    {
        $copy = clone $this;
        $copy->wheres[] = $condition;
        $copy->whereParams = [...$copy->whereParams, ...$params];

        return $copy;
    }

    private function withJoin(string $type, string $table, string $first, string $operator, string $second): self
    {
        $operator = trim($operator);
        if (!in_array($operator, self::JOIN_OPERATORS, true)) {
            throw new \InvalidArgumentException(sprintf('Opérateur de jointure non autorisé : « %s ».', $operator));
        }
        $copy = clone $this;
        $copy->joins[] = sprintf('%s %s ON %s %s %s', $type, self::table($table), self::name($first), $operator, self::name($second));

        return $copy;
    }

    private static function assertBindable(mixed $value): void
    {
        if (!Connection::isBindable($value)) {
            throw new \InvalidArgumentException(sprintf('Valeur de type %s sans équivalent SQL.', get_debug_type($value)));
        }
    }

    /** `table` ou `table as alias` → `"table"` ou `"table" AS "alias"`. */
    private static function table(string $table): string
    {
        if (preg_match('/^(' . self::NAME . ')(?: as (' . self::NAME . '))?$/i', trim($table), $match) !== 1 || strtolower($match[1]) !== $match[1]) {
            throw new \InvalidArgumentException(sprintf('Nom de table non autorisé : « %s ».', $table));
        }

        return self::quote($match[1]) . (isset($match[2]) ? ' AS ' . self::quote(self::lower($match[2], $table)) : '');
    }

    /** Colonne lue : `*`, `nom`, `table.nom`, `table.*`, avec un alias facultatif. */
    private static function column(string $column): string
    {
        $column = trim($column);
        if ($column === '*') {
            return '*';
        }
        if (preg_match('/^(' . self::NAME . '\.\*|' . self::NAME . '(?:\.' . self::NAME . ')?)(?: as (' . self::NAME . '))?$/i', $column, $match) !== 1) {
            throw new \InvalidArgumentException(sprintf('Nom de colonne non autorisé : « %s ».', $column));
        }
        $name = str_ends_with($match[1], '.*') ? self::quote(self::lower(substr($match[1], 0, -2), $column)) . '.*' : self::name($match[1]);

        return $name . (isset($match[2]) ? ' AS ' . self::quote(self::lower($match[2], $column)) : '');
    }

    /** `nom` ou `table.nom` → `"nom"` ou `"table"."nom"`. */
    private static function name(string $name): string
    {
        if (preg_match('/^' . self::NAME . '(?:\.' . self::NAME . ')?$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('Nom de colonne non autorisé : « %s ».', $name));
        }

        return implode('.', array_map(self::quote(...), explode('.', $name)));
    }

    private static function lower(string $name, string $context): string
    {
        if (strtolower($name) !== $name) {
            throw new \InvalidArgumentException(sprintf('Nom non autorisé (minuscules seulement) : « %s ».', $context));
        }

        return $name;
    }

    private static function quote(string $name): string
    {
        return '"' . $name . '"';
    }
}
