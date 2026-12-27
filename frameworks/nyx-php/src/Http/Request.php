<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Requête HTTP immuable (idée de PSR-7).
 *
 * Après `fromGlobals()`, plus aucun code ne lit `$_GET`, `$_POST` ou `$_SERVER` : tout passe
 * par cet objet. Chaque `with…()` renvoie une copie, si bien qu'un middleware ne peut pas
 * modifier « dans le dos » la requête vue par les autres.
 *
 * @pattern Factory (fromGlobals, create)
 */
final class Request
{
    use InteractsWithHeaders;

    /** @var array<string, mixed> attributs posés par le framework (paramètres de route, identité…) */
    private array $attributes = [];

    /** @var array<string, mixed>|null corps JSON décodé, attaché par withParsedBody() */
    private ?array $parsedBody = null;

    /**
     * @param array<string, mixed>  $query   paramètres de l'adresse (?page=2)
     * @param array<string, string> $headers
     * @param array<string, mixed>  $server  variables du serveur (REMOTE_ADDR…)
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        array $headers = [],
        private readonly string $rawBody = '',
        private readonly array $server = [],
    ) {
        $this->headers = self::normalizeHeaders($headers);
    }

    /**
     * Construit la requête à partir des variables globales de PHP (point d'entrée uniquement).
     */
    public static function fromGlobals(): self
    {
        /** @var array<string, mixed> $server */
        $server = $_SERVER;

        $headers = [];
        foreach ($server as $key => $value) {
            if (!is_string($value)) {
                continue;
            }
            if (str_starts_with($key, 'HTTP_')) {
                $headers[str_replace('_', '-', substr($key, 5))] = $value;
            } elseif ($key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH') {
                $headers[str_replace('_', '-', $key)] = $value;
            }
        }

        $body = file_get_contents('php://input');

        return self::create(
            is_string($server['REQUEST_METHOD'] ?? null) ? $server['REQUEST_METHOD'] : 'GET',
            is_string($server['REQUEST_URI'] ?? null) ? $server['REQUEST_URI'] : '/',
            $headers,
            $body === false ? '' : $body,
            $server,
        );
    }

    /**
     * Construit une requête à partir d'une adresse : utilisé par fromGlobals() et par les tests,
     * qui passent ainsi des requêtes au noyau sans serveur web (strategie-tests.md § 6).
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>  $server
     */
    public static function create(
        string $method,
        string $uri,
        array $headers = [],
        string $body = '',
        array $server = [],
    ): self {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? rawurldecode($path) : '/';

        $query = [];
        $queryString = parse_url($uri, PHP_URL_QUERY);
        if (is_string($queryString)) {
            parse_str($queryString, $query);
        }

        /** @var array<string, mixed> $query */
        return new self(strtoupper($method), $path, $query, $headers, $body, $server);
    }

    public function query(string $name, mixed $default = null): mixed
    {
        return $this->query[$name] ?? $default;
    }

    /** @return array<string, mixed> */
    public function queryParams(): array
    {
        return $this->query;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * Corps JSON déjà décodé (tableau vide tant que personne ne l'a attaché).
     *
     * @return array<string, mixed>
     */
    public function body(): array
    {
        return $this->parsedBody ?? [];
    }

    public function input(string $name, mixed $default = null): mixed
    {
        return $this->body()[$name] ?? $default;
    }

    /**
     * Décode le corps brut. Un corps vide donne un tableau vide.
     *
     * Le contrat n'accepte que des objets JSON : une liste ou une valeur seule est refusée.
     *
     * @return array<string, mixed>
     * @throws HttpException 400 INVALID_JSON
     */
    public function decodeJsonBody(): array
    {
        if (trim($this->rawBody) === '') {
            return [];
        }

        try {
            $data = json_decode($this->rawBody, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw HttpException::badRequest('INVALID_JSON', 'Le corps de la requête n\'est pas un JSON valide.');
        }

        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw HttpException::badRequest('INVALID_JSON', 'Le corps de la requête doit être un objet JSON.');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /** @param array<string, mixed> $body */
    public function withParsedBody(array $body): self
    {
        $copy = clone $this;
        $copy->parsedBody = $body;

        return $copy;
    }

    public function attribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return $this->attributes;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $copy = clone $this;
        $copy->attributes[$name] = $value;

        return $copy;
    }

    public function server(string $name, mixed $default = null): mixed
    {
        return $this->server[$name] ?? $default;
    }

    /**
     * Adresse IP vue par PHP. Derrière nginx, c'est celle que nginx transmet (REMOTE_ADDR).
     */
    public function ip(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? $ip : '';
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }
}
