<?php

declare(strict_types=1);

/*
 * Scénario lancé dans un processus PHP séparé par ErrorGuardTest : une erreur fatale
 * arrête le processus, on ne peut donc pas la provoquer dans le lanceur de tests lui-même.
 *
 * Arguments : <chemin de vendor/autoload.php> <fatal|uncaught|warning>
 */

use Nyx\Http\ErrorGuard;
use Nyx\Support\StreamLogger;
use Nyx\Support\SystemClock;

require $argv[1];

// En production, PHP-FPM met la sortie en tampon (output_buffering) : on fait de même,
// pour vérifier que la sortie déjà écrite est effacée avant le JSON.
ob_start();

(new ErrorGuard(new StreamLogger(new SystemClock())))->register();

echo 'sortie partielle avant l\'erreur';

switch ($argv[2] ?? '') {
    case 'fatal':
        // Erreur fatale « mémoire épuisée » : aucune exception, seule la fonction d'arrêt s'exécute.
        ini_set('memory_limit', '16M');
        $chunks = [];
        while (true) {
            $chunks[] = str_repeat('x', 1024 * 1024);
        }
        // no break (boucle infinie)
    case 'uncaught':
        throw new RuntimeException('détail secret : SQLSTATE[42P01] table users');
    case 'warning':
        // Clé absente : simple avertissement en PHP, transformé en exception par le filet.
        $values = [];
        echo $values['absente'];
        break;
}

echo 'ne doit jamais être atteint';
