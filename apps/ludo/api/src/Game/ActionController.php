<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Account\AuthenticatedUser;
use Ludo\Rules\MoveRules;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Validation\Validator;

/**
 * Actions de jeu (S2-08, US-10 et US-11) : opération submitAction du contrat.
 *
 * Le client n'envoie qu'une **intention** : la valeur du dé, la case d'arrivée et l'état
 * viennent toujours du serveur (risque R01). Un champ en trop est ignoré.
 * Les cartes et les capacités s'ajouteront avec S3-02 et S3-03.
 */
final class ActionController
{
    public function __construct(
        private readonly Validator $validator,
        private readonly GameCommandHandler $commands,
        private readonly GameViewBuilder $views,
    ) {
    }

    /** POST /api/games/{gameId}/actions → 200 GameView. */
    public function submit(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $gameId = $request->attribute('gameId');
        if (!is_int($gameId)) {
            throw new \LogicException('La route doit déclarer {gameId:int}.');
        }
        $type = $request->input('type') === 'move' ? 'move' : 'roll';
        $input = $this->validator->validate(['idempotencyKey' => $request->header('Idempotency-Key')] + $request->body(), [
            'idempotencyKey' => ['required', 'uuid'],
            'type' => ['required', 'in:roll,move'],
            'expectedVersion' => ['required', 'integer_between:0,2147483647'],
        ] + ($type === 'move' ? ['character' => ['required', 'in:' . implode(',', MoveRules::CHARACTERS)]] : []));

        $this->commands->handle(
            $gameId,
            $userId,
            $type,
            is_string($input['character'] ?? null) ? $input['character'] : null,
            is_numeric($input['expectedVersion']) ? (int) $input['expectedVersion'] : 0,
            is_string($input['idempotencyKey']) ? $input['idempotencyKey'] : '',
        );

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, ['Cache-Control' => 'no-store']);
    }
}
