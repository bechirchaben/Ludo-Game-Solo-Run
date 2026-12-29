<?php

declare(strict_types=1);

namespace Ludo\Admin;

/**
 * Messages signalés et statistiques, pour les routes d'administration (n8n).
 *
 * Seuls les messages **signalés** sont visibles et modifiables ici : la clé d'administration ne
 * permet pas de lire les conversations.
 *
 * @phpstan-type ReportedMessage array{messageId: int, gameId: int, author: array{id: int, nickname: string}, body: string, aiVerdict: string|null, reportCount: int, reasons: array<string, int>, isHidden: bool, hiddenBy: string|null, firstReportedAt: string}
 * @phpstan-type Stats array{newUsers: int, activeUsers: int, gamesFinished: int, gamesCancelled: int, averageGameMinutes: float, messagesReported: int, messagesHidden: int}
 *
 * @pattern Repository
 */
interface ModerationRepositoryInterface
{
    /**
     * Une page de messages signalés, les plus signalés d'abord.
     *
     * @param 'pending'|'hidden'|'all' $status
     * @return array{data: list<ReportedMessage>, totalItems: int}
     */
    public function reports(string $status, int $page, int $pageSize): array;

    /** @return ReportedMessage|null null si le message n'existe pas ou n'est pas signalé */
    public function report(int $messageId): ?array;

    /**
     * Masque un message signalé ; sans effet s'il l'est déjà (la première décision reste).
     *
     * @param 'auto'|'moderator' $by
     */
    public function hide(int $messageId, string $by, \DateTimeImmutable $now): void;

    /** Rétablit un message signalé ; sans effet s'il est visible. */
    public function restore(int $messageId): void;

    /**
     * Chiffres agrégés de la période [$from, $until[, sans donnée personnelle.
     *
     * @return Stats
     */
    public function stats(\DateTimeImmutable $from, \DateTimeImmutable $until): array;
}
