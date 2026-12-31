<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Lobby\GameRoomRepositoryInterface;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Validation\Validator;

/**
 * Rejeu pas à pas (S3-07, US-18) : opération getReplay du contrat, ouverte à tout joueur connecté.
 */
final class ReplayController
{
    /** Une partie finie ne change plus ; un pseudonyme, si : le cache reste court. */
    private const HEADERS = ['Cache-Control' => 'private, max-age=60'];

    public function __construct(
        private readonly Validator $validator,
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly GameReplay $replay,
    ) {
    }

    /** GET /api/games/{gameId}/replay → 200 ReplayPage. */
    public function show(Request $request): Response
    {
        $id = $request->attribute('gameId');
        $gameId = is_int($id) ? $id : throw new \LogicException('Route sans identifiant de partie.');
        $query = $this->validator->validate($request->queryParams(), [
            'fromSeq' => ['integer_between:1,1000000'],
            'limit' => ['integer_between:1,200'],
        ]);
        $fromSeq = is_numeric($query['fromSeq'] ?? null) ? (int) $query['fromSeq'] : 1;
        $limit = is_numeric($query['limit'] ?? null) ? (int) $query['limit'] : 100;

        $room = $this->rooms->room($gameId) ?? throw HttpException::notFound('GAME_NOT_FOUND', 'Cette partie n\'existe pas.');
        if ($room['status'] !== 'finished') {
            throw HttpException::conflict('GAME_NOT_FINISHED', 'La partie n\'est pas terminée.');
        }
        $replay = $this->replay->steps($gameId, $fromSeq, $limit)
            ?? throw HttpException::conflict('REPLAY_UNAVAILABLE', 'L\'historique de cette partie est incomplet : elle ne peut pas être rejouée.');
        $next = $fromSeq + $limit;

        return JsonResponse::fromData([
            'gameId' => $gameId,
            'hostUserId' => $room['hostUserId'],
            'finishedAt' => $replay['finishedAt']->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'players' => array_map(
                static fn (array $member): array => ['seat' => $member['seat'], 'color' => $member['color'], 'user' => $member['user']],
                $this->rooms->members($gameId),
            ),
            'totalSteps' => $replay['totalSteps'],
            'steps' => $replay['steps'],
            'nextFromSeq' => $next <= $replay['totalSteps'] ? $next : null,
        ], 200, self::HEADERS);
    }
}
