<?php

declare(strict_types=1);

namespace Nyx\Tests\Http;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Testing\TestCase;

final class RequestTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $serverBackup = [];

    public function setUp(): void
    {
        $this->serverBackup = $_SERVER;
    }

    public function tearDown(): void
    {
        $_SERVER = $this->serverBackup;
    }

    /**
     * @case PHP-KER-05
     * Méthode, chemin (décodé) et paramètres de l'adresse sont lus une fois pour toutes.
     */
    public function testCreateParsesMethodPathAndQuery(): void
    {
        $request = Request::create('post', '/api/items/42/chat%20log?page=2&pageSize=20');

        $this->assertSame('POST', $request->method);
        $this->assertTrue($request->isMethod('post'));
        $this->assertSame('/api/items/42/chat log', $request->path);
        $this->assertSame('2', $request->query('page'));
        $this->assertSame('absent', $request->query('since', 'absent'));
        $this->assertSame(['page' => '2', 'pageSize' => '20'], $request->queryParams());
    }

    /**
     * @case PHP-KER-05
     * Les noms d'en-têtes ignorent la casse, comme le veut HTTP.
     */
    public function testHeadersAreCaseInsensitive(): void
    {
        $request = Request::create('GET', '/', ['Authorization' => 'Bearer abc', 'content-type' => 'application/json']);

        $this->assertSame('Bearer abc', $request->header('authorization'));
        $this->assertSame('application/json', $request->header('Content-Type'));
        $this->assertTrue($request->hasHeader('AUTHORIZATION'));
        $this->assertNull($request->header('If-None-Match'));
    }

    /**
     * @case PHP-KER-05
     * fromGlobals() lit $_SERVER : en-têtes HTTP_*, Content-Type, adresse IP.
     */
    public function testFromGlobalsReadsTheServerVariables(): void
    {
        $_SERVER = [
            'REQUEST_METHOD' => 'PATCH',
            'REQUEST_URI' => '/api/me?fields=all',
            'HTTP_X_ADMIN_KEY' => 'cle',
            'CONTENT_TYPE' => 'application/json',
            'REMOTE_ADDR' => '172.18.0.4',
        ];

        $request = Request::fromGlobals();

        $this->assertSame('PATCH', $request->method);
        $this->assertSame('/api/me', $request->path);
        $this->assertSame('all', $request->query('fields'));
        $this->assertSame('cle', $request->header('X-Admin-Key'));
        $this->assertSame('application/json', $request->header('Content-Type'));
        $this->assertSame('172.18.0.4', $request->ip());
    }

    /**
     * @case PHP-KER-05
     * Corps JSON : un objet est décodé ; un corps vide donne [] ; tout le reste est un 400 INVALID_JSON.
     */
    public function testJsonBodyIsDecodedOrRefusedWith400(): void
    {
        $this->assertSame(
            ['nickname' => 'Élise', 'age' => 3],
            Request::create('POST', '/', [], '{"nickname":"Élise","age":3}')->decodeJsonBody(),
        );
        $this->assertSame([], Request::create('POST', '/', [], '  ')->decodeJsonBody());
        $this->assertSame([], Request::create('POST', '/', [], '{}')->decodeJsonBody());

        foreach (['{"a":', '[1,2]', '"texte"', '42', 'null'] as $body) {
            $error = $this->assertThrows(
                HttpException::class,
                static fn () => Request::create('POST', '/', [], $body)->decodeJsonBody(),
                'corps : ' . $body,
            );
            $this->assertSame(400, $error->status);
            $this->assertSame('INVALID_JSON', $error->errorCode);
        }
    }

    /**
     * @case PHP-KER-05
     * La requête est immuable : with…() renvoie une copie et l'original ne change pas.
     */
    public function testRequestIsImmutable(): void
    {
        $original = Request::create('GET', '/');

        $withId = $original->withAttribute('itemId', 7);
        $withBody = $original->withParsedBody(['a' => 1]);
        $withHeader = $original->withHeader('X-Test', '1');

        $this->assertSame(7, $withId->attribute('itemId'));
        $this->assertNull($original->attribute('itemId'));
        $this->assertSame(1, $withBody->input('a'));
        $this->assertSame([], $original->body());
        $this->assertSame('1', $withHeader->header('x-test'));
        $this->assertNull($original->header('X-Test'));
    }

    /**
     * @case PHP-KER-05
     * Un retour à la ligne dans un en-tête permettrait d'en injecter un autre : il est refusé.
     */
    public function testHeaderInjectionIsRefused(): void
    {
        $request = Request::create('GET', '/');

        $this->assertThrows(\InvalidArgumentException::class, static fn () => $request->withHeader('X-Test', "a\r\nSet-Cookie: x=1"));
        $this->assertThrows(\InvalidArgumentException::class, static fn () => $request->withHeader('Bad Name', 'x'));
    }
}
