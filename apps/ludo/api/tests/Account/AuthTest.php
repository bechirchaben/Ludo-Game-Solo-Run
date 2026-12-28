<?php

declare(strict_types=1);

namespace Ludo\Tests\Account;

use Ludo\Account\AuthenticatedUser;
use Ludo\Account\SessionTokensInterface;
use Ludo\Account\UserRegistered;
use Ludo\Tests\Support\ApiTestCase;
use Nyx\Event\EventDispatcher;
use Nyx\Event\EventDispatcherInterface;

/**
 * Comptes (S2-02, US-01 et US-02) : inscription, connexion, déconnexion, jetons.
 *
 * Contrat : docs/api/openapi.yaml (opérations register, login, logout) ; règles des champs :
 * registre RGPD § 5 ; jetons : ADR 003. Horloge figée au 15/01/2027 18:00 UTC, durée d'un
 * jeton 2 h (AUTH_TOKEN_TTL), 24 h au plus (AUTH_TOKEN_MAX_AGE).
 */
final class AuthTest extends ApiTestCase
{
    private const PASSWORD = 'Un-Mot-De-Passe-27';

    /**
     * INT-AUTH-01 : l'inscription crée le compte et ouvre une session.
     * E-mail et pseudonyme normalisés ; le hash reste en base, le jeton n'y est qu'en empreinte ;
     * l'événement « nouveau joueur » part après le COMMIT, sans l'e-mail.
     *
     * @case INT-AUTH-01
     */
    public function testRegisterCreatesAccountAndOpensSession(): void
    {
        $this->record(UserRegistered::class);
        $committed = null;
        $dispatcher = $this->container->get(EventDispatcherInterface::class);
        if ($dispatcher instanceof EventDispatcher) {
            $dispatcher->listen(UserRegistered::class, function () use (&$committed): void {
                $committed = !$this->db->inTransaction();
            });
        }

        $response = $this->call('POST', '/api/auth/register', [
            'email' => '  Sami@Exemple.TEST ',
            'nickname' => ' sami_7 ',
            'password' => self::PASSWORD,
            'role' => 'admin',
        ]);

        $this->assertSame(201, $response['status']);
        $this->assertSame('no-store', $response['headers']['cache-control'] ?? null);
        $token = $this->path($response['json'], 'token');
        $this->assertTrue(is_string($token) && preg_match('/^[0-9a-f]{64}$/', $token) === 1, 'Jeton de 64 caractères hexadécimaux attendu.');
        $this->assertSame('2027-01-15T20:00:00+00:00', $this->path($response['json'], 'expiresAt'));

        $user = $this->path($response['json'], 'user');
        $this->assertTrue(is_array($user));
        $id = $this->scalar('SELECT id FROM users');
        $this->assertSame([
            'id' => $id,
            'nickname' => 'sami_7',
            'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard'],
            'email' => 'sami@exemple.test',
            'role' => 'player',
            'stats' => ['gamesPlayed' => 0, 'wins' => 0, 'winRate' => 0],
            'createdAt' => '2027-01-15T18:00:00+00:00',
            'currentGameId' => null,
        ], $user);

        // Ce qui ne sort jamais : ni le mot de passe, ni son hash, ni l'empreinte du jeton.
        $row = $this->db->selectOne('SELECT u.password_hash, u.role, t.token_hash FROM users u JOIN auth_tokens t ON t.user_id = u.id');
        $this->assertTrue(is_array($row));
        $hash = (string) ($row['password_hash'] ?? '');
        $this->assertTrue(password_verify(self::PASSWORD, $hash), 'Le mot de passe est stocké haché (password_hash).');
        $this->assertSame('player', $row['role'] ?? null, 'Un champ en trop (role) est ignoré.');
        $this->assertSame(hash('sha256', (string) $token), $row['token_hash'] ?? null, 'Seule l\'empreinte SHA-256 du jeton est en base.');
        foreach ([self::PASSWORD, $hash, (string) ($row['token_hash'] ?? ''), 'password'] as $secret) {
            $this->assertStringNotContainsString($secret, $response['raw']);
        }

        // Événement « nouveau joueur » (webhook user.registered, S2-12) : après le COMMIT.
        $this->assertCount(1, $this->events);
        $event = $this->events[0];
        $this->assertInstanceOf(UserRegistered::class, $event);
        if ($event instanceof UserRegistered) {
            $this->assertSame([$id, 'sami_7'], [$event->userId, $event->nickname]);
            $this->assertSame(['userId', 'nickname', 'registeredAt'], array_keys(get_object_vars($event)), 'Aucune donnée personnelle (e-mail) dans l\'événement.');
        }
        $this->assertSame(true, $committed, 'Événement envoyé après le COMMIT, pas pendant la transaction.');

