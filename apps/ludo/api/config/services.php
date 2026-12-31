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

use Ludo\Account\AccountRepositoryInterface;
use Ludo\Account\DatabaseAccountRepository;
use Ludo\Account\DatabaseSessionTokens;
use Ludo\Account\SessionTokensInterface;
use Ludo\Admin\DatabaseModerationRepository;
use Ludo\Admin\ModerationRepositoryInterface;
use Ludo\Chat\DatabaseMessageRepository;
use Ludo\Chat\MessageRepositoryInterface;
use Ludo\Game\DatabaseGameRepository;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Health\DatabaseProbeInterface;
use Ludo\Health\ConnectionDatabaseProbe;
use Ludo\Lobby\DatabaseGameRoomRepository;
use Ludo\Lobby\DatabaseInvitationRepository;
use Ludo\Lobby\GameRoomRepositoryInterface;
use Ludo\Lobby\InvitationRepositoryInterface;
use Ludo\Lobby\InviteCodeGeneratorInterface;
use Ludo\Lobby\RandomInviteCodeGenerator;
use Ludo\Results\DatabaseResultsRepository;
use Ludo\Results\ResultsRepositoryInterface;
use Ludo\Webhook\DatabaseWebhookLog;
use Ludo\Webhook\WebhookListener;
use Ludo\Webhook\WebhookLogInterface;
use Ludo\Webhook\WebhookSender;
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
use Nyx\Middleware\ApiKeyMiddleware;
use Nyx\Middleware\CorsMiddleware;
use Nyx\Middleware\ErrorHandlerMiddleware;
use Nyx\Middleware\JsonBodyMiddleware;
use Nyx\Middleware\Pipeline;
use Nyx\Middleware\RateLimiterInterface;
use Nyx\Middleware\RateLimitMiddleware;
use Nyx\Middleware\SlidingWindowRateLimiter;
use Nyx\Middleware\TokenVerifierInterface;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\ClockInterface;
use Nyx\Support\CurlHttpClient;
use Nyx\Support\HmacSigner;
use Nyx\Support\HttpClientInterface;
use Nyx\Support\LoggerInterface;
use Nyx\Support\SystemClock;
use Nyx\Validation\RuleFactory;
use Random\Engine\Secure;
use Random\Randomizer;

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

    // Comptes et sessions (S2-02, ADR 003). Une seule instance sert de vérificateur de jetons
    // à AuthMiddleware et de gestionnaire de sessions au contrôleur des comptes.
    $container->bind(AccountRepositoryInterface::class, DatabaseAccountRepository::class);
    $container->singleton(SessionTokensInterface::class, static fn (ContainerInterface $c): DatabaseSessionTokens => new DatabaseSessionTokens(
        $c->get(Connection::class),
        $c->get(ClockInterface::class),
        $c->get(Config::class)->int('AUTH_TOKEN_TTL', 7200),
        $c->get(Config::class)->int('AUTH_TOKEN_MAX_AGE', 86400),
    ));
    $container->singleton(TokenVerifierInterface::class, static fn (ContainerInterface $c): object => $c->get(SessionTokensInterface::class));

    // Salon et salles (S2-04) : codes d'invitation tirés avec random_int.
    $container->bind(GameRoomRepositoryInterface::class, DatabaseGameRoomRepository::class);
    $container->bind(InviteCodeGeneratorInterface::class, RandomInviteCodeGenerator::class);
    $container->bind(GameRepositoryInterface::class, DatabaseGameRepository::class);
    // Après-partie (S3-06) : invitations à une revanche, historique et classement général.
    $container->bind(InvitationRepositoryInterface::class, DatabaseInvitationRepository::class);
    $container->bind(ResultsRepositoryInterface::class, DatabaseResultsRepository::class);
    // Tirages du jeu (S2-05) : le moteur par défaut est cryptographiquement sûr, comme random_int.
    $container->singleton(Randomizer::class, static fn (): Randomizer => new Randomizer(new Secure()));

    // Limitation du débit (contrat d'API § 8) : compteurs en base, empreintes HMAC (APP_SECRET).
    $container->singleton(RateLimiterInterface::class, static fn (ContainerInterface $c): SlidingWindowRateLimiter => new SlidingWindowRateLimiter(
        $c->get(Connection::class),
        $c->get(ClockInterface::class),
        $c->get(Config::class)->string('APP_SECRET'),
    ));
    $container->singleton(RateLimitMiddleware::class, static fn (ContainerInterface $c): RateLimitMiddleware => new RateLimitMiddleware(
        $c->get(RateLimiterInterface::class),
        max(1, $c->get(Config::class)->int('RATE_LIMIT_PER_MINUTE', 120)),
    ));

    // Règles de validation partagées : celles que l'application enregistre (register()) servent partout.
    $container->singleton(RuleFactory::class);

    // Routes d'administration (S2-12) : clé dédiée à n8n. Absente ou trop courte, elle fait
    // échouer ces routes seulement (500), jamais les ouvrir.
    $container->singleton(ApiKeyMiddleware::class, static fn (ContainerInterface $c): ApiKeyMiddleware => new ApiKeyMiddleware(
        'X-Admin-Key',
        $c->get(Config::class)->string('ADMIN_API_KEY'),
    ));
    $container->bind(ModerationRepositoryInterface::class, DatabaseModerationRepository::class);
    $container->bind(MessageRepositoryInterface::class, DatabaseMessageRepository::class);

    // Webhooks signés vers n8n (S2-12).
    $container->singleton(HttpClientInterface::class, CurlHttpClient::class);
    $container->bind(WebhookLogInterface::class, DatabaseWebhookLog::class);
    $container->singleton(WebhookSender::class, static fn (ContainerInterface $c): WebhookSender => new WebhookSender(
        $c->get(HttpClientInterface::class),
        new HmacSigner($c->get(Config::class)->string('WEBHOOK_SECRET'), $c->get(ClockInterface::class)),
        $c->get(WebhookLogInterface::class),
        $c->get(ClockInterface::class),
        $c->get(Config::class)->string('WEBHOOK_URL'),
    ));

    // Les webhooks partent après la réponse (DeferredTaskQueue). L'écouteur n'est créé qu'à ce
    // moment : une configuration incomplète est journalisée, elle ne gêne jamais le joueur.
    $container->singleton(EventDispatcherInterface::class, static function (ContainerInterface $c): EventDispatcher {
        $dispatcher = new EventDispatcher(static fn (string $class): object => $c->get($class));
        foreach (WebhookListener::EVENTS as $type) {
            $dispatcher->listen($type, static fn (object $event) => $c->get(DeferredTaskQueue::class)->defer(
                static fn () => $c->get(WebhookListener::class)($event),
            ));
        }

        return $dispatcher;
    });

    // Les routes lisent la configuration (limites de débit propres à une route).
    $container->singleton(Router::class, static function (ContainerInterface $c): Router {
        $router = new Router();
        (require dirname(__DIR__) . '/routes/api.php')($router, $c->get(Config::class));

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
