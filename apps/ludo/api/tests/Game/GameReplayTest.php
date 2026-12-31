<?php

declare(strict_types=1);

namespace Ludo\Tests\Game;

use Ludo\Game\GameRepositoryInterface;
use Ludo\Rules\AbilityRules;
use Ludo\Rules\CardRules;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameState;
use Ludo\Rules\MoveRules;
use Ludo\Rules\Transition;
use Ludo\Tests\Support\RoomTestCase;
use Nyx\Container\Container;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Rejeu d'une partie terminée (S3-07, US-18) : GET /api/games/{id}/replay, à partir de `moves`.
 *
 * Les parties sont jouées par le vrai moteur et écrites par le vrai dépôt : l'état attendu à
 * chaque étape est celui que la partie avait à ce moment-là, relevé pendant qu'elle se jouait.
 */
final class GameReplayTest extends RoomTestCase
{
    private const NAMES = ['lina_3', 'sami_7', 'noe_4', 'zoe_5'];

    private Xoshiro256StarStar $chance;

    private Randomizer $random;

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $this->chance = new Xoshiro256StarStar(57);
        $this->random = new Randomizer($this->chance);
        $container->instance(Randomizer::class, $this->random);
    }

    /**
     * INT-REPLAY-01 : chaque étape rejouée est l'état que la partie avait à ce moment, et la
     * dernière donne le classement enregistré à la fin (risque R07). Aucun nouveau tirage.
     *
     * @case INT-REPLAY-01
     */
    public function testEveryStepIsTheStateTheGameHad(): void
    {
        [$game, $seen] = $this->playedGame();
        $before = $this->chance->__serialize();

        $steps = $this->allSteps($game);

        $this->assertSame($this->scalar('SELECT COUNT(*) FROM moves WHERE game_id = ?', [$game]), count($steps));
        $this->assertSame(range(1, count($steps)), array_column($steps, 'seq'));
        $this->assertTrue(count($seen) > 100, 'Une vraie partie, pas trois coups.');
        foreach ($seen as $seq => $expected) {
            $step = $steps[$seq - 1];
            $this->assertSame($expected, [
                'round' => $this->path($step, 'board.round'), 'pieces' => $this->path($step, 'board.pieces'), 'traps' => $this->path($step, 'board.traps'),
                'decks' => $this->path($step, 'board.decks'), 'cardCounts' => $step['cardCounts'], 'turn' => $step['turn'],
            ], "étape $seq");
        }
        $this->assertSame('game_finished', $steps[count($steps) - 1]['type']);
        $types = array_unique(array_column($steps, 'type'));
        foreach (['card_drawn', 'card_played', 'ability_used', 'dice_rolled', 'piece_moved', 'turn_ended'] as $type) {
            $this->assertTrue(in_array($type, $types, true), "La partie contient $type.");
        }
        $this->assertSame($before, $this->chance->__serialize(), 'Le rejeu ne tire rien au sort.');
    }

    /** INT-REPLAY-02 : un spectateur ne reçoit ni main, ni ordre de paquet, ni carte piochée ou volée. @case INT-REPLAY-02 */
    public function testReplayHidesWhatWasSecret(): void
    {
        [$game] = $this->playedGame();
        $this->signUp('curieux_9');

        $response = $this->replay($game, 'limit=200', 'curieux_9');

        $this->assertSame([200, 'private, max-age=60'], [$response['status'], $response['headers']['cache-control'] ?? null]);
        foreach (['randomness', '"hand', '"draw"', '"discard"', 'stolen', '"index"', '@exemple.test'] as $secret) {
            $this->assertStringNotContainsString($secret, $response['raw']);
        }
        foreach ((array) $this->path($response['json'], 'steps') as $step) {
            /** @var array<string, mixed> $step */
            $this->assertSame(['board', 'cardCounts', 'isAutomatic', 'params', 'round', 'seat', 'seq', 'turn', 'type'], $this->keys($step));
            if ($step['type'] === 'card_drawn') {
                $this->assertSame([], $step['params'], 'La carte piochée reste inconnue.');
            }
        }
        // Les événements sont ceux du journal de la partie, au même format.
        $recent = json_decode(json_encode($this->container->get(GameRepositoryInterface::class)->recentEvents($game, 5), JSON_THROW_ON_ERROR), true, 32, JSON_THROW_ON_ERROR);
        $steps = $this->allSteps($game);
        $this->assertSame($recent, array_map(static fn (array $step): array => array_diff_key($step, ['board' => 0, 'cardCounts' => 0, 'turn' => 0]), array_slice($steps, -5)));
    }

    /** INT-REPLAY-03 : pages par numéro d'événement ; joueurs, hôte et date pour l'en-tête. @case INT-REPLAY-03 */
    public function testReplayIsPaged(): void
    {
        [$game] = $this->playedGame();
        $total = $this->scalar('SELECT COUNT(*) FROM moves WHERE game_id = ?', [$game]);

        $first = $this->replay($game)['json'];
        $this->assertSame([$game, $total, 101, 100], [$first['gameId'], $first['totalSteps'], $first['nextFromSeq'], count((array) $first['steps'])], 'Sans paramètre : 100 étapes.');
        $this->assertSame([$this->ids['lina_3'], $this->clock->now()->format('Y-m-d\TH:i:sP')], [$first['hostUserId'], $first['finishedAt']]);
        $this->assertSame([1, 'red', 'lina_3'], [$this->path($first, 'players.0.seat'), $this->path($first, 'players.0.color'), $this->path($first, 'players.0.user.nickname')]);
        $this->assertSame(['color', 'seat', 'user'], $this->keys((array) $this->path($first, 'players.0')));

        $last = $this->replay($game, 'fromSeq=' . ($total - 1) . '&limit=2')['json'];
        $this->assertSame([[$total - 1, $total], null], [array_column((array) $last['steps'], 'seq'), $last['nextFromSeq']], 'La page s\'arrête pile à la fin.');
        $this->assertSame($total, $this->replay($game, 'fromSeq=' . ($total - 2) . '&limit=2')['json']['nextFromSeq'], 'Il reste une étape.');
        $after = $this->replay($game, 'fromSeq=' . ($total + 1))['json'];
        $this->assertSame([[], null], [$after['steps'], $after['nextFromSeq']]);
        foreach (['fromSeq=0', 'limit=0', 'limit=201', 'fromSeq=abc'] as $query) {
            $this->assertRefused(422, 'VALIDATION_FAILED', $this->replay($game, $query), $query);
        }
    }

    /** INT-REPLAY-04 : sans jeton, partie inconnue, salle d'attente, partie en cours. @case INT-REPLAY-04 */
    public function testReplayIsRefusedBeforeTheEnd(): void
    {
        $game = $this->readyRoom(...array_slice(self::NAMES, 0, 3));
        $this->assertRefused(401, 'UNAUTHENTICATED', $this->call('GET', "/api/games/$game/replay"), 'sans jeton');
        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->replay(999_999), 'partie inconnue');
        $this->assertRefused(409, 'GAME_NOT_FINISHED', $this->replay($game), 'salle d\'attente');
        $this->start('lina_3', $game);
        $this->assertRefused(409, 'GAME_NOT_FINISHED', $this->replay($game), 'partie en cours : le rejeu montrerait le jeu des autres');
    }

    /**
     * INT-REPLAY-05 : un historique incomplet est refusé, jamais montré faux. Deux cas : le
     * réducteur ne peut pas l'appliquer, ou il aboutit à un autre classement que celui enregistré.
     *
     * @case INT-REPLAY-05
     */
    public function testIncompleteHistoryIsRefused(): void
    {
        [$game] = $this->playedGame();
        $this->db->execute('UPDATE game_players SET final_progress = final_progress + 1 WHERE game_id = ? AND seat = 1', [$game]);
        $this->assertRefused(409, 'REPLAY_UNAVAILABLE', $this->replay($game), 'classement différent');
        $this->db->execute('UPDATE game_players SET final_progress = final_progress - 1 WHERE game_id = ? AND seat = 1', [$game]);
        $this->assertSame(200, $this->replay($game)['status']);

        $this->db->execute('DELETE FROM moves WHERE game_id = ? AND type = \'card_drawn\'', [$game]);
        $this->assertRefused(409, 'REPLAY_UNAVAILABLE', $this->replay($game), 'événements manquants');
        $this->db->execute('DELETE FROM moves WHERE game_id = ? AND type <> \'game_finished\'', [$game]);
        $this->assertRefused(409, 'REPLAY_UNAVAILABLE', $this->replay($game), 'début manquant');
        $this->db->execute('UPDATE moves SET type = \'game_started\' WHERE game_id = ?', [$game]);
        $this->assertRefused(409, 'REPLAY_UNAVAILABLE', $this->replay($game), 'tirages manquants');
        $this->db->execute('DELETE FROM moves WHERE game_id = ?', [$game]);
        $this->assertRefused(409, 'REPLAY_UNAVAILABLE', $this->replay($game), 'aucun événement');
    }

    /**
     * Partie jouée au hasard jusqu'au bout, avec cartes, capacités, tours automatiques et un abandon.
     *
     * @return array{int, array<int, array<string, mixed>>} partie, et projection publique attendue par numéro d'événement
     */
    private function playedGame(): array
    {
        $game = $this->readyRoom(...self::NAMES);
        $this->assertSame(200, $this->start('lina_3', $game)['status']);
        $games = $this->container->get(GameRepositoryInterface::class);
        $state = $games->state($game) ?? throw new \LogicException('Partie sans état.');
        $seq = $this->scalar('SELECT MAX(seq) FROM moves WHERE game_id = ?', [$game]);
        $seen = [$seq => $this->expected($state)];
        for ($step = 0; $state->result === null; ++$step) {
            $this->assertTrue($step < 3000, 'La partie doit se terminer.');
            $transition = $step === 150 ? $this->container->get(GameEngine::class)->abandon($state, $state->activeSeats()[1]) : $this->playRandomly($state);
            $games->record($game, $transition, null, null, $this->clock->now());
            $state = $transition->state;
            $seq += count($transition->events);
            $seen[$seq] = $this->expected($state);
        }

        return [$game, $seen];
    }

    private function playRandomly(GameState $state): Transition
    {
        $engine = $this->container->get(GameEngine::class);
        $seat = $state->turn['seat'];
        if ($this->random->getInt(1, 20) === 1) {
            return $engine->timeout($state);
        }
        if ($state->turn['state'] === 'action' && !$state->turn['cardPlayed'] && $state->players[$seat]['hand'] !== []) {
            $card = $state->players[$seat]['hand'][0];
            $play = $this->container->get(CardRules::class)->plays($card, $seat, $state->pieces, $state->traps, $state->curses(), $state->turn['bonus'])[0] ?? null;
            if ($play !== null) {
                unset($play['moves']);

                return $engine->playCard($state, $seat, $card, $play);
            }
        }
        if ($state->turn['state'] === 'action' && !$state->turn['abilityUsed']) {
            $character = MoveRules::CHARACTERS[$this->random->getInt(0, 3)];
            $hands = array_map(static fn (array $player): int => count($player['hand']), $state->players);
            $target = $this->container->get(AbilityRules::class)->targets($state->pieces, $seat, $character, $hands)[0] ?? null;
            if ($target !== null) {
                return $engine->useAbility($state, $seat, $character, $target['seat'], $target['character']);
            }
        }
        if ($state->turn['state'] !== 'move') {
            return $engine->roll($state, $seat);
        }
        $moves = $this->container->get(MoveRules::class)->legalMoves($state->pieces, $seat, $state->turn['dice']['value'] ?? 0, false, $state->turn['jump'], $state->traps);

        return $engine->move($state, $seat, $moves[$this->random->getInt(0, count($moves) - 1)]['character']);
    }

    /** @return array<string, mixed> ce que le rejeu doit montrer de cet état, écrit ici sans passer par le code testé */
    private function expected(GameState $state): array
    {
        $counts = [];
        foreach ($state->players as $seat => $player) {
            $counts[$seat] = count($player['hand']);
        }

        return [
            'round' => $state->round, 'pieces' => $state->pieces, 'traps' => $state->traps,
            'decks' => [
                'day' => ['drawCount' => count($state->decks['day']['draw']), 'discardCount' => count($state->decks['day']['discard'])],
                'dark' => ['drawCount' => count($state->decks['dark']['draw']), 'discardCount' => count($state->decks['dark']['discard'])],
            ],
            'cardCounts' => $counts,
            'turn' => ['seat' => $state->turn['seat'], 'isBonusTurn' => $state->turn['bonus'], 'dice' => $state->turn['dice']],
        ];
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function replay(int $game, string $query = '', string $name = 'lina_3'): array
    {
        return $this->call('GET', "/api/games/$game/replay" . ($query === '' ? '' : '?' . $query), null, $this->as($name));
    }

    /** @return list<array<string, mixed>> toutes les pages, dans l'ordre */
    private function allSteps(int $game): array
    {
        $steps = [];
        for ($from = 1; $from !== null; $from = is_int($next) ? $next : null) {
            $page = $this->replay($game, "fromSeq=$from&limit=200");
            $this->assertSame(200, $page['status']);
            /** @var list<array<string, mixed>> $found */
            $found = (array) $this->path($page['json'], 'steps');
            array_push($steps, ...$found);
            $next = $page['json']['nextFromSeq'];
        }

        return $steps;
    }

    /**
     * @param array<mixed> $data
     * @return list<int|string>
     */
    private function keys(array $data): array
    {
        $keys = array_keys($data);
        sort($keys);

        return $keys;
    }
}
