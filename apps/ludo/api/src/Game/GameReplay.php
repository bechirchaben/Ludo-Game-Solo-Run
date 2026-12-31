<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameReducer;
use Ludo\Rules\GameState;

/**
 * Rejeu d'une partie terminée (S3-07, US-18, ADR 006) : chaque étape est l'état obtenu en
 * appliquant les événements de `moves`, tirages enregistrés compris. Rien n'est tiré au sort.
 *
 * L'historique entier est rejoué à chaque lecture, même pour une page du milieu : c'est ce qui
 * permet de comparer l'état final obtenu au classement enregistré (risque R07). Quelques
 * centaines d'événements au plus : le calcul est négligeable devant la requête SQL.
 *
 * @phpstan-import-type PublicEvent from GameRepositoryInterface
 * @phpstan-type Step array{seq: int, round: int, seat: int|null, type: string, isAutomatic: bool, params: object, board: array<string, mixed>, cardCounts: object, turn: array<string, mixed>}
 */
final class GameReplay
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly GameReducer $reducer,
        private readonly BoardProjection $boards,
    ) {
    }

    /**
     * @return array{totalSteps: int, finishedAt: \DateTimeImmutable, steps: list<Step>}|null
     *         null si l'historique ne redonne pas la partie enregistrée : mieux vaut aucun rejeu
     *         qu'un rejeu faux
     */
    public function steps(int $gameId, int $fromSeq, int $limit): ?array
    {
        $result = $this->games->result($gameId);
        $history = $this->games->history($gameId);
        $steps = [];
        $state = null;
        try {
            foreach ($history as $index => $event) {
                $state = $this->reducer->apply($state, $event);
                $seq = $index + 1;
                if ($seq >= $fromSeq && $seq < $fromSeq + $limit) {
                    $steps[] = $this->step($seq, $event, $state);
                }
            }
        } catch (\LogicException | \UnexpectedValueException) {
            return null;
        }
        if ($result === null || $state === null || $state->result === null || $state->result['ranking'] !== $result['ranking']) {
            return null;
        }

        return ['totalSteps' => count($history), 'finishedAt' => $result['finishedAt'], 'steps' => $steps];
    }

    /**
     * L'événement tel que le journal le montre, puis l'état public juste après lui.
     *
     * @return Step
     */
    private function step(int $seq, GameEvent $event, GameState $state): array
    {
        return [
            'seq' => $seq,
            'round' => $event->round,
            'seat' => $event->seat,
            'type' => $event->type,
            'isAutomatic' => $event->isAutomatic,
            // Objet et non tableau : des paramètres vides restent `{}` dans la réponse.
            'params' => (object) $event->params,
            'board' => $this->boards->of($state),
            'cardCounts' => (object) array_map(static fn (array $player): int => count($player['hand']), $state->players),
            'turn' => ['seat' => $state->turn['seat'], 'isBonusTurn' => $state->turn['bonus'], 'dice' => $state->turn['dice']],
        ];
    }
}
