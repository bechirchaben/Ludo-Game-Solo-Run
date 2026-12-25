<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Maillon de la chaîne de traitement (idée de PSR-15, sans l'importer).
 *
 * Un middleware reçoit la requête et la suite de la chaîne (`$next`). Il peut :
 * - passer la main, avec la requête telle quelle ou enrichie (`withAttribute`, copie) ;
 * - décorer la réponse qui revient (en-têtes) ;
 * - répondre seul, sans appeler la suite (pré-vérification CORS, 304) ;
 * - refuser en levant une HttpException (401, 415, 429…).
 *
 * @pattern Chain of Responsibility
 */
interface MiddlewareInterface
{
    public function process(Request $request, RequestHandlerInterface $next): Response;
}
