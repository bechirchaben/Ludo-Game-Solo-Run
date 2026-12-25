<?php

declare(strict_types=1);

namespace Nyx\Tests\Http;

use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\HttpException;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\JsonResponse;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;

final class KernelTest extends TestCase
{
    private MemoryLogger $logger;

    public function setUp(): void
    {
        $this->logger = new MemoryLogger();
    }

    /**
     * @case PHP-KER-01
     * Les 7 exceptions HTTP typées donnent toutes le format d'erreur unique, avec leur
     * statut, leur code stable et leurs en-têtes (Allow, Retry-After).
     */
    public function testTypedHttpExceptionsProduceTheSingleErrorFormat(): void
    {
        $cases = [
            [HttpException::notFound('ROUTE_NOT_FOUND', 'Adresse inconnue.'), 404, 'ROUTE_NOT_FOUND', null, []],
            [HttpException::methodNotAllowed(['GET', 'post', 'GET']), 405, 'METHOD_NOT_ALLOWED', null, ['Allow' => 'GET, POST']],
            [HttpException::unprocessable('VALIDATION_FAILED', 'Champs invalides.', ['fields' => ['email' => ['email']]]), 422, 'VALIDATION_FAILED', ['fields' => ['email' => ['email']]], []],
            [HttpException::unauthorized(), 401, 'UNAUTHENTICATED', null, []],
            [HttpException::forbidden(), 403, 'FORBIDDEN', null, []],
            [HttpException::conflict('STALE_VERSION', 'L\'état a changé.', ['expectedVersion' => 19, 'currentVersion' => 20]), 409, 'STALE_VERSION', ['expectedVersion' => 19, 'currentVersion' => 20], []],
            [HttpException::tooManyRequests(42), 429, 'RATE_LIMITED', ['retryAfter' => 42], ['Retry-After' => '42']],
        ];

        foreach ($cases as [$exception, $status, $code, $details, $headers]) {
            $response = $this->kernelThrowing($exception)->handle(Request::create('GET', '/api/x'));

            $this->assertSame($status, $response->status, $code);
            $this->assertSame('application/json; charset=utf-8', $response->header('Content-Type'), $code);

            $expected = ['code' => $code, 'message' => $exception->getMessage()];
            if ($details !== null) {
                $expected['details'] = $details;
            }
            $this->assertSame(['error' => $expected], json_decode($response->body, true), $code);

            foreach ($headers as $name => $value) {
                $this->assertSame($value, $response->header($name), $code . ' : en-tête ' . $name);
            }
        }

        // Un refus prévu (4xx) n'est pas une anomalie du serveur : rien au journal.
        $this->assertCount(0, $this->logger->records());
    }

    /**
     * @case PHP-KER-01
     * Les codes d'erreur sont stables et lisibles par une machine : UPPER_SNAKE_CASE obligatoire.
     */
    public function testHttpExceptionRefusesInvalidCodeOrStatus(): void
    {
        $this->assertThrows(\InvalidArgumentException::class, static fn () => HttpException::conflict('stale-version', 'x'));
        $this->assertThrows(\InvalidArgumentException::class, static fn () => new HttpException(200, 'OK', 'x'));
    }

    /**
     * @case PHP-KER-02
     * Une erreur imprévue donne un 500 générique : ni message, ni fichier, ni pile côté client
     * quand APP_DEBUG=0 ; tout est dans le journal.
     */
    public function testUnexpectedErrorReturnsGeneric500WithoutLeakingAnything(): void
    {
        $secret = new \RuntimeException('SQLSTATE[42P01] relation "users" password_hash');
        $response = $this->kernelThrowing($secret)->handle(Request::create('POST', '/api/auth/login'));

        $this->assertSame(500, $response->status);
        $this->assertSame(
            ['error' => ['code' => 'INTERNAL_ERROR', 'message' => JsonExceptionHandler::INTERNAL_MESSAGE]],
            json_decode($response->body, true),
        );
        foreach (['SQLSTATE', 'password_hash', 'RuntimeException', '.php', '#0'] as $leak) {
            $this->assertStringNotContainsString($leak, $response->body);
        }

        $errors = $this->logger->records('error');
        $this->assertCount(1, $errors);
        $this->assertSame($secret, $errors[0]['context']['exception']);
        $this->assertSame('/api/auth/login', $errors[0]['context']['path']);
    }

