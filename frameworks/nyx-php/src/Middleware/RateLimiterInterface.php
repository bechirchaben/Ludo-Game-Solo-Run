<?php

declare(strict_types=1);

namespace Nyx\Middleware;

/**
 * Compteur de débit : enregistre un passage pour une clé et dit s'il est admis.
 *
 * La durée de la fenêtre appartient à l'implémentation (une minute pour
 * SlidingWindowRateLimiter) ; la limite vient de l'appelant, car elle change selon la route.
 */
interface RateLimiterInterface
{
    /** @param positive-int $limit nombre de passages admis dans la fenêtre */
    public function hit(string $key, int $limit): RateLimitResult;
}
