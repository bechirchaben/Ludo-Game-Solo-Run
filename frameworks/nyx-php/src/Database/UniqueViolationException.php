<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Violation d'unicité (SQLSTATE `23505` sur PostgreSQL). L'application la traduit en code
 * métier, par exemple 409 `VALUE_TAKEN` selon la contrainte en cause.
 */
final class UniqueViolationException extends QueryException
{
    /**
     * @param string|null $constraint Nom de la contrainte sur PostgreSQL (`users_email_key`),
     *                                colonnes en cause sur SQLite (`users.email`).
     */
    public function __construct(string $message, string $sqlState, public readonly ?string $constraint)
    {
        parent::__construct($message, $sqlState);
    }
}
