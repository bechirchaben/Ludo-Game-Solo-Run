<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Ludo\Account\AuthenticatedUser;
use Ludo\Game\GameViewBuilder;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\Validator;

/**
 * Revanche et invitations (S3-06, US-17) : opérations proposeRematch, listMyInvitations et
 * respondToInvitation du contrat.
 *
 * La revanche ne fait pas revivre la partie : elle ouvre une nouvelle salle privée, et invite
 * les autres participants, joueurs partis compris. Deux propositions simultanées passent l'une
 * après l'autre (verrou de la partie terminée) : la seconde reçoit la salle de la première.
 */
final class RematchController
{
    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly Validator $validator,
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly InvitationRepositoryInterface $invitations,
        private readonly RoomEntry $entry,
        private readonly GameViewBuilder $views,
        private readonly RoomTransaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * POST /api/games/{gameId}/rematch → 201 GameView, celle de la nouvelle salle.
     *
     * La version de la partie terminée augmente : son écran de fin, encore interrogé chez les
     * autres joueurs, reçoit `result.rematchGameId` (synchronisation.md § 3).
     */
    public function propose(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = self::id($request, 'gameId');

        $roomId = $this->transaction->run(function () use ($gameId, $userId): int {
            $this->rooms->lockPlayer($userId);
            $game = $this->rooms->lockById($gameId) ?? throw HttpException::notFound('GAME_NOT_FOUND', 'Cette partie n\'existe pas.');
            if (($this->rooms->versionFor($gameId, $userId)['isMember'] ?? false) === false) {
                throw HttpException::forbidden('FORBIDDEN', 'Seuls les joueurs de la partie peuvent proposer une revanche.');
            }
            if ($game['status'] !== 'finished') {
                throw HttpException::conflict('GAME_NOT_FINISHED', 'La partie n\'est pas terminée.');
            }
            $existing = $this->rooms->rematchOf($gameId);
            if ($existing !== null) {
                throw HttpException::conflict('REMATCH_ALREADY_PROPOSED', 'Une revanche a déjà été proposée pour cette partie.', ['gameId' => $existing]);
            }
            $roomId = $this->entry->open($userId, 'private', $gameId);
            $now = $this->clock->now();
            $this->invitations->inviteParticipants($gameId, $roomId, $userId, $now);
            $this->rooms->saveRoom($gameId, 'finished', $game['hostUserId'], $now);

            return $roomId;
        });

        return JsonResponse::fromData($this->views->build($roomId, $userId), 201, self::NO_STORE + ['Location' => '/api/games/' . $roomId . '/state']);
    }

    /** GET /api/me/invitations → 200 (ou 304 par ETagMiddleware) : celles qui attendent une réponse. */
    public function index(Request $request): Response
    {
        return JsonResponse::fromData(
            ['data' => $this->invitations->pendingFor(AuthenticatedUser::of($request)->userId)],
            200,
            ['Cache-Control' => 'private, no-cache'],
        );
    }

    /**
     * PATCH /api/invitations/{invitationId} → 200 InvitationResult.
     *
     * Le statut est relu sous le verrou de la salle : elle a pu être lancée ou annulée entre
     * l'affichage de l'invitation et la réponse.
     */
    public function answer(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $invitationId = self::id($request, 'invitationId');
        $data = $this->validator->validate($request->body(), ['status' => ['required', 'string', new InRule(['accepted', 'declined'])]]);
        $accepted = $data['status'] === 'accepted';
        $found = $this->find($invitationId);
        if ($found['userId'] !== $userId) {
            throw HttpException::forbidden('FORBIDDEN', 'Cette invitation est adressée à un autre joueur.');
        }
        $roomId = $found['invitation']['gameId'];

        $this->transaction->run(function () use ($invitationId, $roomId, $userId, $accepted): void {
            $this->rooms->lockPlayer($userId);
            $this->rooms->lockById($roomId);
            if ($this->find($invitationId)['invitation']['status'] !== 'pending') {
                throw HttpException::conflict('INVITATION_CLOSED', 'Cette invitation n\'est plus ouverte.');
            }
            if ($accepted) {
                $this->entry->admit($roomId, $userId);

                return;
            }
            $this->invitations->answer($roomId, $userId, 'declined', $this->clock->now());
        });

        return JsonResponse::fromData([
            'invitation' => $this->find($invitationId)['invitation'],
            'game' => $accepted ? $this->views->build($roomId, $userId) : null,
        ], 200, self::NO_STORE);
    }

    /** @return array{userId: int, invitation: array{id: int, gameId: int, invitedBy: array<string, mixed>, status: string, createdAt: string}} */
    private function find(int $invitationId): array
    {
        return $this->invitations->find($invitationId) ?? throw HttpException::notFound('INVITATION_NOT_FOUND', 'Cette invitation n\'existe pas.');
    }

    private static function id(Request $request, string $name): int
    {
        $id = $request->attribute($name);

        return is_int($id) ? $id : throw new \LogicException(sprintf('La route doit déclarer {%s:int}.', $name));
    }
}
