<?php

declare(strict_types=1);

namespace Ludo\Tests\Lobby;

use Ludo\Game\InitialDealer;
use Ludo\Lobby\DatabaseGameRoomRepository;
use Ludo\Lobby\ExpireRoomsCommand;
use Ludo\Tests\Support\ApiTestCase;
use Nyx\Config\Config;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Container\Container;
use Nyx\Database\Connection;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Salle d'attente (S2-05, US-07 et US-08) : prêt, départ, transfert d'hôte, état versionné,
 * lancement et annulation des salles inactives.
 *
 * Contrat : docs/api/openapi.yaml (setReady, startGame, leaveGame, getGameState) ;
 * transitions P3 à P6 : docs/conception/machines-a-etats.md. Horloge figée au 15/01/2027
 * 18:00 UTC ; hasard à graine fixe, donc tirages reproductibles.
 */
final class RoomTest extends ApiTestCase
{
    private const PASSWORD = 'Un-Mot-De-Passe-27';

    /** @var array<string, int> pseudonyme → identifiant */
    private array $ids = [];

    /** @var array<string, string> pseudonyme → jeton */
    private array $tokens = [];

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $container->instance(Randomizer::class, new Randomizer(new Xoshiro256StarStar(2027)));
    }

    /**
     * INT-ROOM-04 : « prêt » fixe une valeur ; la salle devient prête quand 3 joueurs le
     * sont tous, et repasse en attente dès que l'un d'eux ne l'est plus (transition P3).
     *
     * @case INT-ROOM-04
     */
    public function testRoomIsReadyOnlyWhenThreePlayersAreAllReady(): void
    {
        $game = $this->room('lina_3', 'sami_7');

        $first = $this->ready('lina_3', $game);
        $this->assertSame([200, 'waiting', 2], [$first['status'], $this->path($first['json'], 'status'), $this->path($first['json'], 'version')]);
        $this->assertSame([true, false], [$this->path($first['json'], 'players.0.isReady'), $this->path($first['json'], 'players.1.isReady')]);
        $this->assertSame('no-store', $first['headers']['cache-control'] ?? null);

        // Deux joueurs prêts sur deux : il en faut trois.
        $this->assertSame('waiting', $this->path($this->ready('sami_7', $game)['json'], 'status'));
        $this->join('noe_4', $game);
        $this->assertSame('waiting', $this->status($game));
        $all = $this->ready('noe_4', $game);
        $this->assertSame(['ready', 5], [$this->path($all['json'], 'status'), $this->path($all['json'], 'version')]);

        $back = $this->ready('sami_7', $game, false);
        $this->assertSame(['waiting', 6], [$this->path($back['json'], 'status'), $this->path($back['json'], 'version')]);
        $this->assertSame([true, false, true], array_column((array) $this->path($back['json'], 'players'), 'isReady'));
    }

    /**
     * INT-ROOM-04 : redire la même chose ne change rien, pas même la version (sinon chaque
     * joueur rechargerait la salle pour rien).
     *
     * @case INT-ROOM-04
     */
    public function testRepeatingReadyDoesNotCreateAVersion(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $version = $this->path($this->ready('sami_7', $game)['json'], 'version');

        $again = $this->ready('sami_7', $game);

        $this->assertSame([200, $version, true], [$again['status'], $this->path($again['json'], 'version'), $this->path($again['json'], 'players.1.isReady')]);
    }

    /**
     * INT-ROOM-04 : refus de « prêt », sans rien écrire.
     *
     * @case INT-ROOM-04
     */
    public function testReadyRefusals(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $started = $this->readyRoom('noe_4', 'zoe_5', 'tom_6');
        $this->assertSame(200, $this->start('noe_4', $started)['status']);
        $before = $this->scalar('SELECT SUM(version) FROM games');

        $cases = [
            'sans valeur' => [[], $game, 422, 'VALIDATION_FAILED'],
            'texte' => [['isReady' => 'true'], $game, 422, 'VALIDATION_FAILED'],
            'nombre' => [['isReady' => 1], $game, 422, 'VALIDATION_FAILED'],
            'partie inconnue' => [['isReady' => true], $game + 1000, 404, 'GAME_NOT_FOUND'],
            'autre salle' => [['isReady' => true], $started, 403, 'NOT_A_MEMBER'],
        ];
        foreach ($cases as $label => [$body, $id, $status, $code]) {
            $response = $this->call('POST', "/api/games/$id/ready", $body, $this->as('lina_3'));
            $this->assertSame([$status, $code], [$response['status'], $this->path($response['json'], 'error.code')], $label);
        }
        $late = $this->ready('zoe_5', $started, false);
        $this->assertSame([409, 'GAME_ALREADY_STARTED'], [$late['status'], $this->path($late['json'], 'error.code')]);
        $this->assertSame(401, $this->call('POST', "/api/games/$game/ready", ['isReady' => true])['status']);
        $this->assertSame($before, $this->scalar('SELECT SUM(version) FROM games'));
    }

    /**
     * INT-ROOM-04 : l'hôte parti, le rôle passe au joueur **arrivé le plus tôt**, pas à la
     * plus petite place (US-08, critère 2). La place libérée est reprise par le suivant.
     *
     * @case INT-ROOM-04
     */
    public function testHostRoleGoesToTheEarliestArrival(): void
    {
        $game = $this->room('lina_3', 'sami_7', 'noe_4');
        $this->assertSame(204, $this->leave('sami_7', $game)['status']);
        $this->clock->advance('+10 seconds');
        // Zoé reprend la place 2, mais Noé (place 3) est là depuis plus longtemps.
        $this->join('zoe_5', $game);

        $left = $this->leave('lina_3', $game);

        $this->assertSame([204, ''], [$left['status'], $left['raw']]);
        $state = $this->state('noe_4', $game)['json'];
        $this->assertSame($this->ids['noe_4'], $this->path($state, 'hostUserId'));
        $this->assertSame([2, 3], array_column((array) $this->path($state, 'players'), 'seat'));
        $this->assertSame([false, true], array_column((array) $this->path($state, 'players'), 'isHost'));
        $this->assertSame(5, $this->path($state, 'version'), 'Trois arrivées et deux départs.');
        // Lina est libre : elle peut créer une autre partie.
        $this->assertSame(201, $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as('lina_3'))['status']);
    }

    /**
     * INT-ROOM-04 : l'hôte garde son rôle tant qu'il reste, même quand un joueur arrivé au même
     * instant occupe une place plus petite que la sienne.
     *
     * @case INT-ROOM-04
     */
    public function testHostKeepsTheRoleWhenAnotherPlayerLeaves(): void
    {
        $game = $this->room('lina_3', 'sami_7', 'noe_4');
        $this->leave('lina_3', $game);
        $this->assertSame($this->ids['sami_7'], $this->host($game));
        // L'horloge est figée : Zoé, place 1, passerait avant Sami si le rôle était redistribué.
        $this->join('zoe_5', $game);

        $this->leave('noe_4', $game);

        $this->assertSame($this->ids['sami_7'], $this->host($game));
    }

    /**
     * INT-ROOM-04 : le départ d'un joueur qui n'est pas l'hôte ne change pas l'hôte ; quitter
     * deux fois est sans effet ; la salle vide est annulée et sort du salon.
     *
     * @case INT-ROOM-04
     */
    public function testLeavingTwiceIsHarmlessAndAnEmptyRoomIsCancelled(): void
    {
        $game = $this->room('lina_3', 'sami_7');

        $this->assertSame(204, $this->leave('sami_7', $game)['status']);
        $this->assertSame([$this->ids['lina_3'], 'waiting', 2], [$this->host($game), $this->status($game), $this->version($game)]);
        $this->assertSame(204, $this->leave('sami_7', $game)['status']);
        $this->assertSame(2, $this->version($game));

        $this->assertSame(204, $this->leave('lina_3', $game)['status']);
        $this->assertSame(['cancelled', 3, 0], [$this->status($game), $this->version($game), $this->scalar('SELECT COUNT(*) FROM game_players')]);
        $this->assertSame(204, $this->leave('lina_3', $game)['status']);
        $this->assertSame(3, $this->version($game));

        $this->assertSame(0, $this->path($this->call('GET', '/api/games', null, $this->as('lina_3'))['json'], 'pagination.totalItems'));
        $this->assertSame(404, $this->leave('lina_3', $game + 1000)['status']);
        $this->assertSame(401, $this->call('POST', "/api/games/$game/leave")['status']);
    }

    /**
     * INT-ROOM-04 : le statut de la salle est toujours recalculé. Le départ du seul joueur
     * pas prêt rend la salle prête ; à deux, elle ne l'est plus.
     *
     * @case INT-ROOM-04
     */
    public function testRoomStatusFollowsDepartures(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $this->join('zoe_5', $game);
        $this->assertSame('waiting', $this->status($game));

        $this->leave('zoe_5', $game);
        $this->assertSame('ready', $this->status($game));
        $this->leave('sami_7', $game);
        $this->assertSame('waiting', $this->status($game));
    }

    /**
     * INT-ROOM-04 : le rôle d'hôte passe à Sami même si Sami a une autre demande en cours,
     * qui verrouille son compte : pas d'attente croisée entre les deux verrous.
     *
     * @case INT-ROOM-04
     */
    public function testHostTransferDoesNotWaitForTheNextHostRequest(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $other = Connection::fromConfig($this->container->get(Config::class));

        $left = $other->transaction(function () use ($other, $game): array {
            (new DatabaseGameRoomRepository($other))->lockPlayer($this->ids['sami_7']);

            return $this->leave('lina_3', $game);
        });

        $this->assertSame([204, $this->ids['sami_7']], [$left['status'], $this->host($game)]);
    }

    /**
     * INT-ROOM-04 : partie lancée, le départ devient un abandon, dont les effets (pions,
     * pièges, tour, victoire) viennent du moteur : refusé d'ici là (S3-04).
     *
     * @case INT-ROOM-04
     */
    public function testLeavingAStartedGameIsRefusedForNow(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $this->start('lina_3', $game);

        $response = $this->leave('sami_7', $game);

        $this->assertSame([409, 'GAME_ALREADY_STARTED'], [$response['status'], $this->path($response['json'], 'error.code')]);
        $this->assertSame(3, $this->scalar('SELECT COUNT(*) FROM game_players WHERE status = \'active\''));
    }

    /**
     * SYNC-01 : `since` égal à la version courante → 304 sans corps, en salle comme en partie.
     *
     * @case SYNC-01
     */
    public function testStateAnswers304ForTheCurrentVersion(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $this->assertNotModified($this->state('sami_7', $game, (string) $this->version($game)));

        $this->start('lina_3', $game);
        $this->assertNotModified($this->state('sami_7', $game, (string) $this->version($game)));
    }

    /**
     * SYNC-02 : `since` plus petit, plus grand ou absent → état complet, avec l'heure du
     * serveur à la milliseconde (le client en déduit l'écart d'horloge, SYNC-12).
     *
     * @case SYNC-02
     */
    public function testStateIsCompleteForAnyOtherVersion(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $this->clock->advance('+250 milliseconds');

        foreach ([null, '0', '2'] as $since) {
            $full = $this->state('sami_7', $game, $since);
            $label = 'since=' . ($since ?? 'absent');
            $this->assertSame([200, 1, 2], [$full['status'], $this->path($full['json'], 'version'), $this->path($full['json'], 'me.seat')], $label);
            $this->assertSame('2027-01-15T18:00:00.250+00:00', $this->path($full['json'], 'serverTime'), $label);
            $this->assertSame('no-store', $full['headers']['cache-control'] ?? null, $label);
        }
        foreach (['-1', 'abc'] as $since) {
            $this->assertSame(422, $this->state('sami_7', $game, $since)['status'], "since=$since");
        }
    }

    /**
     * SYNC-03 : un joueur qui n'est pas membre est refusé **avant** le 304, même avec la bonne
     * version : il ne peut pas savoir quand la partie bouge.
     *
     * @case SYNC-03
     */
    public function testStateIsRefusedToStrangersEvenWithTheRightVersion(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $this->signUp('zoe_5');

        $foreign = $this->state('zoe_5', $game, '1');

        $this->assertSame([403, 'NOT_A_MEMBER'], [$foreign['status'], $this->path($foreign['json'], 'error.code')]);
        $this->assertSame(404, $this->state('sami_7', $game + 1000)['status']);
        $this->assertSame(401, $this->call('GET', "/api/games/$game/state")['status']);
    }

    /**
     * INT-ROOM-05 : lancement refusé (X13, X14), sans rien écrire : moins de 3 joueurs,
     * 3 joueurs pas tous prêts, demandeur qui n'est pas l'hôte ou pas dans la salle.
     *
     * @case INT-ROOM-05
     */
    public function testStartRefusals(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $this->signUp('zoe_5');
        $this->ready('lina_3', $game);
        $this->ready('sami_7', $game);
        $this->assertRefused(409, 'NOT_ENOUGH_PLAYERS', $this->start('lina_3', $game), 'deux joueurs prêts');

        $this->join('noe_4', $game);
        $this->assertRefused(409, 'NOT_ENOUGH_PLAYERS', $this->start('lina_3', $game), 'trois joueurs, dont un pas prêt');
        $this->ready('noe_4', $game);
        $version = $this->version($game);

        $this->assertRefused(403, 'NOT_HOST', $this->start('sami_7', $game), 'pas l\'hôte');
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->start('zoe_5', $game), 'pas dans la salle');
        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->start('lina_3', $game + 1000), 'partie inconnue');
        $this->assertSame(401, $this->call('POST', "/api/games/$game/start")['status']);
        $this->assertSame([$version, 'ready', 0], [$this->version($game), $this->status($game), $this->scalar('SELECT COUNT(*) FROM moves')]);

        $this->assertSame(200, $this->start('lina_3', $game)['status']);
        $this->assertRefused(409, 'GAME_ALREADY_STARTED', $this->start('lina_3', $game), 'déjà lancée');
        $this->assertSame(1, $this->scalar('SELECT COUNT(*) FROM moves'));
    }

    /**
     * INT-ROOM-05 : le lancement enregistre tous ses tirages en un événement rejouable :
     * premier joueur, deux cartes Jour par joueur, ordre des deux paquets, sans perdre ni
     * dupliquer une seule carte. Les places sont celles des joueurs présents (1, 3 et 4 ici).
     *
     * @case INT-ROOM-05
     */
    public function testStartRecordsEveryDraw(): void
    {
        $game = $this->room('lina_3', 'sami_7', 'noe_4', 'zoe_5');
        $this->leave('sami_7', $game);
        foreach (['lina_3', 'noe_4', 'zoe_5'] as $name) {
            $this->ready($name, $game);
        }
        $version = $this->version($game);

        $response = $this->start('lina_3', $game);

        $this->assertSame([200, 'in_progress', $version + 1], [$response['status'], $this->path($response['json'], 'status'), $this->path($response['json'], 'version')]);
        $row = $this->db->selectOne('SELECT started_at, turn_deadline FROM games WHERE id = ?', [$game]);
        $this->assertSame(['started_at' => '2027-01-15 18:00:00+00', 'turn_deadline' => null], $row);

        $moves = $this->db->select('SELECT seq, round, type, user_id, is_automatic, params, randomness FROM moves WHERE game_id = ?', [$game]);
        $this->assertCount(1, $moves);
        $this->assertSame([1, 0, 'game_started', null, false], [$moves[0]['seq'], $moves[0]['round'], $moves[0]['type'], $moves[0]['user_id'], $moves[0]['is_automatic']]);
        $draw = json_decode((string) $moves[0]['randomness'], true, 16, JSON_THROW_ON_ERROR);
        $this->assertTrue(is_array($draw));
        $this->assertSame([1, 3, 4], array_keys($draw['hands']));
        $this->assertTrue(in_array($draw['firstSeat'], [1, 3, 4], true));
        $this->assertSame(['firstSeat' => $draw['firstSeat']], json_decode((string) $moves[0]['params'], true));

        $catalogue = ['day' => [], 'dark' => []];
        foreach ($this->db->select('SELECT code, deck, quantity FROM cards') as $card) {
            array_push($catalogue[$card['deck']], ...array_fill(0, (int) $card['quantity'], $card['code']));
        }
        foreach ($draw['hands'] as $hand) {
            $this->assertCount(2, $hand);
        }
        $day = array_merge($draw['decks']['day'], ...array_values($draw['hands']));
        $this->assertSame([], $this->difference($catalogue['day'], $day));
        $this->assertSame([], $this->difference($catalogue['dark'], $draw['decks']['dark']));
        $this->assertNotSame($catalogue['dark'], $draw['decks']['dark'], 'Paquet mélangé.');
    }

    /**
     * INT-ROOM-05 : chacun reçoit sa main et le **nombre** de cartes des autres ; ni la main
     * d'un autre joueur, ni l'ordre des paquets n'apparaissent dans la réponse (règles § 10).
     *
     * @case INT-ROOM-05
     */
    public function testEachPlayerSeesOnlyTheirOwnHand(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $started = $this->start('lina_3', $game);
        $row = $this->db->selectOne('SELECT randomness FROM moves WHERE game_id = ?', [$game]);
        $draw = json_decode((string) ($row['randomness'] ?? ''), true, 16, JSON_THROW_ON_ERROR);
        $this->assertTrue(is_array($draw));

        $views = ['lina_3' => $started, 'sami_7' => $this->state('sami_7', $game), 'noe_4' => $this->state('noe_4', $game)];
        $seat = 0;
        foreach ($views as $name => $view) {
            ++$seat;
            $this->assertSame($draw['hands'][$seat], $this->path($view['json'], 'me.hand'), "main de $name");
            $this->assertSame([2, 2, 2], array_column((array) $this->path($view['json'], 'players'), 'cardCount'));
            $this->assertSame([[
                'seq' => 1,
                'round' => 0,
                'seat' => null,
                'type' => 'game_started',
                'isAutomatic' => false,
                'params' => ['firstSeat' => $draw['firstSeat']],
            ]], $this->path($view['json'], 'recentEvents'));
            $this->assertStringNotContainsString('randomness', $view['raw']);
            $this->assertStringNotContainsString('decks', $view['raw']);
            // Aucun code de carte ailleurs que dans sa propre main.
            $rest = $view['json'];
            unset($rest['me']);
            foreach ($this->db->select('SELECT code FROM cards') as $card) {
                $this->assertStringNotContainsString('"' . $card['code'] . '"', json_encode($rest, JSON_THROW_ON_ERROR));
            }
        }
    }

    /**
     * INT-ROOM-05 : le premier joueur est bien tiré au sort parmi tous les joueurs (sur 60
     * lancements à graine fixe, chacune des 3 places sort au moins 10 fois).
     *
     * @case INT-ROOM-05
     */
    public function testFirstPlayerIsDrawnAmongAllSeats(): void
    {
        $dealer = new InitialDealer(new Randomizer(new Xoshiro256StarStar(7)));
        $seen = [1 => 0, 3 => 0, 4 => 0];
        for ($i = 0; $i < 60; ++$i) {
            ++$seen[$dealer->drawFirstSeat([1, 3, 4])];
        }

        $this->assertTrue(min($seen) >= 10 && array_sum($seen) === 60, json_encode($seen, JSON_THROW_ON_ERROR));
    }

    /**
     * INT-ROOM-05 : `rooms:expire` (transition P6) annule les salles restées 30 minutes sans
     * événement ; une salle active, une partie en cours et une salle déjà annulée ne bougent pas.
     *
     * @case INT-ROOM-05
     */
    public function testIdleRoomsAreCancelledAfterThirtyMinutes(): void
    {
        $idle = $this->room('lina_3', 'sami_7');
        $playing = $this->readyRoom('noe_4', 'zoe_5', 'tom_6');
        $this->start('noe_4', $playing);
        $this->clock->advance('+30 minutes');
        $this->assertSame([0, ''], $this->expire(), '30 min pile : pas encore.');

        $this->clock->advance('+1 second');
        $active = $this->room('max_1');
        $this->assertSame([0, "1 salle(s) d'attente annulée(s) après 30 minutes sans événement.\n"], $this->expire());

        $this->assertSame(['cancelled', 'in_progress', 'waiting'], [$this->status($idle), $this->status($playing), $this->status($active)]);
        $this->assertSame(2, $this->version($idle));
        $this->assertSame([0, ''], $this->expire());
        // Les joueurs de la salle annulée l'apprennent par l'état, et sont libres. Le jeton de
        // Lina a 30 minutes : il est encore valable.
        $this->assertSame('cancelled', $this->path($this->state('lina_3', $idle)['json'], 'status'));
        $this->assertSame(201, $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as('lina_3'))['status']);
    }

    /** @return array{0: int, 1: string} code de sortie et texte */
    private function expire(): array
    {
        $stdout = fopen('php://memory', 'w+');
        $stderr = fopen('php://memory', 'w+');
        $this->assertTrue(is_resource($stdout) && is_resource($stderr));
        $code = $this->container->get(ExpireRoomsCommand::class)->execute(ConsoleInput::fromTokens([]), new ConsoleOutput($stdout, $stderr));
        rewind($stdout);

        return [$code, (string) stream_get_contents($stdout)];
    }

    /**
     * Cartes en trop ou en moins entre deux paquets.
     *
     * @param array<mixed> $expected
     * @param array<mixed> $actual
     * @return array<string, int>
     */
    private function difference(array $expected, array $actual): array
    {
        $count = [];
        foreach ($expected as $code) {
            $count[(string) $code] = ($count[(string) $code] ?? 0) + 1;
        }
        foreach ($actual as $code) {
            $count[(string) $code] = ($count[(string) $code] ?? 0) - 1;
        }

        return array_filter($count);
    }

    /** @param array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} $response */
    private function assertNotModified(array $response): void
    {
        $this->assertSame([304, '', 'no-store'], [$response['status'], $response['raw'], $response['headers']['cache-control'] ?? null]);
    }

    /** @param array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} $response */
    private function assertRefused(int $status, string $code, array $response, string $label): void
    {
        $this->assertSame([$status, $code], [$response['status'], $this->path($response['json'], 'error.code')], $label);
    }

    /** Salle publique créée par le premier joueur ; les autres arrivent dans l'ordre. */
    private function room(string $host, string ...$others): int
    {
        $this->signUp($host);
        $created = $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as($host));
        $this->assertSame(201, $created['status']);
        $id = $this->path($created['json'], 'gameId');
        $game = is_int($id) ? $id : 0;
        foreach ($others as $name) {
            $this->join($name, $game);
        }

        return $game;
    }

    private function readyRoom(string $host, string ...$others): int
    {
        $game = $this->room($host, ...$others);
        foreach ([$host, ...$others] as $name) {
            $this->ready($name, $game);
        }

        return $game;
    }

    private function join(string $name, int $game): void
    {
        $this->signUp($name);
        $this->assertSame(200, $this->call('POST', '/api/games/join', ['gameId' => $game], $this->as($name))['status'], $name . ' arrive');
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function ready(string $name, int $game, bool $isReady = true): array
    {
        return $this->call('POST', "/api/games/$game/ready", ['isReady' => $isReady], $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function start(string $name, int $game): array
    {
        return $this->call('POST', "/api/games/$game/start", null, $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function leave(string $name, int $game): array
    {
        return $this->call('POST', "/api/games/$game/leave", null, $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function state(string $name, int $game, ?string $since = null): array
    {
        return $this->call('GET', "/api/games/$game/state" . ($since === null ? '' : '?since=' . $since), null, $this->as($name));
    }

    /** @return array<string, string> */
    private function as(string $name): array
    {
        return $this->bearer($this->tokens[$name] ?? throw new \LogicException('Compte inconnu : ' . $name));
    }

    private function signUp(string $name): void
    {
        if (isset($this->tokens[$name])) {
            return;
        }
        // Une IP par compte : le compteur d'inscriptions (10 par minute) ne gêne pas le test.
        $this->ip = sprintf('203.0.113.%d', 20 + count($this->tokens));
        $response = $this->call('POST', '/api/auth/register', ['email' => $name . '@exemple.test', 'nickname' => $name, 'password' => self::PASSWORD]);
        $this->assertSame(201, $response['status'], 'Inscription de ' . $name);
        $id = $this->path($response['json'], 'user.id');
        $token = $this->path($response['json'], 'token');
        $this->ids[$name] = is_int($id) ? $id : 0;
        $this->tokens[$name] = is_string($token) ? $token : '';
    }

    private function status(int $game): string
    {
        $status = $this->db->selectOne('SELECT status FROM games WHERE id = ?', [$game])['status'] ?? null;

        return is_string($status) ? $status : '';
    }

    private function version(int $game): int
    {
        return $this->scalar('SELECT version FROM games WHERE id = ?', [$game]);
    }

    private function host(int $game): int
    {
        return $this->scalar('SELECT host_user_id FROM games WHERE id = ?', [$game]);
    }
}
