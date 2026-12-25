<?php

declare(strict_types=1);

/**
 * Point d'entrée unique de l'API : nginx y envoie toute adresse /api/* (Front Controller).
 *
 * Ordre volontaire :
 * 1. l'autochargeur ;
 * 2. le filet d'erreurs, **avant** la configuration : même un .env cassé donne du JSON ;
 * 3. la configuration (variables du processus, puis .env en secours) ;
 * 4. le conteneur d'injection, câblé par config/services.php (routes comprises) ;
 * 5. le noyau : handle → send → terminate (tâches différées après la réponse).
 *
 * Chaîne actuelle : Kernel → RoutingHandler (404, 405, paramètres typés) → ControllerInvoker,
 * qui demande chaque contrôleur au conteneur. Le pipeline de middlewares s'y insérera en S1-05.
 */

use Nyx\Config\Config;
use Nyx\Config\DotEnvLoader;
use Nyx\Container\Container;
use Nyx\Http\ErrorGuard;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Support\LoggerInterface;
use Nyx\Support\StreamLogger;
use Nyx\Support\SystemClock;

$root = dirname(__DIR__, 4);

$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    // Sans autochargeur, aucune classe n'existe encore : réponse JSON écrite à la main.
    error_log('vendor/autoload.php absent : lancer « composer install » à la racine du dépôt.');
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    header('Retry-After: 5');
    echo '{"error":{"code":"SERVICE_UNAVAILABLE","message":"Le service démarre. Réessayez dans quelques secondes."}}';
    exit;
}
require $autoload;

$logger = new StreamLogger(new SystemClock());
(new ErrorGuard($logger))->register();

// Les variables réelles du processus (env_file de Docker) priment sur le fichier .env.
$envFile = $root . '/.env';
$config = Config::fromEnvironment(getenv() + (is_file($envFile) ? (new DotEnvLoader())->load($envFile) : []));

$container = new Container();
$container->instance(Config::class, $config);
$container->instance(LoggerInterface::class, $logger);
(require dirname(__DIR__) . '/config/services.php')($container);

$kernel = $container->get(Kernel::class);

$request = Request::fromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate();
