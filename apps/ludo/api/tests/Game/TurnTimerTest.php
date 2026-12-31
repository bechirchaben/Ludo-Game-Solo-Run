<?php

declare(strict_types=1);

namespace Ludo\Tests\Game;

use Ludo\Game\GameCommandHandler;
use Ludo\Game\GameFinished;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Game\PlayTimeoutsCommand;
use Ludo\Rules\GameReducer;
use Ludo\Rules\GameState;
use Ludo\Tests\Rules\ScriptedEngine;
use Ludo\Tests\Support\RoomTestCase;
use Nyx\Config\Config;
use Nyx\Console\ConsoleApplication;
use Nyx\Console\ConsoleOutput;
use Nyx\Container\Container;
use Nyx\Database\Connection;
use Nyx\Support\Uuid;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Minuteur, action automatique, exclusion et abandon (S3-04, US-13 et US-14), de la requête à la
 * base. Le choix de l'action automatique et ses effets sont vérifiés par les cas RULE-AUTO et
 * RULE-END ; ici : qui la déclenche, quand, une seule fois, et ce que chacun reçoit.
 *
 * L'horloge est figée : « 30 secondes plus tard » ne fait rien attendre.
 */
final class TurnTimerTest extends RoomTestCase
{
    private const NAMES = ['lina_3', 'sami_7', 'noe_4'];

