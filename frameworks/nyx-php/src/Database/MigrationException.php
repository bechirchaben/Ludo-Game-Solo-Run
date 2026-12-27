<?php

declare(strict_types=1);

namespace Nyx\Database;

/** Une migration n'a pas pu être appliquée, ou les fichiers ne correspondent plus à la base. */
final class MigrationException extends \RuntimeException
{
}
