<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Nyx\Http\HttpException;
use Nyx\Support\ClockInterface;

/**
 * Entrée dans une salle (transitions P1 et P2), avec les mêmes gardes par tous les chemins :
 * créer, rejoindre depuis le salon ou par code, proposer une revanche, accepter une invitation.
 *
 * À appeler dans une transaction, le compte du joueur verrouillé (`lockPlayer`), puis la salle.
 */
final class RoomEntry
{
    private const MAX_SEATS = 4;

    /** Essais de tirage d'un code libre ; une collision est déjà très improbable. */
    private const CODE_ATTEMPTS = 5;

    public function __construct(
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly InvitationRepositoryInterface $invitations,
        private readonly InviteCodeGeneratorInterface $codes,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Crée une salle dont le joueur est l'hôte ; renvoie son identifiant.
     *
     * @param int|null $rematchOf partie terminée dont la salle est la revanche
     */
    public function open(int $userId, string $visibility, ?int $rematchOf = null): int
    {
        $this->refuseIfAlreadyPlaying($userId);

        return $this->rooms->create($userId, $visibility, $visibility === 'private' ? $this->unusedCode() : null, $this->clock->now(), $rematchOf);
    }

    /**
     * Installe le joueur à la première place libre d'une salle ouverte. Venir par le code vaut
     * réponse à une invitation en attente : elle ne reste pas affichée dans le salon.
     */
    public function admit(int $gameId, int $userId): void
    {
        $this->refuseIfAlreadyPlaying($userId);
        $free = array_values(array_diff(range(1, self::MAX_SEATS), $this->rooms->takenSeats($gameId)));
        if ($free === []) {
            throw HttpException::conflict('GAME_FULL', 'Cette salle est complète : 4 joueurs au plus.');
        }
        $now = $this->clock->now();
        $this->rooms->addPlayer($gameId, $userId, $free[0], $now);
        $this->invitations->answer($gameId, $userId, 'accepted', $now);
    }

    private function refuseIfAlreadyPlaying(int $userId): void
    {
        $current = $this->rooms->unfinishedGameOf($userId);
        if ($current !== null) {
            throw HttpException::conflict('ALREADY_IN_GAME', 'Vous êtes déjà dans une partie.', ['gameId' => $current]);
        }
    }

    /** Code qu'aucune partie n'utilise, même terminée (contrainte UNIQUE de `games.code`). */
    private function unusedCode(): string
    {
        for ($attempt = 0; $attempt < self::CODE_ATTEMPTS; ++$attempt) {
            $code = $this->codes->generate();
            if (!$this->rooms->codeExists($code)) {
                return $code;
            }
        }

        throw new \RuntimeException('Aucun code d\'invitation libre après ' . self::CODE_ATTEMPTS . ' tirages.');
    }
}
