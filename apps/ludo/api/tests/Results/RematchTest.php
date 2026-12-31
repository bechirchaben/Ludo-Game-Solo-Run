<?php

declare(strict_types=1);

namespace Ludo\Tests\Results;

use Ludo\Lobby\ExpireRoomsCommand;
use Ludo\Tests\Support\RoomTestCase;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;

/**
 * Fin de partie, revanche et invitations (S3-06, US-17). Une partie se termine ici par deux
 * abandons : le dernier joueur présent gagne (règles § 9.3).
 *
 * Contrat : opérations proposeRematch, listMyInvitations et respondToInvitation.
 */
final class RematchTest extends RoomTestCase
{
    private const NAMES = ['lina_3', 'sami_7', 'noe_4'];

    /** INT-GAME-04 : l'écran de fin reçoit classement, durée, tours de table et statistiques par joueur. @case INT-GAME-04 */
    public function testFinishedGameCarriesItsStatistics(): void
    {
        $game = $this->readyRoom(...self::NAMES);
        $this->start('lina_3', $game);
        $seq = $this->scalar('SELECT MAX(seq) FROM moves WHERE game_id = ?', [$game]);
        foreach ([
            ['lina_3', 'piece_moved', '{"captured": {"seat": 2, "character": "mage"}}'],
            ['lina_3', 'piece_moved', '{"captured": null}'],
            ['lina_3', 'card_played', '{"card": "SWIFT_START"}'],
            ['sami_7', 'ability_used', '{"character": "mage"}'],
            ['sami_7', 'ability_used', '{"character": "thief"}'],
        ] as [$name, $type, $params]) {
            $this->db->execute('INSERT INTO moves (game_id, seq, round, user_id, type, params) VALUES (?, ?, 1, ?, ?, ?)', [$game, ++$seq, $this->ids[$name], $type, $params]);
        }
        $this->assertSame(null, $this->path($this->state('lina_3', $game)['json'], 'result'), 'Rien avant la fin.');
        // Dans la limite des 30 secondes d'une décision : aucune action automatique ne s'ajoute.
        $this->clock->advance('+20 seconds');
        $this->leave('noe_4', $game);
        $this->leave('sami_7', $game);

        $result = $this->path($this->state('lina_3', $game)['json'], 'result');

        $this->assertTrue(is_array($result));
        $this->assertSame(['last_player_standing', 20, null], [$result['endReason'] ?? null, $result['durationSeconds'] ?? null, $result['rematchGameId'] ?? null]);
        $this->assertSame($this->scalar("SELECT round FROM moves WHERE game_id = ? AND type = 'game_finished'", [$game]), $result['rounds'] ?? null);
        $this->assertSame([
            ['seat' => 1, 'captures' => 1, 'cardsPlayed' => 1, 'abilitiesUsed' => 0],
            ['seat' => 2, 'captures' => 0, 'cardsPlayed' => 0, 'abilitiesUsed' => 2],
            ['seat' => 3, 'captures' => 0, 'cardsPlayed' => 0, 'abilitiesUsed' => 0],
        ], $result['statistics'] ?? null);
        $ranking = is_array($result['ranking'] ?? null) ? $result['ranking'] : [];
        $this->assertSame([1, 2, 3], array_column($ranking, 'rank'), 'Aucune égalité.');
        $this->assertSame(1, is_array($ranking[0]) ? $ranking[0]['seat'] : null);
    }

