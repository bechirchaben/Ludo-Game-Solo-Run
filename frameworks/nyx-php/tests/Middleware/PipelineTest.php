<?php

declare(strict_types=1);

namespace Nyx\Tests\Middleware;

use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\JsonResponse;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\MiddlewareInterface;
use Nyx\Middleware\Pipeline;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;
use Nyx\Tests\Fixtures\Middleware\InnerMiddleware;
use Nyx\Tests\Fixtures\Middleware\NotAMiddleware;
use Nyx\Tests\Fixtures\Middleware\OuterMiddleware;
use Nyx\Tests\Fixtures\Middleware\RouteOnlyMiddleware;
use Nyx\Tests\Fixtures\Middleware\ShortCircuitMiddleware;
use Nyx\Tests\Fixtures\Middleware\Trace;

require_once dirname(__DIR__) . '/Fixtures/middleware-classes.php';

/**
 * PHP-MW-01 : la chaîne de middlewares (Chain of Responsibility) et son ordre.
 */
final class PipelineTest extends TestCase
{
    private Trace $trace;
    private MemoryLogger $logger;

    public function setUp(): void
    {
        $this->trace = new Trace();
        $this->logger = new MemoryLogger();
    }

    /**
     * @case PHP-MW-01
     * Chaque middleware s'exécute dans l'ordre de la liste à l'aller, dans l'ordre inverse
     * au retour ; il peut enrichir la requête (copie) et décorer la réponse.
     */
    public function testMiddlewaresRunInOrderAroundTheLastHandler(): void
    {
        $pipeline = new Pipeline(
            [new OuterMiddleware($this->trace), new InnerMiddleware($this->trace)],
            new CallableHandler(function (Request $request): Response {
                $this->trace->add('gestionnaire ' . $request->attribute('path'));

                return JsonResponse::fromData(['ok' => true]);
            }),
        );

        $response = $pipeline->handle(Request::create('GET', '/x'));

        $this->assertSame(['→ outer', '→ inner', 'gestionnaire /outer/inner', '← inner', '← outer'], $this->trace->entries);
        $this->assertSame('outer inner', $response->header('X-Trace'));
        $this->assertSame(200, $response->status);
    }

    /**
     * @case PHP-MW-01
     * Sans middleware, la requête va droit au dernier gestionnaire. Le pipeline est
     * réutilisable : deux requêtes successives parcourent la chaîne entière.
     */
    public function testEmptyPipelineAndReuse(): void
    {
        $calls = 0;
        $last = new CallableHandler(function () use (&$calls): Response {
            $calls++;

            return new Response(204);
        });

        $this->assertSame(204, (new Pipeline([], $last))->handle(Request::create('GET', '/'))->status);

        $pipeline = new Pipeline([new OuterMiddleware($this->trace)], $last);
        $pipeline->handle(Request::create('GET', '/'));
        $pipeline->handle(Request::create('GET', '/'));
        $this->assertSame(['→ outer', '← outer', '→ outer', '← outer'], $this->trace->entries);
        $this->assertSame(3, $calls);
    }

    /**
     * @case PHP-MW-01
     * Un middleware peut répondre seul : la suite n'est pas exécutée.
     */
    public function testAMiddlewareCanShortCircuit(): void
    {
        $pipeline = new Pipeline(
            [new OuterMiddleware($this->trace), new ShortCircuitMiddleware($this->trace), new InnerMiddleware($this->trace)],
            new CallableHandler(function (): Response {
                $this->trace->add('gestionnaire');

                return new Response(200);
            }),
        );

        $response = $pipeline->handle(Request::create('GET', '/'));

        $this->assertSame(403, $response->status);
        $this->assertSame(['→ outer', 'court-circuit', '← outer'], $this->trace->entries);
    }

    /**
     * @case PHP-MW-01
     * La liste ne contient que des middlewares : tout autre objet est refusé à la construction.
     */
    public function testPipelineRefusesSomethingElseThanAMiddleware(): void
    {
        $error = $this->assertThrows(\InvalidArgumentException::class, fn () => new Pipeline(
            [new OuterMiddleware($this->trace), new NotAMiddleware($this->trace)],
            new CallableHandler(fn (): Response => new Response(200)),
        ));
        $this->assertStringContainsString(MiddlewareInterface::class, $error->getMessage());
    }

