<?php

declare(strict_types=1);

namespace Nyx\Routing;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Dernier maillon : appelle le contrôleur de la route trouvée par `RoutingHandler`.
 *
 * - Une fonction anonyme est appelée telle quelle avec la requête.
 * - Pour [Classe::class, 'méthode'], l'objet est demandé à la fonction de résolution, puis
 *   sa méthode est appelée avec la requête.
 *
 * La fonction de résolution sera le conteneur d'injection en S1-04
 * (`fn (string $class) => $container->get($class)`). Par défaut, l'objet est créé par `new`,
 * ce qui suffit pour un contrôleur sans dépendance.
 *
 * Une erreur de câblage (méthode absente, objet d'une autre classe, valeur renvoyée qui n'est
 * pas une Response) est une erreur du code : `LogicException`, donc 500 journalisé.
 */
final class ControllerInvoker implements RequestHandlerInterface
{
    /** @var \Closure(class-string): object */
    private readonly \Closure $resolve;

    /** @param (\Closure(class-string): object)|null $resolve */
    public function __construct(?\Closure $resolve = null)
    {
        $this->resolve = $resolve ?? static fn (string $class): object => new $class();
    }

    public function handle(Request $request): Response
    {
        $match = $request->attribute(RouteMatch::ATTRIBUTE);
        if (!$match instanceof RouteMatch) {
            throw new \LogicException('ControllerInvoker attend une requête passée par RoutingHandler (attribut « ' . RouteMatch::ATTRIBUTE . ' » absent).');
        }

        $route = $match->route;
        $handler = $route->handler();

        if ($handler instanceof \Closure) {
            $response = $handler($request);
        } else {
            [$class, $method] = $handler;
            $controller = ($this->resolve)($class);
            if (!$controller instanceof $class) {
                throw new \LogicException(sprintf('Route %s : la résolution de %s a donné un objet %s.', $route->describe(), $class, $controller::class));
            }
            if (!method_exists($controller, $method)) {
                throw new \LogicException(sprintf('Route %s : la méthode %s n\'existe pas.', $route->describe(), $route->describeHandler()));
            }
            $response = $controller->{$method}($request);
        }

        if (!$response instanceof Response) {
            throw new \LogicException(sprintf(
                'Route %s : le contrôleur %s doit renvoyer une Response, %s reçu.',
                $route->describe(),
                $route->describeHandler(),
                get_debug_type($response),
            ));
        }

        return $response;
    }
}
