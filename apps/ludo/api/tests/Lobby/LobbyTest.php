<?php

declare(strict_types=1);

namespace Ludo\Tests\Lobby;

use Ludo\Lobby\InviteCodeGeneratorInterface;
use Ludo\Lobby\RandomInviteCodeGenerator;
use Ludo\Tests\Support\ApiTestCase;
use Nyx\Config\Config;
use Nyx\Container\Container;

/**
 * Salon (S2-04, US-04 à US-06) : créer une partie publique ou privée, rejoindre une salle
 * depuis le salon ou par code, lister les parties ouvertes et les joueurs en ligne.
 *
 * Contrat : docs/api/openapi.yaml (opérations listOpenGames, createGame, joinGame) ;
 * transitions P1 et P2 : docs/conception/machines-a-etats.md. Horloge figée au 15/01/2027
 * 18:00 UTC.
 */
final class LobbyTest extends ApiTestCase
{
    private const PASSWORD = 'Un-Mot-De-Passe-27';

    /** Avatar par défaut d'un nouveau compte. */
    private const FOX = ['id' => 1, 'code' => 'renard', 'label' => 'Renard'];

    private ScriptedInviteCodes $codes;

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $this->codes = new ScriptedInviteCodes();
        $container->instance(InviteCodeGeneratorInterface::class, $this->codes);
    }

    /**
     * INT-ROOM-01 : une partie publique fait du créateur l'hôte et le joueur 1 (Rouge). La
     * réponse est la vue de la salle d'attente, pour le joueur qui la demande.
     *
     * @case INT-ROOM-01
     */
    public function testCreatePublicGameMakesTheCreatorHostAndRed(): void
    {
        [$lina, $token] = $this->signUp('lina@exemple.test', 'lina_3');

        $response = $this->call('POST', '/api/games', ['visibility' => 'public'], $this->bearer($token));

        $this->assertSame(201, $response['status']);
        $gameId = $this->path($response['json'], 'gameId');
        $this->assertTrue(is_int($gameId), 'Identifiant entier');
        $this->assertSame('/api/games/' . $gameId . '/state', $response['headers']['location'] ?? null);
        $this->assertSame('no-store', $response['headers']['cache-control'] ?? null);
        $this->assertSame([
            'gameId' => $gameId,
            'version' => 0,
            'status' => 'waiting',
            'visibility' => 'public',
            'code' => null,
            'hostUserId' => $lina,
            'serverTime' => '2027-01-15T18:00:00.000+00:00',
            'turnDeadline' => null,
            'players' => [$this->seat(1, 'red', $lina, 'lina_3', true)],
            'me' => ['seat' => 1, 'hand' => [], 'lastStolenCard' => null],
            'board' => null,
            'turn' => null,
            'recentEvents' => [],
            'result' => null,
        ], $response['json']);
        $this->assertSame(0, $this->codes->calls, 'Une partie publique n\'a pas de code.');

        $row = $this->db->selectOne('SELECT visibility, code, status, host_user_id, version FROM games WHERE id = :id', ['id' => $gameId]);
        $this->assertSame(['visibility' => 'public', 'code' => null, 'status' => 'waiting', 'host_user_id' => $lina, 'version' => 0], $row);
        $this->assertSame($gameId, $this->path($this->call('GET', '/api/me', null, $this->bearer($token))['json'], 'currentGameId'));
    }

    /**
     * INT-ROOM-01 : une partie privée reçoit un code de 6 caractères, tiré de nouveau s'il
     * existe déjà (même pour une ancienne partie). Le code n'est montré qu'aux membres, et la
     * partie n'apparaît jamais dans le salon (US-04, critère 2).
     *
     * @case INT-ROOM-01
     */
    public function testCreatePrivateGameGivesAnUnusedSixCharacterCode(): void
    {
        [$lina, $token] = $this->signUp('lina@exemple.test', 'lina_3');
        [, $sami] = $this->signUp('sami@exemple.test', 'sami_7');
        $this->room('cancelled', [$lina], 'K7M2QX');
        $this->codes->next = ['K7M2QX', 'P4RT9E'];

        $response = $this->call('POST', '/api/games', ['visibility' => 'private'], $this->bearer($token));

        $this->assertSame(201, $response['status']);
        $this->assertSame(['private', 'P4RT9E'], [$this->path($response['json'], 'visibility'), $this->path($response['json'], 'code')]);
        $this->assertSame(2, $this->codes->calls, 'Le code déjà pris est écarté, un autre est tiré.');
        $this->assertSame('P4RT9E', $this->db->selectOne('SELECT code FROM games WHERE id = :id', ['id' => $this->path($response['json'], 'gameId')])['code'] ?? null);

        $lobby = $this->call('GET', '/api/games', null, $this->bearer($sami));
        $this->assertSame([], $this->path($lobby['json'], 'data'));
        $this->assertStringNotContainsString('P4RT9E', $lobby['raw']);
    }

    /**
     * INT-ROOM-01 : le tirage des codes utilise tout l'alphabet sans ambiguïté (32 signes,
     * ni 0, O, 1 ni I), et rien d'autre. Sur 1 200 signes, l'absence d'un des 32 a une
     * probabilité d'environ 10⁻¹⁵ : le test n'est pas fragile.
     *
     * @case INT-ROOM-01
     */
    public function testRandomCodesUseTheWholeUnambiguousAlphabet(): void
    {
        $generator = new RandomInviteCodeGenerator();
        $seen = [];
        for ($i = 0; $i < 200; ++$i) {
            $code = $generator->generate();
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $code);
            foreach (str_split($code) as $sign) {
                $seen[$sign] = true;
            }
        }
        ksort($seen);

        $this->assertSame(str_split('23456789ABCDEFGHJKLMNPQRSTUVWXYZ'), array_map('strval', array_keys($seen)));
    }

    /**
     * INT-ROOM-01 : on ne crée pas de partie en étant déjà dans une partie non terminée
     * (US-05, critère 2 ; X18). Une partie terminée, ou une partie en cours que l'on a
     * abandonnée, ne compte pas. Refus : rien n'est écrit.
     *
     * @case INT-ROOM-01
     */
    public function testCreateIsRefusedForAPlayerAlreadyInAnUnfinishedGame(): void
    {
        [$lina, $token] = $this->signUp('lina@exemple.test', 'lina_3');
        [$sami] = $this->signUp('sami@exemple.test', 'sami_7');
        $this->room('finished', [$lina, $sami]);
        $this->room('in_progress', [$sami, $lina], null, [$lina]);

        $first = $this->call('POST', '/api/games', ['visibility' => 'public'], $this->bearer($token));
        $this->assertSame(201, $first['status'], 'Partie terminée et partie abandonnée ne bloquent pas.');
        $games = $this->scalar('SELECT COUNT(*) FROM games');

        $second = $this->call('POST', '/api/games', ['visibility' => 'private'], $this->bearer($token));

        $this->assertSame(409, $second['status']);
        $this->assertSame('ALREADY_IN_GAME', $this->path($second['json'], 'error.code'));
        $this->assertSame($this->path($first['json'], 'gameId'), $this->path($second['json'], 'error.details.gameId'));
        $this->assertSame($games, $this->scalar('SELECT COUNT(*) FROM games'));
        $this->assertSame(0, $this->codes->calls, 'Le refus a lieu avant le tirage du code.');
    }

    /**
     * INT-ROOM-01 : format de la demande ; jeton obligatoire.
     *
     * @case INT-ROOM-01
     */
    public function testCreateValidatesTheRequest(): void
    {
        [, $token] = $this->signUp('lina@exemple.test', 'lina_3');

        foreach ([[[], 'required'], [['visibility' => 'secret'], 'in'], [['visibility' => 1], 'string']] as [$body, $rule]) {
            $response = $this->call('POST', '/api/games', $body, $this->bearer($token));
            $this->assertSame([422, 'VALIDATION_FAILED'], [$response['status'], $this->path($response['json'], 'error.code')], json_encode($body, JSON_THROW_ON_ERROR));
            $this->assertSame([$rule], $this->path($response['json'], 'error.details.fields.visibility'));
        }
        $this->assertSame(401, $this->call('POST', '/api/games', ['visibility' => 'public'])['status']);
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM games'));
    }

    /**
     * INT-ROOM-02 : rejoindre une partie privée par son code (US-06, critère 1). Le code est
     * nettoyé (espaces, minuscules) ; chaque arrivée prend la couleur suivante et augmente la
     * version. Rejoindre une salle dont on est déjà membre est sans effet (idempotence).
     *
     * @case INT-ROOM-02
     */
    public function testJoinPrivateGameByCodeGivesTheNextColour(): void
    {
        [$lina, $host] = $this->signUp('lina@exemple.test', 'lina_3');
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        [$noe, $other] = $this->signUp('noe@exemple.test', 'noe_4');
        $this->codes->next = ['K7M2QX'];
        $gameId = $this->path($this->call('POST', '/api/games', ['visibility' => 'private'], $this->bearer($host))['json'], 'gameId');

        $joined = $this->call('POST', '/api/games/join', ['code' => ' k7m2 qx '], $this->bearer($token));

        $this->assertSame(200, $joined['status']);
        $this->assertSame('no-store', $joined['headers']['cache-control'] ?? null);
        $this->assertSame([$gameId, 1, 'waiting', 'K7M2QX', $lina], [
            $this->path($joined['json'], 'gameId'),
            $this->path($joined['json'], 'version'),
            $this->path($joined['json'], 'status'),
            $this->path($joined['json'], 'code'),
            $this->path($joined['json'], 'hostUserId'),
        ]);
        $this->assertSame([$this->seat(1, 'red', $lina, 'lina_3', true), $this->seat(2, 'green', $sami, 'sami_7', false)], $this->path($joined['json'], 'players'));
        $this->assertSame(['seat' => 2, 'hand' => [], 'lastStolenCard' => null], $this->path($joined['json'], 'me'));

        $third = $this->call('POST', '/api/games/join', ['code' => 'K7M2QX'], $this->bearer($other));
        $this->assertSame([200, 3, 'yellow', 2], [$third['status'], $this->path($third['json'], 'me.seat'), $this->path($third['json'], 'players.2.color'), $this->path($third['json'], 'version')]);
        $this->assertSame($noe, $this->path($third['json'], 'players.2.user.id'));

        $again = $this->call('POST', '/api/games/join', ['code' => 'K7M2QX'], $this->bearer($token));
        $this->assertSame([200, 2, 2], [$again['status'], $this->path($again['json'], 'me.seat'), $this->path($again['json'], 'version')], 'Déjà membre : rien ne change.');
        $this->assertSame(3, $this->scalar('SELECT COUNT(*) FROM game_players WHERE game_id = :id', ['id' => $gameId]));
    }

    /**
     * INT-ROOM-02 : rejoindre une partie publique depuis le salon, par son identifiant. La
     * place libérée par un départ est reprise (la plus petite libre), et une salle « prête »
     * redevient « en attente » : le nouveau venu n'est pas prêt (transition P2).
     *
     * @case INT-ROOM-02
     */
    public function testJoinPublicGameFromTheLobbyTakesTheFirstFreeSeat(): void
    {
        [$lina] = $this->signUp('lina@exemple.test', 'lina_3');
        [$noe] = $this->signUp('noe@exemple.test', 'noe_4');
        [$zoe] = $this->signUp('zoe@exemple.test', 'zoe_5');
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $gameId = $this->room('ready', [$lina, $noe, $zoe]);
        $this->db->execute('UPDATE game_players SET is_ready = true WHERE game_id = :id', ['id' => $gameId]);
        $this->db->execute('DELETE FROM game_players WHERE game_id = :id AND user_id = :user', ['id' => $gameId, 'user' => $noe]);

        $joined = $this->call('POST', '/api/games/join', ['gameId' => $gameId], $this->bearer($token));

        $this->assertSame(200, $joined['status']);
        $this->assertSame([2, 'waiting', 'public', null, 1], [
            $this->path($joined['json'], 'me.seat'),
            $this->path($joined['json'], 'status'),
            $this->path($joined['json'], 'visibility'),
            $this->path($joined['json'], 'code'),
            $this->path($joined['json'], 'version'),
        ]);
        $this->assertSame([[1, 'red', true], [2, 'green', false], [3, 'yellow', true]], array_map(
            static fn (mixed $player): array => is_array($player) ? [$player['seat'] ?? null, $player['color'] ?? null, $player['isReady'] ?? null] : [],
            (array) $this->path($joined['json'], 'players'),
        ));
        $this->assertSame($sami, $this->path($joined['json'], 'players.1.user.id'));
        $this->assertSame(['status' => 'waiting', 'version' => 1, 'updated_at' => '2027-01-15 18:00:00+00'], $this->db->selectOne('SELECT status, version, updated_at FROM games WHERE id = :id', ['id' => $gameId]));
    }

    /**
     * INT-ROOM-02 : refus (US-06, critères 2 et 3). Un code inconnu, celui d'une partie
     * terminée ou annulée, et l'identifiant d'une partie privée dont on n'est pas membre
     * donnent le même 404 : on ne peut pas savoir si la partie a existé. Aucun refus n'écrit.
     *
     * @case INT-ROOM-02
     */
    public function testJoinRefusalsWriteNothing(): void
    {
        [$lina] = $this->signUp('lina@exemple.test', 'lina_3');
        [$noe] = $this->signUp('noe@exemple.test', 'noe_4');
        [$zoe] = $this->signUp('zoe@exemple.test', 'zoe_5');
        [$tom] = $this->signUp('tom@exemple.test', 'tom_6');
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $private = $this->room('waiting', [$lina], 'K7M2QX');
        $this->room('ready', [$lina, $noe, $zoe, $tom], 'FULL44');
        $this->room('in_progress', [$noe, $zoe, $tom], 'PLAY22');
        $this->room('finished', [$noe, $zoe, $tom], 'DXNE33');
        $this->room('cancelled', [$noe], 'GQNE55');
        $before = $this->scalar('SELECT COUNT(*) FROM game_players');

        $cases = [
            'code inconnu' => [['code' => 'ZZZZZZ'], 404, 'GAME_NOT_FOUND'],
            'partie terminée' => [['code' => 'DXNE33'], 404, 'GAME_NOT_FOUND'],
            'partie annulée' => [['code' => 'GQNE55'], 404, 'GAME_NOT_FOUND'],
            'privée par identifiant' => [['gameId' => $private], 404, 'GAME_NOT_FOUND'],
            'identifiant inconnu' => [['gameId' => $private + 1000], 404, 'GAME_NOT_FOUND'],
            'salle pleine' => [['code' => 'FULL44'], 409, 'GAME_FULL'],
            'partie lancée' => [['code' => 'PLAY22'], 409, 'GAME_ALREADY_STARTED'],
            'aucun champ' => [[], 422, 'VALIDATION_FAILED'],
            'deux champs' => [['code' => 'K7M2QX', 'gameId' => $private], 422, 'VALIDATION_FAILED'],
            'code ambigu' => [['code' => 'K7M2Q0'], 422, 'VALIDATION_FAILED'],
            'code trop court' => [['code' => 'K7M2Q'], 422, 'VALIDATION_FAILED'],
            'identifiant non entier' => [['gameId' => 'abc'], 422, 'VALIDATION_FAILED'],
        ];
        foreach ($cases as $label => [$body, $status, $code]) {
            // Essais espacés de 7 s : la limite de 10 essais par minute (testée plus bas) ne gêne pas.
            $this->clock->advance('+7 seconds');
            $response = $this->call('POST', '/api/games/join', $body, $this->bearer($token));
            $this->assertSame([$status, $code], [$response['status'], $this->path($response['json'], 'error.code')], $label);
        }
        $this->clock->advance('+7 seconds');
        $this->assertSame(['required'], $this->path($this->call('POST', '/api/games/join', [], $this->bearer($token))['json'], 'error.details.fields.code'));
        $this->assertSame(401, $this->call('POST', '/api/games/join', ['code' => 'K7M2QX'])['status']);

        // Déjà dans une autre partie non terminée : refusé, avec la partie en question.
        $mine = $this->room('waiting', [$sami]);
        $this->clock->advance('+7 seconds');
        $busy = $this->call('POST', '/api/games/join', ['code' => 'K7M2QX'], $this->bearer($token));
        $this->assertSame([409, 'ALREADY_IN_GAME', $mine], [$busy['status'], $this->path($busy['json'], 'error.code'), $this->path($busy['json'], 'error.details.gameId')]);

        $this->assertSame($before + 1, $this->scalar('SELECT COUNT(*) FROM game_players'), 'Seule la salle de Sami, créée par le test, a été ajoutée.');
        $this->assertSame(0, $this->scalar('SELECT COALESCE(SUM(version), 0) FROM games'));
    }

    /**
     * INT-ROOM-03 : le salon liste les parties publiques ouvertes (en attente ou prêtes), les
     * plus récentes d'abord, sans jamais une partie privée ni d'e-mail ; il compte les
     * joueurs actifs dans les 2 dernières minutes, triés par pseudonyme.
     *
     * @case INT-ROOM-03
     */
    public function testLobbyListsOpenPublicGamesAndOnlinePlayers(): void
    {
        [$lina] = $this->signUp('lina@exemple.test', 'lina_3');
        [$noe] = $this->signUp('noe@exemple.test', 'noe_4');
        [$zoe] = $this->signUp('zoe@exemple.test', 'zoe_5');
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $older = $this->room('waiting', [$lina], null, [], '2027-01-15T17:00:00Z');
        $newer = $this->room('ready', [$zoe, $noe], null, [], '2027-01-15T17:30:00Z');
        $this->room('waiting', [$sami], 'K7M2QX', [], '2027-01-15T17:45:00Z');
        $this->room('in_progress', [$noe, $lina, $zoe], null, [], '2027-01-15T17:50:00Z');
        $this->room('finished', [$noe, $lina, $zoe], null, [], '2027-01-15T17:55:00Z');
        $this->room('cancelled', [$zoe], null, [], '2027-01-15T17:56:00Z');
        $this->db->execute('UPDATE users SET last_seen_at = NULL');
        $this->db->execute('UPDATE users SET last_seen_at = :at WHERE id = :id', ['at' => '2027-01-15T17:58:30Z', 'id' => $lina]);
        $this->db->execute('UPDATE users SET last_seen_at = :at WHERE id = :id', ['at' => '2027-01-15T17:57:59Z', 'id' => $noe]);
        $this->db->execute('UPDATE users SET last_seen_at = :at WHERE id = :id', ['at' => '2027-01-15T17:59:00Z', 'id' => $zoe]);

        $response = $this->call('GET', '/api/games', null, $this->bearer($token));

        $this->assertSame(200, $response['status']);
        $this->assertSame([
            'data' => [
                [
                    'id' => $newer,
                    'status' => 'ready',
                    'host' => $this->user($zoe, 'zoe_5'),
                    'playerCount' => 2,
                    'players' => [$this->user($zoe, 'zoe_5'), $this->user($noe, 'noe_4')],
                    'createdAt' => '2027-01-15T17:30:00+00:00',
                ],
                [
                    'id' => $older,
                    'status' => 'waiting',
                    'host' => $this->user($lina, 'lina_3'),
                    'playerCount' => 1,
                    'players' => [$this->user($lina, 'lina_3')],
                    'createdAt' => '2027-01-15T17:00:00+00:00',
                ],
            ],
            'pagination' => ['page' => 1, 'pageSize' => 20, 'totalItems' => 2, 'totalPages' => 1],
            // Lina (il y a 1 min 30 s), Sami (la requête même) et Zoé (1 min), pas Noé (2 min 1 s) ;
            // par pseudonyme : Sami passe avant Zoé, inscrite avant lui.
            'online' => ['count' => 3, 'players' => [$this->user($lina, 'lina_3'), $this->user($sami, 'sami_7'), $this->user($zoe, 'zoe_5')]],
        ], $response['json']);
        // Le salon dépend de qui le demande (jeton) : aucun cache partagé, revalidation à chaque fois.
        $this->assertSame('private, no-cache', $response['headers']['cache-control'] ?? null);
        $this->assertStringNotContainsString('@exemple.test', $response['raw']);
        $this->assertStringNotContainsString('K7M2QX', $response['raw']);

        $second = $this->call('GET', '/api/games?page=2&pageSize=1', null, $this->bearer($token));
        $this->assertSame([$older], array_column((array) $this->path($second['json'], 'data'), 'id'));
        $this->assertSame(['page' => 2, 'pageSize' => 1, 'totalItems' => 2, 'totalPages' => 2], $this->path($second['json'], 'pagination'));

        foreach (['page=0', 'pageSize=51', 'pageSize=0', 'page=x'] as $query) {
            $this->assertSame(422, $this->call('GET', '/api/games?' . $query, null, $this->bearer($token))['status'], $query);
        }
        $this->assertSame(401, $this->call('GET', '/api/games')['status']);
    }

    /**
     * INT-ROOM-03 : le salon est interrogé toutes les 3 s ; tant qu'il ne change pas, la
     * réponse est un 304 sans corps (ETag). Une nouvelle partie change l'empreinte (US-04,
     * critère 1).
     *
     * @case INT-ROOM-03
     */
    public function testLobbyAnswers304UntilAGameIsCreated(): void
    {
        [, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        [, $host] = $this->signUp('lina@exemple.test', 'lina_3');
        $this->call('GET', '/api/me', null, $this->bearer($host));

        $first = $this->call('GET', '/api/games', null, $this->bearer($token));
        $etag = $first['headers']['etag'] ?? '';
        $this->assertMatchesRegularExpression('/^"[0-9a-f]{40}"$/', $etag);

        $same = $this->call('GET', '/api/games', null, $this->bearer($token) + ['If-None-Match' => $etag]);
        $this->assertSame([304, ''], [$same['status'], $same['raw']]);

        $this->call('POST', '/api/games', ['visibility' => 'public'], $this->bearer($host));
        $changed = $this->call('GET', '/api/games', null, $this->bearer($token) + ['If-None-Match' => $etag]);

        $this->assertSame(200, $changed['status']);
        $this->assertNotSame($etag, $changed['headers']['etag'] ?? null);
        $this->assertSame(1, $this->path($changed['json'], 'pagination.totalItems'));
    }

    /**
     * INT-ROOM-03 : les essais de code ont leur propre limite, par compte
     * (RATE_LIMIT_JOIN_PER_MINUTE, 10) : deviner un code parmi 32⁶ ≈ 10⁹ devient sans espoir.
     * Le salon, sous la limite générale, répond toujours.
     *
     * @case INT-ROOM-03
     */
    public function testJoinAttemptsHaveTheirOwnRateLimit(): void
    {
        [, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $limit = $this->container->get(Config::class)->int('RATE_LIMIT_JOIN_PER_MINUTE', 10);
        $this->assertSame(10, $limit);

        for ($i = 0; $i < $limit; ++$i) {
            $this->assertSame(404, $this->call('POST', '/api/games/join', ['code' => 'ZZZZZZ'], $this->bearer($token))['status']);
        }
        $refused = $this->call('POST', '/api/games/join', ['code' => 'ZZZZZZ'], $this->bearer($token));

        $this->assertSame([429, 'RATE_LIMITED'], [$refused['status'], $this->path($refused['json'], 'error.code')]);
        $this->assertSame(200, $this->call('GET', '/api/games', null, $this->bearer($token))['status']);
        $this->clock->advance('+60 seconds');
        $this->assertSame(404, $this->call('POST', '/api/games/join', ['code' => 'ZZZZZZ'], $this->bearer($token))['status']);
    }

    /** @return array{0: int, 1: string} identifiant et jeton */
    private function signUp(string $email, string $nickname): array
    {
        // Une IP par compte : le compteur d'inscriptions (10 par minute) ne gêne pas le test.
        $this->ip = sprintf('203.0.113.%d', 20 + $this->scalar('SELECT COUNT(*) FROM users'));
        $response = $this->call('POST', '/api/auth/register', ['email' => $email, 'nickname' => $nickname, 'password' => self::PASSWORD]);
        $this->assertSame(201, $response['status'], 'Inscription de ' . $nickname);
        $id = $this->path($response['json'], 'user.id');
        $token = $this->path($response['json'], 'token');

        return [is_int($id) ? $id : 0, is_string($token) ? $token : ''];
    }

    /**
     * Salle écrite directement en base, joueurs dans l'ordre des places ; le premier est l'hôte.
     *
     * @param list<int> $players
     * @param list<int> $abandoned joueurs qui ont abandonné (partie en cours)
     */
    private function room(string $status, array $players, ?string $code = null, array $abandoned = [], string $createdAt = '2027-01-15T17:00:00Z'): int
    {
        $started = in_array($status, ['in_progress', 'finished'], true) ? $createdAt : null;
        $id = $this->scalar(
            'INSERT INTO games (visibility, code, status, host_user_id, created_at, updated_at, started_at, finished_at)
             VALUES (:visibility, :code, :status, :host, :created, :created, :started, :finished) RETURNING id',
            [
                'visibility' => $code === null ? 'public' : 'private',
                'code' => $code,
                'status' => $status,
                'host' => $players[0],
                'created' => $createdAt,
                'started' => $started,
                'finished' => in_array($status, ['finished', 'cancelled'], true) ? $createdAt : null,
            ],
        );
        foreach ($players as $index => $player) {
            $gone = in_array($player, $abandoned, true);
            $this->db->execute(
                'INSERT INTO game_players (game_id, user_id, color, seat, status, left_at, joined_at)
                 VALUES (:game, :user, :color, :seat, :status, :left, :joined)',
                [
                    'game' => $id,
                    'user' => $player,
                    'color' => ['red', 'green', 'yellow', 'blue'][$index],
                    'seat' => $index + 1,
                    'status' => $gone ? 'abandoned' : 'active',
                    'left' => $gone ? $createdAt : null,
                    'joined' => $createdAt,
                ],
            );
        }

        return $id;
    }

    /** @return array{id: int, nickname: string, avatar: array{id: int, code: string, label: string}} */
    private function user(int $id, string $nickname): array
    {
        return ['id' => $id, 'nickname' => $nickname, 'avatar' => self::FOX];
    }

    /** Place attendue dans la vue d'une salle d'attente. @return array<string, mixed> */
    private function seat(int $seat, string $color, int $userId, string $nickname, bool $isHost): array
    {
        return [
            'seat' => $seat,
            'color' => $color,
            'user' => $this->user($userId, $nickname),
            'isHost' => $isHost,
            'isReady' => false,
            'status' => 'active',
            'cardCount' => 0,
            'isCursed' => false,
            'skipNextTurn' => false,
            'autoTurns' => 0,
        ];
    }
}