    private ScriptedEngine $dice;

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $this->dice = new ScriptedEngine(new Xoshiro256StarStar(2027));
        $container->instance(Randomizer::class, new Randomizer($this->dice));
    }

    /** SYNC-13 : l'échéance est la même pour tous et repart à chaque décision (US-13, critère 1). @case SYNC-13 */
    public function testEveryPlayerSeesTheSameDeadline(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        foreach (self::NAMES as $name) {
            $this->assertSame('2027-01-15T18:00:30.000+00:00', $this->path($this->state($name, $game)['json'], 'turnDeadline'), $name);
        }

        $this->clock->advance('+12500 milliseconds');
        $this->hand($game, $first, ['DOUBLE_SPRINT']);
        $played = $this->act($game, $first, ['type' => 'play_card', 'card' => 'DOUBLE_SPRINT']);
        $this->assertSame([200, '2027-01-15T18:00:42.500+00:00'], [$played['status'], $this->path($played['json'], 'turnDeadline')], 'une carte jouée ouvre une nouvelle décision');

        $this->clock->advance('+10 seconds');
        $this->dice->willRoll(6);
        $rolled = $this->act($game, $first, ['type' => 'roll']);
        $this->assertSame(['move', '2027-01-15T18:00:52.500+00:00'], [$this->path($rolled['json'], 'turn.state'), $this->path($rolled['json'], 'turnDeadline')]);

        // Un refus ne donne pas de temps en plus.
        $this->clock->advance('+5 seconds');
        $this->act($game, $first, ['type' => 'roll']);
        $this->assertSame('2027-01-15T18:00:52.500+00:00', $this->path($this->state(self::NAMES[0], $game)['json'], 'turnDeadline'));
    }

    /** SYNC-09 : à l'échéance, l'interrogation de n'importe quel joueur joue une action automatique, une seule (US-13, critère 2 ; C4). @case SYNC-09 */
    public function testPollingPlaysTheAutomaticAction(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $witness = self::NAMES[$first % 3];
        $version = $this->version($game);
        $this->dice->willRoll(6);

        $this->clock->advance('+29999 milliseconds');
        $this->assertSame(304, $this->state($witness, $game, (string) $version)['status'], 'une milliseconde trop tôt');
        $this->clock->advance('+1 millisecond');
        $expired = $this->state($witness, $game, (string) $version);

        $this->assertSame([200, $version + 1, $first, 'move', '2027-01-15T18:01:00.000+00:00'], [
            $expired['status'], $this->path($expired['json'], 'version'), $this->path($expired['json'], 'turn.seat'),
            $this->path($expired['json'], 'turn.state'), $this->path($expired['json'], 'turnDeadline'),
        ], 'le lancer seulement : le choix du coup a son propre délai');
        $last = array_slice((array) $this->path($expired['json'], 'recentEvents'), -1)[0];
        $this->assertSame(['dice_rolled', $first, true], [$last['type'], $last['seat'], $last['isAutomatic']]);
        foreach (self::NAMES as $name) {
            $this->assertSame(304, $this->state($name, $game, (string) ($version + 1))['status'], 'rien de plus au même instant');
        }

        // Personne n'a interrogé pendant 10 minutes : une seule action au retour, pas vingt.
        $this->clock->advance('+10 minutes');
        $moved = $this->state($witness, $game, (string) ($version + 1));
        $last = array_slice((array) $this->path($moved['json'], 'recentEvents'), -1)[0];
        $this->assertSame([$version + 2, 'piece_moved', 'horse', true], [$this->path($moved['json'], 'version'), $last['type'], $last['params']['character'], $last['isAutomatic']]);
        $this->assertSame('2027-01-15T18:11:00.000+00:00', $this->path($moved['json'], 'turnDeadline'), 'la nouvelle échéance part de maintenant');

        // Un non-membre ne déclenche rien.
        $this->signUp('zoe_5');
        $this->clock->advance('+31 seconds');
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->state('zoe_5', $game), 'pas membre');
        $this->assertSame($version + 2, $this->version($game));
    }

    /** SYNC-14 : une action envoyée après l'échéance arrive trop tard : l'automatique est jouée, l'autre refusée (C3). @case SYNC-14 */
    public function testLateActionLosesToTheAutomaticOne(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $version = $this->version($game);
        $key = Uuid::v4();
        $this->dice->willRoll(6);
        $roll = ['type' => 'roll', 'expectedVersion' => $version];
        $this->assertSame(200, $this->send($game, $first, $roll, $key)['status']);
        $this->clock->advance('+30 seconds');

        $late = $this->send($game, $first, ['type' => 'move', 'character' => 'thief', 'expectedVersion' => $version + 1]);

        $this->assertRefused(409, 'STALE_VERSION', $late, 'trop tard');
        $this->assertSame(['expectedVersion' => $version + 1, 'currentVersion' => $version + 2], $this->path($late['json'], 'error.details'));
        $this->assertSame([['dice_rolled', false], ['piece_moved', true]], $this->events($game, 2), 'le refus n\'annule pas l\'action automatique');
        $this->assertSame(0, $this->scalar('SELECT MAX(seq) - COUNT(*) FROM moves WHERE game_id = ?', [$game]), 'numéros sans trou');
        // Renvoi du premier lancer, déjà appliqué : toujours 200, sans second effet.
        $this->assertSame([200, $version + 2], [$this->send($game, $first, $roll, $key)['status'], $this->version($game)]);
    }

    /** SYNC-15 : partie verrouillée à l'échéance → 503 à réessayer, rien d'écrit. @case SYNC-15 */
    public function testExpiryWaitsForTheLock(): void
    {
        $game = $this->startedGame();
        $version = $this->version($game);
        $this->clock->advance('+30 seconds');
        $other = Connection::fromConfig($this->container->get(Config::class));

        [$busy, $tick] = $other->transaction(function () use ($other, $game): array {
            $other->select('SELECT id FROM games WHERE id = ? FOR UPDATE', [$game]);

            return [$this->state(self::NAMES[0], $game), $this->tick()];
        });

        $this->assertRefused(503, 'GAME_BUSY', $busy, 'verrou tenu');
        $this->assertSame([0, '', ''], $tick, 'timers:tick laisse la partie au prochain passage');
        $this->assertSame($version, $this->version($game));
    }

    /** SYNC-16 : une demande qui obtient le verrou après une autre relit l'échéance et ne joue rien (C4). @case SYNC-16 */
    public function testDeadlineIsCheckedAgainUnderTheLock(): void
    {
        $game = $this->startedGame();
        $commands = $this->container->get(GameCommandHandler::class);
        $version = $this->version($game);
        $this->assertFalse($commands->expire($game), 'pas encore');
        $this->clock->advance('+30 seconds');

        $this->assertSame([true, false, false], [$commands->expire($game), $commands->expire($game), $commands->expire($game + 1000)]);
        $this->assertSame($version + 1, $this->version($game));
    }

    /**
     * SYNC-08 : tous les onglets fermés, `timers:tick` fait avancer la partie jusqu'au bout :
     * exclusions après 3 tours automatiques, puis victoire du dernier, webhook compris (US-13, critère 3).
     *
     * @case SYNC-08
     */
    public function testTickFinishesAnAbandonedGame(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$second, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $this->record(GameFinished::class);
        $this->assertSame([0, '', ''], $this->tick(), 'rien à faire : muette');
        $games = $this->container->get(GameRepositoryInterface::class);
        $reducer = $this->container->get(GameReducer::class);

        $ticks = 0;
        while ($this->status($game) === 'in_progress' && $ticks < 60) {
            $this->clock->advance('+30 seconds');
            // Des 1 : personne ne sort de sa base, chaque tour tient en un lancer.
            $this->dice->willRoll(1);
            $this->assertSame([0, "1 action(s) automatique(s) jouée(s).\n", ''], $this->tick());
            ++$ticks;
            if ($ticks === 7) {
                // Le premier joueur est exclu à la fin de son 3e tour ; la partie continue sans lui.
                $view = $this->state(self::NAMES[$second - 1], $game)['json'];
                $players = array_column((array) $this->path($view, 'players'), null, 'seat');
                $this->assertSame(['excluded', 'active', 'active', 2, $second], [$players[$first]['status'], $players[$second]['status'], $players[$third]['status'], $players[$second]['autoTurns'], $this->path($view, 'turn.seat')]);
                $this->assertSame([], array_filter((array) $this->path($view, 'board.pieces'), static fn (mixed $piece): bool => is_array($piece) && $piece['seat'] === $first));
                $this->assertSame($this->clock->now()->format('Y-m-d H:i:s+00'), $this->db->selectOne('SELECT left_at FROM game_players WHERE game_id = ? AND seat = ?', [$game, $first])['left_at'] ?? null);
                $this->assertRefused(403, 'PLAYER_NOT_ACTIVE', $this->act($game, $first, ['type' => 'roll']), 'X16');
                // Exclu, il reste lecteur de la partie et peut en rejoindre une autre.
                $this->assertSame(200, $this->state(self::NAMES[$first - 1], $game)['status']);
                $this->assertSame(201, $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as(self::NAMES[$first - 1]))['status']);
                $this->assertSame(json_encode($games->state($game)?->toArray()), json_encode($reducer->replay($games->history($game))->toArray()), 'rejeu');
            }
        }

        $this->assertSame([8, 'finished'], [$ticks, $this->status($game)]);
        $this->assertSame([[$third, 1, 'active'], [$second, 2, 'excluded'], [$first, 3, 'excluded']], array_map(
            static fn (array $row): array => array_values($row),
            $this->db->select('SELECT seat, final_rank, status FROM game_players WHERE game_id = ? ORDER BY final_rank', [$game]),
        ));
        $this->assertSame('last_player_standing', $this->path($this->state(self::NAMES[$third - 1], $game)['json'], 'result.endReason'));
        $this->assertCount(1, $this->events);
        $this->assertSame([0, '', ''], $this->tick(), 'une partie finie n\'a plus d\'échéance');
        $this->assertNull($this->path($this->state(self::NAMES[$third - 1], $game)['json'], 'turnDeadline'));
    }

    /** SYNC-18 : une partie illisible est signalée et n'empêche pas les autres d'avancer. @case SYNC-18 */
    public function testOneBrokenGameDoesNotStopTheTick(): void
    {
        $broken = $this->startedGame();
        $this->clock->advance('+1 second');
        $healthy = $this->startedGame(['zoe_5', 'tom_6', 'eva_8']);
        $version = $this->version($healthy);
        $this->db->execute('DELETE FROM game_states WHERE game_id = ?', [$broken]);
        $this->clock->advance('+30 seconds');

        [$status, $said, $error] = $this->tick();

        $this->assertSame([1, "1 action(s) automatique(s) jouée(s).\n", $version + 1], [$status, $said, $this->version($healthy)]);
        $this->assertStringContainsString("Partie $broken", $error);
    }

    /** INT-GAME-01 : abandon hors de son tour : plateau, cartes, minuteur inchangé, joueur libre (US-14 ; C7). @case INT-GAME-01 */
    public function testAbandonOutOfTurn(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$gone, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $this->edit($game, static function (GameState $state) use ($gone, $first): void {
            $state->traps = [['square' => 5, 'ownerSeat' => $gone, 'card' => 'PIT_TRAP'], ['square' => 6, 'ownerSeat' => $first, 'card' => 'PIT_TRAP']];
        });
        $version = $this->version($game);
        $this->clock->advance('+10 seconds');

        $left = $this->leave(self::NAMES[$gone - 1], $game);

        $this->assertSame([204, '', $version + 1], [$left['status'], $left['raw'], $this->version($game)]);
        $view = $this->state(self::NAMES[$third - 1], $game)['json'];
        $players = array_column((array) $this->path($view, 'players'), null, 'seat');
        $this->assertSame(['abandoned', 0], [$players[$gone]['status'], $players[$gone]['cardCount']]);
        $this->assertCount(8, (array) $this->path($view, 'board.pieces'));
        $this->assertSame([$first], array_column((array) $this->path($view, 'board.traps'), 'ownerSeat'));
        $this->assertSame([$first, '2027-01-15T18:00:30.000+00:00'], [$this->path($view, 'turn.seat'), $this->path($view, 'turnDeadline')], 'le joueur au trait ne gagne pas de temps');
        $this->assertSame([['player_abandoned', false]], $this->events($game, 1));

        // Quitter deux fois ne change rien, et le joueur peut aller ailleurs.
        $this->assertSame([204, $version + 1], [$this->leave(self::NAMES[$gone - 1], $game)['status'], $this->version($game)]);
        $this->assertSame(201, $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as(self::NAMES[$gone - 1]))['status']);
        // Le coup décidé sur la version d'avant est refusé : l'état a changé (C7).
        $this->assertRefused(409, 'STALE_VERSION', $this->send($game, $first, ['type' => 'roll', 'expectedVersion' => $version]), 'C7');
    }

    /** INT-GAME-02 : abandon pendant son tour : au suivant, avec 30 secondes ; puis le dernier présent gagne (US-14, critère 2). @case INT-GAME-02 */
    public function testAbandonDuringTheTurnThenLastPlayerWins(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$second, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $this->record(GameFinished::class);
        $this->clock->advance('+10 seconds');

        $this->assertSame(204, $this->leave(self::NAMES[$first - 1], $game)['status']);
        $view = $this->state(self::NAMES[$second - 1], $game)['json'];
        $this->assertSame([$second, '2027-01-15T18:00:40.000+00:00', []], [$this->path($view, 'turn.seat'), $this->path($view, 'turnDeadline'), $this->events]);

        $this->assertSame(204, $this->leave(self::NAMES[$third - 1], $game)['status']);
        $end = $this->state(self::NAMES[$second - 1], $game)['json'];
        $this->assertSame(['finished', 'last_player_standing', null], [$this->path($end, 'status'), $this->path($end, 'result.endReason'), $this->path($end, 'turnDeadline')]);
        $this->assertSame([$second, $third, $first], array_column((array) $this->path($end, 'result.ranking'), 'seat'), 'le premier parti est dernier');
        $this->assertCount(1, $this->events);
        $this->assertSame(204, $this->leave(self::NAMES[$second - 1], $game)['status'], 'partie finie : sans effet');
        $this->assertSame(1, $this->path($this->call('GET', '/api/me', null, $this->as(self::NAMES[$second - 1]))['json'], 'stats.wins'));
    }

    /** INT-GAME-03 : abandon après l'échéance : l'action automatique est jouée d'abord. @case INT-GAME-03 */
    public function testAbandonAfterTheDeadline(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        $version = $this->version($game);
        $this->dice->willRoll(6);
        $this->clock->advance('+30 seconds');

        $this->assertSame(204, $this->leave(self::NAMES[$first - 1], $game)['status']);

        $this->assertSame([['dice_rolled', true], ['player_abandoned', false], ['turn_ended', false], ['card_drawn', false]], $this->events($game, 4));
        $this->assertSame($version + 2, $this->version($game));
    }

    /** SYNC-17 : adversaire tombé dans une Fosse : le même joueur rejoue, avec un nouveau délai. @case SYNC-17 */
    public function testSamePlayerAgainGetsANewDelay(): void
    {
        $game = $this->startedGame();
        $first = $this->turnSeat($game);
        [$second, $third] = [$first % 3 + 1, ($first + 1) % 3 + 1];
        $this->leave(self::NAMES[$third - 1], $game);
        $this->edit($game, static function (GameState $state) use ($first, $second): void {
            $state->players[$first]['hand'] = ['STRIKE', 'STRIKE', 'STRIKE', 'STRIKE'];
            $state->players[$second]['skip'] = true;
        });
        $this->clock->advance('+20 seconds');
        $this->dice->willRoll(1);

        $again = $this->act($game, $first, ['type' => 'roll'])['json'];

        $this->assertSame([$first, 'action', '2027-01-15T18:00:50.000+00:00'], [$this->path($again, 'turn.seat'), $this->path($again, 'turn.state'), $this->path($again, 'turnDeadline')]);
    }

    /** @param list<string> $names */
    private function startedGame(array $names = self::NAMES): int
    {
        $game = $this->readyRoom(...$names);
        $this->assertSame(200, $this->start($names[0], $game)['status']);

        return $game;
    }

    /** `timers:tick`, comme le planificateur. @return array{int, string, string} code, sortie, erreurs */
    private function tick(): array
    {
        $out = fopen('php://memory', 'w+') ?: throw new \RuntimeException('Mémoire indisponible.');
        $err = fopen('php://memory', 'w+') ?: throw new \RuntimeException('Mémoire indisponible.');
        $console = new ConsoleApplication();
        $console->register($this->container->get(PlayTimeoutsCommand::class));
        $status = $console->run(['nyx', 'timers:tick'], new ConsoleOutput($out, $err));

        return [$status, (string) stream_get_contents($out, null, 0), (string) stream_get_contents($err, null, 0)];
    }

    /**
     * @param array<string, mixed> $action
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function act(int $game, int $seat, array $action): array
    {
        return $this->send($game, $seat, $action + ['expectedVersion' => $this->version($game)]);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function send(int $game, int $seat, array $body, ?string $key = null): array
    {
        return $this->call('POST', "/api/games/$game/actions", $body, $this->as(self::NAMES[$seat - 1]) + ['Idempotency-Key' => $key ?? Uuid::v4()]);
    }

    private function turnSeat(int $game): int
    {
        return $this->scalar('SELECT state->\'turn\'->>\'seat\' FROM game_states WHERE game_id = ?', [$game]);
    }

    /** Derniers événements écrits. @return list<array{string, bool}> type, automatique */
    private function events(int $game, int $count): array
    {
        $rows = $this->db->select('SELECT type, is_automatic FROM moves WHERE game_id = ? ORDER BY seq DESC LIMIT ?', [$game, $count]);

        return array_map(static fn (array $row): array => [(string) $row['type'], $row['is_automatic'] === true], array_reverse($rows));
    }

    /** @param list<string> $cards */
    private function hand(int $game, int $seat, array $cards): void
    {
        $this->edit($game, static function (GameState $state) use ($seat, $cards): void {
            $state->players[$seat]['hand'] = $cards;
        });
    }

    /** Prépare une situation en écrivant l'état courant. @param \Closure(GameState): void $change */
    private function edit(int $game, \Closure $change): void
    {
        $state = $this->container->get(GameRepositoryInterface::class)->state($game) ?? throw new \LogicException('Partie sans état.');
        $change($state);
        $this->db->execute('UPDATE game_states SET state = ? WHERE game_id = ?', [$state->toArray(), $game]);
    }
}
