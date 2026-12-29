<?php

declare(strict_types=1);

namespace Ludo\Tests\Support;

use Nyx\Container\Container;
use Nyx\Event\EventDispatcher;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Support\ClockInterface;
use Nyx\Support\FrozenClock;
use Nyx\Support\HttpClientInterface;

/**
 * Base des tests d'API : de vraies requêtes passent par le noyau (middlewares, routeur,
 * contrôleurs) sur la base de test, sans serveur web (strategie-tests.md § 6).
 *
 * - L'horloge est figée : un test fait vieillir un jeton avec `$this->clock->advance()`.
 * - `record(Type::class)` retient dans `$this->events` chaque événement de ce type envoyé par l'API.
 * - Chaque requête part d'une adresse IP de test, changeable (`$this->ip`) pour isoler les
 *   compteurs de débit d'un scénario à l'autre.
 */
abstract class ApiTestCase extends DatabaseTestCase
{
    protected FrozenClock $clock;

    /** Destination des webhooks : aucune requête réelle ne sort pendant un test. */
    protected FakeHttpClient $http;

    /** @var list<object> */
    protected array $events = [];

    protected string $ip = '203.0.113.10';

    protected function configure(Container $container): void
    {
        $this->clock = new FrozenClock('2027-01-15T18:00:00Z');
        $container->instance(ClockInterface::class, $this->clock);
        $this->http = new FakeHttpClient();
        $container->instance(HttpClientInterface::class, $this->http);
    }

    /** @param class-string $eventType */
    protected function record(string $eventType): void
    {
        $dispatcher = $this->container->get(EventDispatcherInterface::class);
        $this->assertInstanceOf(EventDispatcher::class, $dispatcher);
        if ($dispatcher instanceof EventDispatcher) {
            $dispatcher->listen($eventType, function (object $event): void {
                $this->events[] = $event;
            });
        }
    }

    /**
     * Envoie une requête JSON à l'API.
     *
     * @param array<string, mixed>|null $body    corps JSON (null : aucun corps)
     * @param array<string, string>     $headers en-têtes en plus
     * @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string}
     */
    protected function call(string $method, string $uri, ?array $body = null, array $headers = []): array
    {
        if ($body !== null) {
            $headers += ['Content-Type' => 'application/json'];
        }
        $request = Request::create(
            $method,
            $uri,
            $headers + ['Accept' => 'application/json'],
            $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR),
            ['REMOTE_ADDR' => $this->ip],
        );
        $response = $this->container->get(Kernel::class)->handle($request);
        $this->container->get(Kernel::class)->terminate();

        $json = $response->body === '' ? [] : json_decode($response->body, true, 64, JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $json */
        return ['status' => $response->status, 'json' => is_array($json) ? $json : [], 'headers' => $response->headers(), 'raw' => $response->body];
    }

    /** En-tête d'authentification d'un jeton. @return array<string, string> */
    protected function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer ' . $token];
    }

    /**
     * Valeur d'un chemin pointé dans une réponse (`error.code`, `user.stats.wins`).
     *
     * @param array<string, mixed> $json
     */
    protected function path(array $json, string $path): mixed
    {
        $value = $json;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }
}
