<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Réponse sans corps : 204 (effet sans contenu utile) et 304 (rien n'a changé).
 *
 * @pattern Factory (noContent, notModified)
 */
final class EmptyResponse extends Response
{
    /** @param array<string, string> $headers */
    public static function noContent(array $headers = []): self
    {
        return new self(204, '', $headers);
    }

    /** @param array<string, string> $headers */
    public static function notModified(array $headers = []): self
    {
        return new self(304, '', $headers);
    }
}
