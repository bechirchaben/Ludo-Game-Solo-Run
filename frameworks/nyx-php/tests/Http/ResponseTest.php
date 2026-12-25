<?php

declare(strict_types=1);

namespace Nyx\Tests\Http;

use Nyx\Http\EmptyResponse;
use Nyx\Http\JsonResponse;
use Nyx\Http\Response;
use Nyx\Testing\TestCase;

final class ResponseTest extends TestCase
{
    /**
     * @case PHP-KER-05
     * JSON lisible (accents et « / » non échappés), type de contenu toujours posé.
     */
    public function testJsonResponseEncodesReadableJson(): void
    {
        $response = JsonResponse::fromData(['message' => 'Équipe prête', 'url' => '/api/items/1', 'ratio' => 1.0], 201);

        $this->assertSame(201, $response->status);
        $this->assertSame('{"message":"Équipe prête","url":"/api/items/1","ratio":1.0}', $response->body);
        $this->assertSame('application/json; charset=utf-8', $response->header('content-type'));
    }

    /**
     * @case PHP-KER-05
     * Une chaîne qui n'est pas de l'UTF-8 valide fait échouer l'encodage au lieu de
     * produire un corps vide (le noyau la transformera en 500 JSON).
     */
    public function testInvalidUtf8IsAnErrorNotAnEmptyBody(): void
    {
        $this->assertThrows(\JsonException::class, static fn () => JsonResponse::fromData(['x' => "\xB1\x31"]));
    }

    /**
     * @case PHP-KER-05
     * Le format d'erreur unique n'ajoute `details` que s'il y en a.
     */
    public function testErrorFactoryFollowsTheSingleFormat(): void
    {
        $this->assertSame(
            '{"error":{"code":"RESOURCE_BUSY","message":"Réessayez."}}',
            JsonResponse::error(503, 'RESOURCE_BUSY', 'Réessayez.')->body,
        );
        $this->assertSame(
            '{"error":{"code":"VALUE_TAKEN","message":"Déjà pris.","details":{"fields":{"email":["taken"]}}}}',
            JsonResponse::error(409, 'VALUE_TAKEN', 'Déjà pris.', ['fields' => ['email' => ['taken']]])->body,
        );
    }

    /** @case PHP-KER-05 */
    public function testEmptyResponsesAndImmutability(): void
    {
        $this->assertSame(204, EmptyResponse::noContent()->status);
        $this->assertSame('', EmptyResponse::notModified(['ETag' => '"abc"'])->body);
        $this->assertSame('"abc"', EmptyResponse::notModified(['ETag' => '"abc"'])->header('etag'));

        $original = JsonResponse::fromData([]);
        $copy = $original->withHeader('Cache-Control', 'no-store');
        $this->assertNull($original->header('Cache-Control'));
        $this->assertSame('no-store', $copy->header('Cache-Control'));
        $this->assertInstanceOf(JsonResponse::class, $copy);

        $this->assertThrows(\InvalidArgumentException::class, static fn () => new Response(99));
    }

    /** @case PHP-KER-05 */
    public function testSendWritesTheBody(): void
    {
        ob_start();
        JsonResponse::fromData(['ok' => true])->send();
        $output = (string) ob_get_clean();

        $this->assertSame('{"ok":true}', $output);
    }
}
