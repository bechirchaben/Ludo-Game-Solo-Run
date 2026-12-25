<?php

declare(strict_types=1);

namespace Nyx\Tests\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\CorsMiddleware;
use Nyx\Middleware\ErrorHandlerMiddleware;
use Nyx\Middleware\ETagMiddleware;
use Nyx\Middleware\JsonBodyMiddleware;
use Nyx\Middleware\Pipeline;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;

require_once dirname(__DIR__) . '/Fixtures/middleware-classes.php';

/**
 * PHP-MW-02 : les middlewares globaux (CORS, barrière d'erreurs, corps JSON) et l'ETag.
 */
final class RequestMiddlewaresTest extends TestCase
{
    private const ORIGIN = 'http://localhost:8080';

    /**
     * @case PHP-MW-02
     * Corps JSON : décodé et attaché à la requête pour POST, PUT et PATCH. Un corps vide est
     * accepté sans Content-Type ; les paramètres du type (charset) et sa casse sont tolérés.
     * GET et DELETE ne lisent pas le corps.
     */
    public function testJsonBodyIsDecodedForWriteMethods(): void
    {
        $echo = $this->pipeline([new JsonBodyMiddleware()], fn (Request $r): Response => JsonResponse::fromData(['body' => $r->body()]));

        foreach (['POST', 'PUT', 'PATCH'] as $method) {
            $response = $echo->handle(Request::create($method, '/x', ['Content-Type' => 'Application/JSON; charset=utf-8'], '{"name":"Nyx","count":2}'));
            $this->assertSame(['body' => ['name' => 'Nyx', 'count' => 2]], json_decode($response->body, true), $method);
        }

        $this->assertSame(['body' => []], json_decode($echo->handle(Request::create('POST', '/x', [], ''))->body, true));
        $this->assertSame(['body' => []], json_decode($echo->handle(Request::create('POST', '/x', [], "  \n"))->body, true));
        $this->assertSame(['body' => []], json_decode($echo->handle(Request::create('GET', '/x', ['Content-Type' => 'text/plain'], 'ignoré'))->body, true));
        $this->assertSame(['body' => []], json_decode($echo->handle(Request::create('DELETE', '/x', [], '{oops'))->body, true));
    }

    /**
     * @case PHP-MW-02
     * 415 UNSUPPORTED_MEDIA_TYPE si un corps arrive sans application/json ; 400 INVALID_JSON
     * si le JSON est illisible ou n'est pas un objet. Le contrôleur n'est jamais appelé.
     */
    public function testJsonBodyErrors(): void
    {
        $called = false;
        $handler = $this->pipeline([new JsonBodyMiddleware()], function () use (&$called): Response {
            $called = true;

            return new Response(204);
        });

        foreach ([[], ['Content-Type' => 'text/plain'], ['Content-Type' => 'application/jsonp'], ['Content-Type' => 'application/x-www-form-urlencoded']] as $headers) {
            $error = $this->assertThrows(HttpException::class, fn () => $handler->handle(Request::create('POST', '/x', $headers, '{"a":1}')));
            $this->assertSame([415, 'UNSUPPORTED_MEDIA_TYPE'], [$error->status, $error->errorCode]);
        }
        foreach (['{oops', '[1,2]', '"texte"'] as $body) {
            $error = $this->assertThrows(HttpException::class, fn () => $handler->handle(Request::create('PATCH', '/x', ['Content-Type' => 'application/json'], $body)));
            $this->assertSame([400, 'INVALID_JSON'], [$error->status, $error->errorCode]);
        }
        $this->assertFalse($called);
    }

