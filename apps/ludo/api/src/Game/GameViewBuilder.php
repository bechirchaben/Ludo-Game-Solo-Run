<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Lobby\GameRoomRepositoryInterface;
use Nyx\Http\HttpException;
use Nyx\Support\ClockInterface;

/**
 * Projection d'une salle ou d'une partie **pour un joueur** (schéma GameView du contrat).
 *
 * Un seul endroit décide de ce que chacun voit (règles § 10, risque R08) : sa propre main,
 * et seulement le nombre de cartes des autres. Le code d'une partie privée y figure, car
 * seul un membre reçoit cette vue.
 *
 * Une fois la partie lancée, `board` et `turn` restent vides jusqu'au branchement du
 * moteur de règles (S2-08) : la vue contient déjà les mains, le premier joueur et l'événement `game_started`.
 */
final class GameViewBuilder
{
    /** Événements publics joints à la vue (contrat : `recentEvents`, 20 au plus). */
    private const RECENT_EVENTS = 20;

    public function __construct(
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly GameRepositoryInterface $games,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * La salle est lue avant ses joueurs : si un changement arrive entre les deux lectures, la
     * vue porte l'ancienne version, et l'interrogation suivante renvoie la nouvelle.
     *
     * @return array<string, mixed>
     * @throws HttpException 403 si le joueur n'est pas (ou n'est plus) dans la partie
     */
    public function build(int $gameId, int $viewerId): array
    {
        $room = $this->rooms->room($gameId) ?? throw new \LogicException('Partie introuvable : son existence se vérifie avant la vue.');
        $hands = $room['status'] === 'in_progress' ? $this->games->startingHands($gameId) : [];
        $players = [];
        $mySeat = null;
        foreach ($this->rooms->members($gameId) as $member) {
            if ($member['user']['id'] === $viewerId) {
                $mySeat = $member['seat'];
            }
            $players[] = [
                'seat' => $member['seat'],
                'color' => $member['color'],
                'user' => $member['user'],
                'isHost' => $member['user']['id'] === $room['hostUserId'],
                'isReady' => $member['isReady'],
                'status' => $member['status'],
                'cardCount' => count($hands[$member['seat']] ?? []),
                'isCursed' => false,
                'skipNextTurn' => false,
                'autoTurns' => 0,
            ];
        }
        if ($mySeat === null) {
            throw HttpException::forbidden('NOT_A_MEMBER', 'Vous n\'êtes pas dans cette partie.');
        }

        return [
            'gameId' => $room['id'],
            'version' => $room['version'],
            'status' => $room['status'],
            'visibility' => $room['visibility'],
            'code' => $room['code'],
            'hostUserId' => $room['hostUserId'],
            'serverTime' => $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.vP'),
            'turnDeadline' => null,
            'players' => $players,
            'me' => ['seat' => $mySeat, 'hand' => $hands[$mySeat] ?? [], 'lastStolenCard' => null],
            'board' => null,
            'turn' => null,
            'recentEvents' => $this->games->recentEvents($gameId, self::RECENT_EVENTS),
            'result' => null,
        ];
    }
}
