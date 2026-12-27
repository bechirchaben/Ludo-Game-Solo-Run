<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Délai d'attente d'un verrou dépassé (SQLSTATE `55P03`, `lock_timeout` de PostgreSQL).
 * L'application la traduit en 503 avec `Retry-After` (concurrence.md § 2.4).
 */
final class LockTimeoutException extends QueryException
{
}
