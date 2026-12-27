<?php

declare(strict_types=1);

namespace Nyx\Console;

/**
 * Une commande de la console (`bin/nyx <nom>`). L'application ajoute les siennes avec
 * ConsoleApplication::register(), sans toucher au framework.
 */
interface CommandInterface
{
    /** Nom en minuscules, avec des « : » pour grouper (`migrate:status`). */
    public function name(): string;

    /** Une phrase, affichée par la liste des commandes. */
    public function description(): string;

    /** Code de sortie : 0 succès, 1 échec, 2 mauvaise utilisation. */
    public function execute(ConsoleInput $input, ConsoleOutput $output): int;
}
