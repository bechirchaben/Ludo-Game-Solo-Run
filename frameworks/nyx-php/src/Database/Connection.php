<?php

declare(strict_types=1);

namespace Nyx\Database;

use Nyx\Config\Config;

/**
 * Connexion à la base : enveloppe PDO derrière quelques méthodes sûres.
 *
 * - **Requêtes préparées seulement** : chaque méthode reçoit le SQL et ses paramètres à part.
 *   Aucune ne permet d'exécuter une valeur concaténée. L'émulation des requêtes préparées
 *   est désactivée : PostgreSQL reçoit la requête, puis les valeurs, séparément. Seule
 *   exception, executeScript() : elle est réservée aux scripts SQL versionnés (migrations).
 * - **Connexion paresseuse** : la base n'est contactée qu'à la première requête. Une
 *   requête HTTP qui n'en a pas besoin n'ouvre aucune connexion.
 * - **Transactions imbriquées** : `BEGIN` au premier niveau, puis un point de sauvegarde
 *   (`SAVEPOINT nyx_sp_N`) par niveau intérieur. Une exception annule seulement son niveau.
 * - **Erreurs traduites** : toute `PDOException` devient une `QueryException` (ou l'une de
 *   ses filles) qui porte le SQLSTATE, avec un message sans valeur personnelle.
 *
 * Une seule instance par requête HTTP (singleton du conteneur) : une seule connexion, donc
 * une seule transaction en cours.
 *
 * @pattern Adapter
 * @pattern Factory (fromPdo, fromConfig)
 */
final class Connection
{
    private ?\PDO $pdo = null;

    private ?string $driver;

    /** Nombre de niveaux de transaction ouverts (0 : aucune transaction). */
    private int $depth = 0;

    /**
     * Fonctions afterCommit() en attente, une liste par niveau ouvert.
     *
     * @var list<list<callable(): mixed>>
     */
    private array $pending = [];

    /** @param \Closure(): \PDO $connector */
    private function __construct(private readonly \Closure $connector, ?string $driver)
    {
        $this->driver = $driver;
    }

    /** Connexion sur un objet PDO déjà ouvert (tests, outils). */
    public static function fromPdo(\PDO $pdo): self
    {
        return new self(static fn (): \PDO => $pdo, null);
    }

