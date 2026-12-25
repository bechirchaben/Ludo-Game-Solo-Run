<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Réponse JSON : la seule forme de réponse avec un corps que produit l'API.
 *
 * @pattern Factory (fromData)
 */
final class JsonResponse extends Response
{
    /**
     * Accents et barres obliques lisibles ; `1.0` reste `1.0` ; toute erreur d'encodage
     * (UTF-8 invalide…) lève une exception au lieu de produire un corps vide.
     */
    public const ENCODING_FLAGS = JSON_THROW_ON_ERROR
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_PRESERVE_ZERO_FRACTION;

    /** @param array<string, string> $headers */
    public static function fromData(mixed $data, int $status = 200, array $headers = []): self
    {
        $headers['Content-Type'] = 'application/json; charset=utf-8';

        return new self($status, json_encode($data, self::ENCODING_FLAGS), $headers);
    }

    /**
     * Corps d'erreur du format unique : {"error": {"code", "message", "details"?}}.
     *
     * @param array<string, mixed>  $details
     * @param array<string, string> $headers
     */
    public static function error(
        int $status,
        string $code,
        string $message,
        array $details = [],
        array $headers = [],
    ): self {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== []) {
            $error['details'] = $details;
        }

        return self::fromData(['error' => $error], $status, $headers);
    }
}
