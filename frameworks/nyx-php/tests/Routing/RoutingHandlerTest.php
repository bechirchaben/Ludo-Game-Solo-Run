<?php

declare(strict_types=1);

namespace Nyx\Tests\Routing;

use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\JsonResponse;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\RouteMatch;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\ItemController;

final class RoutingHandlerTest extends TestCase
{
    private MemoryLogger $logger;

    public function setUp(): void
    {
        $this->logger = new MemoryLogger();
    }

    /**
     * @case PHP-ROUT-01
     * De bout en bout : le noyau passe la requête au routeur, qui attache les paramètres
     * convertis en attributs, puis le contrôleur [classe, méthode] est créé par la fonction
     * de résolution (le conteneur en S1-04) et appelé avec la requête.
     */
    public function testControllerReceivesTheRequestWithTypedAttributes(): void
    {
        $router = new Router();
        $router->group('/api', [], function (Router $r): void {
            $r->get('/items/{itemId:int}', [ItemController::class, 'show']);
        });

        $resolved = [];
        $invoker = new ControllerInvoker(function (string $class) use (&$resolved): object {
            $resolved[] = $class;

            return new ItemController('résolu');
        });

        $response = $this->kernel($router, $invoker)->handle(Request::create('GET', '/api/items/42'));

        $this->assertSame(200, $response->status);
        $this->assertSame(['label' => 'résolu', 'itemId' => 42], json_decode($response->body, true));
        $this->assertSame([ItemController::class], $resolved);
    }

    /**
     * @case PHP-ROUT-01
     * Le gestionnaire suivant reçoit aussi la correspondance complète (route et paramètres) :
     * c'est elle que les middlewares de route liront en S1-05. Une fonction anonyme sert de
     * contrôleur sans passer par la résolution, et sans fonction de résolution le contrôleur
     * est créé par « new ».
     */
    public function testRouteMatchIsAttachedAndClosuresAreCalledDirectly(): void
    {
        $router = new Router();
        $router->get('/api/items/{itemId:int}/tags/{tag:slug}', function (Request $request): Response {
            $match = $request->attribute(RouteMatch::ATTRIBUTE);

            return JsonResponse::fromData([
                'pattern' => $match instanceof RouteMatch ? $match->route->pattern : null,
                'params' => $match instanceof RouteMatch ? $match->params : null,
                'itemId' => $request->attribute('itemId'),
                'tag' => $request->attribute('tag'),
            ]);
        });
        $router->get('/api/items/{itemId:int}', [ItemController::class, 'show']);

        $invoker = new ControllerInvoker(function (string $class): object {
            throw new \LogicException('La résolution ne doit pas servir pour une fonction anonyme.');
        });
        $response = $this->kernel($router, $invoker)->handle(Request::create('GET', '/api/items/5/tags/rouge-vif'));
        $this->assertSame([
            'pattern' => '/api/items/{itemId:int}/tags/{tag:slug}',
            'params' => ['itemId' => 5, 'tag' => 'rouge-vif'],
            'itemId' => 5,
            'tag' => 'rouge-vif',
        ], json_decode($response->body, true));

        $default = $this->kernel($router, new ControllerInvoker())->handle(Request::create('GET', '/api/items/8'));
        $this->assertSame(['label' => 'défaut', 'itemId' => 8], json_decode($default->body, true));
    }

    /**
     * @case PHP-ROUT-04
     * Par le noyau, un chemin inconnu donne le format d'erreur unique en 404, sans appeler
     * de contrôleur et sans journaliser (un refus 4xx n'est pas une panne).
     */
    public function testUnknownPathGivesJson404ThroughTheKernel(): void
    {
        $router = new Router();
        $router->get('/api/items', [ItemController::class, 'show']);

        $response = $this->kernel($router, $this->invokerThatMustNotRun())->handle(Request::create('GET', '/api/nothing-here'));

        $this->assertSame(404, $response->status);
        $this->assertSame('ROUTE_NOT_FOUND', json_decode($response->body, true)['error']['code']);
        $this->assertNull($response->header('Allow'));
        $this->assertCount(0, $this->logger->records());
    }

    /**
     * @case PHP-ROUT-05
     * Par le noyau, une méthode non prévue donne un 405 JSON avec l'en-tête Allow.
     */
    public function testWrongMethodGivesJson405WithAllowThroughTheKernel(): void
    {
        $router = new Router();
        $router->get('/api/items/{itemId:int}', [ItemController::class, 'show']);
        $router->delete('/api/items/{itemId:int}', [ItemController::class, 'show']);

        $response = $this->kernel($router, $this->invokerThatMustNotRun())->handle(Request::create('POST', '/api/items/1'));

        $this->assertSame(405, $response->status);
        $this->assertSame('GET, DELETE', $response->header('Allow'));
        $this->assertSame('METHOD_NOT_ALLOWED', json_decode($response->body, true)['error']['code']);
        $this->assertCount(0, $this->logger->records());
    }

    /**
     * @case PHP-ROUT-06
     * Les erreurs de câblage sont des erreurs du code, pas du client : contrôleur qui ne
     * renvoie pas de Response, méthode absente, objet résolu d'une autre classe, invocateur
     * appelé sans routage. Toutes donnent un 500 générique et sont journalisées.
     */
    public function testWiringMistakesBecomeLogged500(): void
    {
        $router = new Router();
        $router->get('/api/bad-return', [ItemController::class, 'notAResponse']);
        $router->get('/api/missing-method', [ItemController::class, 'nope']);
        $router->get('/api/wrong-object', [ItemController::class, 'show']);
        $router->get('/api/closure-bad-return', fn (Request $request) => 'texte');

        $invoker = new ControllerInvoker(fn (string $class): object => str_contains($class, 'Item') ? new ItemController() : new \stdClass());
        $wrongObject = new ControllerInvoker(fn (string $class): object => new \stdClass());

        $cases = [
            ['/api/bad-return', $invoker],
            ['/api/missing-method', $invoker],
            ['/api/wrong-object', $wrongObject],
            ['/api/closure-bad-return', $invoker],
        ];
        foreach ($cases as [$path, $usedInvoker]) {
            $response = $this->kernel($router, $usedInvoker)->handle(Request::create('GET', $path));
            $this->assertSame(500, $response->status, $path);
            $this->assertSame('INTERNAL_ERROR', json_decode($response->body, true)['error']['code'], $path);
        }
        $this->assertCount(4, $this->logger->records('error'));
        $this->assertStringContainsString(ItemController::class . '::notAResponse', $this->logger->records('error')[0]['context']['exception']->getMessage());

        $direct = $this->assertThrows(\LogicException::class, fn () => (new ControllerInvoker())->handle(Request::create('GET', '/x')));
        $this->assertStringContainsString('RoutingHandler', $direct->getMessage());
    }

    private function kernel(Router $router, ControllerInvoker $invoker): Kernel
    {
        return new Kernel(
            new RoutingHandler($router, $invoker),
            new JsonExceptionHandler($this->logger),
            new DeferredTaskQueue($this->logger),
        );
    }

    private function invokerThatMustNotRun(): ControllerInvoker
    {
        return new ControllerInvoker(function (string $class): object {
            throw new \LogicException('Aucun contrôleur ne doit être créé pour une requête refusée.');
        });
    }
}
