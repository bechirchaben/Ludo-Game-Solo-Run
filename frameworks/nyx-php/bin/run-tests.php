<?php

declare(strict_types=1);

/*
 * Lance les tests du framework seul : php frameworks/nyx-php/bin/run-tests.php [filtre]
 *
 * Exemple : `… run-tests.php PHP-KER-03` ne lance que ce cas. Code de sortie 0 si tout
 * passe, 1 sinon (la CI échoue). C'est la commande `test` de la console, limitée aux
 * tests du framework : `bin/nyx test` de l'application lance aussi ceux du jeu.
 */

use Nyx\Console\ConsoleApplication;
use Nyx\Console\TestCommand;
use Nyx\Testing\TestRunner;

$autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Autochargeur absent : lancer « composer install » à la racine du dépôt.\n");
    exit(2);
}
require $autoload;

$console = new ConsoleApplication('run-tests.php');
$console->register(new TestCommand(new TestRunner(), ['Nyx\\Tests' => dirname(__DIR__) . '/tests']));

exit($console->run([$argv[0], 'test', ...array_slice($argv, 1)]));
