<?php

declare(strict_types=1);

namespace Nyx\Tests\Middleware;

use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\HttpException;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\JsonResponse;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Middleware\IdentityInterface;
use Nyx\Middleware\Pipeline;
use Nyx\Middleware\RateLimitMiddleware;
use Nyx\Middleware\RateLimitResult;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;
use Nyx\Tests\Fixtures\Middleware\CountingRateLimiter;
use Nyx\Tests\Fixtures\Middleware\FakeTokenVerifier;

require_once dirname(__DIR__) . '/Fixtures/middleware-classes.php';

/**
 * PHP-MW-03 : authentification par jeton et limitation du débit (429 + Retry-After).
 */
final class AccessControlTest extends TestCase
{
    private FakeTokenVerifier $verifier;
    private CountingRateLimiter $limiter;

    public function setUp(): void
    {
        $this->verifier = new FakeTokenVerifier(['jeton-valide' => 'compte-7']);
        $this->limiter = new CountingRateLimiter();
    }

    /**
     * @case PHP-MW-03
     * Jeton Bearer valide (schéma insensible à la casse) : l'identité renvoyée par le
     * vérificateur de l'application est attachée à la requête.
     */
    public function testValidBearerTokenAttachesTheIdentity(): void
    {
        $handler = new Pipeline([new AuthMiddleware($this->verifier)], new CallableHandler(function (Request $r): Response {
            $identity = $r->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);

            return JsonResponse::fromData(['id' => $identity instanceof IdentityInterface ? $identity->identifier() : null]);
        }));

        foreach (['Bearer jeton-valide', 'bearer jeton-valide', 'BEARER   jeton-valide'] as $header) {
            $response = $handler->handle(Request::create('GET', '/x', ['Authorization' => $header]));
            $this->assertSame(['id' => 'compte-7'], json_decode($response->body, true), $header);
        }
        $this->assertSame(['jeton-valide', 'jeton-valide', 'jeton-valide'], $this->verifier->verified);
    }

    /**
     * @case PHP-MW-03
     * 401 UNAUTHENTICATED avec WWW-Authenticate: Bearer si l'en-tête manque, n'est pas de
     * la forme « Bearer <jeton> » ou si le jeton est refusé. Un en-tête mal formé n'est même
     * pas soumis au vérificateur ; le contrôleur n'est jamais appelé.
     */
    public function testMissingMalformedOrRefusedTokenGives401(): void
    {
        $called = false;
        $handler = new Pipeline([new AuthMiddleware($this->verifier)], new CallableHandler(function () use (&$called): Response {
            $called = true;

            return new Response(204);
        }));

        $cases = [[], ['Authorization' => ''], ['Authorization' => 'Basic dXNlcjpwYXNz'], ['Authorization' => 'Bearer'], ['Authorization' => 'Bearer a b'], ['Authorization' => 'jeton-valide'], ['Authorization' => 'Bearer inconnu']];
        foreach ($cases as $headers) {
            $error = $this->assertThrows(HttpException::class, fn () => $handler->handle(Request::create('GET', '/x', $headers)));
            $this->assertSame([401, 'UNAUTHENTICATED'], [$error->status, $error->errorCode]);
            $this->assertSame(['WWW-Authenticate' => 'Bearer'], $error->headers);
        }
        $this->assertSame(['inconnu'], $this->verifier->verified);
        $this->assertFalse($called);
    }

    /**
     * @case PHP-MW-03
     * Critère du ticket : au-delà de la limite, 429 RATE_LIMITED avec Retry-After (en-tête
     * et details.retryAfter du contrat) ; le contrôleur n'est plus appelé.
     */
    public function testOverTheLimitGives429WithRetryAfter(): void
    {
        $calls = 0;
        $handler = new Pipeline([new RateLimitMiddleware($this->limiter, 3)], new CallableHandler(function () use (&$calls): Response {
            $calls++;

            return new Response(204);
        }));
        $request = Request::create('GET', '/x', [], '', ['REMOTE_ADDR' => '203.0.113.9']);

        for ($i = 0; $i < 3; $i++) {
            $this->assertSame(204, $handler->handle($request)->status);
        }
        $error = $this->assertThrows(HttpException::class, fn () => $handler->handle($request));
        $this->assertSame([429, 'RATE_LIMITED'], [$error->status, $error->errorCode]);
        $this->assertSame(['Retry-After' => '17'], $error->headers);
        $this->assertSame(['retryAfter' => 17], $error->details);
        $this->assertSame(3, $calls);

        // Par le noyau : la réponse JSON porte l'en-tête et le détail.
        $response = (new JsonExceptionHandler(new MemoryLogger()))->render($error, $request);
        $this->assertSame('17', $response->header('Retry-After'));
        $this->assertSame(17, json_decode($response->body, true)['error']['details']['retryAfter']);
    }

    /**
     * @case PHP-MW-03
     * Clé du compteur : l'identité si l'authentification est passée avant, sinon l'IP.
     * Une route avec rateLimit() a son propre compteur (connexion : 10 par minute) ; les
     * autres partagent le compteur général (120 par défaut).
     */
    public function testRateLimitKeyAndLimitDependOnIdentityAndRoute(): void
    {
        $router = new Router();
        $router->group('/api', [], function (Router $r): void {
            $r->post('/login', fn (): Response => new Response(204))->middleware(RateLimitMiddleware::class)->rateLimit(10);
            $r->group('', [AuthMiddleware::class, RateLimitMiddleware::class], function (Router $r): void {
                $r->get('/items', fn (): Response => new Response(204));
                $r->get('/items/{itemId:int}', fn (): Response => new Response(204));
            });
        });

        $resolve = fn (string $class): object => match ($class) {
            AuthMiddleware::class => new AuthMiddleware($this->verifier),
            RateLimitMiddleware::class => new RateLimitMiddleware($this->limiter),
        };
        $kernel = new Kernel(
            new RoutingHandler($router, new ControllerInvoker(), $resolve),
            new JsonExceptionHandler(new MemoryLogger()),
            new DeferredTaskQueue(new MemoryLogger()),
        );
        $server = ['REMOTE_ADDR' => '198.51.100.4'];

        $kernel->handle(Request::create('POST', '/api/login', [], '', $server));
        $kernel->handle(Request::create('GET', '/api/items', ['Authorization' => 'Bearer jeton-valide'], '', $server));
        $kernel->handle(Request::create('GET', '/api/items/3', ['Authorization' => 'Bearer jeton-valide'], '', $server));
        $this->assertSame(401, $kernel->handle(Request::create('GET', '/api/items', [], '', $server))->status);

        $this->assertSame([
            ['POST /api/login|ip:198.51.100.4', 10],
            ['*|id:compte-7', 120],
            ['*|id:compte-7', 120],
        ], $this->limiter->calls);
    }

    /**
     * @case PHP-MW-03
     * Résultat du limiteur : « autorisé » garde le nombre restant, « refusé » au moins 1 s
     * d'attente. Une limite nulle ou négative est refusée.
     */
    public function testRateLimitResultAndLimitValidation(): void
    {
        $allowed = RateLimitResult::allowed(4);
        $this->assertSame([true, 4, 0], [$allowed->allowed, $allowed->remaining, $allowed->retryAfter]);
        $refused = RateLimitResult::refused(0);
        $this->assertSame([false, 0, 1], [$refused->allowed, $refused->remaining, $refused->retryAfter]);

        $this->assertThrows(\InvalidArgumentException::class, fn () => new RateLimitMiddleware($this->limiter, 0));
        $this->assertThrows(\InvalidArgumentException::class, fn () => RateLimitResult::allowed(-1));
    }
}
