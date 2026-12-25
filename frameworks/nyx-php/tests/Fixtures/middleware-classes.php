<?php

declare(strict_types=1);

/**
 * Classes de test des middlewares et des événements (S1-05).
 *
 * Aucune propriété statique : le journal des passages (`Trace`) est un objet transmis à
 * chaque middleware ou écouteur, si bien que chaque test part d'un journal vide.
 */

namespace Nyx\Tests\Fixtures\Middleware;

use Nyx\Event\StoppableEventInterface;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;
use Nyx\Middleware\IdentityInterface;
use Nyx\Middleware\MiddlewareInterface;
use Nyx\Middleware\RateLimiterInterface;
use Nyx\Middleware\RateLimitResult;
use Nyx\Middleware\TokenVerifierInterface;

/** Journal des passages, dans l'ordre. */
final class Trace
{
    /** @var list<string> */
    public array $entries = [];

    public function add(string $entry): void
    {
        $this->entries[] = $entry;
    }
}

/**
 * Middleware qui note son passage à l'aller et au retour, ajoute son nom à l'attribut
 * « path » de la requête et à l'en-tête X-Trace de la réponse.
 */
abstract class TracingMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Trace $trace)
    {
    }

    abstract protected function name(): string;

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $this->trace->add('→ ' . $this->name());
        $path = (string) $request->attribute('path', '');
        $response = $next->handle($request->withAttribute('path', $path . '/' . $this->name()));
        $this->trace->add('← ' . $this->name());

        return $response->withHeader('X-Trace', trim($this->name() . ' ' . ($response->header('X-Trace') ?? '')));
    }
}

final class OuterMiddleware extends TracingMiddleware
{
    protected function name(): string
    {
        return 'outer';
    }
}

final class InnerMiddleware extends TracingMiddleware
{
    protected function name(): string
    {
        return 'inner';
    }
}

final class RouteOnlyMiddleware extends TracingMiddleware
{
    protected function name(): string
    {
        return 'route';
    }
}

/** Répond seul, sans appeler la suite (refus, cache…). */
final class ShortCircuitMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Trace $trace)
    {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        $this->trace->add('court-circuit');

        return JsonResponse::fromData(['stopped' => true], 403);
    }
}

/** Classe qui n'est pas un middleware : erreur de câblage. */
final class NotAMiddleware
{
    public function __construct(private readonly Trace $trace)
    {
    }
}

/** Identité de test. */
final class FakeIdentity implements IdentityInterface
{
    public function __construct(private readonly string $id)
    {
    }

    public function identifier(): string
    {
        return $this->id;
    }
}

/** Vérificateur de jetons : une table jeton → identifiant. */
final class FakeTokenVerifier implements TokenVerifierInterface
{
    /** @var list<string> */
    public array $verified = [];

    /** @param array<string, string> $tokens */
    public function __construct(private readonly array $tokens)
    {
    }

    public function verify(string $token): ?IdentityInterface
    {
        $this->verified[] = $token;

        return isset($this->tokens[$token]) ? new FakeIdentity($this->tokens[$token]) : null;
    }
}

/** Limiteur de test : compte les passages par clé, sans fenêtre de temps. */
final class CountingRateLimiter implements RateLimiterInterface
{
    /** @var array<string, int> */
    public array $hits = [];

    /** @var list<array{string, int}> */
    public array $calls = [];

    public function hit(string $key, int $limit): RateLimitResult
    {
        $this->calls[] = [$key, $limit];
        $count = $this->hits[$key] ?? 0;
        if ($count >= $limit) {
            return RateLimitResult::refused(17);
        }
        $this->hits[$key] = $count + 1;

        return RateLimitResult::allowed($limit - $count - 1);
    }
}

/* ── Événements ─────────────────────────────────────────────────────────────── */

interface AuditableEvent
{
}

class ItemSaved implements AuditableEvent
{
    public function __construct(public readonly int $itemId)
    {
    }
}

final class ItemPublished extends ItemSaved
{
}

/** Événement que le premier écouteur peut arrêter. */
final class ItemFlagged implements StoppableEventInterface
{
    public bool $stopped = false;

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}

/** Écouteur sous forme de classe (créée par la fonction de résolution, comme le conteneur). */
final class InvokableListener
{
    public function __construct(private readonly Trace $trace)
    {
    }

    public function __invoke(object $event): void
    {
        $this->trace->add('classe:' . $event::class);
    }
}

/** Classe sans __invoke : ne peut pas être un écouteur. */
final class NotAListener
{
}