        // La session est ouverte : le jeton reçu authentifie déjà (déconnexion acceptée).
        $this->assertSame(204, $this->call('POST', '/api/auth/logout', null, $this->bearer((string) $token))['status']);
    }

    /**
     * INT-AUTH-01 : chaque champ invalide est signalé sous son nom, avec la règle du contrat
     * et un message en français ; rien n'est écrit.
     *
     * @case INT-AUTH-01
     */
    public function testRegisterReportsEachInvalidField(): void
    {
        $response = $this->call('POST', '/api/auth/register', ['email' => 'sami@', 'nickname' => 'supprime-12', 'password' => 'court']);
        $this->assertSame(422, $response['status']);
        $this->assertSame('VALIDATION_FAILED', $this->path($response['json'], 'error.code'));
        $this->assertSame(['email' => ['email'], 'nickname' => ['pattern'], 'password' => ['min_length']], $this->path($response['json'], 'error.details.fields'));
        $messages = $this->path($response['json'], 'error.details.messages');
        $this->assertTrue(is_array($messages) && array_keys($messages) === ['email', 'nickname', 'password'], 'Un message par champ.');

        $valid = ['email' => 'sami@exemple.test', 'nickname' => 'sami_7', 'password' => self::PASSWORD];
        $cases = [
            'email absent' => [['email' => null], 'email', 'required'],
            'e-mail trop long' => [['email' => str_repeat('a', 245) . '@exemple.fr'], 'email', 'max_length'],
            'e-mail non textuel' => [['email' => 42], 'email', 'string'],
            'pseudonyme vide après normalisation' => [['nickname' => '   '], 'nickname', 'required'],
            'pseudonyme de 2 caractères' => [['nickname' => 'ab'], 'nickname', 'min_length'],
            'pseudonyme de 21 caractères' => [['nickname' => str_repeat('a', 21)], 'nickname', 'max_length'],
            'pseudonyme avec espace' => [['nickname' => 'sa mi'], 'nickname', 'pattern'],
            'mot de passe de 65 caractères' => [['password' => str_repeat('a', 65)], 'password', 'max_length'],
            // 40 caractères mais 80 octets : bcrypt ignorerait tout ce qui dépasse 72 octets.
            'mot de passe de plus de 72 octets' => [['password' => str_repeat('é', 40)], 'password', 'max_length'],
            'mot de passe absent' => [['password' => null], 'password', 'required'],
        ];
        $n = 0;
        foreach ($cases as $label => [$override, $field, $rule]) {
            $this->ip = '203.0.113.' . (100 + ++$n); // une IP par cas : la limite de 10 essais par minute reste hors jeu
            $body = array_filter(array_merge($valid, $override), static fn (mixed $v): bool => $v !== null);
            $response = $this->call('POST', '/api/auth/register', $body);
            $this->assertSame([422, [$field => [$rule]]], [$response['status'], $this->path($response['json'], 'error.details.fields')], $label);
        }
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM users'));

        // Bornes acceptées : 72 octets pile, pseudonyme de 20 caractères.
        $response = $this->call('POST', '/api/auth/register', ['email' => 'borne@exemple.test', 'nickname' => str_repeat('b', 20), 'password' => str_repeat('é', 36)]);
        $this->assertSame(201, $response['status']);
    }

    /**
     * INT-AUTH-01 : e-mail (sans tenir compte de la casse) et pseudonyme déjà pris → 409
     * VALUE_TAKEN, les deux champs signalés d'un coup ; aucun compte ni événement de plus.
     *
     * @case INT-AUTH-01
     */
    public function testRegisterRefusesTakenEmailAndNickname(): void
    {
        $this->assertSame(201, $this->register('sami@exemple.test', 'sami_7')['status']);
        $this->record(UserRegistered::class);

        $response = $this->register('SAMI@exemple.test', 'sami_7');
        $this->assertSame(409, $response['status']);
        $this->assertSame('VALUE_TAKEN', $this->path($response['json'], 'error.code'));
        $this->assertSame(['email' => ['taken'], 'nickname' => ['taken']], $this->path($response['json'], 'error.details.fields'));

        $response = $this->register('autre@exemple.test', 'sami_7');
        $this->assertSame(['nickname' => ['taken']], $this->path($response['json'], 'error.details.fields'));

        $this->assertSame(1, $this->scalar('SELECT COUNT(*) FROM users'));
        $this->assertCount(0, $this->events);
    }

    /**
     * INT-AUTH-02 : connexion (e-mail sans tenir compte de la casse) → 200 et une nouvelle
     * session, indépendante de la première.
     *
     * @case INT-AUTH-02
     */
    public function testLoginOpensANewSession(): void
    {
        $first = (string) $this->path($this->register('sami@exemple.test', 'sami_7')['json'], 'token');
        $this->clock->advance('+10 minutes');

        $response = $this->call('POST', '/api/auth/login', ['email' => ' Sami@Exemple.test', 'password' => self::PASSWORD]);
        $this->assertSame(200, $response['status']);
        $this->assertSame('no-store', $response['headers']['cache-control'] ?? null);
        $second = $this->path($response['json'], 'token');
        $this->assertTrue(is_string($second) && preg_match('/^[0-9a-f]{64}$/', $second) === 1);
        $this->assertNotSame($first, $second);
        $this->assertSame('2027-01-15T20:10:00+00:00', $this->path($response['json'], 'expiresAt'));
        $this->assertSame(['sami_7', 'sami@exemple.test'], [$this->path($response['json'], 'user.nickname'), $this->path($response['json'], 'user.email')]);
        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM auth_tokens'));
    }

    /**
     * INT-AUTH-02 : mauvais mot de passe, e-mail inconnu, compte supprimé → même 401
     * INVALID_CREDENTIALS, au caractère près ; aucune session ouverte.
     *
     * @case INT-AUTH-02
     */
    public function testLoginFailuresAreIndistinguishable(): void
    {
        $this->register('sami@exemple.test', 'sami_7');
        $this->register('parti@exemple.test', 'parti_1');
        $this->db->execute("UPDATE users SET email = NULL, password_hash = NULL, nickname = 'supprime-2', deleted_at = now() WHERE nickname = 'parti_1'");
        $before = $this->scalar('SELECT COUNT(*) FROM auth_tokens');

        $bodies = [];
        foreach ([
            ['sami@exemple.test', 'Mauvais-Mot-De-Passe'],
            ['inconnu@exemple.test', self::PASSWORD],
            ['parti@exemple.test', self::PASSWORD],
        ] as [$email, $password]) {
            $response = $this->call('POST', '/api/auth/login', ['email' => $email, 'password' => $password]);
            $this->assertSame([401, 'INVALID_CREDENTIALS'], [$response['status'], $this->path($response['json'], 'error.code')], $email);
            $bodies[] = $response['raw'];
        }
        $this->assertCount(1, array_unique($bodies), 'Le message ne dit pas quel champ est faux.');
        $this->assertSame($before, $this->scalar('SELECT COUNT(*) FROM auth_tokens'));

        $response = $this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test']);
        $this->assertSame([422, ['password' => ['required']]], [$response['status'], $this->path($response['json'], 'error.details.fields')]);
    }

    /**
     * INT-AUTH-02 : force brute — au-delà de 10 essais par minute et par IP, 429 avec
     * Retry-After ; une autre IP n'est pas gênée ; une minute plus tard, c'est reparti.
     *
     * @case INT-AUTH-02
     */
    public function testLoginIsRateLimitedPerIp(): void
    {
        $this->register('sami@exemple.test', 'sami_7');
        $this->ip = '198.51.100.7';
        for ($i = 1; $i <= 10; ++$i) {
            $this->assertSame(401, $this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test', 'password' => 'essai-' . $i . '-xxxxxxx'])['status']);
        }
        $refused = $this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test', 'password' => self::PASSWORD]);
        $this->assertSame([429, 'RATE_LIMITED', '60'], [$refused['status'], $this->path($refused['json'], 'error.code'), $refused['headers']['retry-after'] ?? null]);

        $this->ip = '198.51.100.8';
        $this->assertSame(200, $this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test', 'password' => self::PASSWORD])['status']);

        $this->ip = '198.51.100.7';
        $this->clock->advance('+60 seconds');
        $this->assertSame(200, $this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test', 'password' => self::PASSWORD])['status']);
    }

    /**
     * INT-AUTH-03 : la déconnexion révoque le jeton (204, puis 401 avec WWW-Authenticate) ;
     * l'autre session du même compte reste valable.
     *
     * @case INT-AUTH-03
     */
    public function testLogoutRevokesOnlyTheCurrentToken(): void
    {
        $first = (string) $this->path($this->register('sami@exemple.test', 'sami_7')['json'], 'token');
        $second = (string) $this->path($this->call('POST', '/api/auth/login', ['email' => 'sami@exemple.test', 'password' => self::PASSWORD])['json'], 'token');

        $response = $this->call('POST', '/api/auth/logout', null, $this->bearer($first));
        $this->assertSame([204, ''], [$response['status'], $response['raw']]);

        $again = $this->call('POST', '/api/auth/logout', null, $this->bearer($first));
        $this->assertSame([401, 'UNAUTHENTICATED', 'Bearer'], [$again['status'], $this->path($again['json'], 'error.code'), $again['headers']['www-authenticate'] ?? null]);
        $this->assertSame(1, $this->scalar('SELECT COUNT(*) FROM auth_tokens WHERE revoked_at IS NOT NULL'));

        $tokens = $this->container->get(SessionTokensInterface::class);
        $this->assertInstanceOf(AuthenticatedUser::class, $tokens->verify($second));
    }

    /**
     * INT-AUTH-03 : critère du ticket — un jeton expiré reçoit 401. Sans en-tête, en-tête mal
     * formé, jeton inconnu ou compte supprimé : même 401.
     *
     * @case INT-AUTH-03
     */
    public function testExpiredOrUnknownTokenGets401(): void
    {
        $token = (string) $this->path($this->register('sami@exemple.test', 'sami_7')['json'], 'token');
        $this->clock->advance('+2 hours');

        $response = $this->call('POST', '/api/auth/logout', null, $this->bearer($token));
        $this->assertSame([401, 'UNAUTHENTICATED'], [$response['status'], $this->path($response['json'], 'error.code')], 'Échéance atteinte : expiré.');

        $other = (string) $this->path($this->register('autre@exemple.test', 'autre_1')['json'], 'token');
        foreach ([[], ['Authorization' => 'Basic abc'], $this->bearer(str_repeat('0', 64)), $this->bearer('pas-un-jeton')] as $headers) {
            $this->assertSame(401, $this->call('POST', '/api/auth/logout', null, $headers)['status']);
        }

        $this->db->execute("UPDATE users SET email = NULL, password_hash = NULL, deleted_at = now() WHERE nickname = 'autre_1'");
        $this->assertSame(401, $this->call('POST', '/api/auth/logout', null, $this->bearer($other))['status']);
    }

    /**
     * INT-AUTH-03 : expiration glissante plafonnée (ADR 003). Le jeton n'est repoussé que s'il
     * lui reste moins d'une heure, à maintenant + 2 h, jamais au-delà de 24 h après sa
     * création. `last_seen_at` est écrit au plus une fois par minute (dictionnaire).
     *
     * @case INT-AUTH-03
     */
    public function testSlidingExpirationIsCappedAt24Hours(): void
    {
        $token = (string) $this->path($this->register('sami@exemple.test', 'sami_7')['json'], 'token');
        $tokens = $this->container->get(SessionTokensInterface::class);

        $this->clock->advance('+30 minutes');
        $this->assertInstanceOf(AuthenticatedUser::class, $tokens->verify($token));
        $this->assertSame('2027-01-15 20:00:00+00', $this->expiry(), 'Plus d\'une heure restante : échéance inchangée.');
        $this->assertSame('2027-01-15 18:30:00+00', $this->lastSeen());

        $this->clock->advance('+30 seconds');
        $tokens->verify($token);
        $this->assertSame('2027-01-15 18:30:00+00', $this->lastSeen(), 'Moins d\'une minute : last_seen_at inchangé.');

        $this->clock->advance('+59 minutes 30 seconds');                                  // 19:30
        $identity = $tokens->verify($token);
        $this->assertSame('2027-01-15 21:30:00+00', $this->expiry(), 'Moins d\'une heure restante : maintenant + 2 h.');
        $this->assertSame('2027-01-15 19:30:00+00', $this->lastSeen());
        $this->assertInstanceOf(AuthenticatedUser::class, $identity);
        if ($identity instanceof AuthenticatedUser) {
            $this->assertSame([(string) $this->scalar('SELECT id FROM users'), 'player'], [$identity->identifier(), $identity->role]);
        }

        // Utilisé toutes les 90 minutes jusqu'au lendemain : l'échéance ne dépasse jamais 24 h.
        for ($i = 0; $i < 15; ++$i) {
            $this->clock->advance('+90 minutes');
            $tokens->verify($token);
        }                                                                                  // 16/01 18:00
        $this->assertSame('2027-01-16 18:00:00+00', $this->expiry(), 'Plafond : 24 h après la création.');
        $this->assertNull($tokens->verify($token), 'À 24 h, la session se termine même si elle sert.');
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function register(string $email, string $nickname): array
    {
        return $this->call('POST', '/api/auth/register', ['email' => $email, 'nickname' => $nickname, 'password' => self::PASSWORD]);
    }

    private function expiry(): string
    {
        return (string) ($this->db->selectOne("SELECT to_char(expires_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI:SS') || '+00' AS v FROM auth_tokens")['v'] ?? '');
    }

    private function lastSeen(): string
    {
        return (string) ($this->db->selectOne("SELECT to_char(last_seen_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI:SS') || '+00' AS v FROM users")['v'] ?? '');
    }
}
