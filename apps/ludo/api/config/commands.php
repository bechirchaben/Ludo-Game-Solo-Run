<?php

declare(strict_types=1);

/**
 * Commandes de la console bin/nyx.
 *
 * Les cinq commandes du framework, avec ce que l'application leur fournit : ses dossiers
 * de migrations et de tests, ses jeux de données, ses routes. Les commandes du jeu
 * s'ajouteront ici avec register() : timers:tick (S3-04), rooms:expire et purge, que le
 * planificateur lance déjà et signale absentes jusque-là.
 */

use Nyx\Console\ConsoleApplication;
use Nyx\Console\MigrateCommand;
use Nyx\Console\MigrateStatusCommand;
use Nyx\Console\RoutesListCommand;
use Nyx\Console\SeedCommand;
use Nyx\Console\TestCommand;
use Nyx\Container\ContainerInterface;
use Nyx\Database\Connection;
use Nyx\Database\Migrator;
use Nyx\Routing\Router;
use Nyx\Testing\TestRunner;

return static function (ConsoleApplication $console, ContainerInterface $container): void {
    $migrator = $container->get(Migrator::class);

    $console->register(
        new MigrateCommand($migrator),
        new MigrateStatusCommand($migrator),
        // Jeux de données : le DemoSeeder (≥ 50 comptes, ≥ 1 000 parties) arrive avec S2-01.
        new SeedCommand($container->get(Connection::class)),
        new RoutesListCommand($container->get(Router::class)),
        new TestCommand(new TestRunner(), [
            'Nyx\\Tests' => dirname(__DIR__, 4) . '/frameworks/nyx-php/tests',
            'Ludo\\Tests' => dirname(__DIR__) . '/tests',
        ]),
    );
};
