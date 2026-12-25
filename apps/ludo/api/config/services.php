<?php

declare(strict_types=1);

/**
 * Câblage des services de l'API pour le conteneur d'injection.
 *
 * Seul ce que l'autowiring ne peut pas deviner est déclaré ici :
 * - une interface → son implémentation (bind, singleton) ;
 * - un objet partagé pendant la requête (singleton) ;
 * - un constructeur qui attend une valeur scalaire (factory).
 *
 * Les contrôleurs n'y figurent pas : le conteneur les construit seul, avec leurs dépendances.
 * `Config` et `LoggerInterface` sont déjà enregistrés par index.php (il en a besoin avant).
 */

use Ludo\Health\DatabaseProbeInterface;
use Ludo\Health\PdoDatabaseProbe;
use Nyx\Config\Config;
use Nyx\Container\Container;
use Nyx\Container\ContainerInterface;
use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\ExceptionHandlerInterface;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\Kernel;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\ClockInterface;
use Nyx\Support\LoggerInterface;
use Nyx\Support\SystemClock;

return static function (Container $container): void {
    $container->singleton(ClockInterface::class, SystemClock::class);
    $container->singleton(DeferredTaskQueue::class);
    $container->bind(DatabaseProbeInterface::class, PdoDatabaseProbe::class);

    // Paramètre scalaire ($debug) : l'autowiring ne peut pas le deviner, d'où la fabrique.
    $container->singleton(ExceptionHandlerInterface::class, static fn (ContainerInterface $c): JsonExceptionHandler => new JsonExceptionHandler(
        $c->get(LoggerInterface::class),
        $c->get(Config::class)->bool('APP_DEBUG', false),
    ));

    $container->singleton(Router::class, static function (): Router {
        $router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($router);

        return $router;
    });

    // Chaîne Kernel → RoutingHandler → ControllerInvoker, écrite à la main : les deux
    // gestionnaires attendent un RequestHandlerInterface, et le lier à l'un d'eux ferait un
    // cycle que le conteneur refuserait. Le pipeline de middlewares s'insérera ici en S1-05.
    $container->singleton(Kernel::class, static fn (ContainerInterface $c): Kernel => new Kernel(
        new RoutingHandler(
            $c->get(Router::class),
            new ControllerInvoker(static fn (string $class): object => $c->get($class)),
        ),
        $c->get(ExceptionHandlerInterface::class),
        $c->get(DeferredTaskQueue::class),
    ));
};
