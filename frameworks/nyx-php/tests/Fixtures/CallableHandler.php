<?php

declare(strict_types=1);

namespace Nyx\Tests\Fixtures;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/** Gestionnaire de test : délègue à une fonction (contrôleur factice). */
final class CallableHandler implements RequestHandlerInterface
{
    /** @param \Closure(Request): Response $handler */
    public function __construct(private readonly \Closure $handler)
    {
    }

    public function handle(Request $request): Response
    {
        return ($this->handler)($request);
    }
}
