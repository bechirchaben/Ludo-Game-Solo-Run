<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Noyau : reçoit chaque requête du point d'entrée unique et garantit qu'il en sort
 * toujours une réponse JSON, même si tout ce qui suit lève une exception.
 *
 * Le gestionnaire reçu est, selon l'avancement du framework, un simple gestionnaire,
 * le routeur (S1-03) ou le pipeline de middlewares (S1-05) : le noyau ne change pas.
 *
 * @pattern Front Controller (avec public/index.php)
 */
final class Kernel implements RequestHandlerInterface
{
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly ExceptionHandlerInterface $exceptions,
        private readonly DeferredTaskQueue $tasks,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->handler->handle($request);
        } catch (\Throwable $error) {
            // Dernière barrière : aucune exception ne sort du noyau sous une autre forme que JSON.
            return $this->exceptions->render($error, $request);
        }
    }

    /**
     * À appeler après Response::send() : libère le client, puis exécute les tâches différées.
     */
    public function terminate(): void
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        $this->tasks->run();
    }
}
