<?php

declare(strict_types=1);

namespace Nyx\Database;

use Nyx\Support\ClockInterface;

/**
 * Applique les migrations SQL versionnées, dans l'ordre, une seule fois chacune.
 *
 * - **Dossiers** : dans l'ordre donné (le framework, puis l'application), et dans chaque
 *   dossier par ordre de nom. Un fichier s'appelle `0001_nom.sql` (4 chiffres, puis des
 *   minuscules). Il est désigné par « étiquette/fichier » (`nyx/0001_nyx_rate_limits.sql`) :
 *   deux dossiers peuvent avoir chacun leur `0001`.
 * - **Suivi** : la table `nyx_migrations` garde le nom, l'empreinte SHA-256 du contenu
 *   (fins de ligne ramenées à LF) et la date de chaque migration appliquée. Relancer
 *   migrate n'applique que les nouvelles : l'opération est idempotente.
 * - **Tout ou rien par fichier** : chaque fichier s'exécute dans sa transaction, avec sa
 *   ligne de suivi. PostgreSQL annule aussi les `CREATE TABLE` (DDL transactionnel).
 * - **Intégrité** : une migration déjà appliquée dont le fichier a changé arrête migrate.
 *   On ne corrige pas une migration appliquée : on en écrit une nouvelle.
 * - **Concurrence** : sur PostgreSQL, la table de suivi est verrouillée pendant chaque
 *   fichier ; deux `migrate` simultanés ne peuvent pas appliquer deux fois le même.
 * - Pas de retour arrière (`down`) : les migrations ne vont que vers l'avant.
 */
final class Migrator
{
    private const FILE = '/^\d{4}_[a-z0-9_]+\.sql$/';
    private const LABEL = '/^[a-z][a-z0-9_-]*$/';

    public const APPLIED = 'applied';
    public const PENDING = 'pending';
    public const MODIFIED = 'modified';
    public const MISSING = 'missing';

    /** @var array<string, string> étiquette → dossier */
    private readonly array $directories;

    /**
     * @param array<string, string> $directories étiquette → dossier, dans l'ordre d'application
     * @param string                $table       table de suivi (une autre pour les tests)
     */
    public function __construct(
        private readonly Connection $db,
        array $directories,
        private readonly ClockInterface $clock,
        private readonly string $table = 'nyx_migrations',
    ) {
        foreach ($directories as $label => $directory) {
            if (preg_match(self::LABEL, (string) $label) !== 1) {
                throw new \InvalidArgumentException(sprintf('Étiquette de dossier de migrations invalide : « %s ».', $label));
            }
            if (!is_dir($directory)) {
                throw new \InvalidArgumentException(sprintf('Dossier de migrations absent : %s.', $directory));
            }
        }
        if (preg_match('/^[a-z_][a-z0-9_]*$/', $table) !== 1) {
            throw new \InvalidArgumentException(sprintf('Nom de table de suivi invalide : « %s ».', $table));
        }
        $this->directories = $directories;
    }

    /**
     * Applique les migrations en attente et renvoie leurs noms.
     *
     * @param (\Closure(string): void)|null $onApplied appelée après chaque migration validée
     *
     * @return list<string>
     *
     * @throws MigrationException
     */
    public function migrate(?\Closure $onApplied = null): array
    {
        $files = $this->files();
        $applied = $this->applied();
        foreach ($files as $name => $file) {
            if (isset($applied[$name]) && $applied[$name]['checksum'] !== $file['checksum']) {
                throw new MigrationException(sprintf('La migration %s a été modifiée après application : écrire une nouvelle migration plutôt que de la corriger.', $name));
            }
        }

        $done = [];
        foreach ($files as $name => $file) {
            if (isset($applied[$name])) {
                continue;
            }
            try {
                $ran = $this->db->transaction(function (Connection $tx) use ($name, $file): bool {
                    if ($tx->driver() === 'pgsql') {
                        $tx->executeScript(sprintf('LOCK TABLE %s IN SHARE ROW EXCLUSIVE MODE', $this->table));
                        // Un autre migrate a pu l'appliquer pendant l'attente du verrou.
                        if ($tx->table($this->table)->where('name', '=', $name)->count() > 0) {
                            return false;
                        }
                    }
                    $tx->executeScript($file['sql']);
                    $tx->table($this->table)->insert(['name' => $name, 'checksum' => $file['checksum'], 'applied_at' => $this->clock->now()]);

                    return true;
                });
            } catch (QueryException $error) {
                throw new MigrationException(sprintf('Échec de la migration %s, dont rien n\'est appliqué : %s', $name, $error->getMessage()));
            }
            if ($ran) {
                $done[] = $name;
                if ($onApplied !== null) {
                    $onApplied($name);
                }
            }
        }

        return $done;
    }

    /**
     * État de chaque migration : fichiers dans l'ordre d'application, puis migrations
     * enregistrées dont le fichier a disparu.
     *
     * @return list<array{name: string, state: string, appliedAt: ?\DateTimeImmutable}>
     */
    public function status(): array
    {
        $files = $this->files();
        $applied = $this->applied();
        $status = [];
        foreach ($files as $name => $file) {
            $row = $applied[$name] ?? null;
            $state = match (true) {
                $row === null => self::PENDING,
                $row['checksum'] !== $file['checksum'] => self::MODIFIED,
                default => self::APPLIED,
            };
            $status[] = ['name' => $name, 'state' => $state, 'appliedAt' => $row['appliedAt'] ?? null];
        }
        foreach ($applied as $name => $row) {
            if (!isset($files[$name])) {
                $status[] = ['name' => $name, 'state' => self::MISSING, 'appliedAt' => $row['appliedAt']];
            }
        }

        return $status;
    }

    /**
     * Migrations trouvées, dans l'ordre d'application.
     *
     * @return array<string, array{sql: string, checksum: string}>
     */
    private function files(): array
    {
        $files = [];
        foreach ($this->directories as $label => $directory) {
            $names = [];
            foreach (scandir($directory) ?: [] as $entry) {
                if (!str_ends_with($entry, '.sql')) {
                    continue;
                }
                if (preg_match(self::FILE, $entry) !== 1) {
                    throw new MigrationException(sprintf('Nom de migration invalide : %s/%s (format attendu : 0001_nom.sql, en minuscules).', $label, $entry));
                }
                $names[] = $entry;
            }
            sort($names, SORT_STRING);
            foreach ($names as $entry) {
                $sql = str_replace("\r\n", "\n", (string) file_get_contents($directory . '/' . $entry));
                $files[$label . '/' . $entry] = ['sql' => $sql, 'checksum' => hash('sha256', $sql)];
            }
        }

        return $files;
    }

    /** @return array<string, array{checksum: string, appliedAt: ?\DateTimeImmutable}> */
    private function applied(): array
    {
        $this->db->execute(sprintf(
            'CREATE TABLE IF NOT EXISTS %s (name VARCHAR(255) NOT NULL PRIMARY KEY, checksum CHAR(64) NOT NULL, applied_at TIMESTAMPTZ NOT NULL)',
            $this->table,
        ));
        $applied = [];
        foreach ($this->db->table($this->table)->orderBy('name')->get() as $row) {
            $date = is_string($row['applied_at'] ?? null) ? new \DateTimeImmutable($row['applied_at']) : null;
            if (!is_string($row['name'] ?? null) || !is_string($row['checksum'] ?? null)) {
                throw new \UnexpectedValueException(sprintf('Table %s : ligne sans nom ou sans empreinte.', $this->table));
            }
            $applied[$row['name']] = ['checksum' => $row['checksum'], 'appliedAt' => $date];
        }

        return $applied;
    }
}
