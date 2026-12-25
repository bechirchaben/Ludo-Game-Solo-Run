<?php

declare(strict_types=1);

namespace Nyx\Tests\Routing;

use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Routing\MethodNotAllowedException;
use Nyx\Routing\ParameterType;
use Nyx\Routing\Route;
use Nyx\Routing\RouteMatch;
use Nyx\Routing\RouteNotFoundException;
use Nyx\Routing\Router;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\ItemController;

final class RouterTest extends TestCase
{
    /**
     * @case PHP-ROUT-01
     * Les 5 méthodes se déclarent et se distinguent sur un même chemin. Le chemin doit
     * correspondre exactement (ni barre finale, ni préfixe), et la méthode est lue sans casse.
     */
    public function testEachMethodIsDeclaredAndMatchedOnTheExactPath(): void
    {
        $router = new Router();
        $routes = [
            'GET' => $router->get('/api/items', $this->handler('liste')),
            'POST' => $router->post('/api/items', $this->handler('création')),
            'PUT' => $router->put('/api/items', $this->handler('remplacement')),
            'PATCH' => $router->patch('/api/items', $this->handler('modification')),
            'DELETE' => $router->delete('/api/items', $this->handler('suppression')),
        ];

        foreach ($routes as $method => $route) {
            $this->assertSame($method, $route->method);
            $this->assertSame($route, $router->match($method, '/api/items')->route, $method);
        }
        $this->assertSame($routes['PATCH'], $router->match('patch', '/api/items')->route, 'méthode en minuscules');

        foreach (['/api/items/', '/api/item', '/api/items/x', '/api', '/API/items'] as $path) {
            $this->assertThrows(RouteNotFoundException::class, fn () => $router->match('GET', $path), $path);
        }
    }

    /**
     * @case PHP-ROUT-01
     * Quand deux routes conviennent, la première déclarée gagne : l'ordre du fichier de routes
     * est la seule règle, il n'y a pas de priorité cachée.
     */
    public function testFirstDeclaredRouteWins(): void
    {
        $router = new Router();
        $static = $router->get('/api/items/latest', $this->handler('statique'));
        $router->get('/api/items/{name:slug}', $this->handler('paramètre'));

        $this->assertSame($static, $router->match('GET', '/api/items/latest')->route);
        $this->assertSame(['name' => 'oldest'], $router->match('GET', '/api/items/oldest')->params);
    }

    /**
     * @case PHP-ROUT-02
     * Chaque type convertit la valeur : un entier devient un int, un UUID est mis en
     * minuscules, les autres restent des chaînes. Plusieurs paramètres par chemin.
     */
    public function testTypedParametersAreConverted(): void
    {
        $router = new Router();
        $router->get('/api/items/{itemId:int}', $this->handler('entier'));
        $router->get('/api/codes/{code:alpha}', $this->handler('lettres'));
        $router->get('/api/pages/{page:slug}', $this->handler('slug'));
        $router->get('/api/teams/{teamId:int}/members/{memberId:uuid}', $this->handler('deux'));

        $this->assertSame(['itemId' => 42], $router->match('GET', '/api/items/42')->params);
        $this->assertSame(['itemId' => 0], $router->match('GET', '/api/items/0')->params);
        $this->assertSame(['itemId' => PHP_INT_MAX], $router->match('GET', '/api/items/' . PHP_INT_MAX)->params);
        $this->assertSame(['code' => 'AbCd'], $router->match('GET', '/api/codes/AbCd')->params);
        $this->assertSame(['page' => 'regles-v2'], $router->match('GET', '/api/pages/regles-v2')->params);
        $this->assertSame(
            ['teamId' => 7, 'memberId' => '0f8fad5b-d9cb-469f-a165-70867728950e'],
            $router->match('GET', '/api/teams/7/members/0F8FAD5B-D9CB-469F-A165-70867728950E')->params,
        );
    }

