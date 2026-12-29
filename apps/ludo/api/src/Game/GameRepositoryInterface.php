<?php

declare(strict_types=1);

namespace Ludo\Game;

/**
 * Partie lancée : cartes, lancement et événements (S2-05). Les actions (S2-08) écriront les
 * événements du moteur (`Ludo\Rules`) dans le même historique `moves`.
 *
 * @phpstan-import-type Decks from InitialDealer
 * @phpstan-import-type InitialDeal from InitialDealer
 * @phpstan-type PublicEvent array{seq: int, round: int, seat: int|null, type: string, isAutomatic: bool, params: object}
 *
 * @pattern Repository
 */
interface GameRepositoryInterface
{
    /**
     * Les deux paquets complets du catalogue, un code par exemplaire, dans l'ordre du catalogue.
     *
     * @return Decks
     */
    public function decks(): array;

    /**
     * Passe la partie `in_progress` (version + 1) et écrit `game_started`, premier événement
     * de l'historique. À appeler sous le verrou de la partie.
     *
     * @param InitialDeal $deal
     */
    public function start(int $gameId, array $deal, \DateTimeImmutable $now): void;

    /**
     * Mains distribuées au lancement, par place. **Donnée privée** : ne jamais renvoyer la
     * main d'un autre joueur que celui qui demande.
     *
     * @return array<int, list<string>> vide si la partie n'est pas lancée
     */
    public function startingHands(int $gameId): array;

    /**
     * Derniers événements, du plus ancien au plus récent, sans leurs tirages (`randomness`).
     *
     * @return list<PublicEvent>
     */
    public function recentEvents(int $gameId, int $limit): array;
}
