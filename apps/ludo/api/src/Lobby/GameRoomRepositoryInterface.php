<?php

declare(strict_types=1);

namespace Ludo\Lobby;

/**
 * Accès aux salles et au salon (S2-04, S2-05).
 *
 * Les méthodes `lock*` posent un verrou `FOR UPDATE` : elles s'appellent dans une
 * transaction, dans l'ordre fixe de concurrence.md § 2.4 (d'abord le joueur, puis la partie).
 *
 * @phpstan-type PublicUser array{id: int, nickname: string, avatar: array{id: int, code: string, label: string}}
 * @phpstan-type GameSummary array{id: int, status: string, host: PublicUser, playerCount: int, players: list<PublicUser>, createdAt: string}
 * @phpstan-type Room array{id: int, version: int, status: string, visibility: string, code: string|null, hostUserId: int, turnDeadline: \DateTimeImmutable|null}
 * @phpstan-type LockedRoom array{id: int, version: int, status: string, visibility: string, hostUserId: int, turnDeadline: \DateTimeImmutable|null}
 * @phpstan-type Member array{seat: int, color: string, isReady: bool, status: string, user: PublicUser}
 *
 * @pattern Repository
 */
interface GameRoomRepositoryInterface
{
    /**
     * Parties publiques en attente ou prêtes, les plus récentes d'abord.
     *
     * @return array{data: list<GameSummary>, totalItems: int}
     */
    public function openPublicGames(int $page, int $pageSize): array;

    /**
     * Joueurs vus depuis $since, triés par pseudonyme ; `count` les compte tous.
     *
     * @return array{count: int, players: list<PublicUser>}
     */
    public function onlinePlayers(\DateTimeImmutable $since, int $limit): array;

    /** Verrouille le compte : deux demandes du même joueur passent l'une après l'autre (C6). */
    public function lockPlayer(int $userId): void;

    /** Partie non terminée (salle d'attente comprise) où le joueur est encore actif. */
    public function unfinishedGameOf(int $userId): ?int;

    /** Vrai si le code est déjà utilisé, par une partie de n'importe quel statut. */
    public function codeExists(string $code): bool;

    /** Crée la salle et y place l'hôte en Rouge ; renvoie son identifiant. $rematchOf : partie dont elle est la revanche. */
    public function create(int $hostUserId, string $visibility, ?string $code, \DateTimeImmutable $now, ?int $rematchOf = null): int;

    /** Salle de revanche d'une partie terminée, ou null. */
    public function rematchOf(int $gameId): ?int;

    /** @return LockedRoom|null */
    public function lockById(int $gameId): ?array;

    /** @return LockedRoom|null */
    public function lockByCode(string $code): ?array;

    public function isActiveMember(int $gameId, int $userId): bool;

    /** @return list<int> places occupées */
    public function takenSeats(int $gameId): array;

    /**
     * Ajoute le joueur, « pas prêt », à la place donnée ; la salle passe (ou reste) en
     * attente, et sa version augmente de 1.
     */
    public function addPlayer(int $gameId, int $userId, int $seat, \DateTimeImmutable $now): void;

    /** Fixe « prêt » ; vrai si la valeur a changé. La version ne bouge qu'avec saveRoom(). */
    public function setReady(int $gameId, int $userId, bool $isReady): bool;

    /** Supprime la participation : la place et la couleur redeviennent libres. */
    public function removePlayer(int $gameId, int $userId): void;

    /** Joueur arrivé le plus tôt (à égalité, la plus petite place) ; null si la salle est vide. */
    public function earliestMember(int $gameId): ?int;

    /** Enregistre le statut et l'hôte de la salle ; la version augmente de 1. */
    public function saveRoom(int $gameId, string $status, int $hostUserId, \DateTimeImmutable $now): void;

    /** Annule la salle ; la version augmente de 1. */
    public function cancel(int $gameId, \DateTimeImmutable $now): void;

    /** Annule les salles sans événement depuis avant $idleSince, avec leurs invitations ; renvoie leur nombre. */
    public function cancelIdle(\DateTimeImmutable $idleSince, \DateTimeImmutable $now): int;

    /**
     * Version de la partie, échéance du minuteur et appartenance du joueur (quel que soit son
     * statut : une partie terminée ou abandonnée reste lisible), en une requête sans verrou.
     *
     * @return array{version: int, isMember: bool, turnDeadline: \DateTimeImmutable|null}|null null si la partie n'existe pas
     */
    public function versionFor(int $gameId, int $userId): ?array;

    /** @return Room|null */
    public function room(int $gameId): ?array;

    /** @return list<Member> dans l'ordre des places */
    public function members(int $gameId): array;
}
