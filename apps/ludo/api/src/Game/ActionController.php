<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Account\AuthenticatedUser;
use Ludo\Rules\CardRules;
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
 */
final class ActionController
{
    /** Champs qui précisent une capacité, selon le personnage (contrat : UseAbilityAction). */
    private const ABILITY_TARGETS = ['horse' => [], 'knight' => ['targetSeat', 'targetCharacter'], 'mage' => ['targetSeat', 'targetCharacter'], 'thief' => ['targetSeat']];

    /** Champs qui précisent une carte (contrat : PlayCardAction) ; les autres cartes n'en ont pas. */
    private const CARD_CHOICES = [
        'LOADED_DIE' => ['value'],
        'REINFORCEMENT' => ['ownCharacter'],
        'CURSED_ROLL' => ['targetSeat'],
        'FORCE_PUSH' => ['targetSeat', 'targetCharacter'],
        'STRIKE' => ['targetSeat', 'targetCharacter'],
        'PIT_TRAP' => ['square'],
        'SPIKE_TRAP' => ['square'],
        'SHADOW_STRIKE' => ['targetSeat', 'targetCharacter'],
        'SOUL_PACT' => ['ownCharacter', 'targetSeat', 'targetCharacter'],
    ];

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
            'play_card' => 'play_card',
            default => 'roll',
        };
        $characters = 'in:' . implode(',', MoveRules::CHARACTERS);
        $character = $request->input('character');
        $card = $request->input('card');
        $fields = match ($type) {
            'roll' => [],
            'move' => ['character'],
            'use_ability' => ['character', ...(is_string($character) ? self::ABILITY_TARGETS[$character] ?? [] : [])],
            'play_card' => ['card', ...(is_string($card) ? self::CARD_CHOICES[$card] ?? [] : [])],
        };
        $input = $this->validator->validate(['idempotencyKey' => $request->header('Idempotency-Key')] + $request->body(), [
            'idempotencyKey' => ['required', 'uuid'],
            'type' => ['required', 'in:roll,move,use_ability,play_card'],
            'expectedVersion' => ['required', 'integer_between:0,2147483647'],
        ] + array_intersect_key([
            'character' => ['required', $characters],
            'card' => ['required', 'in:' . implode(',', CardRules::CODES)],
            'value' => ['required', 'integer_between:1,6'],
            'square' => ['required', 'integer_between:0,51'],
            'ownCharacter' => ['required', $characters],
            'targetSeat' => ['required', 'integer_between:1,4'],
            'targetCharacter' => ['required', $characters],
        ], array_flip($fields)));
        $text = static fn (string $field): ?string => is_string($input[$field] ?? null) ? $input[$field] : null;
        $number = static fn (string $field): ?int => is_numeric($input[$field] ?? null) ? (int) $input[$field] : null;

        $this->commands->handle(
            $gameId,
            $userId,
            new GameAction(
                $type,
                $text('character'),
                $number('targetSeat'),
                $text('targetCharacter'),
                $text('card'),
                $number('value'),
                $number('square'),
                $text('ownCharacter'),
            ),
            $number('expectedVersion') ?? 0,
            $text('idempotencyKey') ?? '',
        );

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, ['Cache-Control' => 'no-store']);
    }
}
