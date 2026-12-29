<?php

declare(strict_types=1);

/**
 * Routes de l'API (contrat : docs/api/openapi.yaml).
 *
 * Une seule liste, lue dans l'ordre : la première route qui convient gagne. Les paramètres
 * sont toujours typés ({gameId:int}…). Les routes du jeu s'ajoutent ticket par ticket.
 *
 * Middlewares de route, dans l'ordre où ils s'exécutent :
 * - AuthMiddleware (🔑) d'abord, pour que le débit soit compté par compte et non par IP ;
 * - RateLimitMiddleware : l'inscription et la connexion ont leur propre compteur, par IP
 *   (RATE_LIMIT_AUTH_PER_MINUTE, contre la force brute) ; les autres routes partagent la
 *   limite générale (RATE_LIMIT_PER_MINUTE), comptée par compte, ou par IP sans jeton.
 */

use Ludo\Account\AuthController;
use Ludo\Account\ProfileController;
use Ludo\Health\HealthController;
use Nyx\Config\Config;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Middleware\RateLimitMiddleware;
use Nyx\Routing\Router;

return static function (Router $router, Config $config): void {
    $authLimit = $config->int('RATE_LIMIT_AUTH_PER_MINUTE', 10);

    $router->group('/api', [], static function (Router $r) use ($authLimit): void {
        $r->get('/health', [HealthController::class, 'show']);

        // Comptes (S2-02) : opérations 1 à 3.
        $r->post('/auth/register', [AuthController::class, 'register'])->middleware(RateLimitMiddleware::class)->rateLimit($authLimit);
        $r->post('/auth/login', [AuthController::class, 'login'])->middleware(RateLimitMiddleware::class)->rateLimit($authLimit);
        $r->post('/auth/logout', [AuthController::class, 'logout'])->middleware(AuthMiddleware::class);

        // Profil (S2-03) : opérations 4, 5 et 12, sous la limite générale (RATE_LIMIT_PER_MINUTE).
        $r->get('/me', [ProfileController::class, 'show'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->patch('/me', [ProfileController::class, 'update'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/avatars', [ProfileController::class, 'avatars'])->middleware(RateLimitMiddleware::class);
    });
};
