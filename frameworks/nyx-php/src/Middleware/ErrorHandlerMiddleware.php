<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\ExceptionHandlerInterface;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Barrière d'erreurs (nyx-php.md § 3.3, étape 4) : toute exception levée plus loin devient
 * la réponse JSON unique, rendue par le même gestionnaire que celui du noyau.
 *
 * Placée après CORS, elle renvoie une vraie réponse que CORS décore ensuite : un navigateur
 * d'une autre origine autorisée peut donc lire le message d'erreur. Le noyau garde son
 * propre filet en dernier recours (erreur dans CORS lui-même).
 */
final class ErrorHandlerMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ExceptionHandlerInterface $exceptions)
    {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        try {
            return $next->handle($request);
        } catch (\Throwable $error) {
            return $this->exceptions->render($error, $request);
        }
    }
}
