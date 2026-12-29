<?php

declare(strict_types=1);

namespace Ludo\Chat;

/**
 * Événement « message signalé », à envoyer après le COMMIT de chaque signalement, une fois le
 * verdict de l'IA obtenu (contrat d'API, webhook `message.reported`). Émis par le chat (S3-05).
 *
 * Il ne porte pas le texte du message : le webhook le lit au moment de l'envoi, pour qu'il ne
 * soit recopié dans aucun journal (registre RGPD, T7).
 */
final class MessageReported
{
    /**
     * @param int                                             $reportCount signalements distincts, celui-ci compris
     * @param 'acceptable'|'doubtful'|'toxic'|'to_review' $aiVerdict
     */
    public function __construct(
        public readonly int $messageId,
        public readonly int $gameId,
        public readonly int $reportCount,
        public readonly string $aiVerdict,
        public readonly \DateTimeImmutable $reportedAt,
    ) {
    }
}
