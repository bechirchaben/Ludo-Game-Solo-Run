<?php

declare(strict_types=1);

namespace Ludo\Webhook;

use Ludo\Account\UserRegistered;
use Ludo\Chat\MessageReported;
use Ludo\Game\GameFinished;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Lobby\GameRoomRepositoryInterface;
use Nyx\Support\Uuid;

/**
 * Traduit un événement du jeu en webhook (contrat d'API, W1 à W3) et fait le premier envoi.
 *
 * Appelé après la réponse au joueur (config/services.php) : un échec ici ne le concerne jamais.
 * Données minimales : identifiants, pseudonymes et résultats ; jamais d'e-mail ni de jeton.
 *
 * @pattern Observer
 */
final class WebhookListener
{
    /** Événements écoutés. */
    public const EVENTS = [UserRegistered::class, MessageReported::class, GameFinished::class];

    public function __construct(
        private readonly WebhookSender $sender,
        private readonly GameRepositoryInterface $games,
        private readonly GameRoomRepositoryInterface $rooms,
    ) {
    }

    public function __invoke(object $event): void
    {
        [$name, $occurredAt, $data] = match (true) {
            $event instanceof UserRegistered => ['user.registered', $event->registeredAt, [
                'userId' => $event->userId,
                'nickname' => $event->nickname,
                'registeredAt' => self::date($event->registeredAt),
            ]],
            $event instanceof MessageReported => ['message.reported', $event->reportedAt, [
                'messageId' => $event->messageId,
                'gameId' => $event->gameId,
                'reportCount' => $event->reportCount,
                'aiVerdict' => $event->aiVerdict,
            ]],
            $event instanceof GameFinished => ['game.finished', $event->finishedAt, $this->result($event->gameId)],
            default => throw new \LogicException('Aucun webhook pour ' . $event::class . '.'),
        };

        $this->sender->send(['id' => Uuid::v4(), 'event' => $name, 'occurredAt' => self::date($occurredAt), 'data' => $data], 1);
    }

    /** @return array<string, mixed> */
    private function result(int $gameId): array
    {
        $result = $this->games->result($gameId) ?? throw new \LogicException('Partie sans résultat : ' . $gameId);
        $users = array_column($this->rooms->members($gameId), 'user', 'seat');

        return [
            'gameId' => $gameId,
            'endReason' => $result['endReason'],
            'rounds' => $result['rounds'],
            'durationSeconds' => $result['durationSeconds'],
            'ranking' => array_map(static fn (array $entry): array => $entry + ['user' => $users[$entry['seat']]], $result['ranking']),
        ];
    }

    private static function date(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);
    }
}
