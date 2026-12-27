<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Un jeu de données (démonstration, essais), chargé par la commande `seed` dans une
 * transaction : un échec n'en laisse rien.
 */
interface SeederInterface
{
    public function run(Connection $db): void;
}
