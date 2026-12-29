<?php

declare(strict_types=1);

namespace Nyx\Tests\Support;

use Nyx\Support\CurlHttpClient;
use Nyx\Support\HttpClientException;
use Nyx\Support\HttpClientResponse;
use Nyx\Testing\TestCase;

/**
 * PHP-HTTP-01 : requêtes sortantes (S2-12), contre un vrai serveur local (php -S) lancé et
 * arrêté par chaque test.
 */
final class CurlHttpClientTest extends TestCase
{
    /** @var resource|null */
    private $server = null;

    private string $base = '';

    public function setUp(): void
    {
        $port = self::freePort();
        $this->base = 'http://127.0.0.1:' . $port;
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
        $process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, dirname(__DIR__) . '/Fixtures/echo-server.php'], [1 => $null, 2 => $null], $pipes);
        $this->server = is_resource($process) ? $process : $this->fail('Serveur d\'essai non lancé.');
        for ($try = 0; $try < 100; ++$try) {
            $socket = @fsockopen('127.0.0.1', $port, $code, $message, 0.1);
            if ($socket !== false) {
                fclose($socket);

                return;
            }
            usleep(50_000);
        }
        $this->fail('Le serveur d\'essai ne répond pas.');
    }

    public function tearDown(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
        }
    }

    /** @case PHP-HTTP-01 Méthode, corps exact et en-têtes arrivent tels quels ; la durée est mesurée. */
    public function testRequestArrivesUnchanged(): void
    {
        $body = '{"nom":"é", "liste":[1,2]}' . str_repeat(' ', 2000);

        $response = (new CurlHttpClient())->send('POST', $this->base . '/a', ['Content-Type' => 'application/json', 'X-Signature' => 'sha256=abc'], $body, 2);

        $this->assertSame([200, true], [$response->status, $response->isSuccessful()]);
        $this->assertSame(
            ['method' => 'POST', 'path' => '/a', 'body' => $body, 'signature' => 'sha256=abc', 'type' => 'application/json'],
            json_decode($response->body, true),
        );
        $this->assertTrue($response->durationMs >= 0 && $response->durationMs < 2000);
    }

    /** @case PHP-HTTP-01 Une erreur du serveur est une réponse ; une redirection n'est pas suivie. */
    public function testErrorsAndRedirectsAreReturned(): void
    {
        $client = new CurlHttpClient();
        $failure = $client->send('GET', $this->base . '/failure', [], '', 2);
        $this->assertSame([500, false], [$failure->status, $failure->isSuccessful()]);
        $moved = $client->send('GET', $this->base . '/moved', [], '', 2);
        $this->assertSame([302, false], [$moved->status, $moved->isSuccessful()]);
        $this->assertStringContainsString('/moved', $moved->body);
        $this->assertSame([false, true, true, false], array_map(
            static fn (int $status): bool => (new HttpClientResponse($status, '', 0))->isSuccessful(),
            [199, 200, 299, 300],
        ));
    }

    /** @case PHP-HTTP-01 Délai dépassé, connexion refusée ou protocole interdit : exception. */
    public function testNoAnswerThrows(): void
    {
        $client = new CurlHttpClient();
        $start = hrtime(true);
        $this->assertThrows(HttpClientException::class, fn () => $client->send('GET', $this->base . '/slow', [], '', 1));
        $this->assertTrue(hrtime(true) - $start < 2_500_000_000, 'Le délai d\'une seconde est respecté.');

        $this->assertThrows(HttpClientException::class, fn () => $client->send('GET', 'http://127.0.0.1:' . self::freePort(), [], '', 1));
        $this->assertThrows(HttpClientException::class, fn () => $client->send('GET', 'file://' . str_replace('\\', '/', __FILE__), [], '', 1));
    }

    /** @case PHP-HTTP-01 Un délai nul ou un en-tête sur deux lignes est une erreur de programmation. */
    public function testInvalidCallsAreRefused(): void
    {
        $client = new CurlHttpClient();
        $this->assertThrows(\InvalidArgumentException::class, fn () => $client->send('GET', $this->base, [], '', 0));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $client->send('GET', $this->base, ['X-A' => "1\r\nX-B: 2"], '', 1));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $client->send('GET', '', [], '', 1));
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0') ?: throw new \RuntimeException('Aucun port libre.');
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }
}
