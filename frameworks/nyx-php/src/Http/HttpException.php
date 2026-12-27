<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Seule exception qu'une application lève pour refuser une requête.
 *
 * Elle porte tout ce qu'il faut pour le format d'erreur unique : statut HTTP, code stable
 * (`errorCode`), message en français, `details` facultatifs et en-têtes éventuels
 * (`Allow`, `Retry-After`). Le gestionnaire d'exceptions la transforme en réponse JSON.
 *
 * Le framework ne fournit que des codes génériques (ROUTE_NOT_FOUND, RATE_LIMITED…) ;
 * les codes métier (STALE_VERSION…) sont choisis par l'application.
 *
 * @pattern Factory (fabriques nommées : l'intention se lit dans l'appel)
 */
class HttpException extends \RuntimeException
{
    /**
     * @param array<string, mixed>  $details
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly array $headers = [],
        ?\Throwable $previous = null,
    ) {
        if ($status < 400 || $status > 599) {
            throw new \InvalidArgumentException(sprintf('Une HttpException exige un statut 4xx ou 5xx, %d reçu.', $status));
        }
        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $errorCode) !== 1) {
            throw new \InvalidArgumentException(sprintf('Code d\'erreur invalide (UPPER_SNAKE_CASE attendu) : « %s ».', $errorCode));
        }
        parent::__construct($message, 0, $previous);
    }

    /**
     * 400 : la requête ne peut même pas être lue (INVALID_JSON).
     *
     * @param array<string, mixed> $details
     */
    public static function badRequest(string $code, string $message, array $details = []): self
    {
        return new self(400, $code, $message, $details);
    }

    /**
     * 401 : identité non établie, le client doit se (re)connecter.
     *
     * @param array<string, mixed> $details
     */
    public static function unauthorized(
        string $code = 'UNAUTHENTICATED',
        string $message = 'Authentification requise.',
        array $details = [],
    ): self {
        return new self(401, $code, $message, $details);
    }

    /**
     * 403 : identité connue, mais droit refusé.
     *
     * @param array<string, mixed> $details
     */
    public static function forbidden(
        string $code = 'FORBIDDEN',
        string $message = 'Action non autorisée.',
        array $details = [],
    ): self {
        return new self(403, $code, $message, $details);
    }

    /**
     * 404 : la cible n'existe pas.
     *
     * @param array<string, mixed> $details
     */
    public static function notFound(string $code, string $message, array $details = []): self
    {
        return new self(404, $code, $message, $details);
    }

    /**
     * 405 : méthode non prévue sur un chemin connu. L'en-tête `Allow` liste les méthodes admises.
     *
     * @param list<string> $allowedMethods
     */
    public static function methodNotAllowed(array $allowedMethods, string $message = 'Méthode non autorisée pour cette adresse.'): self
    {
        $allowed = implode(', ', array_unique(array_map('strtoupper', $allowedMethods)));

        return new self(405, 'METHOD_NOT_ALLOWED', $message, [], ['Allow' => $allowed]);
    }

    /**
     * 409 : la requête contredit l'état actuel ; le client doit resynchroniser.
     *
     * @param array<string, mixed> $details
     */
    public static function conflict(string $code, string $message, array $details = []): self
    {
        return new self(409, $code, $message, $details);
    }

    /** 415 : corps envoyé sans le bon Content-Type. */
    public static function unsupportedMediaType(
        string $message = 'Le corps doit être envoyé en application/json.',
    ): self {
        return new self(415, 'UNSUPPORTED_MEDIA_TYPE', $message);
    }

    /**
     * 422 : requête lisible mais contenu invalide ; l'utilisateur doit changer son choix.
     *
     * @param array<string, mixed> $details
     */
    public static function unprocessable(string $code, string $message, array $details = []): self
    {
        return new self(422, $code, $message, $details);
    }

    /**
     * 429 : débit dépassé. L'attente figure deux fois, comme dans le contrat : en-tête
     * `Retry-After` (lu par le navigateur) et `details.retryAfter` (lu par le client JS).
     */
    public static function tooManyRequests(
        int $retryAfterSeconds,
        string $message = 'Trop de requêtes. Réessayez plus tard.',
    ): self {
        $seconds = max(1, $retryAfterSeconds);

        return new self(429, 'RATE_LIMITED', $message, ['retryAfter' => $seconds], ['Retry-After' => (string) $seconds]);
    }

    /** 503 : situation temporaire ; réessayer après `Retry-After` réussira. */
    public static function serviceUnavailable(string $code, string $message, int $retryAfterSeconds): self
    {
        return new self(503, $code, $message, [], ['Retry-After' => (string) max(1, $retryAfterSeconds)]);
    }
}
