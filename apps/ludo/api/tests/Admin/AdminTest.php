<?php

declare(strict_types=1);

namespace Ludo\Tests\Admin;

use Ludo\Tests\Support\RoomTestCase;
use Nyx\Config\Config;
use Nyx\Container\Container;
use Nyx\Routing\Router;

/**
 * Routes d'administration (S2-12, US-19 et US-20) : clé dédiée, signalements, masquage,
 * statistiques. Contrat : opérations 27 à 30.
 */
final class AdminTest extends RoomTestCase
{
    private const KEY = 'cle-admin-de-test-0123456789abcdef';

    private string $configuredKey = self::KEY;

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $env = getenv();
        $container->instance(Config::class, Config::fromEnvironment(['ADMIN_API_KEY' => $this->configuredKey, 'DB_NAME' => $env['DB_TEST_NAME'] ?? ''] + $env));
    }

    /** INT-ADMIN-01 : la clé d'administration n'ouvre aucune route de jeu. @case INT-ADMIN-01 */
    public function testAdminKeyIsRefusedOnEveryPlayerRoute(): void
    {
        $game = $this->room('lina_3');
        $before = [$this->status($game), $this->version($game)];
        $checked = 0;
        foreach ($this->container->get(Router::class)->routes() as $route) {
            [$method, $path] = explode(' ', $route->describe(), 2);
            if (str_starts_with($path, '/api/admin') || in_array($path, ['/api/health', '/api/avatars', '/api/auth/register', '/api/auth/login'], true)) {
                continue;
            }
            $uri = (string) preg_replace('/\{[a-zA-Z]+:int\}/', (string) $game, $path);
            foreach ([['X-Admin-Key' => self::KEY], $this->bearer(self::KEY)] as $headers) {
                $this->assertRefused(401, 'UNAUTHENTICATED', $this->call($method, $uri, $method === 'GET' ? null : [], $headers), $method . ' ' . $uri);
            }
            ++$checked;
        }
        $this->assertTrue($checked >= 11, 'Routes vérifiées : ' . $checked);
        $this->assertSame($before, [$this->status($game), $this->version($game)]);
    }

    /** INT-ADMIN-02 : sans la clé, 401 ; avec un jeton de joueur, 403 ; rien n'est modifié. @case INT-ADMIN-02 */
    public function testAdminRoutesNeedTheKey(): void
    {
        $message = $this->message('Bonjour', ['spam']);
        $admin = 0;
        foreach ($this->container->get(Router::class)->routes() as $route) {
            [$method, $path] = explode(' ', $route->describe(), 2);
            if (!str_starts_with($path, '/api/admin')) {
                continue;
            }
            $uri = str_replace('{messageId:int}', (string) $message, $path);
            $body = $method === 'GET' ? null : ['by' => 'auto'];
            $this->assertRefused(401, 'UNAUTHENTICATED', $this->call($method, $uri, $body), 'sans clé : ' . $uri);
            $this->assertRefused(401, 'UNAUTHENTICATED', $this->call($method, $uri, $body, ['X-Admin-Key' => self::KEY . 'x']), 'fausse clé : ' . $uri);
            $this->assertRefused(403, 'FORBIDDEN', $this->call($method, $uri, $body, $this->as('lina_3')), 'jeton de joueur : ' . $uri);
            ++$admin;
        }
        $this->assertSame(4, $admin);
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM messages WHERE hidden_at IS NOT NULL'));

        // Les essais de clés sont comptés : au-delà de la limite, 429 avant même la comparaison.
        $this->ip = '203.0.113.99';
        for ($try = 0; $try < 120; ++$try) {
            $this->call('GET', '/api/admin/reports', null, ['X-Admin-Key' => 'essai-' . $try]);
        }
        $this->assertRefused(429, 'RATE_LIMITED', $this->call('GET', '/api/admin/reports', null, ['X-Admin-Key' => self::KEY]), 'débit');
    }

    /** INT-ADMIN-02 : une clé d'administration non configurée ferme les routes au lieu de les ouvrir. @case INT-ADMIN-02 */
    public function testMissingKeyConfigurationClosesTheRoutes(): void
    {
        foreach (['', 'change-me-admin-key'] as $weak) {
            $this->configuredKey = $weak;
            $this->setUp();
            $this->assertSame(500, $this->call('GET', '/api/admin/reports', null, ['X-Admin-Key' => $weak])['status']);
            $this->assertSame(200, $this->call('GET', '/api/health')['status'], 'le reste de l\'API fonctionne');
        }
    }

    /** INT-ADMIN-03 : liste des signalements, les plus signalés d'abord, filtrée et paginée. @case INT-ADMIN-03 */
    public function testReportsAreSortedFilteredAndPaged(): void
    {
        $this->message('Jamais signalé', []);
        $once = $this->message('Un signalement', ['other']);
        $this->clock->advance('+1 minute');
        $later = $this->message('Un signalement plus tard', ['spam']);
        $most = $this->message('Trois <b>signalements</b>', ['insult', 'spam', 'insult'], 'toxic');
        $hidden = $this->message('Masqué', ['insult']);
        $this->admin('POST', "/api/admin/messages/$hidden/hide", ['by' => 'moderator']);

        $page = $this->admin('GET', '/api/admin/reports');

        $this->assertSame([200, 'no-store'], [$page['status'], $page['headers']['cache-control'] ?? null]);
        $this->assertSame([$most, $once, $later], array_column((array) $page['json']['data'], 'messageId'));
        $this->assertSame(['page' => 1, 'pageSize' => 20, 'totalItems' => 3, 'totalPages' => 1], $page['json']['pagination']);
        $this->assertSame([
            'messageId' => $most,
            'gameId' => $this->scalar('SELECT game_id FROM messages WHERE id = ?', [$most]),
            'author' => ['id' => $this->ids['lina_3'], 'nickname' => 'lina_3'],
            'body' => 'Trois <b>signalements</b>',
            'aiVerdict' => 'toxic',
            'reportCount' => 3,
            'reasons' => ['insult' => 2, 'spam' => 1],
            'isHidden' => false,
            'hiddenBy' => null,
            'firstReportedAt' => '2027-01-15T18:01:00+00:00',
        ], $this->path($page['json'], 'data.0'));
        $this->assertStringNotContainsString('exemple.test', $page['raw']);
        $this->assertStringNotContainsString('Jamais signalé', $page['raw']);

        $ids = fn (string $query): array => array_column((array) $this->admin('GET', '/api/admin/reports?' . $query)['json']['data'], 'messageId');
        $this->assertSame([$hidden], $ids('status=hidden'));
        $this->assertSame([$most, $once, $later, $hidden], $ids('status=all'));
        $this->assertSame([$later], $ids('page=2&pageSize=2'));
        $this->assertSame(2, $this->path($this->admin('GET', '/api/admin/reports?pageSize=2')['json'], 'pagination.totalPages'));
        foreach (['status=open', 'page=0', 'pageSize=51'] as $query) {
            $this->assertRefused(422, 'VALIDATION_FAILED', $this->admin('GET', '/api/admin/reports?' . $query), $query);
        }
    }

    /** INT-ADMIN-04 : masquer et rétablir sont idempotents, et limités aux messages signalés. @case INT-ADMIN-04 */
    public function testHideAndRestore(): void
    {
        $message = $this->message('Insulte', ['insult', 'insult', 'insult']);
        $other = $this->message('Autre', ['spam']);
        $private = $this->message('Conversation', []);

        $hidden = $this->admin('POST', "/api/admin/messages/$message/hide", ['by' => 'auto']);
        $this->assertSame([200, $message, true, 'auto'], [$hidden['status'], $hidden['json']['messageId'], $hidden['json']['isHidden'], $hidden['json']['hiddenBy']]);
        $this->clock->advance('+1 hour');
        $again = $this->admin('POST', "/api/admin/messages/$message/hide", ['by' => 'moderator']);
        $this->assertSame([200, $hidden['json']], [$again['status'], $again['json']], 'La première décision reste.');
        $this->assertSame('2027-01-15 18:00:00+00', $this->db->selectOne('SELECT hidden_at FROM messages WHERE id = ?', [$message])['hidden_at'] ?? null);
        $this->assertSame(false, $this->path($this->admin('GET', '/api/admin/reports')['json'], 'data.0.isHidden'));
        $this->assertSame(1, $this->scalar('SELECT COUNT(*) FROM messages WHERE hidden_at IS NOT NULL'));

        foreach ([1, 2] as $try) {
            $restored = $this->admin('POST', "/api/admin/messages/$message/restore");
            $this->assertSame([200, false, null], [$restored['status'], $restored['json']['isHidden'], $restored['json']['hiddenBy']], 'essai ' . $try);
        }

        $this->assertRefused(422, 'VALIDATION_FAILED', $this->admin('POST', "/api/admin/messages/$other/hide", []), 'by absent');
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->admin('POST', "/api/admin/messages/$other/hide", ['by' => 'robot']), 'by inconnu');
        foreach ([$private, 999999] as $unknown) {
            $this->assertRefused(404, 'MESSAGE_NOT_FOUND', $this->admin('POST', "/api/admin/messages/$unknown/hide", ['by' => 'auto']), 'masquer ' . $unknown);
            $this->assertRefused(404, 'MESSAGE_NOT_FOUND', $this->admin('POST', "/api/admin/messages/$unknown/restore"), 'rétablir ' . $unknown);
        }
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM messages WHERE hidden_at IS NOT NULL'));
    }

    /** INT-ADMIN-05 : statistiques agrégées, bornes comprises, 31 jours au plus. @case INT-ADMIN-05 */
    public function testStatsAreAggregatedOverThePeriod(): void
    {
        $this->clock->set(new \DateTimeImmutable('2027-01-03T23:59:59Z'));
        $this->signUp('avant_1');
        $this->clock->set(new \DateTimeImmutable('2027-01-04T00:00:00Z'));
        foreach (['lina_3', 'sami_7', 'noe_4'] as $name) {
            $this->signUp($name);
        }
        $this->clock->set(new \DateTimeImmutable('2027-01-10T23:59:59Z'));
        $this->signUp('zoe_5');
        $this->clock->set(new \DateTimeImmutable('2027-01-11T00:00:00Z'));
        $this->signUp('apres_1');
        // Terminées : 30 min et 45 min 30 s dans la semaine, 10 min avant, 10 min après.
        $this->game('finished', '2027-01-04 00:00:00', '2027-01-04 00:30:00', ['lina_3', 'sami_7']);
        $this->game('finished', '2027-01-10 23:00:00', '2027-01-10 23:45:30', ['lina_3', 'noe_4']);
        $this->game('finished', '2027-01-03 23:00:00', '2027-01-03 23:10:00', ['avant_1', 'zoe_5']);
        $this->game('finished', '2027-01-11 00:00:00', '2027-01-11 00:10:00', ['apres_1', 'zoe_5']);
        $this->game('cancelled', null, '2027-01-05 10:00:00', ['zoe_5']);
        $this->game('cancelled', null, '2027-01-11 00:00:00', ['zoe_5']);
        $this->clock->set(new \DateTimeImmutable('2027-01-06T12:00:00Z'));
        $this->message('Deux signalements', ['insult', 'spam']);
        $hidden = $this->message('Masqué', ['insult']);
        $this->admin('POST', "/api/admin/messages/$hidden/hide", ['by' => 'auto']);
        $this->clock->set(new \DateTimeImmutable('2027-01-11T00:00:00Z'));
        $late = $this->message('Trop tard', ['insult']);
        $this->admin('POST', "/api/admin/messages/$late/hide", ['by' => 'auto']);

        $stats = $this->admin('GET', '/api/admin/stats?from=2027-01-04&to=2027-01-10');

        $this->assertSame([200, 'no-store'], [$stats['status'], $stats['headers']['cache-control'] ?? null]);
        $this->assertSame([
            'from' => '2027-01-04', 'to' => '2027-01-10', 'newUsers' => 4, 'activeUsers' => 3, 'gamesFinished' => 2, 'gamesCancelled' => 1,
            'averageGameMinutes' => 37.8, 'messagesReported' => 2, 'messagesHidden' => 1,
        ], $stats['json']);
        $empty = $this->admin('GET', '/api/admin/stats?from=2026-01-01&to=2026-01-31')['json'];
        $this->assertSame([0, 0.0], [$empty['gamesFinished'], $empty['averageGameMinutes']]);

        $refused = [
            'from' => ['to=2027-01-10', 'from=2027-02-30&to=2027-03-01', 'from=10/01/2027&to=2027-01-10', 'from[]=1&to=2027-01-10'],
            'to' => ['from=2027-01-04', 'from=2027-01-04&to=2027-01-03', 'from=2027-01-01&to=2027-02-01', 'from=2027-01-01&to=demain'],
        ];
        foreach ($refused as $field => $queries) {
            foreach ($queries as $query) {
                $response = $this->admin('GET', '/api/admin/stats?' . $query);
                $this->assertRefused(422, 'VALIDATION_FAILED', $response, $query);
                $this->assertSame([$field], array_keys((array) $this->path($response['json'], 'error.details.fields')), $query);
            }
        }
        $this->assertSame(200, $this->admin('GET', '/api/admin/stats?from=2027-01-01&to=2027-01-31')['status'], '31 jours');
        $this->assertSame(200, $this->admin('GET', '/api/admin/stats?from=2027-01-04&to=2027-01-04')['status'], 'un seul jour');
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function admin(string $method, string $uri, ?array $body = null): array
    {
        return $this->call($method, $uri, $body, ['X-Admin-Key' => self::KEY]);
    }

    /**
     * Message de lina_3, signalé une fois par motif, chaque fois par un compte différent.
     *
     * @param list<string> $reasons
     */
    private function message(string $body, array $reasons, ?string $verdict = null): int
    {
        $this->signUp('lina_3');
        $game = $this->scalar('INSERT INTO games (host_user_id, created_at) VALUES (?, ?) RETURNING id', [$this->ids['lina_3'], $this->clock->now()]);
        $message = $this->scalar(
            'INSERT INTO messages (game_id, user_id, body, ai_verdict, created_at) VALUES (?, ?, ?, ?, ?) RETURNING id',
            [$game, $this->ids['lina_3'], $body, $verdict, $this->clock->now()],
        );
        foreach ($reasons as $index => $reason) {
            $reporter = $this->db->selectOne(
                "INSERT INTO users (email, nickname, password_hash, created_at) VALUES (?, ?, 'x', '2026-06-01') ON CONFLICT (nickname) DO UPDATE SET role = 'player' RETURNING id",
                ["temoin_$index@exemple.test", "temoin_$index"],
            )['id'] ?? 0;
            $this->db->execute('INSERT INTO message_reports (message_id, reporter_id, reason, created_at) VALUES (?, ?, ?, ?)', [$message, $reporter, $reason, $this->clock->now()]);
        }

        return $message;
    }

    /** @param list<string> $names */
    private function game(string $status, ?string $startedAt, string $endedAt, array $names): void
    {
        $finished = $status === 'finished' ? $endedAt . '+00' : null;
        $started = $startedAt === null ? null : $startedAt . '+00';
        $game = $this->scalar(
            "INSERT INTO games (host_user_id, status, created_at, updated_at, started_at, finished_at) VALUES (?, ?, '2026-12-01', ?, ?, ?) RETURNING id",
            [$this->ids[$names[0]], $status, $endedAt . '+00', $started, $finished],
        );
        foreach ($names as $index => $name) {
            $this->db->execute('INSERT INTO game_players (game_id, user_id, color, seat) VALUES (?, ?, ?, ?)', [$game, $this->ids[$name], ['red', 'green'][$index], $index + 1]);
        }
    }
}
