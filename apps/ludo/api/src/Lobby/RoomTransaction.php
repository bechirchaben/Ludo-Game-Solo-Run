<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Nyx\Database\Connection;
use Nyx\Database\LockTimeoutException;
use Nyx\Http\HttpException;

/**
 * Transaction d'écriture sur une salle : un verrou attendu plus de 2 s donne 503 GAME_BUSY
 * avec `Retry-After: 1`, jamais une requête bloquée (concurrence.md § 2.4).
 */
final class RoomTransaction
{
    private const LOCK_TIMEOUT_MS = 2000;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @template T
     * @param \Closure(): T $work
     * @return T
     */
    public function run(\Closure $work): mixed
    {
        try {
            return $this->db->transaction(static fn (): mixed => $work(), self::LOCK_TIMEOUT_MS);
        } catch (LockTimeoutException) {
            throw HttpException::serviceUnavailable('GAME_BUSY', 'La salle est occupée, réessayez dans un instant.', 1);
        }
    }

    /**
     * À appeler dans run() : fonction exécutée après le COMMIT, abandonnée si tout est annulé.
     *
     * @param \Closure(): mixed $callback
     */
    public function afterCommit(\Closure $callback): void
    {
        $this->db->afterCommit($callback);
    }
}
