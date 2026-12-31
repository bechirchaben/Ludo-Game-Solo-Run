<?php

declare(strict_types=1);

namespace Ludo\Tests\Webhook;

use Ludo\Chat\MessageReported;
use Ludo\Game\GameFinished;
use Ludo\Game\GameRepositoryInterface;
use Ludo\Tests\Rules\ScriptedEngine;
use Ludo\Tests\Support\RoomTestCase;
use Ludo\Webhook\RetryWebhooksCommand;
use Ludo\Webhook\WebhookLogInterface;
use Ludo\Webhook\WebhookSender;
use Nyx\Config\Config;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Container\Container;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Support\HmacSigner;
use Nyx\Support\LoggerInterface;
use Nyx\Support\MemoryLogger;
use Nyx\Support\Uuid;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Webhooks signés vers n8n (S2-12, US-16) : trois événements, signature, journal, tentatives.
 * Contrat : webhooks W1 à W3 et § 8. Le client HTTP est factice ; l'envoi réel vers n8n est
 * vérifié par scripts/cas-webhooks.mjs.
 */
final class WebhookTest extends RoomTestCase
{
    private const SECRET = 'secret-de-test-0123456789abcdef-0123';
    private const NAMES = ['lina_3', 'sami_7', 'noe_4'];

    private ScriptedEngine $dice;

    /** @var array<string, string> variables d'environnement propres au test */
    private array $settings = ['WEBHOOK_SECRET' => self::SECRET, 'WEBHOOK_URL' => 'http://n8n.test/webhook/ludo-events'];

    protected function configure(Container $container): void
    {
        parent::configure($container);
        $env = getenv();
        $container->instance(Config::class, Config::fromEnvironment($this->settings + ['DB_NAME' => $env['DB_TEST_NAME'] ?? ''] + $env));
        $this->dice = new ScriptedEngine(new Xoshiro256StarStar(2027));
        $container->instance(Randomizer::class, new Randomizer($this->dice));
    }

    /** INT-HMAC-01 : l'inscription envoie `user.registered`, signé et sans l'e-mail. @case INT-HMAC-01 */
    public function testRegistrationSendsASignedWebhook(): void
    {
        $this->signUp('sami_7');

        $this->assertCount(1, $this->http->requests);
        $request = $this->http->requests[0];
        $this->assertSame(['POST', 'http://n8n.test/webhook/ludo-events', 3], [$request['method'], $request['url'], $request['timeout']]);
        $envelope = $this->verified(0);
        $this->assertSame('user.registered', $envelope['event']);
        $this->assertSame('2027-01-15T18:00:00+00:00', $envelope['occurredAt']);
        $this->assertSame(['userId' => $this->ids['sami_7'], 'nickname' => 'sami_7', 'registeredAt' => '2027-01-15T18:00:00+00:00'], $envelope['data']);
        foreach (['exemple.test', 'Un-Mot-De-Passe-27', $this->tokens['sami_7'], self::SECRET] as $private) {
            $this->assertStringNotContainsString($private, $request['body'] . json_encode($request['headers'], JSON_THROW_ON_ERROR));
        }
        // Une modification en chemin est détectée.
        $signer = new HmacSigner(self::SECRET, $this->clock);
        $this->assertFalse($signer->verify($request['headers']['X-Nyx-Timestamp'], str_replace('sami_7', 'sami_8', $request['body']), $request['headers']['X-Nyx-Signature']));

        // Une inscription refusée n'envoie rien.
        $this->call('POST', '/api/auth/register', ['email' => 'sami_7@exemple.test', 'nickname' => 'autre_1', 'password' => 'Un-Mot-De-Passe-27']);
        $this->assertCount(1, $this->http->requests);
    }

