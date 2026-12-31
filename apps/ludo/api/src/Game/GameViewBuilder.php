<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Lobby\GameRoomRepositoryInterface;
use Ludo\Rules\GameState;
use Ludo\Rules\MoveRules;
use Nyx\Http\HttpException;
use Nyx\Support\ClockInterface;

/**
 * Projection d'une salle ou d'une partie **pour un joueur** (schéma GameView du contrat).
 *
 * Un seul endroit décide de ce que chacun voit (règles § 10, risque R08) : sa propre main,
 * et seulement le nombre de cartes des autres. Le code d'une partie privée y figure, car
 * seul un membre reçoit cette vue.
 *
 * `board` et `turn` viennent de l'état courant : ils valent null en salle d'attente et une fois
 * la partie finie, où `result` les remplace.
 *
 * @phpstan-import-type Room from GameRoomRepositoryInterface
 * @phpstan-import-type PublicUser from GameRoomRepositoryInterface
 */
final class GameViewBuilder
{
    /** Événements publics joints à la vue (contrat : `recentEvents`, 20 au plus). */
    private const RECENT_EVENTS = 20;

    public function __construct(
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly GameRepositoryInterface $games,
        private readonly MoveRules $rules,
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
        $room = $this->room($gameId);
        $state = $room['status'] === 'in_progress' ? $this->games->state($gameId) : null;
        if ($room['status'] === 'in_progress' && $state === null) {
            // La partie s'est terminée entre les deux lectures : sans cela, la vue dirait
            // « en cours, mais au tour de personne », et le client cesserait d'interroger.
            $room = $this->room($gameId);
        }
        $players = [];
        $mySeat = null;
        foreach ($this->rooms->members($gameId) as $member) {
            if ($member['user']['id'] === $viewerId) {
                $mySeat = $member['seat'];
            }
            $players[$member['seat']] = [
                'seat' => $member['seat'],
                'color' => $member['color'],
                'user' => $member['user'],
                'isHost' => $member['user']['id'] === $room['hostUserId'],
                'isReady' => $member['isReady'],
                'status' => $member['status'],
                'cardCount' => count($state->players[$member['seat']]['hand'] ?? []),
                'isCursed' => $state->players[$member['seat']]['cursed'] ?? false,
                'skipNextTurn' => $state->players[$member['seat']]['skip'] ?? false,
                'autoTurns' => $state->players[$member['seat']]['autoTurns'] ?? 0,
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
            'serverTime' => self::instant($this->clock->now()),
            'turnDeadline' => $room['turnDeadline'] === null ? null : self::instant($room['turnDeadline']),
            'players' => array_values($players),
            'me' => ['seat' => $mySeat, 'hand' => $state->players[$mySeat]['hand'] ?? [], 'lastStolenCard' => $state->players[$mySeat]['stolenCard'] ?? null],
            'board' => $state === null ? null : self::board($state),
            'turn' => $state === null ? null : $this->turn($state),
            'recentEvents' => $this->games->recentEvents($gameId, self::RECENT_EVENTS),
            'result' => $room['status'] === 'finished' ? $this->result($gameId, $players) : null,
        ];
    }

    /** À la milliseconde : le client en déduit l'écart d'horloge et le temps restant. */
    private static function instant(\DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.vP');
    }

    /** @return Room */
    private function room(int $gameId): array
    {
        return $this->rooms->room($gameId) ?? throw new \LogicException('Partie introuvable : son existence se vérifie avant la vue.');
    }

    /**
     * Plateau visible par tous, pièges posés compris (§ 6.1). Le cycle jour et nuit et les pièges
     * nocturnes gardent leur valeur de départ jusqu'au Tour Nocturne (S3-08).
     *
     * @return array<string, mixed>
     */
    private static function board(GameState $state): array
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

    /** @return array<string, mixed> tour en cours, avec les coups légaux recalculés */
    private function turn(GameState $state): array
    {
        $turn = $state->turn;
        $moves = $turn['state'] === 'move' ? $this->rules->legalMoves($state->pieces, $turn['seat'], $turn['dice']['value'] ?? 0, jump: $turn['jump'], traps: $state->traps) : [];

        return [
            'seat' => $turn['seat'],
            'state' => $turn['state'],
            'isBonusTurn' => $turn['bonus'],
            'cardPlayed' => $turn['cardPlayed'],
            'abilityUsed' => $turn['abilityUsed'],
            // L'aperçu du client en a besoin : sans lui, il ne verrait pas le saut du Cheval.
            'jumpReady' => $turn['jump'],
            'consecutiveSixes' => $turn['consecutiveSixes'],
            'dice' => $turn['dice'],
            'legalMoves' => array_map(static fn (array $move): array => ['character' => $move['character'], 'to' => $move['to']], $moves),
        ];
    }

    /**
     * @param array<int, array{user: PublicUser, ...}> $players par place
     * @return array<string, mixed>|null
     */
    private function result(int $gameId, array $players): ?array
    {
        $result = $this->games->result($gameId);

        return $result === null ? null : [
            'endReason' => $result['endReason'],
            'ranking' => array_map(static fn (array $entry): array => $entry + ['user' => $players[$entry['seat']]['user']], $result['ranking']),
            'rounds' => $result['rounds'],
            'durationSeconds' => $result['durationSeconds'],
            'statistics' => $this->games->statistics($gameId),
            'rematchGameId' => $this->rooms->rematchOf($gameId),
        ];
    }
}
