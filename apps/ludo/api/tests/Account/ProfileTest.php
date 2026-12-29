<?php

declare(strict_types=1);

namespace Ludo\Tests\Account;

use Ludo\Tests\Support\ApiTestCase;
use Nyx\Config\Config;

/**
 * Profil (S2-03, US-03) : lire son profil et ses statistiques, modifier son pseudonyme et
 * son avatar, lister les avatars proposés.
 *
 * Contrat : docs/api/openapi.yaml (opérations getMe, updateMe, listAvatars) ; règles des
 * champs : registre RGPD § 5. Horloge figée au 15/01/2027 18:00 UTC.
 */
final class ProfileTest extends ApiTestCase
{
    private const PASSWORD = 'Un-Mot-De-Passe-27';

    /**
     * INT-PROFILE-01 : GET /api/me renvoie le profil du propriétaire (avec son e-mail, jamais
     * mis en cache) et des statistiques calculées par agrégation sur les parties **terminées**.
     *
     * Jeu de données construit pour faire échouer les erreurs probables : une partie en cours,
     * une partie annulée et les parties d'un autre joueur ne comptent pas ; une partie
     * terminée après un abandon compte comme jouée et perdue.
     *
     * @case INT-PROFILE-01
     */
    public function testMeReturnsProfileWithAggregatedStats(): void
    {
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        [$lina] = $this->signUp('lina@exemple.test', 'lina_3');
        [$noe] = $this->signUp('noe@exemple.test', 'noe_4');

        // Sami : 3 parties terminées (1re, 2e, et 3e après un abandon), soit 1 victoire.
        $this->game('finished', [[$sami, 1], [$lina, 2], [$noe, 3]]);
        $this->game('finished', [[$lina, 1], [$sami, 2], [$noe, 3]]);
        $this->game('finished', [[$noe, 1], [$lina, 2], [$sami, 3, 'abandoned']]);
        // Ne comptent pas : une partie annulée, une partie en cours, une partie sans Sami.
        $this->game('cancelled', [[$sami, null], [$lina, null]]);
        $current = $this->game('in_progress', [[$lina, null], [$sami, null], [$noe, null]]);
        $this->game('finished', [[$lina, 1], [$noe, 2], [$this->signUp('zoe@exemple.test', 'zoe_5')[0], 3]]);

        $response = $this->call('GET', '/api/me', null, $this->bearer($token));

        $this->assertSame(200, $response['status']);
        $this->assertSame('no-store', $response['headers']['cache-control'] ?? null, 'Le profil contient l\'e-mail : jamais en cache.');
        $this->assertSame([
            'id' => $sami,
            'nickname' => 'sami_7',
            'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard'],
            'email' => 'sami@exemple.test',
            'role' => 'player',
            'stats' => ['gamesPlayed' => 3, 'wins' => 1, 'winRate' => 0.3333],
            'createdAt' => '2027-01-15T18:00:00+00:00',
            'currentGameId' => $current,
        ], $response['json']);
        $this->assertStringNotContainsString('password', $response['raw']);

        // Les statistiques d'un autre joueur ne se mélangent pas : Lina, 2 victoires sur 4.
        $linaToken = $this->login('lina@exemple.test');
        $this->assertSame(['gamesPlayed' => 4, 'wins' => 2, 'winRate' => 0.5], $this->path($this->call('GET', '/api/me', null, $this->bearer($linaToken))['json'], 'stats'));

