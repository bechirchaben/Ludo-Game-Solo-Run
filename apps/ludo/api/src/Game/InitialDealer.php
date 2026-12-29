<?php

declare(strict_types=1);

namespace Ludo\Game;

use Random\Randomizer;

/**
 * Tirages du lancement (règles § 1 et § 4, transition P5) : premier joueur, deux cartes Jour
 * par joueur, ordre des deux paquets.
 *
 * Tout le hasard vient du `Randomizer` reçu : moteur sûr par défaut dans l'API (comme
 * `random_int`), moteur à graine dans les tests et le jeu de démonstration. Le résultat est
 * enregistré tel quel dans l'événement `game_started` : le rejeu ne tire plus rien.
 *
 * @phpstan-type Decks array{day: list<string>, dark: list<string>}
 * @phpstan-type InitialDeal array{firstSeat: int, hands: array<int, list<string>>, decks: Decks}
 */
final class InitialDealer
{
    private const HAND_SIZE = 2;

    public function __construct(private readonly Randomizer $random)
    {
    }

    /** @param non-empty-list<int> $seats places occupées */
    public function drawFirstSeat(array $seats): int
    {
        return $seats[$this->random->getInt(0, count($seats) - 1)];
    }

    /**
     * Mélange les deux paquets, puis distribue par place depuis le dessus du paquet Jour. Les
     * cartes distribuées quittent la pioche.
     *
     * @param Decks     $decks
     * @param list<int> $seats places occupées, dans l'ordre
     * @return InitialDeal
     */
    public function deal(array $decks, array $seats, int $firstSeat): array
    {
        $day = $this->random->shuffleArray($decks['day']);
        $hands = [];
        foreach ($seats as $seat) {
            $hands[$seat] = array_splice($day, 0, self::HAND_SIZE);
        }

        return ['firstSeat' => $firstSeat, 'hands' => $hands, 'decks' => ['day' => $day, 'dark' => $this->random->shuffleArray($decks['dark'])]];
    }
}
