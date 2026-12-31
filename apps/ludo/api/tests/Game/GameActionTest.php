<?php

declare(strict_types=1);

namespace Ludo\Tests\Game;

use Ludo\Game\BoardProjection;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Game\GameViewBuilder;
use Ludo\Lobby\GameRoomRepositoryInterface;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameReducer;
use Ludo\Rules\GameState;
use Ludo\Rules\MoveRules;
use Ludo\Tests\Rules\ScriptedEngine;
use Ludo\Tests\Support\RacingGameRepository;
use Ludo\Tests\Support\RoomTestCase;
use Nyx\Config\Config;
use Nyx\Container\Container;
use Nyx\Database\Connection;
use Nyx\Support\Uuid;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Actions de jeu (S2-08, US-10 et US-11) : POST /api/games/{id}/actions, de la requête à la
 * base. Les règles elles-mêmes sont vérifiées par les cas RULE-.
 *
 * Contrat : submitAction ; refus X1 à X17 : machines-a-etats.md § 6 ; concurrence.md § 5.
 * Les lancers sont choisis (`$this->dice`), les autres tirages ont une graine fixe.
 */
final class GameActionTest extends RoomTestCase
{
    private const NAMES = ['lina_3', 'sami_7', 'noe_4'];

    private ScriptedEngine $dice;

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $this->dice = new ScriptedEngine(new Xoshiro256StarStar(2027));
        $container->instance(Randomizer::class, new Randomizer($this->dice));
    }

    /** INT-ACTION-01 : lancer un 6, sortir un personnage, relancer ; tout est écrit et rendu. @case INT-ACTION-01 */
    public function testRollThenMove(): void
    {
        $game = $this->startedGame();
        $version = $this->version($game);
        $first = $this->turnSeat($game);
        $this->dice->willRoll(6);

        $rolled = $this->act($game, $first, ['type' => 'roll', 'value' => 1]);

        $this->assertSame([200, $version + 1, 'no-store'], [$rolled['status'], $this->path($rolled['json'], 'version'), $rolled['headers']['cache-control'] ?? null]);
        $this->assertSame([
            'seat' => $first, 'state' => 'move', 'isBonusTurn' => false, 'cardPlayed' => false, 'abilityUsed' => false, 'jumpReady' => false, 'consecutiveSixes' => 1,
            'dice' => ['raw' => 6, 'value' => 6, 'forced' => false],
            'legalMoves' => array_map(static fn (string $character): array => ['character' => $character, 'to' => 0], ['horse', 'knight', 'mage', 'thief']),
        ], $this->path($rolled['json'], 'turn'), 'La valeur vient du serveur : celle du client est ignorée.');

        $moved = $this->act($game, $first, ['type' => 'move', 'character' => 'mage']);

        $this->assertSame([200, $version + 2, 'bonus_roll', []], [$moved['status'], $this->path($moved['json'], 'version'), $this->path($moved['json'], 'turn.state'), $this->path($moved['json'], 'turn.legalMoves')]);
        $pieces = $this->path($moved['json'], 'board.pieces');
        $this->assertTrue(is_array($pieces) && in_array(['seat' => $first, 'character' => 'mage', 'progress' => 0], $pieces, true));
        $this->assertCount(12, $pieces);

        // Un lancer sans coup possible termine le tour ; le joueur suivant pioche.
        $this->state(self::NAMES[$first - 1], $game);
        $this->place($game, [[$first, 'mage', -1]]);
        $this->dice->willRoll(3);
        $ended = $this->act($game, $first, ['type' => 'roll']);
        $next = $first % 3 + 1;
        $this->assertSame([$next, 'action', null], [$this->path($ended['json'], 'turn.seat'), $this->path($ended['json'], 'turn.state'), $this->path($ended['json'], 'turn.dice')]);
        $this->assertSame(
            ['game_started', 'card_drawn', 'dice_rolled', 'piece_moved', 'dice_rolled', 'turn_ended', 'card_drawn'],
            array_column((array) $this->path($ended['json'], 'recentEvents'), 'type'),
        );
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], array_column((array) $this->path($ended['json'], 'recentEvents'), 'seq'));
        $this->assertSame([null, $first, $first, $first, $first, $first, $next], array_column((array) $this->path($ended['json'], 'recentEvents'), 'seat'));
        // La carte piochée par le suivant reste secrète pour les autres.
        $drawn = $this->path($ended['json'], 'recentEvents.6.params');
        $this->assertSame([], $drawn);
        $this->assertStringNotContainsString('randomness', $ended['raw']);
    }

    /** INT-X1-01 : hors de son tour → 403, rien d'écrit, refus journalisé sans le corps reçu. @case INT-X1-01 */
    public function testActionOutOfTurnIsRefusedAndLogged(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $other = $first % 3 + 1;
        $before = $this->footprint($game);

        $refused = $this->act($game, $other, ['type' => 'roll', 'note' => 'texte libre']);

        $this->assertRefused(403, 'NOT_YOUR_TURN', $refused, 'hors tour');
        $this->assertSame(['currentSeat' => $first], $this->path($refused['json'], 'error.details'));
        $this->assertSame($before, $this->footprint($game));
        $logs = $this->db->select('SELECT user_id, game_id, method, path, http_status, error_code, details, created_at FROM action_logs');
        $this->assertCount(1, $logs);
        $this->assertSame(['currentSeat' => $first], json_decode((string) $logs[0]['details'], true));
        unset($logs[0]['details']);
        $this->assertSame([
            'user_id' => $this->ids[self::NAMES[$other - 1]], 'game_id' => $game, 'method' => 'POST', 'path' => "/api/games/$game/actions",
            'http_status' => 403, 'error_code' => 'NOT_YOUR_TURN', 'created_at' => '2027-01-15 18:00:00+00',
        ], $logs[0]);
    }

    /** INT-X2-01 à X16-01 : chaque refus a son code, n'écrit rien dans la partie et est journalisé. @case INT-X2-01 */
    public function testEveryRefusalIsLoggedAndWritesNothing(): void
    {
        $waiting = $this->room('zoe_5');
        $response = $this->send($waiting, 'zoe_5', ['type' => 'roll', 'expectedVersion' => $this->version($waiting)]);
        $this->assertRefused(409, 'GAME_NOT_IN_PROGRESS', $response, 'X2 : salle d\'attente');

        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $name = self::NAMES[$first - 1];
        $version = $this->version($game);
        $before = $this->footprint($game);

        $stale = $this->send($game, $name, ['type' => 'roll', 'expectedVersion' => $version - 1]);
        $this->assertRefused(409, 'STALE_VERSION', $stale, 'X3');
        $this->assertSame(['expectedVersion' => $version - 1, 'currentVersion' => $version], $this->path($stale['json'], 'error.details'));
        $this->assertRefused(409, 'STALE_VERSION', $this->send($game, $name, ['type' => 'roll', 'expectedVersion' => $version + 1]), 'X3 : version à venir');
        $this->assertRefused(409, 'WRONG_PHASE', $this->act($game, $first, ['type' => 'move', 'character' => 'mage']), 'X5 : déplacer avant de lancer');
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->send($game, 'zoe_5', ['type' => 'roll', 'expectedVersion' => $version]), 'pas membre');
        $this->assertSame($before, $this->footprint($game));

        $this->dice->willRoll(3);
        $this->place($game, [[$first, 'mage', 5]]);
        $this->act($game, $first, ['type' => 'roll']);
        $before = $this->footprint($game);
        $this->assertRefused(409, 'WRONG_PHASE', $this->act($game, $first, ['type' => 'roll']), 'X6 : relancer');
        $illegal = $this->act($game, $first, ['type' => 'move', 'character' => 'knight']);
        $this->assertRefused(422, 'ILLEGAL_MOVE', $illegal, 'X11 : personnage en base');
        $this->assertSame(['character' => 'knight'], $this->path($illegal['json'], 'error.details'));
        $this->assertSame($before, $this->footprint($game));

        // X16 : un joueur parti (l'état est écrit à la main ; abandon par l'API : INT-GAME-01).
        $gone = $first % 3 + 1;
        $this->edit($game, static function (GameState $state) use ($gone): void {
            $state->players[$gone]['status'] = 'abandoned';
            $state->players[$gone]['autoTurns'] = 2;
            $state->players[$gone]['cursed'] = true;
        });
        $players = array_column((array) $this->path($this->state($name, $game)['json'], 'players'), null, 'seat');
        $this->assertSame([[2, true], [0, false]], array_map(static fn (int $seat): array => [$players[$seat]['autoTurns'], $players[$seat]['isCursed']], [$gone, $first]));
        $this->assertRefused(403, 'PLAYER_NOT_ACTIVE', $this->act($game, $gone, ['type' => 'roll']), 'X16');

        $this->assertSame(
            ['GAME_NOT_IN_PROGRESS', 'STALE_VERSION', 'STALE_VERSION', 'WRONG_PHASE', 'NOT_A_MEMBER', 'WRONG_PHASE', 'ILLEGAL_MOVE', 'PLAYER_NOT_ACTIVE'],
            array_column($this->db->select('SELECT error_code FROM action_logs ORDER BY id'), 'error_code'),
        );
    }

    /** INT-ACTION-02 : requête mal formée → 422 champ par champ, journalisée ; partie inconnue ou sans jeton : non. @case INT-ACTION-02 */
    public function testMalformedRequests(): void
    {
        $game = $this->startedGame();
        $name = self::NAMES[$this->turnSeat($game) - 1];
        $before = $this->footprint($game);
        $cases = [
            'type' => [['type' => 'cheat', 'expectedVersion' => 1], Uuid::v4()],
            'expectedVersion' => [['type' => 'roll'], Uuid::v4()],
            'character' => [['type' => 'move', 'expectedVersion' => 1, 'character' => 'dragon'], Uuid::v4()],
            'idempotencyKey' => [['type' => 'roll', 'expectedVersion' => 1], 'pas-un-uuid'],
            // Une capacité dit qui la joue, et sa cible si elle en a une.
            'targetSeat' => [['type' => 'use_ability', 'expectedVersion' => 1, 'character' => 'thief'], Uuid::v4()],
            'targetCharacter' => [['type' => 'use_ability', 'expectedVersion' => 1, 'character' => 'knight', 'targetSeat' => 2, 'targetCharacter' => 'dragon'], Uuid::v4()],
            // Une carte dit laquelle, et ce qu'elle demande.
            'card' => [['type' => 'play_card', 'expectedVersion' => 1, 'card' => 'JOKER'], Uuid::v4()],
            'value' => [['type' => 'play_card', 'expectedVersion' => 1, 'card' => 'LOADED_DIE', 'value' => 7], Uuid::v4()],
            'square' => [['type' => 'play_card', 'expectedVersion' => 1, 'card' => 'PIT_TRAP', 'square' => 52], Uuid::v4()],
            'ownCharacter' => [['type' => 'play_card', 'expectedVersion' => 1, 'card' => 'REINFORCEMENT'], Uuid::v4()],
        ];
        foreach ($cases as $field => [$body, $key]) {
            $response = $this->send($game, $name, $body, $key);
            $this->assertRefused(422, 'VALIDATION_FAILED', $response, $field);
            $this->assertSame([$field], array_keys((array) $this->path($response['json'], 'error.details.fields')));
        }
        $this->assertSame(422, $this->call('POST', "/api/games/$game/actions", ['type' => 'roll', 'expectedVersion' => 1], $this->as($name))['status'], 'clé absente');
        $this->assertSame(11, $this->scalar('SELECT COUNT(*) FROM action_logs'));

        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->send($game + 1000, $name, ['type' => 'roll', 'expectedVersion' => 1]), 'partie inconnue');
        $this->assertSame(401, $this->call('POST', "/api/games/$game/actions", ['type' => 'roll', 'expectedVersion' => 1])['status']);
        $this->assertSame(11, $this->scalar('SELECT COUNT(*) FROM action_logs'));
        $this->assertSame($before, $this->footprint($game));
    }

    /** INT-X17-01 : la même requête renvoyée n'a pas de second effet ; la clé ne sert qu'à une intention. @case INT-X17-01 */
    public function testSameKeyIsAppliedOnce(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $name = self::NAMES[$first - 1];
        $version = $this->version($game);
        $key = Uuid::v4();
        $this->dice->willRoll(6);
        $roll = ['type' => 'roll', 'expectedVersion' => $version];

        $applied = $this->send($game, $name, $roll, $key);
        $after = $this->footprint($game);
        $again = $this->send($game, $name, $roll, strtoupper($key));

        $this->assertSame([200, 200, $applied['json']], [$applied['status'], $again['status'], $again['json']]);
        $this->assertSame($after, $this->footprint($game));

        $current = ['expectedVersion' => $version + 1];
        $other = self::NAMES[$first % 3];
        $this->assertRefused(422, 'IDEMPOTENCY_KEY_REUSED', $this->send($game, $name, ['type' => 'move', 'character' => 'mage'] + $current, $key), 'autre type');
        $this->assertRefused(422, 'IDEMPOTENCY_KEY_REUSED', $this->send($game, $other, $roll, $key), 'autre joueur');
        $moveKey = Uuid::v4();
        $this->assertSame(200, $this->send($game, $name, ['type' => 'move', 'character' => 'mage'] + $current, $moveKey)['status']);
        $this->assertSame(200, $this->send($game, $name, ['type' => 'move', 'character' => 'mage'] + $current, $moveKey)['status']);
        $this->assertRefused(422, 'IDEMPOTENCY_KEY_REUSED', $this->send($game, $name, ['type' => 'move', 'character' => 'thief'] + $current, $moveKey), 'autre personnage');
        $this->assertSame($version + 2, $this->version($game));
    }

    /** INT-ACTION-03 : le 2e personnage arrivé termine la partie : classement figé, état supprimé. @case INT-ACTION-03 */
    public function testVictoryFreezesTheResult(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$second, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $this->place($game, [[$first, 'mage', 56], [$first, 'thief', 54], [$second, 'mage', 20], [$third, 'mage', 40]]);
        $this->dice->willRoll(2);
        $this->act($game, $first, ['type' => 'roll']);
        $key = Uuid::v4();
        $move = ['type' => 'move', 'character' => 'thief', 'expectedVersion' => $this->version($game)];
        $this->clock->advance('+20 seconds');

        $won = $this->send($game, self::NAMES[$first - 1], $move, $key);

        $this->assertSame([200, 'finished', null, null, []], [$won['status'], $this->path($won['json'], 'status'), $this->path($won['json'], 'board'), $this->path($won['json'], 'turn'), $this->path($won['json'], 'me.hand')]);
        $this->assertSame($move['expectedVersion'] + 1, $this->path($won['json'], 'version'), 'Sans nouvelle version, les autres joueurs ne verraient pas la fin.');
        $this->assertSame('pieces_arrived', $this->path($won['json'], 'result.endReason'));
        $ranking = (array) $this->path($won['json'], 'result.ranking');
        $this->assertSame([[1, $first, 2, 112], [2, $third, 0, 40], [3, $second, 0, 20]], array_map(
            static fn (mixed $entry): array => is_array($entry) ? [$entry['rank'], $entry['seat'], $entry['piecesArrived'], $entry['finalProgress']] : [],
            $ranking,
        ));
        $this->assertSame(self::NAMES[$first - 1], $this->path($won['json'], 'result.ranking.0.user.nickname'));
        $this->assertSame(['finished_at' => '2027-01-15 18:00:20+00', 'turn_deadline' => null], $this->db->selectOne('SELECT finished_at, turn_deadline FROM games WHERE id = ?', [$game]));
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM game_states'));

        // Le dernier coup renvoyé par le réseau réussit encore ; un nouveau est refusé.
        $this->assertSame(200, $this->send($game, self::NAMES[$first - 1], $move, $key)['status']);
        $this->assertRefused(409, 'GAME_NOT_IN_PROGRESS', $this->act($game, $second, ['type' => 'roll']), 'partie finie');
        // Les joueurs sont libres, et leur profil compte la partie.
        $this->assertSame(1, $this->path($this->call('GET', '/api/me', null, $this->as(self::NAMES[$first - 1]))['json'], 'stats.wins'));
        $this->assertSame(201, $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as(self::NAMES[$first - 1]))['status']);
    }

    /** INT-ACTION-04 : une partie jouée par l'API se rejoue depuis la base, à l'identique (risque R07). @case INT-ACTION-04 */
    public function testGameCanBeReplayedFromTheDatabase(): void
    {
        $game = $this->startedGame();
        $games = $this->container->get(GameRepositoryInterface::class);
        $reducer = $this->container->get(GameReducer::class);
        for ($step = 0; $step < 90; ++$step) {
            $state = $games->state($game);
            $this->assertTrue($state !== null);
            $view = $this->state(self::NAMES[$state->turn['seat'] - 1], $game)['json'];
            $legal = (array) $this->path($view, 'turn.legalMoves');
            // Avancer l'horloge évite la limite de 120 requêtes par minute.
            $this->clock->advance('+2 seconds');
            $horse = $this->progress($state, $state->turn['seat'], 'horse');
            $canJump = $state->turn['state'] === 'action' && !$state->turn['abilityUsed'] && $horse >= 0 && $horse <= 50;
            $action = $canJump ? ['type' => 'use_ability', 'character' => 'horse'] : ($state->turn['state'] === 'move' ? ['type' => 'move', 'character' => $this->path($view, 'turn.legalMoves.' . (count($legal) - 1) . '.character')] : ['type' => 'roll']);
            $this->assertSame(200, $this->act($game, $state->turn['seat'], $action)['status']);

            $this->assertSame($this->json($games->state($game)), $this->json($reducer->replay($games->history($game))), "rejeu après l'action $step");
        }
        $this->assertSame(0, $this->scalar('SELECT MAX(seq) - COUNT(*) FROM moves WHERE game_id = ?', [$game]), 'numéros sans trou');
        $this->assertTrue($this->scalar('SELECT COUNT(DISTINCT type) FROM moves WHERE game_id = ?', [$game]) >= 5);
    }

    /** INT-ACTION-08 : les 4 capacités par l'API ; la suite du tour en tient compte. @case INT-ACTION-08 */
    public function testAbilities(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $next = $first % 3 + 1;
        // Mêmes distances quelle que soit la place tirée au sort : la cible est à 13 ou à 26 cases.
        $gap = ($next - $first + 4) % 4 * 13;
        $this->place($game, [[$first, 'horse', 10], [$first, 'knight', $gap + 4], [$first, 'mage', $gap + 7], [$next, 'mage', 5]]);
        $version = $this->version($game);

        $pushed = $this->act($game, $first, ['type' => 'use_ability', 'character' => 'knight', 'targetSeat' => $next, 'targetCharacter' => 'mage']);

        $this->assertSame([200, $version + 1, 'action', true, false], [
            $pushed['status'], $this->path($pushed['json'], 'version'), $this->path($pushed['json'], 'turn.state'),
            $this->path($pushed['json'], 'turn.abilityUsed'), $this->path($pushed['json'], 'turn.jumpReady'),
        ]);
        $this->assertTrue(in_array(['seat' => $next, 'character' => 'mage', 'progress' => 2], (array) $this->path($pushed['json'], 'board.pieces'), true));
        $event = array_slice((array) $this->path($pushed['json'], 'recentEvents'), -1)[0];
        $this->assertSame(['ability_used', $first, 2], [$event['type'], $event['seat'], $event['params']['moves'][0]['to']]);

        // X8 : une seule capacité par tour ; X10 et X4 au tour suivant du même joueur.
        $before = $this->footprint($game);
        $this->assertRefused(422, 'ABILITY_ALREADY_USED', $this->act($game, $first, ['type' => 'use_ability', 'character' => 'horse']), 'X8');
        $this->assertSame($before, $this->footprint($game));
        $this->resetTurn($game);
        $invalid = $this->act($game, $first, ['type' => 'use_ability', 'character' => 'knight', 'targetSeat' => $next, 'targetCharacter' => 'mage']);
        $this->assertRefused(422, 'INVALID_TARGET', $invalid, 'X10 : la cible est maintenant trop loin');
        $this->assertSame(['character' => 'knight', 'targetSeat' => $next, 'targetCharacter' => 'mage'], $this->path($invalid['json'], 'error.details'));

        $swapped = $this->act($game, $first, ['type' => 'use_ability', 'character' => 'mage', 'targetSeat' => $next, 'targetCharacter' => 'mage']);
        $this->assertSame(200, $swapped['status']);
        $this->assertTrue(in_array(['seat' => $first, 'character' => 'mage', 'progress' => $gap + 2], (array) $this->path($swapped['json'], 'board.pieces'), true));
        $this->resetTurn($game);

        // Le saut se voit dans la vue de tous ; après le lancer, une capacité est refusée (X4).
        $jumping = $this->act($game, $first, ['type' => 'use_ability', 'character' => 'horse', 'targetSeat' => 9]);
        $this->assertSame([200, true], [$jumping['status'], $this->path($jumping['json'], 'turn.jumpReady')], 'Une cible en trop est ignorée.');
        $this->dice->willRoll(2);
        $this->act($game, $first, ['type' => 'roll']);
        $this->assertRefused(409, 'WRONG_PHASE', $this->act($game, $first, ['type' => 'use_ability', 'character' => 'horse']), 'X4');
        $this->assertRefused(403, 'NOT_YOUR_TURN', $this->act($game, $next, ['type' => 'use_ability', 'character' => 'horse']), 'X1');
    }

    /** INT-ACTION-09 : la carte volée n'est connue que du voleur et du volé, et n'est volée qu'une fois (X17, R08). @case INT-ACTION-09 */
    public function testStolenCardStaysSecret(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$victim, $witness] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $gap = ($victim - $first + 4) % 4 * 13;
        $this->place($game, [[$first, 'thief', $gap + 4], [$victim, 'mage', 5]]);
        $this->edit($game, static function (GameState $state) use ($first, $victim): void {
            $state->players[$first]['hand'] = ['REINFORCEMENT'];
            $state->players[$victim]['hand'] = ['ECLIPSE', 'ECLIPSE'];
        });
        $steal = ['type' => 'use_ability', 'character' => 'thief', 'targetSeat' => $victim, 'expectedVersion' => $this->version($game)];
        $key = Uuid::v4();

        $stolen = $this->send($game, self::NAMES[$first - 1], $steal, $key);
        $after = $this->footprint($game);
        $again = $this->send($game, self::NAMES[$first - 1], $steal, $key);

        $this->assertSame([200, 200, ['REINFORCEMENT', 'ECLIPSE'], 'ECLIPSE'], [$stolen['status'], $again['status'], $this->path($stolen['json'], 'me.hand'), $this->path($stolen['json'], 'me.lastStolenCard')]);
        $this->assertSame($after, $this->footprint($game), 'Le vol n\'est pas refait.');
        $this->assertRefused(422, 'IDEMPOTENCY_KEY_REUSED', $this->send($game, self::NAMES[$first - 1], ['targetSeat' => $witness] + $steal, $key), 'autre cible');

        $robbed = $this->state(self::NAMES[$victim - 1], $game);
        $this->assertSame([['ECLIPSE'], 'ECLIPSE'], [$this->path($robbed['json'], 'me.hand'), $this->path($robbed['json'], 'me.lastStolenCard')]);
        $seen = $this->state(self::NAMES[$witness - 1], $game);
        $this->assertNull($this->path($seen['json'], 'me.lastStolenCard'));
        $this->assertStringNotContainsString('ECLIPSE', json_encode($this->path($seen['json'], 'recentEvents'), JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('"index"', $seen['raw'] . $robbed['raw'] . $stolen['raw']);
    }

    /** INT-ACTION-10 : jouer des cartes par l'API : vue de tous, refus X7, X9 et X10, clé d'idempotence (US-09). @case INT-ACTION-10 */
    public function testCards(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $next = $first % 3 + 1;
        $this->place($game, [[$first, 'mage', 10]]);
        $square = ([1 => 0, 13, 26, 39][$first] + 14) % 52;
        $this->edit($game, static function (GameState $state) use ($first): void {
            $state->players[$first]['hand'] = ['SPIKE_TRAP', 'LOADED_DIE', 'CURSED_ROLL'];
        });
        $version = $this->version($game);
        $key = Uuid::v4();
        $trap = ['type' => 'play_card', 'card' => 'SPIKE_TRAP', 'square' => $square, 'targetSeat' => 9, 'expectedVersion' => $version];

        $posed = $this->send($game, self::NAMES[$first - 1], $trap, $key);
        $this->assertSame([200, $version + 1, 'action', true, false, ['LOADED_DIE', 'CURSED_ROLL']], [
            $posed['status'], $this->path($posed['json'], 'version'), $this->path($posed['json'], 'turn.state'),
            $this->path($posed['json'], 'turn.cardPlayed'), $this->path($posed['json'], 'turn.isBonusTurn'), $this->path($posed['json'], 'me.hand'),
        ], 'Un champ en trop est ignoré.');
        // Le piège est public, avec son propriétaire.
        $seen = $this->state(self::NAMES[$next - 1], $game)['json'];
        $this->assertSame([['square' => $square, 'ownerSeat' => $first, 'card' => 'SPIKE_TRAP']], $this->path($seen, 'board.traps'));

        $before = $this->footprint($game);
        $this->assertSame(200, $this->send($game, self::NAMES[$first - 1], $trap, $key)['status'], 'X17');
        $this->assertRefused(422, 'IDEMPOTENCY_KEY_REUSED', $this->send($game, self::NAMES[$first - 1], ['square' => ($square + 1) % 52] + $trap, $key), 'autre case');
        $this->assertRefused(422, 'CARD_ALREADY_PLAYED', $this->act($game, $first, ['type' => 'play_card', 'card' => 'LOADED_DIE', 'value' => 3]), 'X7');
        $this->assertSame($before, $this->footprint($game));
        $this->resetTurn($game);
        $absent = $this->act($game, $first, ['type' => 'play_card', 'card' => 'ECLIPSE']);
        $this->assertRefused(422, 'CARD_NOT_IN_HAND', $absent, 'X9');
        $this->assertSame(['card' => 'ECLIPSE'], $this->path($absent['json'], 'error.details'));
        $invalid = $this->act($game, $first, ['type' => 'play_card', 'card' => 'CURSED_ROLL', 'targetSeat' => $first]);
        $this->assertRefused(422, 'INVALID_TARGET', $invalid, 'X10');
        $this->assertSame(['card' => 'CURSED_ROLL', 'square' => null, 'targetSeat' => $first, 'targetCharacter' => null], $this->path($invalid['json'], 'error.details'));

        $cursed = $this->act($game, $first, ['type' => 'play_card', 'card' => 'CURSED_ROLL', 'targetSeat' => $next]);
        $this->assertSame([true], array_column(array_filter((array) $this->path($cursed['json'], 'players'), static fn (mixed $player): bool => is_array($player) && $player['seat'] === $next), 'isCursed'));
        $this->resetTurn($game);
        $this->assertSame(200, $this->act($game, $first, ['type' => 'play_card', 'card' => 'LOADED_DIE', 'value' => 4])['status']);
        // Dé choisi : la valeur est publique ; son propre piège, case 14, ne se déclenche pas.
        $rolled = $this->act($game, $first, ['type' => 'roll']);
        $this->assertSame(['raw' => 4, 'value' => 4, 'forced' => true], $this->path($rolled['json'], 'turn.dice'));

        // Fosse Piégée : tous voient que le joueur passera son tour.
        $this->edit($game, static function (GameState $state) use ($next): void {
            $state->traps[0] = ['ownerSeat' => $next, 'card' => 'PIT_TRAP'] + $state->traps[0];
        });
        $fallen = $this->act($game, $first, ['type' => 'move', 'character' => 'mage']);
        $this->assertSame([[], [true]], [$this->path($fallen['json'], 'board.traps'), array_column(array_filter((array) $this->path($fallen['json'], 'players'), static fn (mixed $player): bool => is_array($player) && $player['seat'] === $first), 'skipNextTurn')]);
    }

    /** INT-ACTION-11 : la main d'un joueur et l'ordre des paquets n'apparaissent dans aucune réponse faite aux autres (R08). @case INT-ACTION-11 */
    public function testHandsStaySecret(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$second, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        // Chaque main a ses cartes à elle : en trouver une ailleurs prouve une fuite.
        $hands = [$first => ['LOADED_DIE', 'DOUBLE_SPRINT'], $second => ['STRIKE', 'REINFORCEMENT'], $third => ['ECLIPSE', 'FORCE_PUSH']];
        $this->edit($game, static function (GameState $state) use ($hands): void {
            foreach ($hands as $seat => $hand) {
                $state->players[$seat]['hand'] = $hand;
            }
            $state->decks['day'] = ['draw' => ['SPIKE_TRAP', 'SPIKE_TRAP'], 'discard' => ['PIT_TRAP']];
        });
        $this->dice->willRoll(1);
        $responses = [
            $first => [$this->act($game, $first, ['type' => 'roll'])['raw']],
            $second => [$this->act($game, $second, ['type' => 'move', 'character' => 'mage'])['raw']],
            $third => [$this->act($game, $third, ['type' => 'play_card', 'card' => 'ECLIPSE'])['raw']],
        ];
        foreach ($responses as $seat => $received) {
            $received[] = $this->state(self::NAMES[$seat - 1], $game)['raw'];
            $received[] = $this->call('GET', "/api/games/$game", null, $this->as(self::NAMES[$seat - 1]))['raw'];
            $this->assertStringContainsString($hands[$seat][1], $received[1], 'Sa propre main est visible.');
            foreach ($received as $raw) {
                foreach ([...array_merge(...array_values(array_diff_key($hands, [$seat => null]))), 'PIT_TRAP', ...($seat === $second ? [] : ['SPIKE_TRAP'])] as $secret) {
                    $this->assertStringNotContainsString($secret, $raw, "place $seat");
                }
            }
        }
    }

    /** INT-ACTION-05 : partie verrouillée plus de 2 s → 503 à réessayer, rien d'écrit (C8). @case INT-ACTION-05 */
    public function testLockedGameAnswersBusy(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $before = $this->footprint($game);
        $other = Connection::fromConfig($this->container->get(Config::class));

        $busy = $other->transaction(function () use ($other, $game, $first): array {
            $other->select('SELECT id FROM games WHERE id = ? FOR UPDATE', [$game]);

            return $this->act($game, $first, ['type' => 'roll']);
        });

        $this->assertRefused(503, 'GAME_BUSY', $busy, 'verrou tenu');
        $this->assertSame('1', $busy['headers']['retry-after'] ?? null);
        $this->assertSame($before, $this->footprint($game));
        $this->assertSame(200, $this->act($game, $first, ['type' => 'roll'])['status'], 'le verrou est rendu');
    }

    /** INT-ACTION-06 : un journal en panne ne change pas la réponse du joueur. @case INT-ACTION-06 */
    public function testBrokenLogDoesNotHideTheRefusal(): void
    {
        $game = $this->startedGame();
        $other = $this->turnSeat($game) % 3 + 1;
        $this->db->execute('ALTER TABLE action_logs RENAME TO action_logs_en_panne');
        try {
            $refused = $this->act($game, $other, ['type' => 'roll']);
        } finally {
            $this->db->execute('ALTER TABLE action_logs_en_panne RENAME TO action_logs');
        }
        $this->assertRefused(403, 'NOT_YOUR_TURN', $refused, 'journal en panne');
    }

    /** INT-ACTION-07 : la partie finit pendant la lecture d'un autre joueur : il voit la fin, pas une partie sans tour. @case INT-ACTION-07 */
    public function testGameFinishingDuringARead(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $this->place($game, [[$first, 'mage', 56], [$first, 'thief', 54]]);
        $this->dice->willRoll(2);
        $this->act($game, $first, ['type' => 'roll']);
        $engine = $this->container->get(GameEngine::class);
        $games = $this->container->get(GameRepositoryInterface::class);
        $before = $games->state($game) ?? throw new \LogicException('Partie sans état.');
        $racing = new RacingGameRepository($games, fn () => $games->record($game, $engine->move($before, $first, 'thief'), null, null, $this->clock->now()));

        $view = (new GameViewBuilder($this->container->get(GameRoomRepositoryInterface::class), $racing, $this->container->get(MoveRules::class), new BoardProjection(), $this->clock))
            ->build($game, $this->ids[self::NAMES[$first % 3]]);

        $this->assertSame(['finished', null, null, $this->version($game)], [$view['status'], $view['board'], $view['turn'], $view['version']]);
        $this->assertTrue($view['result'] !== null);
    }

    private function startedGame(): int
    {
        $game = $this->readyRoom(...self::NAMES);
        $this->assertSame(200, $this->start(self::NAMES[0], $game)['status']);

        return $game;
    }

    /**
     * Action d'une place, avec la version courante et une clé neuve.
     *
     * @param array<string, mixed> $action
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function act(int $game, int $seat, array $action): array
    {
        return $this->send($game, self::NAMES[$seat - 1], $action + ['expectedVersion' => $this->version($game)]);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function send(int $game, string $name, array $body, ?string $key = null): array
    {
        return $this->call('POST', "/api/games/$game/actions", $body, $this->as($name) + ['Idempotency-Key' => $key ?? Uuid::v4()]);
    }

    private function turnSeat(int $game): int
    {
        return $this->scalar('SELECT state->\'turn\'->>\'seat\' FROM game_states WHERE game_id = ?', [$game]);
    }

    /** Ce qui ne doit pas bouger après un refus. @return array<string, mixed>|null */
    private function footprint(int $game): ?array
    {
        return $this->db->selectOne(
            'SELECT g.version, g.status, s.state, (SELECT COUNT(*) FROM moves m WHERE m.game_id = g.id) AS moves
               FROM games g LEFT JOIN game_states s ON s.game_id = g.id WHERE g.id = ?',
            [$game],
        );
    }

    /** @param list<array{int, string, int}> $positions place, personnage, progression */
    private function place(int $game, array $positions): void
    {
        $this->edit($game, static function (GameState $state) use ($positions): void {
            foreach ($positions as [$seat, $character, $progress]) {
                foreach ($state->pieces as $index => $piece) {
                    if ($piece['seat'] === $seat && $piece['character'] === $character) {
                        $state->pieces[$index]['progress'] = $progress;
                    }
                }
            }
        });
    }

    private function progress(GameState $state, int $seat, string $character): int
    {
        foreach ($state->pieces as $piece) {
            if ($piece['seat'] === $seat && $piece['character'] === $character) {
                return $piece['progress'];
            }
        }

        return -1;
    }

    /** Rend au joueur le début de sa phase Action, comme à son tour suivant. */
    private function resetTurn(int $game): void
    {
        $this->edit($game, static function (GameState $state): void {
            $state->turn = ['state' => 'action', 'cardPlayed' => false, 'abilityUsed' => false, 'jump' => false, 'dice' => null] + $state->turn;
        });
    }

    /** Prépare une situation en écrivant l'état courant. @param \Closure(GameState): void $change */
    private function edit(int $game, \Closure $change): void
    {
        $state = $this->container->get(GameRepositoryInterface::class)->state($game) ?? throw new \LogicException('Partie sans état.');
        $change($state);
        $this->db->execute('UPDATE game_states SET state = ? WHERE game_id = ?', [$state->toArray(), $game]);
    }

    private function json(?GameState $state): string
    {
        return json_encode($state?->toArray(), JSON_THROW_ON_ERROR);
    }
}
