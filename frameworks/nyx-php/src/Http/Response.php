<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Réponse HTTP immuable : statut, en-têtes et corps. Seul `send()` écrit vers le client.
 */
class Response
{
    use InteractsWithHeaders;

    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $status = 200,
        public readonly string $body = '',
        array $headers = [],
    ) {
        if ($status < 100 || $status > 599) {
            throw new \InvalidArgumentException(sprintf('Statut HTTP invalide : %d.', $status));
        }
        $this->headers = self::normalizeHeaders($headers);
    }

    /**
     * Écrit le statut, les en-têtes puis le corps. Si des en-têtes sont déjà partis
     * (sortie parasite), on ne peut plus les changer : le corps est tout de même envoyé.
     */
    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header(self::displayName($name) . ': ' . $value, true);
            }
        }

        echo $this->body;
    }

    /** content-type → Content-Type (présentation seulement : HTTP ignore la casse). */
    private static function displayName(string $name): string
    {
        return implode('-', array_map('ucfirst', explode('-', $name)));
    }
}
