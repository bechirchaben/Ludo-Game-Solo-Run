<?php

declare(strict_types=1);

namespace Nyx\Tests\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\ApiKeyMiddleware;
use Nyx\Middleware\Pipeline;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;

/**
 * PHP-MW-05 : accès d'un service par une clé dédiée (S2-12).
 */
final class ApiKeyMiddlewareTest extends TestCase
{
    private const KEY = 'cle-de-service-0123456789abcdef-01';

    private int $reached = 0;

    /** @param array<string, string> $headers */
    private function send(array $headers): Response
    {
        $handler = new Pipeline([new ApiKeyMiddleware('X-Service-Key', self::KEY)], new CallableHandler(function (): Response {
            ++$this->reached;

            return new Response(204);
        }));

        return $handler->handle(Request::create('GET', '/x', $headers));
    }

    /** @case PHP-MW-05 La bonne clé passe, même accompagnée d'un jeton d'utilisateur. */
    public function testRightKeyPasses(): void
    {
        $this->assertSame(204, $this->send(['X-Service-Key' => self::KEY])->status);
        $this->assertSame(204, $this->send(['x-service-key' => self::KEY, 'Authorization' => 'Bearer abc'])->status);
        $this->assertSame(2, $this->reached);
    }

    /** @case PHP-MW-05 Clé absente ou fausse : 401 ; jeton d'utilisateur à la place : 403. */
    public function testAnythingElseIsRefused(): void
    {
        $cases = [
            [401, 'UNAUTHENTICATED', []],
            [401, 'UNAUTHENTICATED', ['X-Service-Key' => '']],
            [401, 'UNAUTHENTICATED', ['X-Service-Key' => substr(self::KEY, 0, -1)]],
            [401, 'UNAUTHENTICATED', ['X-Service-Key' => strtoupper(self::KEY)]],
            [403, 'FORBIDDEN', ['Authorization' => 'Bearer ' . self::KEY]],
            [403, 'FORBIDDEN', ['Authorization' => 'Bearer abc', 'X-Service-Key' => 'fausse']],
        ];
        foreach ($cases as $index => [$status, $code, $headers]) {
            $error = $this->assertThrows(HttpException::class, fn () => $this->send($headers));
            $this->assertSame([$status, $code], [$error->status, $error->errorCode], 'cas ' . $index);
        }
        $this->assertSame(0, $this->reached, 'Le contrôleur n\'est jamais appelé.');
    }

    /** @case PHP-MW-05 Clé vide ou trop courte : refusée à la construction, la route reste fermée. */
    public function testWeakKeyIsRefused(): void
    {
        foreach (['', 'change-me', str_repeat('a', 31)] as $key) {
            $error = $this->assertThrows(\InvalidArgumentException::class, fn () => new ApiKeyMiddleware('X-Service-Key', $key));
            $this->assertStringContainsString('X-Service-Key', $error->getMessage());
        }
    }
}