    /**
     * @case PHP-KER-02
     * Les erreurs du langage (TypeError…) suivent le même chemin que les exceptions.
     */
    public function testLanguageErrorsAreAlsoConvertedToJson(): void
    {
        $response = $this->kernel(static function (): Response {
            $text = 'abc';

            return JsonResponse::fromData(intdiv(strlen($text), 0));
        })->handle(Request::create('GET', '/'));

        $this->assertSame(500, $response->status);
        $this->assertSame('INTERNAL_ERROR', json_decode($response->body, true)['error']['code']);
    }

    /**
     * @case PHP-KER-02
     * En mode débogage (poste de développement), le détail est ajouté pour aider à corriger.
     */
    public function testDebugModeAddsDiagnosticDetails(): void
    {
        $response = $this->kernelThrowing(new \LogicException('cause précise'), debug: true)
            ->handle(Request::create('GET', '/'));

        $body = json_decode($response->body, true);
        $this->assertSame(500, $response->status);
        $this->assertSame(\LogicException::class, $body['error']['details']['debug']['exception']);
        $this->assertSame('cause précise', $body['error']['details']['debug']['message']);
    }

    /**
     * @case PHP-KER-02
     * Une HttpException 5xx (503) garde son code et son Retry-After, et elle est journalisée.
     */
    public function testServiceUnavailableKeepsItsCodeAndIsLogged(): void
    {
        $response = $this->kernelThrowing(HttpException::serviceUnavailable('SERVICE_UNAVAILABLE', 'Base injoignable.', 5))
            ->handle(Request::create('GET', '/api/health'));

        $this->assertSame(503, $response->status);
        $this->assertSame('5', $response->header('Retry-After'));
        $this->assertSame('SERVICE_UNAVAILABLE', json_decode($response->body, true)['error']['code']);
        $this->assertCount(1, $this->logger->records('warning'));
    }

    public function testResponseOfTheHandlerIsReturnedUntouched(): void
    {
        $expected = JsonResponse::fromData(['ok' => true], 201);
        $response = $this->kernel(static fn (): Response => $expected)->handle(Request::create('GET', '/'));

        $this->assertSame($expected, $response);
    }

    /**
     * @case PHP-KER-06
     * Les tâches différées s'exécutent après la réponse, dans l'ordre ; une tâche en échec
     * est journalisée sans empêcher les suivantes ; une tâche peut en ajouter une autre.
     */
    public function testDeferredTasksRunInOrderAndFailuresAreOnlyLogged(): void
    {
        $tasks = new DeferredTaskQueue($this->logger);
        $done = [];
        $tasks->defer(static function () use (&$done): void {
            $done[] = 'webhook';
        });
        $tasks->defer(static function (): void {
            throw new \RuntimeException('n8n injoignable');
        });
        $tasks->defer(static function () use (&$done, $tasks): void {
            $done[] = 'ia';
            $tasks->defer(static function () use (&$done): void {
                $done[] = 'ajoutée pendant l\'exécution';
            });
        });

        $kernel = $this->kernel(static fn (): Response => JsonResponse::fromData([]), tasks: $tasks);
        $kernel->handle(Request::create('GET', '/'));
        $this->assertSame([], $done, 'rien ne doit tourner avant terminate()');

        $kernel->terminate();

        $this->assertSame(['webhook', 'ia', 'ajoutée pendant l\'exécution'], $done);
        $this->assertSame(0, $tasks->count());
        $this->assertCount(1, $this->logger->records('error'));
    }

    /** @param \Closure(Request): Response $handler */
    private function kernel(\Closure $handler, bool $debug = false, ?DeferredTaskQueue $tasks = null): Kernel
    {
        return new Kernel(
            new CallableHandler($handler),
            new JsonExceptionHandler($this->logger, $debug),
            $tasks ?? new DeferredTaskQueue($this->logger),
        );
    }

    private function kernelThrowing(\Throwable $error, bool $debug = false): Kernel
    {
        return $this->kernel(static fn (): Response => throw $error, $debug);
    }
}
