<?php

declare(strict_types=1);

namespace Ludo\Health;

/** Répond à une seule question : la base de données répond-elle ? */
interface DatabaseProbeInterface
{
    public function isReachable(): bool;
}
