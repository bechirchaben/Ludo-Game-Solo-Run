<?php

declare(strict_types=1);

namespace Ludo\Chat;

use Ludo\Account\AuthenticatedUser;
use Ludo\Lobby\RoomTransaction;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\Validator;

/**
 * Discussion d'une partie (S3-05, US-15 et US-16) : opérations listMessages, postMessage et
 * reportMessage du contrat.
 *
 * - Lire et signaler : tout participant, même après un abandon. Écrire : un joueur encore en jeu,
 *   en salle d'attente, pendant la partie et après la fin.
 * - Aucune écriture ici ne change la version de la partie : un message ne rend jamais périmé
 *   le coup d'un joueur qui réfléchit (synchronisation.md § 3).
 * - Le texte est stocké brut ; l'échappement a lieu à l'affichage (risque R09).
 */
final class ChatController
{
    private const HISTORY = 50;

    public function __construct(
        private readonly Validator $validator,
        private readonly MessageRepositoryInterface $messages,
        private readonly RoomTransaction $transaction,
        private readonly EventDispatcherInterface $events,
        private readonly ClockInterface $clock,
    ) {
    }

    /** GET /api/games/{gameId}/messages → 200 (ou 304 par ETagMiddleware, après ce contrôle d'accès). */
    public function index(Request $request): Response
    {
        $gameId = self::id($request, 'gameId');
        $this->memberStatus($this->access($gameId, AuthenticatedUser::of($request)->userId));

        return JsonResponse::fromData(['data' => $this->messages->latest($gameId, self::HISTORY)], 200, ['Cache-Control' => 'private, no-cache']);
    }

    /** POST /api/games/{gameId}/messages → 201 Message. */
    public function post(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::id($request, 'gameId');
        $body = $request->body();
        if (is_string($body['body'] ?? null)) {
            $body['body'] = self::clean($body['body']);
        }
        $text = $this->validator->validate($body, ['body' => ['required', 'string', 'max_length:280']])['body'] ?? null;

        $access = $this->access($gameId, $userId);
        if ($this->memberStatus($access) !== 'active') {
            throw HttpException::forbidden('NOT_A_MEMBER', 'Vous n\'êtes plus dans cette partie : vous ne pouvez plus y écrire.');
        }
        if ($access['gameStatus'] === 'cancelled') {
            throw self::gameNotFound();
        }

        return JsonResponse::fromData($this->messages->add($gameId, $userId, is_string($text) ? $text : '', $this->clock->now()), 201, ['Cache-Control' => 'no-store']);
    }

    /**
     * POST /api/messages/{messageId}/reports → 201.
     *
     * Le webhook part après le COMMIT, une fois par signalement enregistré. Tant que l'IA n'est pas
     * branchée (S3-13), un message sans verdict est annoncé « à examiner » : un humain décide.
     */
    public function report(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $messageId = self::id($request, 'messageId');
        $data = $this->validator->validate($request->body(), ['reason' => ['required', 'string', new InRule(['insult', 'harassment', 'spam', 'other'])]]);
        $reason = is_string($data['reason'] ?? null) ? $data['reason'] : '';
        $now = $this->clock->now();

        $this->transaction->run(function () use ($userId, $messageId, $reason, $now): void {
            $message = $this->messages->lock($messageId, $userId) ?? throw HttpException::notFound('MESSAGE_NOT_FOUND', 'Ce message n\'existe plus.');
            if (!$message['isMember']) {
                throw self::notAMember();
            }
            if ($message['authorId'] === $userId) {
                throw HttpException::unprocessable('OWN_MESSAGE', 'Vous ne pouvez pas signaler votre propre message.');
            }
            if (!$this->messages->addReport($messageId, $userId, $reason, $now)) {
                throw HttpException::conflict('ALREADY_REPORTED', 'Vous avez déjà signalé ce message.');
            }
            $event = new MessageReported($messageId, $message['gameId'], $this->messages->reportCount($messageId), $message['aiVerdict'] ?? 'to_review', $now);
            $this->transaction->afterCommit(fn (): object => $this->events->dispatch($event));
        });

        return JsonResponse::fromData(['messageId' => $messageId, 'reason' => $reason, 'createdAt' => $now->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM)], 201, ['Cache-Control' => 'no-store']);
    }

    /** @return array{gameStatus: string, memberStatus: string|null} */
    private function access(int $gameId, int $userId): array
    {
        return $this->messages->access($gameId, $userId) ?? throw self::gameNotFound();
    }

    /** @param array{gameStatus: string, memberStatus: string|null} $access */
    private function memberStatus(array $access): string
    {
        return $access['memberStatus'] ?? throw self::notAMember();
    }

    /**
     * Filtre du texte, avant de compter ses caractères :
     * - caractères de contrôle retirés (PostgreSQL refuse U+0000) ainsi que ceux qui changent le
     *   sens de lecture (U+202A à U+202E, U+2066 à U+2069) et peuvent masquer ce qui est écrit ;
     * - espaces et retours à la ligne réduits à une espace ;
     * - un texte fait seulement de caractères invisibles est vide.
     */
    private static function clean(string $text): string
    {
        $text = (string) preg_replace('/(?!\s)\p{Cc}|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text);
        $text = trim((string) preg_replace('/[\s\p{Z}]+/u', ' ', $text));

        return preg_match('/[^\p{Z}\p{Cf}]/u', $text) === 1 ? $text : '';
    }

    private static function id(Request $request, string $name): int
    {
        $id = $request->attribute($name);

        return is_int($id) ? $id : throw new \LogicException("La route doit déclarer {{$name}:int}.");
    }

    private static function gameNotFound(): HttpException
    {
        return HttpException::notFound('GAME_NOT_FOUND', 'Cette partie n\'existe pas ou n\'est plus ouverte.');
    }

    private static function notAMember(): HttpException
    {
        return HttpException::forbidden('NOT_A_MEMBER', 'Vous n\'êtes pas dans cette partie.');
    }
}
