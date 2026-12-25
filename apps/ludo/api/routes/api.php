<?php

declare(strict_types=1);

/**
 * Routes de l'API (contrat : docs/api/openapi.yaml).
 *
 * Une seule liste, lue dans l'ordre : la première route qui convient gagne. Les paramètres
 * sont toujours typés ({gameId:int}…). Les routes du jeu s'ajouteront ticket par ticket ;
 * les middlewares (authentification, débit, ETag) arrivent en S1-05.
 */

use Ludo\Health\HealthController;
use Nyx\Routing\Router;

return static function (Router $router): void {
    $router->group('/api', [], static function (Router $r): void {
        $r->get('/health', [HealthController::class, 'show']);
    });
};
