<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Lobby\GameRoomRepositoryInterface;
use Ludo\Lobby\RoomTransaction;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameState;
use Ludo\Rules\IllegalActionException;
use Ludo\Rules\Transition;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Http\HttpException;
use Nyx\Support\ClockInterface;

/**
 * Seul point d'entrée des actions d'une partie lancée (concurrence.md § 2). Dans une même
 * transaction, sous le verrou de la partie :
 *
 * 1. le joueur est membre ;
 * 2. clé d'idempotence déjà vue : rien à refaire, ou 422 si l'intention est différente ;
 * 3. (échéance dépassée : l'action automatique a déjà été jouée, voir expire()) ;
 * 4. la partie est en cours et la version attendue est la version courante ;
 * 5. le moteur de règles accepte l'action ;
 * 6. événements, état et version sont écrits ensemble ;
 * 7. après le COMMIT seulement, une partie finie est annoncée (GameFinished).
 *
 * Un refus lève une HttpException : la transaction est annulée, rien n'est écrit. Le journal
 * des refus est tenu par `RefusalLogMiddleware`, hors de cette transaction.
 *
 * L'action automatique a sa propre transaction, avant celle du joueur : dans la même, le refus
 * qui suit (version périmée) l'annulerait.
 *
 * @phpstan-import-type LockedRoom from GameRoomRepositoryInterface
 */
final class GameCommandHandler
{
    /** Statut HTTP des refus du moteur (contrat-api.md § 5) ; 409 pour les autres. */
    private const STATUS_OF = ['NOT_YOUR_TURN' => 403, 'PLAYER_NOT_ACTIVE' => 403, 'ILLEGAL_MOVE' => 422, 'ABILITY_ALREADY_USED' => 422, 'CARD_ALREADY_PLAYED' => 422, 'CARD_NOT_IN_HAND' => 422, 'INVALID_TARGET' => 422];

    public function __construct(
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly GameRepositoryInterface $games,
        private readonly GameEngine $engine,
        private readonly RoomTransaction $transaction,
        private readonly TurnTimer $timer,
        private readonly ClockInterface $clock,
        private readonly EventDispatcherInterface $events,
    ) {
    }

    /** @throws HttpException si l'action est refusée */
    public function handle(int $gameId, int $userId, GameAction $action, int $expectedVersion, string $idempotencyKey): void
    {
        $this->expireIfDue($gameId, $userId);
        $this->transaction->run(function () use ($gameId, $userId, $action, $expectedVersion, $idempotencyKey): void {
            $room = $this->rooms->lockById($gameId) ?? throw HttpException::notFound('GAME_NOT_FOUND', 'Cette partie n\'existe pas.');
            $seat = $this->games->seatOf($gameId, $userId) ?? throw HttpException::forbidden('NOT_A_MEMBER', 'Vous n\'êtes pas dans cette partie.');

            // Avant la version : la copie d'un double clic porte l'ancienne version (§ 2.3).
            $known = $this->games->eventByKey($gameId, $idempotencyKey);
            if ($known !== null) {
                if ($known->seat !== $seat || !$action->produced($known)) {
                    throw HttpException::unprocessable('IDEMPOTENCY_KEY_REUSED', 'Cette clé d\'idempotence a déjà servi pour une autre action.');
                }

                return;
            }
            // Seule une partie en cours a un état : il est créé au lancement et supprimé à la fin.
            $state = $this->games->state($gameId) ?? throw HttpException::conflict('GAME_NOT_IN_PROGRESS', 'Cette partie n\'est pas en cours.');
            if ($room['version'] !== $expectedVersion) {
                throw HttpException::conflict('STALE_VERSION', 'L\'état de la partie a changé.', ['expectedVersion' => $expectedVersion, 'currentVersion' => $room['version']]);
            }

            $this->record($room, $this->play($state, $seat, $action), $idempotencyKey);
        });
    }

    /**
     * Abandon (règles § 9.2, transition T19) : toujours accepté, sans contrôle de version
     * (concurrence.md, C7). Sans effet si le joueur est déjà parti ou si la partie est finie.
     */
    public function abandon(int $gameId, int $userId): void
    {
        $this->expireIfDue($gameId, $userId);
        $this->transaction->run(function () use ($gameId, $userId): void {
            $room = $this->rooms->lockById($gameId);
            $state = $this->games->state($gameId);
            $seat = $this->games->seatOf($gameId, $userId);
            if ($room === null || $state === null || $seat === null || $state->players[$seat]['status'] !== 'active') {
                return;
            }
            $this->record($room, $this->engine->abandon($state, $seat), null);
        });
    }

    /**
     * Joue l'action automatique si l'échéance est dépassée ; faux s'il n'y avait rien à faire.
     *
     * L'échéance est relue **sous le verrou** : si plusieurs demandes arrivent ensemble, la
     * première joue et repousse l'échéance, les suivantes ne font rien (concurrence.md § 2.4).
     */
    public function expire(int $gameId): bool
    {
        return $this->transaction->run(function () use ($gameId): bool {
            $room = $this->rooms->lockById($gameId);
            if ($room === null || !$this->timer->isDue($room['turnDeadline'])) {
                return false;
            }
            $state = $this->games->state($gameId) ?? throw new \LogicException('Partie avec une échéance, mais sans état.');
            $this->record($room, $this->engine->timeout($state), null);

            return true;
        });
    }

    /** Premier contrôle, sans verrou : presque toujours, il n'y a rien à faire. */
    private function expireIfDue(int $gameId, int $userId): void
    {
        if ($this->timer->isDue($this->rooms->versionFor($gameId, $userId)['turnDeadline'] ?? null)) {
            $this->expire($gameId);
        }
    }

    /** @param LockedRoom $room partie verrouillée */
    private function record(array $room, Transition $transition, ?string $idempotencyKey): void
    {
        $now = $this->clock->now();
        $this->games->record($room['id'], $transition, $idempotencyKey, $this->timer->next($transition, $room['turnDeadline']), $now);
        if ($transition->state->result !== null) {
            $this->transaction->afterCommit(fn (): object => $this->events->dispatch(new GameFinished($room['id'], $now)));
        }
    }

    private function play(GameState $state, int $seat, GameAction $action): Transition
    {
        try {
            return $action->play($this->engine, $state, $seat);
        } catch (IllegalActionException $refusal) {
            throw new HttpException(self::STATUS_OF[$refusal->errorCode] ?? 409, $refusal->errorCode, $refusal->getMessage(), match ($refusal->errorCode) {
                'NOT_YOUR_TURN' => ['currentSeat' => $state->turn['seat']],
                'ILLEGAL_MOVE' => ['character' => $action->character],
                'CARD_NOT_IN_HAND' => ['card' => $action->card],
                'INVALID_TARGET' => $action->card === null
                    ? ['character' => $action->character, 'targetSeat' => $action->targetSeat, 'targetCharacter' => $action->targetCharacter]
                    : ['card' => $action->card, 'square' => $action->square, 'targetSeat' => $action->targetSeat, 'targetCharacter' => $action->targetCharacter],
                default => [],
            }, previous: $refusal);
        }
    }
}