    /** INT-HMAC-01 : le dernier coup d'une partie envoie `game.finished`, une seule fois. @case INT-HMAC-01 */
    public function testLastMoveSendsTheResult(): void
    {
        $this->record(GameFinished::class);
        [$game, $first, $move] = $this->almostWon();
        $this->assertSame([], $this->events, 'un coup ordinaire n\'annonce pas de fin');
        $this->http->requests = [];
        $this->clock->advance('+20 seconds');
        $key = Uuid::v4();

        $this->assertSame(200, $this->send($game, $first, $move, $key)['status']);
        $this->assertSame(200, $this->send($game, $first, $move, $key)['status'], 'même requête renvoyée');

        $this->assertCount(1, $this->events);
        $this->assertCount(1, $this->http->requests);
        $envelope = $this->verified(0);
        $this->assertSame(['game.finished', '2027-01-15T18:00:20+00:00'], [$envelope['event'], $envelope['occurredAt']]);
        $data = (array) $envelope['data'];
        $this->assertSame([$game, 'pieces_arrived', 1, 20], [$data['gameId'], $data['endReason'], $data['rounds'], $data['durationSeconds']]);
        $name = self::NAMES[$first - 1];
        $this->assertSame([
            'rank' => 1, 'seat' => $first, 'piecesArrived' => 2, 'finalProgress' => 112,
            'user' => ['id' => $this->ids[$name], 'nickname' => $name, 'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard']],
        ], $this->path($envelope, 'data.ranking.0'));
        $this->assertCount(3, (array) $data['ranking']);
    }

    /** INT-HMAC-01 : un coup annulé avec sa transaction n'annonce aucune fin de partie. @case INT-HMAC-01 */
    public function testRolledBackMoveSendsNothing(): void
    {
        [$game, $first, $move] = $this->almostWon();
        $this->http->requests = [];
        $this->record(GameFinished::class);

        try {
            $this->db->transaction(function () use ($game, $first, $move): never {
                $this->assertSame(200, $this->send($game, $first, $move, Uuid::v4())['status']);
                throw new \RuntimeException('annulation');
            });
        } catch (\RuntimeException $error) {
            $this->assertSame('annulation', $error->getMessage());
        }

        $this->assertSame([[], []], [$this->events, $this->http->requests]);
    }

    /** INT-HMAC-01 : `message.reported` porte le texte, que le journal ne garde pas (registre RGPD, T7). @case INT-HMAC-01 */
    public function testReportedMessageTextIsSentButNotLogged(): void
    {
        $game = $this->room('lina_3');
        $message = $this->scalar('INSERT INTO messages (game_id, user_id, body) VALUES (?, ?, ?) RETURNING id', [$game, $this->ids['lina_3'], 'Texte « gênant » <b>']);
        $this->http->requests = [];
        $this->db->execute('DELETE FROM webhook_logs');
        $this->http->answers = [null, 200];

        $this->report($message, $game);

        $data = ['messageId' => $message, 'gameId' => $game, 'reportCount' => 3, 'aiVerdict' => 'to_review'];
        $envelope = $this->verified(0);
        $this->assertSame('message.reported', $envelope['event']);
        $this->assertSame($data + ['body' => 'Texte « gênant » <b>'], $envelope['data']);
        $logged = json_decode((string) $this->logs()[0]['payload'], true);
        $this->assertTrue(is_array($logged) && is_array($logged['data']));
        $this->assertSame([], array_diff_assoc($logged['data'], $data));
        $this->assertCount(4, $logged['data']);

        // Le nouvel essai relit le texte.
        $this->clock->advance('+1 minute');
        $this->retry();
        $this->assertSame('Texte « gênant » <b>', $this->path($this->verified(1), 'data.body'));
        $this->assertSame(0, $this->scalar("SELECT COUNT(*) FROM webhook_logs WHERE payload::text LIKE '%gênant%'"));
    }

    /** INT-CHAT-03 : un signalement fait par l'API envoie un webhook signé ; un signalement refusé, aucun. @case INT-CHAT-03 */
    public function testReportFromTheChatSendsASignedWebhook(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $message = $this->path($this->call('POST', "/api/games/$game/messages", ['body' => 'gros mot'], $this->as('lina_3'))['json'], 'id');
        $this->http->requests = [];
        $uri = '/api/messages/' . (is_int($message) ? $message : 0) . '/reports';

        $this->assertSame(201, $this->call('POST', $uri, ['reason' => 'insult'], $this->as('sami_7'))['status']);
        $this->assertSame(409, $this->call('POST', $uri, ['reason' => 'insult'], $this->as('sami_7'))['status']);

        $this->assertCount(1, $this->http->requests);
        $envelope = $this->verified(0);
        $this->assertSame(['message.reported', '2027-01-15T18:00:00+00:00'], [$envelope['event'], $envelope['occurredAt']]);
        $this->assertSame(['messageId' => $message, 'gameId' => $game, 'reportCount' => 1, 'aiVerdict' => 'to_review', 'body' => 'gros mot'], $envelope['data']);
    }

    /** INT-HMAC-02 : chaque tentative est journalisée ; la réponse du joueur ne change pas. @case INT-HMAC-02 */
    public function testEveryAttemptIsLogged(): void
    {
        $this->http->answers = [503, null];
        $this->signUp('sami_7');
        $this->signUp('noe_4');

        $logs = $this->logs();
        $this->assertCount(2, $logs);
        $this->assertSame(
            [['user.registered', 1, 503, 12, null], ['user.registered', 1, null, null, 'Aucune réponse : essai.']],
            array_map(static fn (array $row): array => [$row['event'], $row['attempt'], $row['http_status'], $row['duration_ms'], $row['error']], $logs),
        );
        $this->assertSame('2027-01-15 18:00:00+00', $logs[0]['sent_at']);
        $this->assertStringNotContainsString('exemple.test', (string) json_encode($logs));
    }

    /**
     * INT-HMAC-02 : au plus 5 tentatives, après 1, 5, 15 puis 60 minutes. L'identifiant d'envoi
     * reste le même ; l'horodatage et la signature sont refaits. @case INT-HMAC-02
     */
    public function testFailedWebhookIsRetriedFiveTimesAtMost(): void
    {
        $this->http->answers = [500, 500, null, 404, 500];
        $this->signUp('sami_7');

        foreach ([1, 5, 15, 60] as $index => $minutes) {
            $this->clock->advance('+' . $minutes . ' minutes');
            $this->clock->advance('-1 second');
            $this->assertSame('', $this->retry(), 'trop tôt pour la tentative ' . ($index + 2));
            $this->clock->advance('+1 second');
            $this->assertSame("1 webhook(s) renvoyé(s), 0 accepté(s).\n", $this->retry());
            $this->assertSame('', $this->retry(), 'pas deux fois de suite');
        }
        $this->clock->advance('+3 hours');
        $this->assertSame('', $this->retry(), 'abandon après la 5e');

        $this->assertCount(5, $this->http->requests);
        $first = $this->http->requests[0];
        $last = $this->http->requests[4];
        $this->assertSame($first['headers']['X-Nyx-Delivery'], $last['headers']['X-Nyx-Delivery']);
        $this->assertSame(81 * 60, (int) $last['headers']['X-Nyx-Timestamp'] - (int) $first['headers']['X-Nyx-Timestamp']);
        $this->assertNotSame($first['headers']['X-Nyx-Signature'], $last['headers']['X-Nyx-Signature']);
        $this->assertSame([1, 2, 3, 4, 5], array_column($this->logs(), 'attempt'));
    }

    /** INT-HMAC-02 : un envoi accepté (2xx) n'est jamais renvoyé ; n8n injoignable arrête la série. @case INT-HMAC-02 */
    public function testRetryStopsOnSuccessOrOutage(): void
    {
        $this->http->answers = [299, 300, 500, 500];
        foreach (['lina_3', 'sami_7', 'noe_4', 'zoe_5'] as $name) {
            $this->signUp($name);
            $this->clock->advance('+1 second');
        }
        $this->clock->advance('+1 minute');
        $this->http->requests = [];

        $this->http->answers = [204, null];
        $this->assertSame("2 webhook(s) renvoyé(s), 1 accepté(s).\n", $this->retry());
        $this->assertSame(['sami_7', 'noe_4'], [$this->path($this->verified(0), 'data.nickname'), $this->path($this->verified(1), 'data.nickname')]);

        // Au passage suivant, celui qui n'a pas encore été réessayé part ; noe_4 attend 5 minutes.
        $this->assertSame("1 webhook(s) renvoyé(s), 1 accepté(s).\n", $this->retry());
        $this->assertSame('zoe_5', $this->path($this->verified(2), 'data.nickname'));
        $this->clock->advance('+2 hours');
        $this->assertSame("1 webhook(s) renvoyé(s), 1 accepté(s).\n", $this->retry());
        $this->assertSame('', $this->retry());
    }

    /** INT-HMAC-02 : un envoi de plus d'un jour est abandonné (planificateur arrêté longtemps). @case INT-HMAC-02 */
    public function testOldFailureIsAbandoned(): void
    {
        $this->http->answers = [500];
        $this->signUp('sami_7');
        $this->clock->advance('+1 day');
        $this->assertSame('', $this->retry());
        $this->clock->advance('-1 minute');
        $this->assertSame("1 webhook(s) renvoyé(s), 1 accepté(s).\n", $this->retry());
    }

    /**
     * INT-HMAC-03 : un secret absent ou trop court n'envoie rien, est journalisé, et ne gêne ni
     * le joueur ni les autres commandes. @case INT-HMAC-03
     */
    public function testWeakSecretNeverSendsNorBlocksThePlayer(): void
    {
        $this->settings['WEBHOOK_SECRET'] = 'change-me-long-random-string';
        $this->setUp();

        $this->signUp('sami_7');

        $this->assertSame([[], 0], [$this->http->requests, $this->scalar('SELECT COUNT(*) FROM webhook_logs')]);
        $logger = $this->container->get(LoggerInterface::class);
        $errors = $logger instanceof MemoryLogger ? $logger->records('error') : [];
        $this->assertCount(1, $errors);
        $this->assertTrue(($errors[0]['context']['exception'] ?? null) instanceof \InvalidArgumentException);
        $this->assertSame('', $this->retry());
    }

    /**
     * Enveloppe d'une requête envoyée, après la vérification que ferait n8n.
     *
     * @return array<string, mixed>
     */
    private function verified(int $index): array
    {
        ['headers' => $headers, 'body' => $body] = $this->http->requests[$index];
        $timestamp = (string) $this->clock->now()->getTimestamp();
        $this->assertSame('sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, self::SECRET), $headers['X-Nyx-Signature'] ?? null);
        $this->assertSame([$timestamp, 'application/json'], [$headers['X-Nyx-Timestamp'] ?? null, $headers['Content-Type'] ?? null]);
        $envelope = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        $this->assertTrue(is_array($envelope));
        /** @var array<string, mixed> $envelope */
        $this->assertSame([$headers['X-Nyx-Delivery'] ?? null, $headers['X-Nyx-Event'] ?? null], [$envelope['id'] ?? null, $envelope['event'] ?? null]);
        $this->assertTrue(Uuid::isValid($headers['X-Nyx-Delivery'] ?? ''));

        return $envelope;
    }

    private function retry(): string
    {
        $command = new RetryWebhooksCommand(
            $this->container->get(WebhookLogInterface::class),
            fn (): WebhookSender => $this->container->get(WebhookSender::class),
            $this->clock,
        );
        $this->assertSame('webhooks:retry', $command->name());
        $stream = fopen('php://memory', 'w+') ?: throw new \RuntimeException('Mémoire indisponible.');
        $this->assertSame(0, $command->execute(ConsoleInput::fromTokens([]), new ConsoleOutput($stream, $stream)));
        rewind($stream);

        return (string) stream_get_contents($stream);
    }

    private function report(int $message, int $game): void
    {
        $this->container->get(EventDispatcherInterface::class)->dispatch(new MessageReported($message, $game, 3, 'to_review', $this->clock->now()));
        $this->call('GET', '/api/health'); // fin d'une requête : les tâches différées s'exécutent
    }

    /** @return list<array{event: string, payload: string, http_status: int|null, attempt: int, duration_ms: int|null, error: string|null, sent_at: string}> */
    private function logs(): array
    {
        /** @var list<array{event: string, payload: string, http_status: int|null, attempt: int, duration_ms: int|null, error: string|null, sent_at: string}> $rows */
        $rows = $this->db->select('SELECT event, payload, http_status, attempt, duration_ms, error, sent_at FROM webhook_logs ORDER BY id');

        return $rows;
    }

    /** @return array{int, int, array<string, mixed>} partie, place, coup qui la termine */
    private function almostWon(): array
    {
        $game = $this->readyRoom(...self::NAMES);
        $this->assertSame(200, $this->start(self::NAMES[0], $game)['status']);
        $state = $this->container->get(GameRepositoryInterface::class)->state($game) ?? throw new \LogicException('Partie sans état.');
        $first = $state->turn['seat'];
        foreach ($state->pieces as $index => $piece) {
            if ($piece['seat'] === $first && in_array($piece['character'], ['mage', 'thief'], true)) {
                $state->pieces[$index]['progress'] = $piece['character'] === 'mage' ? 56 : 54;
            }
        }
        $this->db->execute('UPDATE game_states SET state = ? WHERE game_id = ?', [$state->toArray(), $game]);
        $this->dice->willRoll(2);
        $this->assertSame(200, $this->send($game, $first, ['type' => 'roll', 'expectedVersion' => $this->version($game)], Uuid::v4())['status']);

        return [$game, $first, ['type' => 'move', 'character' => 'thief', 'expectedVersion' => $this->version($game)]];
    }

    /**
     * @param array<string, mixed> $body
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    private function send(int $game, int $seat, array $body, string $key): array
    {
        return $this->call('POST', "/api/games/$game/actions", $body, $this->as(self::NAMES[$seat - 1]) + ['Idempotency-Key' => $key]);
    }
}