    /**
     * INT-GAME-05 : la revanche ouvre une nouvelle salle privée, invite les autres joueurs (même
     * partis), et réveille l'écran de fin des autres : la version de la partie terminée augmente.
     *
     * @case INT-GAME-05
     */
    public function testRematchOpensAPrivateRoomAndInvitesEveryone(): void
    {
        $game = $this->finishedGame();
        $version = $this->version($game);

        $response = $this->rematch('sami_7', $game);

        $this->assertSame(201, $response['status'], 'Un joueur parti peut aussi proposer.');
        $room = $this->roomOf($response);
        $this->assertTrue($room !== $game);
        $this->assertSame(['waiting', 'private', $this->ids['sami_7'], 1], [
            $this->path($response['json'], 'status'), $this->path($response['json'], 'visibility'),
            $this->path($response['json'], 'hostUserId'), $this->path($response['json'], 'me.seat'),
        ]);
        $this->assertSame(['/api/games/' . $room . '/state', 'no-store'], [$response['headers']['location'] ?? null, $response['headers']['cache-control'] ?? null]);
        $this->assertSame([$game, 'finished', $version + 1], [$this->scalar('SELECT rematch_of FROM games WHERE id = ?', [$room]), $this->status($game), $this->version($game)]);

        $seen = $this->state('lina_3', $game, (string) $version);
        $this->assertSame([200, $room], [$seen['status'], $this->path($seen['json'], 'result.rematchGameId')]);

        foreach (['lina_3', 'noe_4'] as $name) {
            $list = $this->invitations($name);
            $this->assertSame(['lobby' => 1, 'status' => 200], ['lobby' => count($list['data']), 'status' => $list['status']], $name);
            $invitation = $list['data'][0];
            $this->assertSame(['gameId' => $room, 'status' => 'pending', 'createdAt' => '2027-01-15T18:00:00+00:00'], array_intersect_key($invitation, ['gameId' => 1, 'status' => 1, 'createdAt' => 1]));
            $this->assertSame(['id' => $this->ids['sami_7'], 'nickname' => 'sami_7', 'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard']], $invitation['invitedBy'] ?? null);
            $this->assertSame(304, $this->call('GET', '/api/me/invitations', null, $this->as($name) + ['If-None-Match' => $list['etag']])['status']);
        }
        $this->assertSame([], $this->invitations('sami_7')['data'], 'On ne s\'invite pas soi-même.');
    }

    /** INT-GAME-05 : un compte supprimé n'est pas invité. @case INT-GAME-05 */
    public function testDeletedAccountsAreNotInvited(): void
    {
        $game = $this->finishedGame();
        $this->db->execute('UPDATE users SET email = NULL, password_hash = NULL, deleted_at = now() WHERE id = ?', [$this->ids['noe_4']]);

        $this->rematch('lina_3', $game);

        $this->assertSame([$this->ids['sami_7']], $this->ints($this->db->select('SELECT user_id FROM invitations'), 'user_id'));
    }

    /** INT-GAME-06 : refus d'une revanche ; aucun n'ouvre de salle. @case INT-GAME-06 */
    public function testRematchRefusals(): void
    {
        $game = $this->finishedGame();
        $this->signUp('zoe_5');
        $open = $this->room('max_1');

        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->rematch('lina_3', 999999), 'Partie inconnue');
        $this->assertRefused(403, 'FORBIDDEN', $this->rematch('zoe_5', $game), 'Pas un joueur de la partie');
        $this->assertRefused(409, 'GAME_NOT_FINISHED', $this->rematch('max_1', $open), 'Salle d\'attente');
        $elsewhere = $this->room('noe_4');
        $busy = $this->rematch('noe_4', $game);
        $this->assertRefused(409, 'ALREADY_IN_GAME', $busy, 'Déjà dans une autre salle');
        $this->assertSame($elsewhere, $this->path($busy['json'], 'error.details.gameId'));
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM games WHERE rematch_of IS NOT NULL'));

        $room = $this->roomOf($this->rematch('lina_3', $game));
        $second = $this->rematch('sami_7', $game);
        $this->assertRefused(409, 'REMATCH_ALREADY_PROPOSED', $second, 'Une seule revanche par partie');
        $this->assertSame($room, $this->path($second['json'], 'error.details.gameId'));
        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM invitations'));
    }

    /**
     * INT-GAME-07 : accepter fait entrer dans la salle privée sans code ; refuser ferme
     * l'invitation ; on ne répond qu'une fois, et seulement à la sienne.
     *
     * @case INT-GAME-07
     */
    public function testAnswerAnInvitation(): void
    {
        $game = $this->finishedGame();
        $room = $this->roomOf($this->rematch('lina_3', $game));
        $sami = $this->invitationOf('sami_7', $room);
        $noe = $this->invitationOf('noe_4', $room);

        $this->assertRefused(403, 'FORBIDDEN', $this->answer('noe_4', $sami, 'accepted'), 'Invitation d\'un autre');
        $this->assertRefused(404, 'INVITATION_NOT_FOUND', $this->answer('noe_4', 999999, 'accepted'), 'Inconnue');
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->answer('noe_4', $noe, 'pending'), 'Réponse inconnue');

        $accepted = $this->answer('sami_7', $sami, 'accepted');
        $this->assertSame([200, 'accepted', $room, 2, 'no-store'], [
            $accepted['status'], $this->path($accepted['json'], 'invitation.status'), $this->path($accepted['json'], 'game.gameId'),
            $this->path($accepted['json'], 'game.me.seat'), $accepted['headers']['cache-control'] ?? null,
        ]);
        $declined = $this->answer('noe_4', $noe, 'declined');
        $this->assertSame([200, 'declined', null], [$declined['status'], $this->path($declined['json'], 'invitation.status'), $this->path($declined['json'], 'game')]);

        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM game_players WHERE game_id = ?', [$room]));
        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM invitations WHERE responded_at IS NOT NULL'));
        $this->assertSame([[], []], [$this->invitations('sami_7')['data'], $this->invitations('noe_4')['data']]);
        $this->assertRefused(409, 'INVITATION_CLOSED', $this->answer('noe_4', $noe, 'accepted'), 'Déjà répondu');
    }

    /** INT-GAME-07 : mêmes gardes que « rejoindre » ; un refus laisse l'invitation ouverte. @case INT-GAME-07 */
    public function testAcceptingKeepsTheRoomGuards(): void
    {
        $game = $this->finishedGame();
        $created = $this->rematch('lina_3', $game);
        $room = $this->roomOf($created);
        $code = $this->path($created['json'], 'code');
        $sami = $this->invitationOf('sami_7', $room);

        $elsewhere = $this->room('sami_7');
        $this->assertRefused(409, 'ALREADY_IN_GAME', $this->answer('sami_7', $sami, 'accepted'), 'Déjà ailleurs');
        $this->leave('sami_7', $elsewhere);

        // Le code vaut réponse à l'invitation ; des amis complètent la salle.
        foreach (['noe_4', 'zoe_5', 'tom_6'] as $name) {
            $this->signUp($name);
            $this->assertSame(200, $this->call('POST', '/api/games/join', ['code' => $code], $this->as($name))['status'], $name);
        }
        $this->assertSame([], $this->invitations('noe_4')['data']);
        $this->assertRefused(409, 'GAME_FULL', $this->answer('sami_7', $sami, 'accepted'), 'Salle pleine');
        $this->assertCount(1, $this->invitations('sami_7')['data']);
    }

    /** INT-GAME-08 : une salle lancée, quittée par tous ou expirée ferme ses invitations. @case INT-GAME-08 */
    public function testInvitationsExpireWithTheRoom(): void
    {
        $game = $this->finishedGame();
        $created = $this->rematch('lina_3', $game);
        $room = $this->roomOf($created);
        $sami = $this->invitationOf('sami_7', $room);
        foreach (['zoe_5', 'tom_6'] as $name) {
            $this->signUp($name);
            $this->call('POST', '/api/games/join', ['code' => $this->path($created['json'], 'code')], $this->as($name));
        }
        foreach (['lina_3', 'zoe_5', 'tom_6'] as $name) {
            $this->ready($name, $room);
        }
        $this->assertSame(200, $this->start('lina_3', $room)['status']);
        $this->assertRefused(409, 'INVITATION_CLOSED', $this->answer('sami_7', $sami, 'accepted'), 'Salle lancée');

        $left = $this->finishedGame('ana_1', 'ben_2', 'cleo_3');
        $emptied = $this->roomOf($this->rematch('ana_1', $left));
        $ben = $this->invitationOf('ben_2', $emptied);
        $this->leave('ana_1', $emptied);
        $this->assertRefused(409, 'INVITATION_CLOSED', $this->answer('ben_2', $ben, 'declined'), 'Salle vide');

        $idle = $this->finishedGame('dan_1', 'eva_2', 'flo_3');
        $forgotten = $this->roomOf($this->rematch('dan_1', $idle));
        $eva = $this->invitationOf('eva_2', $forgotten);
        $this->clock->advance('+31 minutes');
        $this->container->get(ExpireRoomsCommand::class)->execute(ConsoleInput::fromTokens([]), $this->silent());
        $this->assertSame('cancelled', $this->status($forgotten));
        $this->assertRefused(409, 'INVITATION_CLOSED', $this->answer('eva_2', $eva, 'accepted'), 'Salle expirée');
        $this->assertSame(0, $this->scalar("SELECT COUNT(*) FROM invitations WHERE status = 'pending'"));
    }

    /** Partie lancée puis quittée par ses deux derniers joueurs : le premier gagne. */
    private function finishedGame(string ...$names): int
    {
        $names = $names === [] ? self::NAMES : array_values($names);
        $game = $this->readyRoom($names[0], ...array_slice($names, 1));
        $this->assertSame(200, $this->start($names[0], $game)['status']);
        $this->leave($names[2], $game);
        $this->leave($names[1], $game);
        $this->assertSame('finished', $this->status($game));

        return $game;
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function rematch(string $name, int $game): array
    {
        return $this->call('POST', "/api/games/$game/rematch", null, $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function answer(string $name, int $invitation, string $status): array
    {
        return $this->call('PATCH', "/api/invitations/$invitation", ['status' => $status], $this->as($name));
    }

    /** @return array{status: int, etag: string, data: list<array<string, mixed>>} */
    private function invitations(string $name): array
    {
        $response = $this->call('GET', '/api/me/invitations', null, $this->as($name));
        /** @var list<array<string, mixed>> $data */
        $data = $this->path($response['json'], 'data');

        return ['status' => $response['status'], 'etag' => $response['headers']['etag'] ?? '', 'data' => $data];
    }

    private function invitationOf(string $name, int $room): int
    {
        return $this->scalar('SELECT id FROM invitations WHERE user_id = ? AND game_id = ?', [$this->ids[$name], $room]);
    }

    /** @param array{json: array<string, mixed>, ...} $response */
    private function roomOf(array $response): int
    {
        $id = $this->path($response['json'], 'gameId');

        return is_int($id) ? $id : 0;
    }

    private function silent(): ConsoleOutput
    {
        $stream = fopen('php://memory', 'w+');
        $this->assertTrue(is_resource($stream));

        return new ConsoleOutput($stream, $stream);
    }
}