    /**
     * Connexion PostgreSQL à partir de la configuration (DB_HOST, DB_PORT, DB_USER,
     * DB_PASSWORD et la base nommée par $databaseKey : DB_NAME, ou DB_TEST_NAME pour les tests).
     * Délai de connexion : 2 s. La configuration n'est lue qu'à la connexion : une commande
     * ou une route qui ne touche pas la base fonctionne même sans les variables DB_*.
     */
    public static function fromConfig(Config $config, string $databaseKey = 'DB_NAME'): self
    {
        return new self(static fn (): \PDO => new \PDO(
            sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $config->string('DB_HOST'),
                $config->int('DB_PORT', 5432),
                $config->string($databaseKey),
            ),
            $config->string('DB_USER'),
            $config->string('DB_PASSWORD'),
            [\PDO::ATTR_TIMEOUT => 2],
        ), 'pgsql');
    }

    /** Nom du pilote PDO (`pgsql`, `sqlite`). Connu sans se connecter pour fromConfig(). */
    public function driver(): string
    {
        if ($this->driver === null) {
            $driver = $this->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $this->driver = is_string($driver) ? $driver : '';
        }

        return $this->driver;
    }

    /** Vrai si PDO émule les requêtes préparées (il ne le doit jamais sur PostgreSQL). */
    public function emulatesPrepares(): bool
    {
        return $this->run(fn (): bool => (bool) $this->pdo()->getAttribute(\PDO::ATTR_EMULATE_PREPARES));
    }

    /** Constructeur de requêtes sur une table (`'orders'` ou `'orders as o'`). */
    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    /**
     * Lignes d'une requête de lecture.
     *
     * @param array<int|string, mixed> $params Liste pour les marqueurs `?`, ou tableau
     *                                         associatif pour les marqueurs nommés (`:email`).
     *
     * @return list<array<string, mixed>>
     *
     * @throws QueryException
     */
    public function select(string $sql, array $params = []): array
    {
        return $this->run(function () use ($sql, $params): array {
            /** @var list<array<string, mixed>> $rows */
            $rows = $this->statement($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);

            return $rows;
        });
    }

    /**
     * Première ligne d'une requête de lecture, ou null.
     *
     * @param array<int|string, mixed> $params
     *
     * @return array<string, mixed>|null
     *
     * @throws QueryException
     */
    public function selectOne(string $sql, array $params = []): ?array
    {
        return $this->select($sql, $params)[0] ?? null;
    }

    /**
     * Requête d'écriture (ou de définition) : renvoie le nombre de lignes touchées.
     *
     * @param array<int|string, mixed> $params
     *
     * @throws QueryException
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run(fn (): int => $this->statement($sql, $params)->rowCount());
    }

    /**
     * Exécute un script SQL du dépôt (migration) : plusieurs requêtes, commentaires compris.
     *
     * **Jamais de valeur reçue de l'extérieur ici** : rien n'est lié, le texte est envoyé tel
     * quel. Seuls des fichiers versionnés, relus en revue, passent par cette méthode.
     *
     * @throws QueryException
     */
    public function executeScript(string $sql): void
    {
        $this->run(fn () => $this->pdo()->exec($sql));
    }

    /**
     * Exécute $work dans une transaction et renvoie son résultat.
     *
     * - Succès : `COMMIT` (ou libération du point de sauvegarde à l'intérieur d'une autre
     *   transaction), puis, au `COMMIT` le plus extérieur, les fonctions afterCommit().
     * - Exception : `ROLLBACK` du niveau en cours seulement, puis l'exception remonte telle quelle.
     *
     * @template T
     *
     * @param \Closure(self): T $work
     * @param int|null          $lockTimeoutMs Délai d'attente des verrous (PostgreSQL :
     *                                         `SET LOCAL lock_timeout`), valable jusqu'à la
     *                                         fin de la transaction la plus extérieure.
     *
     * @return T
     *
     * @throws QueryException
     */
    public function transaction(\Closure $work, ?int $lockTimeoutMs = null): mixed
    {
        if ($lockTimeoutMs !== null) {
            if ($lockTimeoutMs < 1) {
                throw new \InvalidArgumentException('Le délai d\'attente des verrous doit être d\'au moins 1 ms.');
            }
            if ($this->driver() !== 'pgsql') {
                throw new \LogicException('Le délai d\'attente des verrous (lock_timeout) demande PostgreSQL.');
            }
        }

        $this->begin();
        try {
            if ($lockTimeoutMs !== null) {
                // SET n'accepte pas de paramètre lié ; set_config(…, true) est son équivalent
                // local à la transaction, et la valeur y est liée.
                $this->select('SELECT set_config(\'lock_timeout\', ?, true)', [$lockTimeoutMs . 'ms']);
            }
            $result = $work($this);
        } catch (\Throwable $error) {
            $this->rollBackLevel();

            throw $error;
        }
        $this->commitLevel();

        return $result;
    }

    /** Vrai si une transaction est ouverte. */
    public function inTransaction(): bool
    {
        return $this->depth > 0;
    }

    /**
     * Fonction à exécuter après le `COMMIT` le plus extérieur (événements, webhooks :
     * concurrence.md, étape ⑦). Abandonnée si son niveau est annulé. Hors transaction, rien
     * n'est en attente : elle s'exécute tout de suite.
     *
     * @param callable(): mixed $callback
     */
    public function afterCommit(callable $callback): void
    {
        if ($this->depth === 0) {
            $callback();

            return;
        }
        $this->pending[$this->depth - 1][] = $callback;
    }

    private function begin(): void
    {
        $this->run(function (): void {
            if ($this->depth === 0) {
                $this->pdo()->beginTransaction();
            } else {
                $this->pdo()->exec('SAVEPOINT ' . $this->savepoint($this->depth));
            }
        });
        ++$this->depth;
        $this->pending[] = [];
    }

    private function commitLevel(): void
    {
        if ($this->depth > 1) {
            $this->run(fn () => $this->pdo()->exec('RELEASE SAVEPOINT ' . $this->savepoint($this->depth - 1)));
            // Les fonctions du niveau réussi rejoignent celles du niveau englobant.
            $level = array_pop($this->pending) ?? [];
            --$this->depth;
            $this->pending[$this->depth - 1] = [...$this->pending[$this->depth - 1], ...$level];

            return;
        }

        $callbacks = $this->pending[0] ?? [];
        try {
            $this->run(fn () => $this->pdo()->commit());
        } finally {
            // Un COMMIT refusé annule la transaction : rien ne reste en attente.
            $this->depth = 0;
            $this->pending = [];
        }
        // L'état est remis à zéro avant : une fonction qui échoue laisse la connexion utilisable.
        foreach ($callbacks as $callback) {
            $callback();
        }
    }

    private function rollBackLevel(): void
    {
        $level = $this->depth;
        array_pop($this->pending);
        --$this->depth;
        try {
            if ($level === 1) {
                $this->pdo()->rollBack();
            } else {
                $savepoint = $this->savepoint($level - 1);
                $this->pdo()->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $this->pdo()->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
        } catch (\PDOException) {
            // Annulation impossible (connexion perdue) : l'exception d'origine, qui remonte,
            // est la seule utile ; la base annule d'elle-même la transaction interrompue.
        }
    }

    private function savepoint(int $level): string
    {
        return 'nyx_sp_' . $level;
    }

    /** @param array<int|string, mixed> $params */
    private function statement(string $sql, array $params): \PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        $position = 0;
        foreach ($params as $key => $value) {
            [$bound, $type] = self::bindable($value);
            $name = is_int($key) ? ++$position : (str_starts_with($key, ':') ? $key : ':' . $key);
            $statement->bindValue($name, $bound, $type);
        }
        $statement->execute();

        return $statement;
    }

    /**
     * Valeur PHP → valeur liée et type PDO. Date : texte ISO avec fuseau ; énumération : sa
     * valeur ; tableau : JSON (colonnes `jsonb`).
     *
     * @return array{0: mixed, 1: int}
     */
    private static function bindable(mixed $value): array
    {
        return match (true) {
            $value === null => [null, \PDO::PARAM_NULL],
            is_bool($value) => [$value, \PDO::PARAM_BOOL],
            is_int($value) => [$value, \PDO::PARAM_INT],
            is_float($value) => [(string) $value, \PDO::PARAM_STR],
            is_string($value) => [$value, \PDO::PARAM_STR],
            $value instanceof \DateTimeInterface => [$value->format('Y-m-d H:i:s.uP'), \PDO::PARAM_STR],
            $value instanceof \BackedEnum => self::bindable($value->value),
            is_array($value) => [json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), \PDO::PARAM_STR],
            default => throw new \InvalidArgumentException(sprintf('Valeur de type %s sans équivalent SQL.', get_debug_type($value))),
        };
    }

    /** Vrai si la valeur peut être liée (utilisé par le constructeur de requêtes). */
    public static function isBindable(mixed $value): bool
    {
        return $value === null || is_scalar($value) || is_array($value) || $value instanceof \DateTimeInterface || $value instanceof \BackedEnum;
    }

    private function pdo(): \PDO
    {
        if ($this->pdo === null) {
            $pdo = $this->run($this->connector);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
            // SQLite n'a pas de requêtes préparées émulées : l'attribut y est sans effet.
            $pdo->setAttribute(\PDO::ATTR_EMULATE_PREPARES, false);
            $this->pdo = $pdo;
        }

        return $this->pdo;
    }

    /**
     * @template T
     *
     * @param \Closure(): T $operation
     *
     * @return T
     *
     * @throws QueryException
     */
    private function run(\Closure $operation): mixed
    {
        try {
            return $operation();
        } catch (\PDOException $error) {
            throw self::translate($error);
        }
    }

    private static function translate(\PDOException $error): QueryException
    {
        $info = $error->errorInfo;
        $sqlState = is_array($info) && is_string($info[0] ?? null) && $info[0] !== '' ? $info[0] : (string) $error->getCode();
        $message = strtok($error->getMessage(), "\n");
        $message = is_string($message) ? rtrim($message) : 'Erreur de la base de données';

        if ($sqlState === '55P03') {
            return new LockTimeoutException($message, $sqlState);
        }
        if ($sqlState === '23505') {
            return new UniqueViolationException($message, $sqlState, preg_match('/constraint "([^"]+)"/', $message, $match) === 1 ? $match[1] : null);
        }
        // SQLite : un seul SQLSTATE (23000) pour toutes les contraintes ; le texte les distingue.
        if ($sqlState === '23000' && preg_match('/UNIQUE constraint failed: (.+)$/', $message, $match) === 1) {
            return new UniqueViolationException($message, $sqlState, $match[1]);
        }

        return new QueryException($message, $sqlState);
    }
}
