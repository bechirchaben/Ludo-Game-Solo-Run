<?php

declare(strict_types=1);

namespace Ludo\Health;

use Nyx\Database\Connection;
use Nyx\Database\QueryException;
use Nyx\Support\LoggerInterface;

/**
 * Sonde de la base : exécute une requête constante sur la connexion partagée de nyx-php
 * (délai de connexion : 2 s). Une base injoignable lève une QueryException à la première
 * requête : la sonde la transforme en « non ».
 */
final class ConnectionDatabaseProbe implements DatabaseProbeInterface
{
    public function __construct(
        private readonly Connection $db,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isReachable(): bool
    {
        try {
            // Requête constante, sans aucune donnée externe.
            return $this->db->selectOne('SELECT 1 AS ok') !== null;
        } catch (QueryException $exception) {
            // Le détail (hôte, utilisateur…) va au journal, jamais dans la réponse.
            $this->logger->warning('Base de données injoignable', ['error' => $exception->getMessage(), 'sqlState' => $exception->sqlState]);

            return false;
        }
    }
}