    /**
     * @case PHP-ROUT-02
     * Une valeur qui ne respecte pas son type ne correspond à aucune route : 404, et le
     * contrôleur n'est jamais appelé avec une valeur mal formée.
     */
    public function testValuesOfTheWrongTypeDoNotMatch(): void
    {
        $router = new Router();
        $router->get('/api/items/{itemId:int}', $this->handler('entier'));
        $router->get('/api/codes/{code:alpha}', $this->handler('lettres'));
        $router->get('/api/pages/{page:slug}', $this->handler('slug'));
        $router->get('/api/members/{memberId:uuid}', $this->handler('uuid'));

        $refused = [
            '/api/items/abc', '/api/items/042', '/api/items/-1', '/api/items/1.5', '/api/items/4e2',
            '/api/items/99999999999999999999', '/api/items/9223372036854775808', '/api/items/',
            '/api/codes/ab1', '/api/codes/a-b', '/api/codes/é',
            '/api/pages/Regles', '/api/pages/-regles', '/api/pages/regles-', '/api/pages/a--b', '/api/pages/a_b',
            '/api/members/0f8fad5b-d9cb-469f-a165', '/api/members/0f8fad5bd9cb469fa16570867728950e',
            '/api/members/zf8fad5b-d9cb-469f-a165-70867728950e',
        ];
        foreach ($refused as $path) {
            $this->assertThrows(RouteNotFoundException::class, fn () => $router->match('GET', $path), $path);
        }
    }

    /**
     * @case PHP-ROUT-02
     * Les types connus sont exactement int, alpha, uuid et slug. Un paramètre sans type, d'un
     * type inconnu ou en double est refusé dès la déclaration, pas à la première requête.
     */
    public function testParameterDeclarationsAreChecked(): void
    {
        $this->assertSame(['int', 'alpha', 'uuid', 'slug'], array_map(fn (ParameterType $type) => $type->value, ParameterType::cases()));

        $invalid = [
            '/api/items/{itemId}' => 'sans type',
            '/api/items/{itemId:integer}' => 'type inconnu',
            '/api/items/{itemId:INT}' => 'type en majuscules',
            '/api/items/{itemId:int}/{itemId:int}' => 'nom en double',
            '/api/items/{1d:int}' => 'nom invalide',
            '/api/items/{_id:int}' => 'nom réservé',
            '/api/items/{itemId:int' => 'accolade non fermée',
            '/api/items/itemId:int}' => 'accolade non ouverte',
        ];
        foreach ($invalid as $path => $reason) {
            $this->assertThrows(\LogicException::class, fn () => (new Router())->get($path, $this->handler('x')), $reason);
        }
    }

    /**
     * @case PHP-ROUT-03
     * Les groupes s'imbriquent : les préfixes se concatènent, les middlewares s'accumulent du
     * groupe le plus large à la route. En sortie de groupe, le préfixe et les middlewares
     * précédents reviennent, même si la déclaration du groupe a échoué.
     */
    public function testNestedGroupsComposePrefixesAndMiddlewares(): void
    {
        $router = new Router();
        $router->get('/health', $this->handler('hors groupe'));

        $router->group('/api', ['Outer'], function (Router $r): void {
            $r->get('/items', $this->handler('liste'));

            $r->group('', ['Auth', 'Throttle'], function (Router $r): void {
                $r->get('/items/{itemId:int}', $this->handler('détail'))->middleware('Cache');

                $r->group('/admin', ['ApiKey', 'Throttle'], function (Router $r): void {
                    $r->post('/items/{itemId:int}/hide', $this->handler('masquer'))->middleware('Audit', 'Auth');
                });
            });

            $r->get('/stats', $this->handler('après les groupes internes'));
        });

        $router->get('/version', $this->handler('après tous les groupes'));

        $summary = array_map(fn (Route $route) => [$route->method . ' ' . $route->pattern, $route->middlewares()], $router->routes());
        $this->assertSame([
            ['GET /health', []],
            ['GET /api/items', ['Outer']],
            ['GET /api/items/{itemId:int}', ['Outer', 'Auth', 'Throttle', 'Cache']],
            ['POST /api/admin/items/{itemId:int}/hide', ['Outer', 'Auth', 'Throttle', 'ApiKey', 'Audit']],
            ['GET /api/stats', ['Outer']],
            ['GET /version', []],
        ], $summary);

        $match = $router->match('POST', '/api/admin/items/9/hide');
        $this->assertSame(['itemId' => 9], $match->params);
        $this->assertSame(['Outer', 'Auth', 'Throttle', 'ApiKey', 'Audit'], $match->route->middlewares());

        $this->assertThrows(\RuntimeException::class, function () use ($router): void {
            $router->group('/broken', ['Leak'], function (): void {
                throw new \RuntimeException('déclaration interrompue');
            });
        });
        $this->assertSame([], $router->get('/after-failure', $this->handler('x'))->middlewares());
        $this->assertSame('/after-failure', $router->routes()[6]->pattern);
    }

