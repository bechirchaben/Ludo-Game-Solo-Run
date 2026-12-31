<?php

declare(strict_types=1);

namespace Ludo\Tests\Support;

use Ludo\Game\GameRepositoryInterface;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Transition;

/**
 * Dépôt de parties qui laisse passer une autre requête juste avant la lecture de l'état :
 * il rejoue, à coup sûr, un entrelacement qui n'arrive que rarement en vrai.
 *
 * @pattern Decorator
 */
final class RacingGameRepository implements GameRepositoryInterface
{
    /** @param \Closure(): void $beforeState */
    public function __construct(private readonly GameRepositoryInterface $inner, private readonly \Closure $beforeState)
    {
    }

    public function state(int $gameId): ?GameState
    {
        ($this->beforeState)();

        return $this->inner->state($gameId);
    }

    public function decks(): array
    {
        return $this->inner->decks();
    }

    public function start(int $gameId, Transition $opening, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void
    {
        $this->inner->start($gameId, $opening, $deadline, $now);
    }

    public function record(int $gameId, Transition $transition, ?string $idempotencyKey, ?\DateTimeImmutable $deadline, \DateTimeImmutable $now): void
    {
        $this->inner->record($gameId, $transition, $idempotencyKey, $deadline, $now);
    }

    public function overdue(\DateTimeImmutable $now): array
    {
        return $this->inner->overdue($now);
    }

    public function seatOf(int $gameId, int $userId): ?int
    {
        return $this->inner->seatOf($gameId, $userId);
    }

    public function eventByKey(int $gameId, string $idempotencyKey): ?GameEvent
    {
        return $this->inner->eventByKey($gameId, $idempotencyKey);
    }

    public function history(int $gameId): array
    {
        return $this->inner->history($gameId);
    }

    public function result(int $gameId): ?array
    {
        return $this->inner->result($gameId);
    }

    public function statistics(int $gameId): array
    {
        return $this->inner->statistics($gameId);
    }

    public function recentEvents(int $gameId, int $limit): array
    {
        return $this->inner->recentEvents($gameId, $limit);
    }
}
