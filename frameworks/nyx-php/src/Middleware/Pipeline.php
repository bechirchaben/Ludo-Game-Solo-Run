<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Chaîne de middlewares terminée par un gestionnaire (le routeur, le contrôleur).
 *
 * L'ordre de la liste est l'ordre d'exécution à l'aller ; les réponses remontent dans l'ordre
 * inverse. Chaque middleware reçoit comme suite une **copie** du pipeline avancée d'un cran :
 * le pipeline lui-même ne change jamais, il sert pour toutes les requêtes.
 *
 * @pattern Chain of Responsibility
 */
final class Pipeline implements RequestHandlerInterface
{
    /** @var list<MiddlewareInterface> */
    private readonly array $middlewares;

    /** Rang du prochain middleware à exécuter (propre à chaque copie). */
    private int $position = 0;

    /** @param list<MiddlewareInterface> $middlewares */
    public function __construct(array $middlewares, private readonly RequestHandlerInterface $last)
    {
        foreach ($middlewares as $index => $middleware) {
            if (!$middleware instanceof MiddlewareInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'Pipeline : l\'élément %s n\'implémente pas %s (%s reçu).',
                    $index,
                    MiddlewareInterface::class,
                    get_debug_type($middleware),
                ));
            }
        }
        $this->middlewares = array_values($middlewares);
    }

    public function handle(Request $request): Response
    {
        $middleware = $this->middlewares[$this->position] ?? null;
        if ($middleware === null) {
            return $this->last->handle($request);
        }

        $next = clone $this;
        $next->position++;

        return $middleware->process($request, $next);
    }
}
