<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameState;

/**
 * Plateau visible par tous (schéma BoardView du contrat) : le même pour la partie en cours et
 * pour le rejeu. Ni main ni ordre de paquet n'en sort (règles § 10, risque R08).
 *
 * @phpstan-type BoardView array<string, mixed>
 */
final class BoardProjection
{
    /**
     * Pièges posés compris (§ 6.1). Le cycle jour et nuit et les pièges nocturnes gardent leur
     * valeur de départ jusqu'au Tour Nocturne (S3-08).
     *
     * @return BoardView
     */
    public function of(GameState $state): array
    {
        return [
            'round' => $state->round,
            'cycle' => ['phase' => 'day', 'dayRounds' => 0, 'nightRoundsLeft' => 0, 'eclipsePending' => false],
            'pieces' => $state->pieces,
            'traps' => $state->traps,
            'nightTraps' => [],
            // Le nombre de cartes seulement : jamais leur ordre (règles § 10).
            'decks' => array_map(static fn (array $deck): array => ['drawCount' => count($deck['draw']), 'discardCount' => count($deck['discard'])], $state->decks),
        ];
    }
}
