<?php

declare(strict_types=1);

namespace Ludo\Tests\Support;

use Nyx\Support\HttpClientException;
use Nyx\Support\HttpClientInterface;
use Nyx\Support\HttpClientResponse;

/** Client HTTP factice : retient chaque requête et répond ce que le test a prévu (200 sinon). */
final class FakeHttpClient implements HttpClientInterface
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: string, timeout: int}> */
    public array $requests = [];

    /** @var list<int|null> statuts à répondre, dans l'ordre ; null : aucune réponse */
    public array $answers = [];

    public function send(string $method, string $url, array $headers, string $body, int $timeoutSeconds): HttpClientResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body, 'timeout' => $timeoutSeconds];
        $status = $this->answers === [] ? 200 : array_shift($this->answers);

        return new HttpClientResponse($status ?? throw new HttpClientException('Aucune réponse : essai.'), 'ok', 12);
    }
}
