<?php

declare(strict_types=1);

namespace Nyx\Routing;

/**
 * Une route déclarée : méthode, chemin complet (préfixes des groupes compris), contrôleur,
 * middlewares et limite de débit facultative.
 *
 * La méthode, le chemin et le contrôleur ne changent plus après la déclaration. Seules les
 * options (`middleware()`, `rateLimit()`) s'ajoutent, en chaîne, juste après :
 * `$r->post('/login', …)->rateLimit(10)`. Le chemin est compilé une fois en expression
 * régulière dès la déclaration : une erreur de syntaxe se voit au démarrage, pas à la
 * première requête.
 */
final class Route
{
    /** Nom de paramètre : une lettre d'abord (les attributs internes commencent par « _ »). */
    private const PARAMETER_NAME = '[A-Za-z][A-Za-z0-9_]*';

    /** Caractères admis hors paramètres : non réservés de la RFC 3986, et « / ». */
    private const LITERAL = '#^[A-Za-z0-9\-._~/]*$#';

    /** @var \Closure|array{0: class-string, 1: string} */
    private readonly \Closure|array $handler;

    private readonly string $regex;

    /** @var array<string, ParameterType> */
    private readonly array $parameters;

    /** @var list<string> */
    private array $middlewares = [];

    /** @var positive-int|null validée par rateLimit() */
    private ?int $rateLimitPerMinute = null;

    /**
     * @param \Closure|array<mixed> $handler     fonction `(Request): Response`, ou [classe, méthode]
     * @param list<string>          $middlewares middlewares hérités des groupes
     */
    public function __construct(
        public readonly string $method,
        public readonly string $pattern,
        \Closure|array $handler,
        array $middlewares = [],
    ) {
        $this->handler = self::checkHandler($handler);
        [$this->regex, $this->parameters] = self::compile($pattern);
        $this->middleware(...$middlewares);
    }

    /** Ajoute des middlewares après ceux des groupes ; un middleware déjà présent n'est pas doublé. */
    public function middleware(string ...$classes): self
    {
        foreach ($classes as $class) {
            if ($class === '') {
                throw new \InvalidArgumentException(sprintf('Route %s : nom de middleware vide.', $this->describe()));
            }
            if (!in_array($class, $this->middlewares, true)) {
                $this->middlewares[] = $class;
            }
        }

        return $this;
    }

    /** Limite propre à cette route, en requêtes par minute (lue par le middleware de débit). */
    public function rateLimit(int $perMinute): self
    {
        if ($perMinute < 1) {
            throw new \InvalidArgumentException(sprintf('Route %s : la limite de débit doit être positive, %d reçu.', $this->describe(), $perMinute));
        }
        $this->rateLimitPerMinute = $perMinute;

        return $this;
    }

    /** @return list<string> */
    public function middlewares(): array
    {
        return $this->middlewares;
    }

    /** @return positive-int|null */
    public function rateLimitPerMinute(): ?int
    {
        return $this->rateLimitPerMinute;
    }

    /** @return \Closure|array{0: class-string, 1: string} */
    public function handler(): \Closure|array
    {
        return $this->handler;
    }

    /** @return array<string, ParameterType> nom du paramètre => type, dans l'ordre du chemin */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /** Contrôleur lisible pour la liste des routes : « Classe::méthode » ou « Closure ». */
    public function describeHandler(): string
    {
        return $this->handler instanceof \Closure ? 'Closure' : $this->handler[0] . '::' . $this->handler[1];
    }

    /** « GET /api/items/{itemId:int} » : pour les messages d'erreur et la liste des routes. */
    public function describe(): string
    {
        return $this->method . ' ' . $this->pattern;
    }

    /**
     * Paramètres convertis si le chemin correspond, sinon null.
     *
     * @return array<string, int|string>|null
     */
    public function matchPath(string $path): ?array
    {
        if (preg_match($this->regex, $path, $groups) !== 1) {
            return null;
        }

        $params = [];
        foreach ($this->parameters as $name => $type) {
            $value = $type->cast($groups[$name]);
            if ($value === null) {
                return null;
            }
            $params[$name] = $value;
        }

        return $params;
    }

    /**
     * @param \Closure|array<mixed> $handler
     *
     * @return \Closure|array{0: class-string, 1: string}
     */
    private static function checkHandler(\Closure|array $handler): \Closure|array
    {
        if ($handler instanceof \Closure) {
            return $handler;
        }
        if (
            !array_is_list($handler) || count($handler) !== 2
            || !is_string($handler[0]) || $handler[0] === ''
            || !is_string($handler[1]) || $handler[1] === ''
        ) {
            throw new \InvalidArgumentException('Contrôleur attendu : une fonction, ou [Classe::class, \'méthode\'].');
        }

        /** @var array{0: class-string, 1: string} $handler */
        return $handler;
    }

    /**
     * Traduit `/items/{itemId:int}` en `#^/items/(?P<itemId>0|[1-9]…)$#`.
     *
     * @return array{0: string, 1: array<string, ParameterType>}
     */
    private static function compile(string $pattern): array
    {
        if ($pattern === '' || $pattern[0] !== '/') {
            throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : il doit commencer par « / ».', $pattern));
        }
        if ($pattern !== '/' && str_ends_with($pattern, '/')) {
            throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : pas de « / » final (une seule écriture par adresse).', $pattern));
        }
        if (str_contains($pattern, '//')) {
            throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : « // » interdit.', $pattern));
        }

        $parts = preg_split('/(\{[^{}]*\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            throw new \LogicException(sprintf('Chemin de route « %s » illisible.', $pattern));
        }

        $regex = '';
        $parameters = [];
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                if (preg_match(self::LITERAL, $part) !== 1) {
                    throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : caractère interdit ou accolade isolée dans « %s ».', $pattern, $part));
                }
                $regex .= preg_quote($part, '#');
                continue;
            }

            if (preg_match('#^\{(' . self::PARAMETER_NAME . '):([^}]*)\}$#', $part, $m) !== 1) {
                throw new \InvalidArgumentException(sprintf(
                    'Chemin de route « %s » : paramètre « %s » mal écrit ; forme attendue {nom:type}, types : %s.',
                    $pattern,
                    $part,
                    self::typeList(),
                ));
            }
            [, $name, $typeName] = $m;
            $type = ParameterType::tryFrom($typeName);
            if ($type === null) {
                throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : type « %s » inconnu ; types : %s.', $pattern, $typeName, self::typeList()));
            }
            if (isset($parameters[$name])) {
                throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : paramètre « %s » en double.', $pattern, $name));
            }
            $parameters[$name] = $type;
            $regex .= '(?P<' . $name . '>' . $type->regex() . ')';
        }

        return ['#^' . $regex . '$#D', $parameters];
    }

    private static function typeList(): string
    {
        return implode(', ', array_map(static fn (ParameterType $type): string => $type->value, ParameterType::cases()));
    }
}