    /**
     * @case PHP-MW-01
     * Critère du ticket : l'ordre des middlewares se règle par groupe de routes. Les
     * middlewares des groupes (du plus large au plus proche) puis ceux de la route
     * s'exécutent dans cet ordre, après le routage et avant le contrôleur. Chaque classe est
     * créée par la fonction de résolution (le conteneur dans l'application).
     */
    public function testRouteMiddlewaresFollowGroupOrder(): void
    {
        $router = new Router();
        $router->group('/api', [OuterMiddleware::class], function (Router $r): void {
            $r->group('/items', [InnerMiddleware::class], function (Router $r): void {
                $r->get('/{itemId:int}', fn (Request $request): Response => JsonResponse::fromData([
                    'path' => $request->attribute('path'),
                    'itemId' => $request->attribute('itemId'),
                ]))->middleware(RouteOnlyMiddleware::class);
            });
            // Ordre inverse dans un autre groupe : c'est la déclaration qui fait foi.
            $r->group('/other', [InnerMiddleware::class], function (Router $r): void {
                $r->get('/list', fn (Request $request): Response => JsonResponse::fromData(['path' => $request->attribute('path')]));
            });
            $r->get('/plain', fn (Request $request): Response => JsonResponse::fromData(['path' => $request->attribute('path')]));
        });

        $resolved = [];
        $kernel = $this->kernel($router, function (string $class) use (&$resolved): object {
            $resolved[] = $class;

            return new $class($this->trace);
        });

        $response = $kernel->handle(Request::create('GET', '/api/items/7'));
        $this->assertSame(['path' => '/outer/inner/route', 'itemId' => 7], json_decode($response->body, true));
        $this->assertSame('outer inner route', $response->header('X-Trace'));
        $this->assertSame([OuterMiddleware::class, InnerMiddleware::class, RouteOnlyMiddleware::class], $resolved);

        $this->assertSame(['path' => '/outer/inner'], json_decode($kernel->handle(Request::create('GET', '/api/other/list'))->body, true));
        $this->assertSame(['path' => '/outer'], json_decode($kernel->handle(Request::create('GET', '/api/plain'))->body, true));
    }

    /**
     * @case PHP-MW-01
     * Une route sans correspondance ne crée aucun middleware de route (404 direct). Un nom de
     * classe inconnu ou une classe qui n'est pas un middleware est une erreur de câblage :
     * 500 générique, détail au journal.
     */
    public function testRouteMiddlewareWiringMistakes(): void
    {
        $router = new Router();
        $router->get('/unknown-class', fn (): Response => new Response(200))->middleware('Nyx\\Tests\\Fixtures\\Middleware\\Missing');
        $router->get('/not-a-middleware', fn (): Response => new Response(200))->middleware(NotAMiddleware::class);

        $resolved = [];
        $kernel = $this->kernel($router, function (string $class) use (&$resolved): object {
            $resolved[] = $class;

            return new $class($this->trace);
        });

        $this->assertSame(404, $kernel->handle(Request::create('GET', '/nowhere'))->status);
        $this->assertSame([], $resolved);

        $expected = ['/unknown-class' => 'Missing', '/not-a-middleware' => MiddlewareInterface::class];
        foreach (array_keys($expected) as $path) {
            $response = $kernel->handle(Request::create('GET', $path));
            $this->assertSame(500, $response->status);
            $this->assertSame('INTERNAL_ERROR', json_decode($response->body, true)['error']['code']);
        }

        $errors = $this->logger->records('error');
        $this->assertCount(2, $errors);
        foreach (array_values($expected) as $index => $hint) {
            $exception = $errors[$index]['context']['exception'];
            $this->assertInstanceOf(\LogicException::class, $exception);
            $this->assertStringContainsString($hint, $exception->getMessage());
        }
        $this->assertSame([NotAMiddleware::class], $resolved);
    }

    /** @param \Closure(class-string): object $resolve */
    private function kernel(Router $router, \Closure $resolve): Kernel
    {
        return new Kernel(
            new RoutingHandler($router, new ControllerInvoker($resolve), $resolve),
            new JsonExceptionHandler($this->logger, false),
            new DeferredTaskQueue($this->logger),
        );
    }
}
