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
use Ludo\Health\ConnectionDatabaseProbe;
use Nyx\Config\Config;
use Nyx\Container\Container;
use Nyx\Container\ContainerInterface;
use Nyx\Database\Connection;
use Nyx\Database\HydratorInterface;
use Nyx\Database\Migrator;
use Nyx\Database\ReflectionHydrator;
use Nyx\Event\EventDispatcher;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\ExceptionHandlerInterface;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\Kernel;
use Nyx\Middleware\CorsMiddleware;
use Nyx\Middleware\ErrorHandlerMiddleware;
use Nyx\Middleware\JsonBodyMiddleware;
use Nyx\Middleware\Pipeline;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\ClockInterface;
use Nyx\Support\LoggerInterface;
use Nyx\Support\SystemClock;
use Nyx\Validation\RuleFactory;

return static function (Container $container): void {
    $container->singleton(ClockInterface::class, SystemClock::class);
    $container->singleton(DeferredTaskQueue::class);
    $container->bind(DatabaseProbeInterface::class, ConnectionDatabaseProbe::class);

    // Une seule connexion par requête, donc une seule transaction en cours. Elle n'est
    // ouverte qu'à la première requête SQL : une route sans base n'y touche pas.
    $container->singleton(Connection::class, static fn (ContainerInterface $c): Connection => Connection::fromConfig($c->get(Config::class)));
    // Hydrateur partagé : il garde en mémoire les constructeurs déjà analysés.
    $container->singleton(HydratorInterface::class, ReflectionHydrator::class);

    // Migrations : celles du framework (nyx_rate_limits…), puis celles du jeu, dans l'ordre des noms.
    $container->singleton(Migrator::class, static fn (ContainerInterface $c): Migrator => new Migrator(
        $c->get(Connection::class),
        ['nyx' => dirname(__DIR__, 4) . '/frameworks/nyx-php/migrations', 'app' => dirname(__DIR__) . '/migrations'],
        $c->get(ClockInterface::class),
    ));

    // Paramètre scalaire ($debug) : l'autowiring ne peut pas le deviner, d'où la fabrique.
    $container->singleton(ExceptionHandlerInterface::class, static fn (ContainerInterface $c): JsonExceptionHandler => new JsonExceptionHandler(
        $c->get(LoggerInterface::class),
        $c->get(Config::class)->bool('APP_DEBUG', false),
    ));

    // CORS : seule l'origine de APP_URL (le front, servi par le même nginx) est autorisée.
    $container->singleton(CorsMiddleware::class, static fn (ContainerInterface $c): CorsMiddleware => new CorsMiddleware(
        [$c->get(Config::class)->string('APP_URL')],
    ));

    // Règles de validation partagées : celles que l'application enregistre (register()) servent partout.
    $container->singleton(RuleFactory::class);

    // Écouteurs créés par le conteneur au moment de l'envoi (webhooks : S2, #49).
    $container->singleton(EventDispatcherInterface::class, static fn (ContainerInterface $c): EventDispatcher => new EventDispatcher(
        static fn (string $class): object => $c->get($class),
    ));

    $container->singleton(Router::class, static function (): Router {
        $router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($router);

        return $router;
    });

    // Chaîne du cycle de vie (nyx-php.md § 3.3), écrite à la main : Kernel, Pipeline,
    // RoutingHandler et ControllerInvoker sont tous des RequestHandlerInterface, et lier
    // l'interface à l'un d'eux ferait un cycle que le conteneur refuserait.
    // Ordre des middlewares globaux : CORS, puis la barrière d'erreurs (ses réponses
    // reçoivent les en-têtes CORS), puis le corps JSON. Les middlewares de route (auth,
    // débit, ETag) sont créés par le conteneur, seulement pour la route trouvée.
    $container->singleton(Kernel::class, static function (ContainerInterface $c): Kernel {
        $resolve = static fn (string $class): object => $c->get($class);

        return new Kernel(
            new Pipeline(
                [$c->get(CorsMiddleware::class), $c->get(ErrorHandlerMiddleware::class), $c->get(JsonBodyMiddleware::class)],
                new RoutingHandler($c->get(Router::class), new ControllerInvoker($resolve), $resolve),
            ),
            $c->get(ExceptionHandlerInterface::class),
            $c->get(DeferredTaskQueue::class),
        );
    });
};
