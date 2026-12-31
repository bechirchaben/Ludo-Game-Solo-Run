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
 * 3. (échéance du minuteur : S3-04) ;
 * 4. la partie est en cours et la version attendue est la version courante ;
 * 5. le moteur de règles accepte l'action ;
 * 6. événements, état et version sont écrits ensemble ;
 * 7. après le COMMIT seulement, une partie finie est annoncée (GameFinished).
 *
 * Un refus lève une HttpException : la transaction est annulée, rien n'est écrit. Le journal
 * des refus est tenu par `RefusalLogMiddleware`, hors de cette transaction.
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
        private readonly ClockInterface $clock,
        private readonly EventDispatcherInterface $events,
    ) {
    }

    /** @throws HttpException si l'action est refusée */
    public function handle(int $gameId, int $userId, GameAction $action, int $expectedVersion, string $idempotencyKey): void
    {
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

            $transition = $this->play($state, $seat, $action);
            $now = $this->clock->now();
            $this->games->record($gameId, $transition, $idempotencyKey, $now);
            if ($transition->state->result !== null) {
                $this->transaction->afterCommit(fn (): object => $this->events->dispatch(new GameFinished($gameId, $now)));
            }
        });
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