    /**
     * @case PHP-MW-02
     * Barrière d'erreurs : toute exception levée plus loin devient la réponse JSON unique,
     * qui repasse ensuite par les middlewares placés avant elle (ici CORS).
     */
    public function testErrorHandlerTurnsExceptionsIntoJsonThatOuterMiddlewaresStillSee(): void
    {
        $logger = new MemoryLogger();
        $handler = $this->pipeline(
            [new CorsMiddleware([self::ORIGIN]), new ErrorHandlerMiddleware(new JsonExceptionHandler($logger, false)), new JsonBodyMiddleware()],
            function (Request $r): Response {
                throw $r->path === '/bug' ? new \RuntimeException('détail interne') : HttpException::conflict('STALE_VERSION', 'Version périmée.');
            },
        );

        $response = $handler->handle(Request::create('POST', '/x', ['Origin' => self::ORIGIN, 'Content-Type' => 'application/json'], '{oops'));
        $this->assertSame(400, $response->status);
        $this->assertSame('INVALID_JSON', json_decode($response->body, true)['error']['code']);
        $this->assertSame(self::ORIGIN, $response->header('Access-Control-Allow-Origin'));

        $response = $handler->handle(Request::create('GET', '/x', ['Origin' => self::ORIGIN]));
        $this->assertSame([409, 'STALE_VERSION'], [$response->status, json_decode($response->body, true)['error']['code']]);
        $this->assertSame(self::ORIGIN, $response->header('Access-Control-Allow-Origin'));

        $response = $handler->handle(Request::create('GET', '/bug', ['Origin' => self::ORIGIN]));
        $this->assertSame(500, $response->status);
        $this->assertStringNotContainsString('détail interne', $response->body);
        $this->assertCount(1, $logger->records('error'));
    }

