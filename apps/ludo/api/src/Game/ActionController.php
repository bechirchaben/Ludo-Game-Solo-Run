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
 * Les cartes s'ajouteront avec S3-03.
 */
final class ActionController
{
    /** Champs qui précisent une capacité, selon le personnage (contrat : UseAbilityAction). */
    private const ABILITY_TARGETS = ['horse' => [], 'knight' => ['targetSeat', 'targetCharacter'], 'mage' => ['targetSeat', 'targetCharacter'], 'thief' => ['targetSeat']];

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
        $type = match ($request->input('type')) {
            'move' => 'move',
            'use_ability' => 'use_ability',
            default => 'roll',
        };
        $characters = 'in:' . implode(',', MoveRules::CHARACTERS);
        $character = $request->input('character');
        $targets = $type === 'use_ability' && is_string($character) ? self::ABILITY_TARGETS[$character] ?? [] : [];
        $input = $this->validator->validate(['idempotencyKey' => $request->header('Idempotency-Key')] + $request->body(), [
            'idempotencyKey' => ['required', 'uuid'],
            'type' => ['required', 'in:roll,move,use_ability'],
            'expectedVersion' => ['required', 'integer_between:0,2147483647'],
        ] + ($type === 'roll' ? [] : ['character' => ['required', $characters]]) + array_intersect_key([
            'targetSeat' => ['required', 'integer_between:1,4'],
            'targetCharacter' => ['required', $characters],
        ], array_flip($targets)));

        $this->commands->handle(
            $gameId,
            $userId,
            new GameAction(
                $type,
                is_string($input['character'] ?? null) ? $input['character'] : null,
                is_numeric($input['targetSeat'] ?? null) ? (int) $input['targetSeat'] : null,
                is_string($input['targetCharacter'] ?? null) ? $input['targetCharacter'] : null,
            ),
            is_numeric($input['expectedVersion']) ? (int) $input['expectedVersion'] : 0,
            is_string($input['idempotencyKey']) ? $input['idempotencyKey'] : '',
        );

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, ['Cache-Control' => 'no-store']);
    }
}
