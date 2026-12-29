<?php

declare(strict_types=1);

namespace Nyx\Support;

/** Requête HTTP sortante. Une interface, pour qu'un test n'ouvre jamais de vraie connexion. */
interface HttpClientInterface
{
    /**
     * Toute réponse reçue est renvoyée, même 4xx ou 5xx : l'appelant décide.
     *
     * @param array<string, string> $headers
     * @param positive-int          $timeoutSeconds délai total, connexion comprise ; obligatoire
     *
     * @throws HttpClientException sans réponse : hôte introuvable, connexion refusée, délai dépassé
     */
    public function send(string $method, string $url, array $headers, string $body, int $timeoutSeconds): HttpClientResponse;
}