        // Sans jeton, ou avec un jeton révoqué : 401.
        $this->assertSame(401, $this->call('GET', '/api/me')['status']);
        $this->call('POST', '/api/auth/logout', null, $this->bearer($token));
        $this->assertSame('UNAUTHENTICATED', $this->path($this->call('GET', '/api/me', null, $this->bearer($token))['json'], 'error.code'));
    }

    /**
     * INT-PROFILE-02 : PATCH /api/me modifie le pseudonyme et/ou l'avatar (droit de
     * rectification) ; un champ absent ne change pas, un champ inconnu est ignoré.
     *
     * @case INT-PROFILE-02
     */
    public function testUpdateChangesNicknameAndAvatar(): void
    {
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');

        $both = $this->call('PATCH', '/api/me', ['nickname' => '  sami_8 ', 'avatarId' => 3, 'role' => 'admin'], $this->bearer($token));
        $this->assertSame(200, $both['status']);
        $this->assertSame('no-store', $both['headers']['cache-control'] ?? null);
        $this->assertSame('sami_8', $this->path($both['json'], 'nickname'), 'Pseudonyme normalisé (espaces retirés).');
        $this->assertSame(['id' => 3, 'code' => 'loup', 'label' => 'Loup'], $this->path($both['json'], 'avatar'));
        $this->assertSame('player', $this->path($both['json'], 'role'), 'Un champ en trop (role) est ignoré.');
        $this->assertSame('sami@exemple.test', $this->path($both['json'], 'email'));

        // Avatar seul : le pseudonyme ne bouge pas.
        $avatar = $this->call('PATCH', '/api/me', ['avatarId' => 6], $this->bearer($token));
        $this->assertSame(['sami_8', 6], [$this->path($avatar['json'], 'nickname'), $this->path($avatar['json'], 'avatar.id')]);

        // Son propre pseudonyme n'est pas « déjà pris » (le formulaire renvoie les deux champs).
        $own = $this->call('PATCH', '/api/me', ['nickname' => 'sami_8', 'avatarId' => 6], $this->bearer($token));
        $this->assertSame([200, 'sami_8'], [$own['status'], $this->path($own['json'], 'nickname')]);

        // La casse peut changer : « Sami_8 » est un autre texte, libre.
        $same = $this->call('PATCH', '/api/me', ['nickname' => 'Sami_8'], $this->bearer($token));
        $this->assertSame([200, 'Sami_8', 6], [$same['status'], $this->path($same['json'], 'nickname'), $this->path($same['json'], 'avatar.id')]);

        $row = $this->db->selectOne('SELECT nickname, avatar_id, role FROM users WHERE id = :id', ['id' => $sami]);
        $this->assertSame(['nickname' => 'Sami_8', 'avatar_id' => 6, 'role' => 'player'], $row);
    }

    /**
     * INT-PROFILE-02 : valeurs refusées. Format → 422 avec la règle sous chaque champ ;
     * pseudonyme d'un autre joueur → 409 VALUE_TAKEN ; rien n'est écrit dans les deux cas.
     *
     * @case INT-PROFILE-02
     */
    public function testUpdateRejectsInvalidOrTakenValues(): void
    {
        [$sami, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $this->signUp('lina@exemple.test', 'lina_3');

        $cases = [
            'avatar inconnu' => [['avatarId' => 7], ['avatarId' => ['in']]],
            'avatar non entier' => [['avatarId' => 1.5], ['avatarId' => ['integer_between']]],
            'avatar en texte' => [['avatarId' => 'loup'], ['avatarId' => ['integer_between']]],
            'pseudonyme réservé' => [['nickname' => 'supprime-12'], ['nickname' => ['pattern']]],
            'pseudonyme trop court' => [['nickname' => 'ab'], ['nickname' => ['min_length']]],
            'pseudonyme vide après normalisation' => [['nickname' => '   '], ['nickname' => ['min_length']]],
            'pseudonyme non textuel' => [['nickname' => 42], ['nickname' => ['string']]],
            'deux champs faux' => [['nickname' => 'sa mi', 'avatarId' => 0], ['nickname' => ['pattern'], 'avatarId' => ['integer_between']]],
            // Le contrat exige au moins un champ (minProperties: 1).
            'aucun champ' => [['role' => 'admin'], ['nickname' => ['required'], 'avatarId' => ['required']]],
        ];
        foreach ($cases as $name => [$body, $fields]) {
            $response = $this->call('PATCH', '/api/me', $body, $this->bearer($token));
            $this->assertSame(422, $response['status'], $name);
            $this->assertSame('VALIDATION_FAILED', $this->path($response['json'], 'error.code'), $name);
            $this->assertSame($fields, $this->path($response['json'], 'error.details.fields'), $name);
        }

        $taken = $this->call('PATCH', '/api/me', ['nickname' => 'lina_3', 'avatarId' => 2], $this->bearer($token));
        $this->assertSame(409, $taken['status']);
        $this->assertSame('VALUE_TAKEN', $this->path($taken['json'], 'error.code'));
        $this->assertSame(['nickname' => ['taken']], $this->path($taken['json'], 'error.details.fields'));
        $this->assertSame(['nickname' => ['Ce pseudonyme est déjà pris.']], $this->path($taken['json'], 'error.details.messages'));

        // Rien n'a changé, pas même l'avatar envoyé avec le pseudonyme refusé.
        $this->assertSame(['nickname' => 'sami_7', 'avatar_id' => 1], $this->db->selectOne('SELECT nickname, avatar_id FROM users WHERE id = :id', ['id' => $sami]));

        // Sans jeton : 401 ; sans corps JSON déclaré : 415.
        $this->assertSame(401, $this->call('PATCH', '/api/me', ['avatarId' => 2])['status']);
        $this->assertSame(415, $this->call('PATCH', '/api/me', ['avatarId' => 2], $this->bearer($token) + ['Content-Type' => 'text/plain'])['status']);
    }

    /**
     * INT-PROFILE-03 : GET /api/avatars est public (formulaire d'inscription, US-01) et mis en
     * cache un jour : c'est une donnée de référence, remplie par migration.
     *
     * @case INT-PROFILE-03
     */
    public function testAvatarsArePublicAndCacheable(): void
    {
        $response = $this->call('GET', '/api/avatars');

        $this->assertSame(200, $response['status']);
        $this->assertSame('public, max-age=86400', $response['headers']['cache-control'] ?? null);
        $this->assertSame(['data' => [
            ['id' => 1, 'code' => 'renard', 'label' => 'Renard'],
            ['id' => 2, 'code' => 'hibou', 'label' => 'Hibou'],
            ['id' => 3, 'code' => 'loup', 'label' => 'Loup'],
            ['id' => 4, 'code' => 'chat', 'label' => 'Chat'],
            ['id' => 5, 'code' => 'corbeau', 'label' => 'Corbeau'],
            ['id' => 6, 'code' => 'cerf', 'label' => 'Cerf'],
        ]], $response['json']);
    }

    /**
     * INT-PROFILE-03 : les routes du profil sont sous la limite générale (RATE_LIMIT_PER_MINUTE,
     * 120 par défaut), un compteur commun à toutes ces routes : par IP sans jeton, par compte
     * avec un jeton. Au-delà : 429 avec Retry-After.
     *
     * @case INT-PROFILE-03
     */
    public function testProfileRoutesShareTheGeneralRateLimit(): void
    {
        [, $token] = $this->signUp('sami@exemple.test', 'sami_7');
        $this->ip = '203.0.113.99';
        $limit = $this->container->get(Config::class)->int('RATE_LIMIT_PER_MINUTE', 120);

        for ($i = 1; $i < $limit; ++$i) {
            $this->assertSame(200, $this->call('GET', '/api/avatars')['status'], 'Requête ' . $i);
        }
        // La dernière requête permise, puis le refus.
        $this->assertSame(200, $this->call('GET', '/api/avatars')['status']);
        $refused = $this->call('GET', '/api/avatars');
        $this->assertSame(429, $refused['status']);
        $this->assertSame('RATE_LIMITED', $this->path($refused['json'], 'error.code'));
        $this->assertTrue(isset($refused['headers']['retry-after']), 'En-tête Retry-After attendu.');

        // Même IP, mais avec un jeton : le compteur est celui du compte, encore intact.
        $this->assertSame(200, $this->call('GET', '/api/me', null, $this->bearer($token))['status']);
    }

    /**
     * Inscription par l'API (comme un vrai joueur).
     *
     * @return array{0: int, 1: string} identifiant et jeton
     */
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

    private function login(string $email): string
    {
        $token = $this->path($this->call('POST', '/api/auth/login', ['email' => $email, 'password' => self::PASSWORD])['json'], 'token');

        return is_string($token) ? $token : '';
    }

    /**
     * Partie publique avec ses joueurs, dans l'ordre des places (Rouge, Vert, Jaune, Bleu).
     *
     * @param list<array{0: int, 1: int|null, 2?: string}> $players identifiant, place finale, statut (active par défaut)
     */
    private function game(string $status, array $players): int
    {
        $started = $status === 'waiting' ? null : '2027-01-10T10:00:00Z';
        $id = $this->scalar(
            'INSERT INTO games (status, host_user_id, created_at, started_at, finished_at)
             VALUES (:status, :host, :created, :started, :finished) RETURNING id',
            [
                'status' => $status,
                'host' => $players[0][0],
                'created' => '2027-01-10T09:00:00Z',
                'started' => $started,
                'finished' => in_array($status, ['finished', 'cancelled'], true) ? '2027-01-10T11:00:00Z' : null,
            ],
        );
        foreach ($players as $index => $player) {
            $left = ($player[2] ?? 'active') === 'active' ? null : '2027-01-10T10:30:00Z';
            $this->db->execute(
                'INSERT INTO game_players (game_id, user_id, color, seat, status, left_at, final_rank)
                 VALUES (:game, :user, :color, :seat, :status, :left, :rank)',
                [
                    'game' => $id,
                    'user' => $player[0],
                    'color' => ['red', 'green', 'yellow', 'blue'][$index],
                    'seat' => $index + 1,
                    'status' => $player[2] ?? 'active',
                    'left' => $left,
                    'rank' => $player[1],
                ],
            );
        }

        return $id;
    }
}