    /**
     * @case PHP-MW-02
     * CORS : seule l'origine de APP_URL est autorisée (normalisée : casse, port par défaut,
     * chemin ignoré). Requête simple : en-têtes ajoutés, Vary: Origin complété. Sans Origin
     * (même origine) : rien n'est ajouté.
     */
    public function testCorsHeadersOnlyForTheAllowedOrigin(): void
    {
        $cors = new CorsMiddleware(['HTTP://LocalHost:8080/app/', 'https://example.org:443']);
        $handler = $this->pipeline([$cors], fn (): Response => JsonResponse::fromData(['ok' => true], 200, ['Vary' => 'Accept-Encoding']));

        $response = $handler->handle(Request::create('GET', '/x', ['Origin' => self::ORIGIN]));
        $this->assertSame(self::ORIGIN, $response->header('Access-Control-Allow-Origin'));
        $this->assertSame('Accept-Encoding, Origin', $response->header('Vary'));
        $this->assertSame('ETag, Retry-After', $response->header('Access-Control-Expose-Headers'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));

        $this->assertSame('https://example.org', $handler->handle(Request::create('GET', '/x', ['Origin' => 'https://example.org']))->header('Access-Control-Allow-Origin'));

        foreach (['http://evil.test', 'http://localhost:8081', 'https://localhost:8080', 'null'] as $origin) {
            $response = $handler->handle(Request::create('GET', '/x', ['Origin' => $origin]));
            $this->assertSame(200, $response->status, $origin);
            $this->assertFalse($response->hasHeader('Access-Control-Allow-Origin'), $origin);
        }

        $response = $handler->handle(Request::create('GET', '/x'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertSame('Accept-Encoding', $response->header('Vary'));

        $this->assertThrows(\InvalidArgumentException::class, fn () => new CorsMiddleware(['localhost:8080']));
        $this->assertThrows(\InvalidArgumentException::class, fn () => new CorsMiddleware([]));
    }

    /**
     * @case PHP-MW-02
     * Pré-vérification (OPTIONS + Access-Control-Request-Method) : 204 sans appeler la suite
     * pour l'origine autorisée ; 403 FORBIDDEN pour une autre. Un OPTIONS ordinaire continue
     * son chemin (le routeur répondra 405).
     */
    public function testPreflightIsAnsweredBeforeTheRest(): void
    {
        $called = 0;
        $handler = $this->pipeline([new CorsMiddleware([self::ORIGIN])], function () use (&$called): Response {
            $called++;

            return new Response(405);
        });

        $response = $handler->handle(Request::create('OPTIONS', '/api/items/1', ['Origin' => self::ORIGIN, 'Access-Control-Request-Method' => 'PATCH']));
        $this->assertSame(204, $response->status);
        $this->assertSame('', $response->body);
        $this->assertSame(self::ORIGIN, $response->header('Access-Control-Allow-Origin'));
        $this->assertSame('GET, POST, PUT, PATCH, DELETE', $response->header('Access-Control-Allow-Methods'));
        $this->assertSame('Authorization, Content-Type, Idempotency-Key, If-None-Match', $response->header('Access-Control-Allow-Headers'));
        $this->assertSame('600', $response->header('Access-Control-Max-Age'));
        $this->assertSame('Origin', $response->header('Vary'));

        $error = $this->assertThrows(HttpException::class, fn () => $handler->handle(Request::create('OPTIONS', '/x', ['Origin' => 'http://evil.test', 'Access-Control-Request-Method' => 'POST'])));
        $this->assertSame([403, 'FORBIDDEN'], [$error->status, $error->errorCode]);
        $this->assertSame(0, $called);

        $this->assertSame(405, $handler->handle(Request::create('OPTIONS', '/x', ['Origin' => self::ORIGIN]))->status);
        $this->assertSame(1, $called);
    }

    /**
     * @case PHP-MW-02
     * ETag : sur une réponse 200 à un GET, empreinte du corps entre guillemets ; 304 sans
     * corps si If-None-Match correspond (liste, « * », préfixe faible W/). Une empreinte
     * déjà posée par le contrôleur est respectée. Ni les autres méthodes, ni les autres
     * statuts ne sont touchés.
     */
    public function testETagAnswers304WhenNothingChanged(): void
    {
        $body = '{"items":[1,2,3]}';
        $etag = '"' . sha1($body) . '"';
        $handler = $this->pipeline([new ETagMiddleware()], fn (Request $r): Response => match ($r->path) {
            '/versioned' => new Response(200, $body, ['Content-Type' => 'application/json', 'ETag' => '"v42"']),
            '/missing' => new Response(404, $body),
            default => new Response(200, $body, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']),
        });

        $first = $handler->handle(Request::create('GET', '/list'));
        $this->assertSame(200, $first->status);
        $this->assertSame($etag, $first->header('ETag'));

        foreach ([$etag, '"autre", ' . $etag, 'W/' . $etag, '*'] as $ifNoneMatch) {
            $response = $handler->handle(Request::create('GET', '/list', ['If-None-Match' => $ifNoneMatch]));
            $this->assertSame(304, $response->status, $ifNoneMatch);
            $this->assertSame('', $response->body);
            $this->assertSame($etag, $response->header('ETag'));
            $this->assertSame('no-store', $response->header('Cache-Control'));
            $this->assertFalse($response->hasHeader('Content-Type'));
        }

        $this->assertSame(200, $handler->handle(Request::create('GET', '/list', ['If-None-Match' => '"autre"']))->status);
        $this->assertSame(304, $handler->handle(Request::create('GET', '/versioned', ['If-None-Match' => '"v42"']))->status);
        $this->assertSame('"v42"', $handler->handle(Request::create('GET', '/versioned'))->header('ETag'));

        $post = $handler->handle(Request::create('POST', '/list', ['If-None-Match' => $etag]));
        $this->assertSame(200, $post->status);
        $this->assertFalse($post->hasHeader('ETag'));
        $this->assertFalse($handler->handle(Request::create('GET', '/missing'))->hasHeader('ETag'));
    }

    /**
     * @param list<object>              $middlewares
     * @param \Closure(Request): Response $last
     */
    private function pipeline(array $middlewares, \Closure $last): Pipeline
    {
        return new Pipeline($middlewares, new CallableHandler($last));
    }
}
