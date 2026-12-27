<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Erreur renvoyée par la base, avec son code SQLSTATE normalisé (`42P01` table absente…).
 *
 * Le message ne garde que la **première ligne** de l'erreur : les lignes suivantes de
 * PostgreSQL (`DETAIL`, `HINT`…) peuvent contenir des valeurs, comme l'adresse e-mail en
 * double d'une violation d'unicité, qui n'ont rien à faire dans le journal.
 * Pour la même raison, l'exception PDO d'origine n'est pas chaînée.
 */
class QueryException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $sqlState)
    {
        parent::__construct($message);
    }
}
