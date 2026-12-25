<?php

declare(strict_types=1);

namespace Nyx\Middleware;

/**
 * Identité établie par AuthMiddleware : le framework n'en connaît que l'identifiant
 * (clé du compteur de débit). L'application fournit sa propre classe (le compte connecté).
 */
interface IdentityInterface
{
    public function identifier(): string;
}
