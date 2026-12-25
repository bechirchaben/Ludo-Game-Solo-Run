<?php

declare(strict_types=1);

namespace Nyx\Routing;

/**
 * Résultat d'une recherche réussie : la route et ses paramètres déjà convertis.
 *
 * `RoutingHandler` l'attache à la requête sous l'attribut `ATTRIBUTE`. Les middlewares de
 * route (S1-05) y liront leur liste et la limite de débit ; `ControllerInvoker` y lit le
 * contrôleur à appeler.
 */
final class RouteMatch
{
    /** Nom de l'attribut de requête. Il commence par « _ », ce qu'un nom de paramètre ne peut pas faire. */
    public const ATTRIBUTE = '_route';

    /** @param array<string, int|string> $params */
    public function __construct(
        public readonly Route $route,
        public readonly array $params,
    ) {
    }
}
