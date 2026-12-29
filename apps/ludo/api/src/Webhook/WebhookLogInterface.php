<?php

declare(strict_types=1);

namespace Ludo\Webhook;

/**
 * Journal des envois de webhooks : une ligne par tentative. C'est aussi la file d'attente des
 * nouveaux essais, puisqu'il dit quels envois n'ont pas encore réussi.
 *
 * @phpstan-type Envelope array{id: string, event: string, occurredAt: string, data: array<string, mixed>}
 * @phpstan-type Pending array{envelope: Envelope, attempt: int}
 *
 * @pattern Repository
 */
interface WebhookLogInterface
{
    /**
     * @param Envelope    $envelope sans le texte d'un message (registre RGPD, T7)
     * @param int|null    $status   null si la destination n'a pas répondu
     * @param string|null $error    message technique, sans donnée personnelle
     */
    public function record(array $envelope, int $attempt, ?int $status, ?int $durationMs, ?string $error, \DateTimeImmutable $now): void;

    /**
     * Envois en échec dont l'heure du prochain essai est passée, les plus anciens d'abord ;
     * `attempt` est le numéro de la dernière tentative.
     *
     * @return list<Pending>
     */
    public function due(\DateTimeImmutable $now, int $limit): array;

    /** Texte d'un message, lu au moment de l'envoi ; null s'il n'existe plus. */
    public function messageBody(int $messageId): ?string;
}
