<?php

declare(strict_types=1);

namespace Ludo\Chat;

/**
 * Messages d'une partie et signalements (S3-05).
 *
 * @phpstan-import-type PublicUser from \Ludo\Lobby\GameRoomRepositoryInterface
 * @phpstan-type Message array{id: int, author: PublicUser, body: string|null, isHidden: bool, createdAt: string}
 * @phpstan-type LockedMessage array{gameId: int, authorId: int, isMember: bool, aiVerdict: 'acceptable'|'doubtful'|'toxic'|null}
 */
interface MessageRepositoryInterface
{
    /**
     * Statut de la partie et participation du joueur (null : il n'en est pas membre).
     *
     * @return array{gameStatus: string, memberStatus: string|null}|null null si la partie n'existe pas
     */
    public function access(int $gameId, int $userId): ?array;

    /** @return list<Message> les $limit derniers, du plus ancien au plus récent ; texte `null` si masqué */
    public function latest(int $gameId, int $limit): array;

    /** @return Message */
    public function add(int $gameId, int $userId, string $body, \DateTimeImmutable $now): array;

    /**
     * Verrouille le message : deux signalements simultanés sont comptés l'un après l'autre.
     *
     * @return LockedMessage|null
     */
    public function lock(int $messageId, int $userId): ?array;

    /** Faux si ce joueur a déjà signalé ce message. */
    public function addReport(int $messageId, int $userId, string $reason, \DateTimeImmutable $now): bool;

    public function reportCount(int $messageId): int;
}
