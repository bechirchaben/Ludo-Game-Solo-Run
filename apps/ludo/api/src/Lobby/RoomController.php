<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Ludo\Account\AuthenticatedUser;
use Ludo\Game\GameCommandHandler;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Game\GameViewBuilder;
use Ludo\Game\InitialDealer;
use Ludo\Game\TurnTimer;
use Ludo\Rules\GameEngine;
use Nyx\Http\EmptyResponse;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Validator;

/**
 * Salle d'attente (S2-05, US-07 et US-08) : opérations setReady, leaveGame, startGame et
 * getGameState du contrat (transitions P3 à P5).
 *
 * Chaque écriture verrouille la partie, revérifie ses gardes sous ce verrou, puis augmente la
 * version de 1. Une demande qui ne change rien (déjà prêt, déjà parti) ne crée pas de version.
 *
 * **Statut toujours recalculé** : la salle est `ready` si et seulement si 3 ou 4 joueurs sont
 * tous prêts, quelle que soit la dernière transition (arrivée, départ, prêt).
 *
 * @phpstan-import-type LockedRoom from GameRoomRepositoryInterface
 */
final class RoomController
{
    private const MIN_PLAYERS = 3;

    private const OPEN = ['waiting', 'ready'];

    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly Validator $validator,
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly InvitationRepositoryInterface $invitations,
        private readonly GameRepositoryInterface $games,
        private readonly GameViewBuilder $views,
        private readonly InitialDealer $dealer,
        private readonly GameEngine $engine,
        private readonly GameCommandHandler $commands,
        private readonly TurnTimer $timer,
        private readonly RoomTransaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** POST /api/games/{gameId}/ready → 200 GameView. Idempotent : on fixe une valeur. */
    public function ready(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::gameId($request);
        $isReady = $this->validator->validate($request->body(), ['isReady' => ['required', 'boolean']])['isReady'] === true;

        $this->transaction->run(function () use ($gameId, $userId, $isReady): void {
            $room = $this->lockForMember($gameId, $userId);
            $this->refuseIfStarted($room);
            if ($this->rooms->setReady($gameId, $userId, $isReady)) {
                $this->saveRoom($gameId, $room['hostUserId']);
            }
        });

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, self::NO_STORE);
    }

    /**
     * POST /api/games/{gameId}/leave → 204. Quitter une salle que l'on a déjà quittée ne
     * change rien.
     *
     * Partie lancée : c'est un abandon (règles § 9.2, US-14), joué par le moteur.
     */
    public function leave(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::gameId($request);

        $this->transaction->run(function () use ($gameId, $userId): void {
            $room = $this->lock($gameId);
            if (!$this->rooms->isActiveMember($gameId, $userId) || in_array($room['status'], ['finished', 'cancelled'], true)) {
                return;
            }
            if ($room['status'] === 'in_progress') {
                // Transaction imbriquée, sous le verrou déjà pris : la partie n'a pas pu être lancée entre-temps.
                $this->commands->abandon($gameId, $userId);

                return;
            }
            $this->rooms->removePlayer($gameId, $userId);
            $earliest = $this->rooms->earliestMember($gameId);
            if ($earliest === null) {
                $this->rooms->cancel($gameId, $this->clock->now());
                $this->invitations->expire($gameId);

                return;
            }
            $this->saveRoom($gameId, $room['hostUserId'] === $userId ? $earliest : $room['hostUserId']);
        });

        return EmptyResponse::noContent();
    }

    /**
     * POST /api/games/{gameId}/start → 200 GameView, partie `in_progress`.
     *
     * Le nombre de joueurs prêts est recompté sous le verrou : le bouton désactivé du client
     * n'est qu'une aide, une requête forcée est refusée ici (X13, X14).
     */
    public function start(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::gameId($request);

        $this->transaction->run(function () use ($gameId, $userId): void {
            $room = $this->lockForMember($gameId, $userId);
            $this->refuseIfStarted($room);
            if ($room['hostUserId'] !== $userId) {
                throw HttpException::forbidden('NOT_HOST', 'Seul l\'hôte peut lancer la partie.');
            }
            $seats = array_column($this->rooms->members($gameId), 'seat');
            if ($seats === [] || $this->openStatus($gameId) !== 'ready') {
                throw HttpException::conflict('NOT_ENOUGH_PLAYERS', 'Il faut 3 ou 4 joueurs, tous prêts, pour lancer la partie.');
            }
            $deal = $this->dealer->deal($this->games->decks(), $seats, $this->dealer->drawFirstSeat($seats));
            $opening = $this->engine->start($deal);
            $this->games->start($gameId, $opening, $this->timer->next($opening, null), $this->clock->now());
            $this->invitations->expire($gameId);
        });

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, self::NO_STORE);
    }

    /**
     * GET /api/games/{gameId}/state?since=V → 304 si V est la version courante, sinon 200.
     *
     * L'appartenance est vérifiée avant le 304 (synchronisation.md § 4) : un autre joueur ne
     * peut pas savoir quand la partie bouge.
     *
     * Échéance du minuteur dépassée : l'action automatique est jouée d'abord (§ 6), et la version
     * relue, que ce soit cette requête ou une autre qui l'ait jouée.
     */
    public function state(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::gameId($request);
        $since = $this->validator->validate($request->queryParams(), ['since' => ['integer_between:0,2147483647']])['since'] ?? null;

        $current = $this->currentFor($gameId, $userId);
        if ($this->timer->isDue($current['turnDeadline'])) {
            $this->commands->expire($gameId);
            $current = $this->currentFor($gameId, $userId);
        }
        if (is_numeric($since) && (int) $since === $current['version']) {
            return EmptyResponse::notModified(self::NO_STORE);
        }

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, self::NO_STORE);
    }

    /** @return array{version: int, isMember: bool, turnDeadline: \DateTimeImmutable|null} */
    private function currentFor(int $gameId, int $userId): array
    {
        $current = $this->rooms->versionFor($gameId, $userId) ?? throw self::notFound();

        return $current['isMember'] ? $current : throw self::notAMember();
    }

    /** @return LockedRoom */
    private function lock(int $gameId): array
    {
        return $this->rooms->lockById($gameId) ?? throw self::notFound();
    }

    /** @return LockedRoom */
    private function lockForMember(int $gameId, int $userId): array
    {
        $room = $this->lock($gameId);
        if (!$this->rooms->isActiveMember($gameId, $userId)) {
            throw self::notAMember();
        }
        if (in_array($room['status'], ['finished', 'cancelled'], true)) {
            throw self::notFound();
        }

        return $room;
    }

    /** @param LockedRoom $room */
    private function refuseIfStarted(array $room): void
    {
        if (!in_array($room['status'], self::OPEN, true)) {
            throw HttpException::conflict('GAME_ALREADY_STARTED', 'Cette partie a déjà commencé.');
        }
    }

    private function saveRoom(int $gameId, int $hostUserId): void
    {
        $this->rooms->saveRoom($gameId, $this->openStatus($gameId), $hostUserId, $this->clock->now());
    }

    /** `ready` si 3 ou 4 joueurs sont tous prêts, sinon `waiting` (4 places au plus). */
    private function openStatus(int $gameId): string
    {
        $ready = array_column($this->rooms->members($gameId), 'isReady');

        return count($ready) >= self::MIN_PLAYERS && !in_array(false, $ready, true) ? 'ready' : 'waiting';
    }

    private static function gameId(Request $request): int
    {
        $id = $request->attribute('gameId');

        return is_int($id) ? $id : throw new \LogicException('La route doit déclarer {gameId:int}.');
    }

    private static function notFound(): HttpException
    {
        return HttpException::notFound('GAME_NOT_FOUND', 'Cette partie n\'existe pas ou n\'est plus ouverte.');
    }

    private static function notAMember(): HttpException
    {
        return HttpException::forbidden('NOT_A_MEMBER', 'Vous n\'êtes pas dans cette partie.');
    }
}
