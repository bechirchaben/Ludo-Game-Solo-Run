<?php

declare(strict_types=1);

/**
 * Commandes de la console bin/nyx.
 *
 * Les cinq commandes du framework, avec ce que l'application leur fournit : ses dossiers
 * de migrations et de tests, ses jeux de données, ses routes. Les commandes du jeu
 * s'ajoutent à la suite : rooms:expire (S2-05), webhooks:retry (S2-12), timers:tick (S3-04), puis purge (S3-14),
 * que le planificateur lance déjà et signale absente jusque-là.
 */

use Ludo\Game\PlayTimeoutsCommand;
use Ludo\Lobby\ExpireRoomsCommand;
use Ludo\Seed\DemoSeeder;
use Ludo\Webhook\RetryWebhooksCommand;
use Ludo\Webhook\WebhookLogInterface;
use Ludo\Webhook\WebhookSender;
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
use Nyx\Support\ClockInterface;
use Nyx\Testing\TestRunner;

return static function (ConsoleApplication $console, ContainerInterface $container): void {
    $migrator = $container->get(Migrator::class);

    $console->register(
        new MigrateCommand($migrator),
        new MigrateStatusCommand($migrator),
        // Jeu de démonstration (S2-01) : 60 comptes dont 4 de test, 1 200 parties terminées.
        new SeedCommand($container->get(Connection::class), new DemoSeeder($container->get(ClockInterface::class))),
        new RoutesListCommand($container->get(Router::class)),
        new TestCommand(new TestRunner(), [
            'Nyx\\Tests' => dirname(__DIR__, 4) . '/frameworks/nyx-php/tests',
            'Ludo\\Tests' => dirname(__DIR__) . '/tests',
        ]),
        $container->get(ExpireRoomsCommand::class),
        $container->get(PlayTimeoutsCommand::class),
        // Envoi créé seulement s'il sert : sans WEBHOOK_SECRET, les autres commandes fonctionnent.
        new RetryWebhooksCommand(
            $container->get(WebhookLogInterface::class),
            static fn (): WebhookSender => $container->get(WebhookSender::class),
            $container->get(ClockInterface::class),
        ),
    );
};
