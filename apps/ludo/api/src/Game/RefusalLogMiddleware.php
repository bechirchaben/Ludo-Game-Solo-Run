<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Account\AuthenticatedUser;
use Nyx\Database\Connection;
use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;
use Nyx\Middleware\MiddlewareInterface;
use Nyx\Support\ClockInterface;
use Nyx\Support\LoggerInterface;

/**
 * Journalise dans `action_logs` chaque action de jeu refusée (403, 409, 422), pour repérer une
 * tentative de triche (risque R02, contrat-api.md § 5).
 *
 * Placé autour du contrôleur, il écrit **après** l'annulation de la transaction de l'action :
 * écrit à l'intérieur, le refus disparaîtrait avec elle. Le corps reçu n'est jamais copié.
 *
 * @pattern Chain of Responsibility
 */
final class RefusalLogMiddleware implements MiddlewareInterface
{
    private const LOGGED = [403, 409, 422];

    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        try {
            return $next->handle($request);
        } catch (HttpException $refusal) {
            if (in_array($refusal->status, self::LOGGED, true)) {
                $this->log($request, $refusal);
            }

            throw $refusal;
        }
    }

    private function log(Request $request, HttpException $refusal): void
    {
        try {
            $this->db->execute(
                'INSERT INTO action_logs (user_id, game_id, method, path, http_status, error_code, details, created_at)
                 VALUES (:user, :game, :method, :path, :status, :code, :details, :now)',
                [
                    'user' => AuthenticatedUser::of($request)->userId,
                    'game' => $request->attribute('gameId'),
                    'method' => $request->method,
                    'path' => $request->path,
                    'status' => $refusal->status,
                    'code' => $refusal->errorCode,
                    'details' => $refusal->details === [] ? null : $refusal->details,
                    'now' => $this->clock->now(),
                ],
            );
        } catch (\Throwable $error) {
            // Le joueur doit recevoir son refus, pas un 500 dû au journal.
            $this->logger->error('Refus non journalisé.', ['code' => $refusal->errorCode, 'exception' => $error]);
        }
    }
}
