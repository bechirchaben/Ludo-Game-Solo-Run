<?php

declare(strict_types=1);

namespace Nyx\Support;

/** Réponse à une requête sortante, avec la durée de l'échange. */
final class HttpClientResponse
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly int $durationMs,
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status <= 299;
    }
}