    /**
     * @case PHP-ROUT-03
     * Une route peut porter sa propre limite de débit (lue en S1-05 par le middleware de
     * débit). Une limite nulle ou négative et un nom de middleware vide sont refusés.
     */
    public function testRouteOptionsAreValidated(): void
    {
        $router = new Router();
        $route = $router->post('/api/login', $this->handler('connexion'));
        $this->assertNull($route->rateLimitPerMinute());
        $this->assertSame($route, $route->rateLimit(10));
        $this->assertSame(10, $route->rateLimitPerMinute());

        $this->assertThrows(\InvalidArgumentException::class, fn () => $route->rateLimit(0));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $route->middleware(''));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $router->group('/x', [''], fn () => null));
    }

    /**
     * @case PHP-ROUT-04
     * Un chemin inconnu lève une RouteNotFoundException : une HttpException 404 au code
     * stable ROUTE_NOT_FOUND, que le noyau transforme en erreur JSON.
     */
    public function testUnknownPathRaisesRouteNotFound(): void
    {
        $router = new Router();
        $router->get('/api/items', $this->handler('liste'));

        $exception = $this->assertThrows(RouteNotFoundException::class, fn () => $router->match('GET', '/api/unknown'));
        $this->assertInstanceOf(HttpException::class, $exception);
        $this->assertSame(404, $exception->status);
        $this->assertSame('ROUTE_NOT_FOUND', $exception->errorCode);
        $this->assertSame([], $exception->headers);

        $this->assertThrows(RouteNotFoundException::class, fn () => (new Router())->match('GET', '/'), 'routeur vide');
    }

    /**
     * @case PHP-ROUT-05
     * Un chemin connu avec une méthode non prévue lève une MethodNotAllowedException 405.
     * L'en-tête Allow liste les méthodes admises pour CE chemin, dans l'ordre de déclaration,
     * sans doublon. HEAD n'est pas implicite : il reçoit aussi un 405.
     */
    public function testKnownPathWithWrongMethodRaisesMethodNotAllowed(): void
    {
        $router = new Router();
        $router->get('/api/items/{itemId:int}', $this->handler('détail'));
        $router->post('/api/items', $this->handler('création'));
        $router->delete('/api/items/{itemId:int}', $this->handler('suppression'));
        $router->patch('/api/items/{itemId:int}', $this->handler('modification'));

        $exception = $this->assertThrows(MethodNotAllowedException::class, fn () => $router->match('PUT', '/api/items/3'));
        $this->assertInstanceOf(HttpException::class, $exception);
        $this->assertSame(405, $exception->status);
        $this->assertSame('METHOD_NOT_ALLOWED', $exception->errorCode);
        $this->assertSame(['GET', 'DELETE', 'PATCH'], $exception->allowedMethods);
        $this->assertSame(['Allow' => 'GET, DELETE, PATCH'], $exception->headers);

        $head = $this->assertThrows(MethodNotAllowedException::class, fn () => $router->match('HEAD', '/api/items/3'));
        $this->assertSame(['GET', 'DELETE', 'PATCH'], $head->allowedMethods);

        $this->assertSame(['POST'], $this->assertThrows(MethodNotAllowedException::class, fn () => $router->match('GET', '/api/items'))->allowedMethods);

        // Un identifiant mal formé n'est pas « un chemin connu » : 404, pas 405.
        $this->assertThrows(RouteNotFoundException::class, fn () => $router->match('PUT', '/api/items/abc'));
    }

    /**
     * @case PHP-ROUT-06
     * La liste des routes (pour la commande routes:list de S1-08) donne, dans l'ordre de
     * déclaration : méthode, chemin complet, paramètres typés, middlewares et contrôleur.
     */
    public function testRoutesAreListedForTheCommandLine(): void
    {
        $router = new Router();
        $router->group('/api', ['Throttle'], function (Router $r): void {
            $r->get('/items/{itemId:int}', [ItemController::class, 'show']);
            $r->post('/items', fn (Request $request): Response => JsonResponse::fromData([], 201))->rateLimit(5);
        });

        $routes = $router->routes();
        $this->assertCount(2, $routes);

        $this->assertSame('GET', $routes[0]->method);
        $this->assertSame('/api/items/{itemId:int}', $routes[0]->pattern);
        $this->assertSame(['itemId' => ParameterType::INT], $routes[0]->parameters());
        $this->assertSame(['Throttle'], $routes[0]->middlewares());
        $this->assertSame(ItemController::class . '::show', $routes[0]->describeHandler());

        $this->assertSame('POST', $routes[1]->method);
        $this->assertSame([], $routes[1]->parameters());
        $this->assertSame('Closure', $routes[1]->describeHandler());
        $this->assertSame(5, $routes[1]->rateLimitPerMinute());

        $match = $router->match('GET', '/api/items/12');
        $this->assertInstanceOf(RouteMatch::class, $match);
        $this->assertSame($routes[0], $match->route);
    }

    /**
     * @case PHP-ROUT-06
     * Une déclaration incohérente est refusée tout de suite, avec un message qui la nomme :
     * chemin sans « / » initial, barre finale, double barre, caractère interdit, route en
     * double, contrôleur mal décrit.
     */
    public function testInvalidDeclarationsAreRefused(): void
    {
        $invalidPaths = ['api/items', '/api/items/', '/api//items', '/api/items?x=1', '/api/it ems', ''];
        foreach ($invalidPaths as $path) {
            $this->assertThrows(\LogicException::class, fn () => (new Router())->get($path, $this->handler('x')), 'chemin « ' . $path . ' »');
        }
        $this->assertThrows(\LogicException::class, fn () => (new Router())->group('api', [], fn () => null), 'préfixe sans « / »');

        $router = new Router();
        $router->get('/api/items/{itemId:int}', $this->handler('x'));
        $duplicate = $this->assertThrows(\LogicException::class, fn () => $router->get('/api/items/{itemId:int}', $this->handler('y')));
        $this->assertStringContainsString('GET /api/items/{itemId:int}', $duplicate->getMessage());
        $router->post('/api/items/{itemId:int}', $this->handler('autre méthode : admise'));

        $invalidHandlers = [[], [ItemController::class], [ItemController::class, ''], ['', 'show'], [ItemController::class, 'show', 'extra'], [1, 'show']];
        foreach ($invalidHandlers as $index => $handler) {
            $this->assertThrows(\InvalidArgumentException::class, fn () => (new Router())->get('/x', $handler), 'contrôleur n° ' . $index);
        }

        // La racine seule est un chemin valide, et un préfixe « / » ne double pas la barre.
        $root = new Router();
        $this->assertSame('/', $root->get('/', $this->handler('racine'))->pattern);
        $root->group('/', [], fn (Router $r) => $r->get('/ping', $this->handler('ping')));
        $root->group('/api', [], fn (Router $r) => $r->get('/', $this->handler('racine de l\'API')));
        $this->assertSame(['/', '/ping', '/api'], array_map(fn (Route $route) => $route->pattern, $root->routes()));
    }

    /** @return \Closure(Request): Response */
    private function handler(string $label): \Closure
    {
        return static fn (Request $request): Response => JsonResponse::fromData(['label' => $label]);
    }
}
