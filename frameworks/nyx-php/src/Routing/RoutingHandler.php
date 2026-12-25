<?php

declare(strict_types=1);

namespace Nyx\Routing;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;
use Nyx\Middleware\MiddlewareInterface;
use Nyx\Middleware\Pipeline;

/**
 * Étape « routage » du cycle de vie (nyx-php.md § 3.3, étape 6).
 *
 * Trouve la route, attache à la requête chaque paramètre converti (`itemId` => 42) et la
 * correspondance complète (`RouteMatch::ATTRIBUTE`), puis exécute les middlewares de la
 * route (étape 7 : groupes du plus large au plus proche, puis la route) avant le
 * gestionnaire suivant, `ControllerInvoker`.
 *
 * Les middlewares de route sont donnés par nom de classe : chacun est créé à la demande par
 * la fonction de résolution (le conteneur dans l'application, `new` par défaut), seulement
 * pour la route trouvée. Une classe inconnue ou qui n'est pas un middleware est une erreur
 * de câblage : `LogicException`, donc 500 journalisé.
 *
 * Un 404 ou un 405 est levé sous forme de HttpException : le noyau le met au format
 * d'erreur unique.
 */
final class RoutingHandler implements RequestHandlerInterface
{
    /** @var \Closure(class-string): object */
    private readonly \Closure $resolve;

    /** @param (\Closure(class-string): object)|null $resolve fabrique des middlewares de route */
    public function __construct(
        private readonly Router $router,
        private readonly RequestHandlerInterface $next,
        ?\Closure $resolve = null,
    ) {
        $this->resolve = $resolve ?? static fn (string $class): object => new $class();
    }

    public function handle(Request $request): Response
    {
        $match = $this->router->match($request->method, $request->path);

        $request = $request->withAttribute(RouteMatch::ATTRIBUTE, $match);
        foreach ($match->params as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        $middlewares = array_map(
            fn (string $class): MiddlewareInterface => $this->middleware($match->route, $class),
            $match->route->middlewares(),
        );

        return (new Pipeline($middlewares, $this->next))->handle($request);
    }

    private function middleware(Route $route, string $class): MiddlewareInterface
    {
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('Route %s : middleware inconnu « %s ».', $route->describe(), $class));
        }
        $middleware = ($this->resolve)($class);
        if (!$middleware instanceof MiddlewareInterface) {
            throw new \LogicException(sprintf('Route %s : %s n\'implémente pas %s.', $route->describe(), $class, MiddlewareInterface::class));
        }

        return $middleware;
    }
}
