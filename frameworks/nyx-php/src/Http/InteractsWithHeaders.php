<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * En-têtes HTTP partagés par Request et Response.
 *
 * Les noms d'en-têtes ne tiennent pas compte de la casse (RFC 9110) : ils sont rangés
 * en minuscules, ce qui rend `header('content-type')` et `header('Content-Type')` équivalents.
 */
trait InteractsWithHeaders
{
    /** @var array<string, string> nom en minuscules => valeur */
    private array $headers = [];

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function hasHeader(string $name): bool
    {
        return array_key_exists(strtolower($name), $this->headers);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /**
     * Copie modifiée : l'objet d'origine ne change jamais (immuabilité).
     */
    public function withHeader(string $name, string $value): static
    {
        if (preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('Nom d\'en-tête invalide : « %s ».', $name));
        }
        // Un retour à la ligne permettrait d'injecter un en-tête (« response splitting »).
        if (str_contains($value, "\r") || str_contains($value, "\n")) {
            throw new \InvalidArgumentException(sprintf('Valeur d\'en-tête invalide pour « %s ».', $name));
        }

        $copy = clone $this;
        $copy->headers[strtolower($name)] = $value;

        return $copy;
    }

    public function withoutHeader(string $name): static
    {
        $copy = clone $this;
        unset($copy->headers[strtolower($name)]);

        return $copy;
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private static function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = $value;
        }

        return $normalized;
    }
}
