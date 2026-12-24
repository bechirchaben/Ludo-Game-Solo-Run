<?php

declare(strict_types=1);

namespace Ludo\Health;

use Nyx\Config\Config;
use Nyx\Support\LoggerInterface;

/**
 * Sonde PDO : ouvre une connexion (2 s au plus) et exécute une requête constante.
 *
 * Elle sera remplacée par la connexion partagée de la couche d'accès aux données (S1-07).
 */
final class PdoDatabaseProbe implements DatabaseProbeInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isReachable(): bool
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $this->config->string('DB_HOST'),
            $this->config->int('DB_PORT', 5432),
            $this->config->string('DB_NAME'),
        );

        try {
            $pdo = new \PDO($dsn, $this->config->string('DB_USER'), $this->config->string('DB_PASSWORD'), [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 2,
            ]);
            // Requête constante, sans aucune donnée externe.
            $pdo->query('SELECT 1');

            return true;
        } catch (\PDOException $exception) {
            // Le détail (hôte, utilisateur…) va au journal, jamais dans la réponse.
            $this->logger->warning('Base de données injoignable', ['error' => $exception->getMessage()]);

            return false;
        }
    }
}
