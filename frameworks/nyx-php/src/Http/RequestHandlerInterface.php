<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Tout ce qui sait transformer une requête en réponse : le noyau, le pipeline de
 * middlewares (S1-05), le routeur (S1-03). Inspiré de PSR-15, sans l'importer.
 */
interface RequestHandlerInterface
{
    public function handle(Request $request): Response;
}
