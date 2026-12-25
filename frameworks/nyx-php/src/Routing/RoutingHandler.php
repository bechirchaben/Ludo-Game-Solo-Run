<?php

declare(strict_types=1);

namespace Nyx\Routing;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Étape « routage » du cycle de vie (nyx-php.md § 3.3, étape 6).
 *
 * Trouve la route, attache à la requête chaque paramètre converti (`itemId` => 42) et la
 * correspondance complète (`RouteMatch::ATTRIBUTE`), puis passe la main au gestionnaire
 * suivant : `ControllerInvoker`, et en S1-05 la file des middlewares de la route avant lui.
 *
 * Un 404 ou un 405 est levé sous forme de HttpException : le noyau le met au format
 * d'erreur unique.
 */
final class RoutingHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly Router $router,
        private readonly RequestHandlerInterface $next,
    ) {
    }

    public function handle(Request $request): Response
    {
        $match = $this->router->match($request->method, $request->path);

        $request = $request->withAttribute(RouteMatch::ATTRIBUTE, $match);
        foreach ($match->params as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        return $this->next->handle($request);
    }
}
