<?php

declare(strict_types=1);

namespace Ludo\Lobby;

/**
 * Invitations à une salle de revanche (S3-06, US-17).
 *
 * Une invitation reste `pending` tant que la salle est ouverte et que l'invité n'a pas répondu.
 * Les écritures se font sous le verrou de la salle (concurrence.md § 2.4).
 *
 * @phpstan-import-type PublicUser from GameRoomRepositoryInterface
 * @phpstan-type Invitation array{id: int, gameId: int, invitedBy: PublicUser, status: string, createdAt: string}
 *
 * @pattern Repository
 */
interface InvitationRepositoryInterface
{
    /** Invite dans la salle les autres participants de la partie terminée, sauf les comptes supprimés. */
    public function inviteParticipants(int $finishedGameId, int $roomId, int $hostUserId, \DateTimeImmutable $now): void;

    /** @return list<Invitation> invitations en attente, la plus récente d'abord */
    public function pendingFor(int $userId): array;

    /** @return array{userId: int, invitation: Invitation}|null */
    public function find(int $invitationId): ?array;

    /**
     * Enregistre la réponse d'un invité ; faux si aucune invitation n'était en attente.
     *
     * @param 'accepted'|'declined' $status
     */
    public function answer(int $roomId, int $userId, string $status, \DateTimeImmutable $now): bool;

    /** La salle est lancée ou annulée : ses invitations sans réponse expirent. */
    public function expire(int $roomId): void;
}
