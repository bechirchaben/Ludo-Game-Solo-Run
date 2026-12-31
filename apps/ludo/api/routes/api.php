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
 *   limite générale (RATE_LIMIT_PER_MINUTE), comptée par compte, ou par IP sans jeton ;
 *   rejoindre une salle a aussi son compteur, par compte (RATE_LIMIT_JOIN_PER_MINUTE), contre
 *   les essais de codes d'invitation au hasard, et écrire dans la discussion le sien
 *   (CHAT_RATE_LIMIT_PER_MINUTE), contre les messages en rafale ;
 * - ApiKeyMiddleware (🛡) remplace AuthMiddleware sur les routes d'administration ; le débit y
 *   est compté avant, par IP, pour que les essais de clés soient limités eux aussi ;
 * - ETagMiddleware en dernier, au plus près du contrôleur : 304 si la réponse n'a pas changé.
 */

use Ludo\Account\AuthController;
use Ludo\Account\ProfileController;
use Ludo\Admin\AdminController;
use Ludo\Chat\ChatController;
use Ludo\Game\ActionController;
use Ludo\Game\RefusalLogMiddleware;
use Ludo\Game\ReplayController;
use Ludo\Health\HealthController;
use Ludo\Lobby\LobbyController;
use Ludo\Lobby\RematchController;
use Ludo\Lobby\RoomController;
use Ludo\Results\ResultsController;
use Nyx\Config\Config;
use Nyx\Middleware\ApiKeyMiddleware;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Middleware\ETagMiddleware;
use Nyx\Middleware\RateLimitMiddleware;
use Nyx\Routing\Router;

return static function (Router $router, Config $config): void {
    $authLimit = $config->int('RATE_LIMIT_AUTH_PER_MINUTE', 10);
    $joinLimit = $config->int('RATE_LIMIT_JOIN_PER_MINUTE', 10);
    $chatLimit = $config->int('CHAT_RATE_LIMIT_PER_MINUTE', 10);

    $router->group('/api', [], static function (Router $r) use ($authLimit, $joinLimit, $chatLimit): void {
        $r->get('/health', [HealthController::class, 'show']);

        // Comptes (S2-02) : opérations 1 à 3.
        $r->post('/auth/register', [AuthController::class, 'register'])->middleware(RateLimitMiddleware::class)->rateLimit($authLimit);
        $r->post('/auth/login', [AuthController::class, 'login'])->middleware(RateLimitMiddleware::class)->rateLimit($authLimit);
        $r->post('/auth/logout', [AuthController::class, 'logout'])->middleware(AuthMiddleware::class);

        // Profil (S2-03) : opérations 4, 5 et 12, sous la limite générale (RATE_LIMIT_PER_MINUTE).
        $r->get('/me', [ProfileController::class, 'show'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->patch('/me', [ProfileController::class, 'update'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/avatars', [ProfileController::class, 'avatars'])->middleware(RateLimitMiddleware::class);

        // Salon (S2-04) : opérations 13 à 15 ; le salon est interrogé toutes les 3 s (ETag).
        $r->get('/games', [LobbyController::class, 'index'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class, ETagMiddleware::class);
        $r->post('/games', [LobbyController::class, 'create'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->post('/games/join', [LobbyController::class, 'join'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class)->rateLimit($joinLimit);

        // Salle d'attente (S2-05) : opérations 16 à 18, et l'état versionné, interrogé toutes les 2 s.
        $r->post('/games/{gameId:int}/ready', [RoomController::class, 'ready'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->post('/games/{gameId:int}/leave', [RoomController::class, 'leave'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->post('/games/{gameId:int}/start', [RoomController::class, 'start'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/games/{gameId:int}/state', [RoomController::class, 'state'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);

        // Partie (S2-08) : opération 20, seul point d'entrée des actions ; chaque refus est journalisé.
        $r->post('/games/{gameId:int}/actions', [ActionController::class, 'submit'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class, RefusalLogMiddleware::class);

        // Discussion (S3-05) : opérations 21 à 23 ; interrogée toutes les 3 s (ETag), à part de l'état.
        $r->get('/games/{gameId:int}/messages', [ChatController::class, 'index'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class, ETagMiddleware::class);
        $r->post('/games/{gameId:int}/messages', [ChatController::class, 'post'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class)->rateLimit($chatLimit);
        $r->post('/messages/{messageId:int}/reports', [ChatController::class, 'report'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);

        // Après-partie (S3-06, S3-07) : opérations 8 à 10 et 24 à 26 ; les invitations sont interrogées toutes les 10 s (ETag).
        $r->get('/me/games', [ResultsController::class, 'history'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/leaderboard', [ResultsController::class, 'leaderboard'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/games/{gameId:int}/replay', [ReplayController::class, 'show'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->post('/games/{gameId:int}/rematch', [RematchController::class, 'propose'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);
        $r->get('/me/invitations', [RematchController::class, 'index'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class, ETagMiddleware::class);
        $r->patch('/invitations/{invitationId:int}', [RematchController::class, 'answer'])->middleware(AuthMiddleware::class, RateLimitMiddleware::class);

        // Administration (S2-12) : opérations 27 à 30, réservées à n8n (X-Admin-Key).
        $r->group('/admin', [RateLimitMiddleware::class, ApiKeyMiddleware::class], static function (Router $admin): void {
            $admin->get('/reports', [AdminController::class, 'reports']);
            $admin->post('/messages/{messageId:int}/hide', [AdminController::class, 'hide']);
            $admin->post('/messages/{messageId:int}/restore', [AdminController::class, 'restore']);
            $admin->get('/stats', [AdminController::class, 'stats']);
        });
    });
};
