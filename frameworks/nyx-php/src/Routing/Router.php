<?php

declare(strict_types=1);

namespace Nyx\Routing;

/**
 * Table des routes de l'application, et recherche de la route d'une requête.
 *
 * Déclaration : `get`, `post`, `put`, `patch`, `delete`, et `group` pour partager un
 * préfixe et des middlewares (les groupes s'imbriquent).
 *
 * Recherche : `match()` parcourt les routes **dans l'ordre de déclaration** et renvoie la
 * première qui convient. Sinon :
 * - si le chemin existe pour d'autres méthodes : 405, avec ces méthodes dans `Allow` ;
 * - sinon : 404.
 *
 * Une centaine de routes au plus : un parcours linéaire coûte moins d'une milliseconde,
 * sans cache ni arbre de préfixes (nyx-php.md § 7).
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string, true> « MÉTHODE chemin » déjà déclarés */
    private array $declared = [];

    /** Préfixe du groupe en cours de déclaration ('' hors groupe). */
    private string $prefix = '';

    /** @var list<string> middlewares des groupes en cours, du plus large au plus proche */
    private array $groupMiddlewares = [];

    /** @param \Closure|array<mixed> $handler */
    public function get(string $path, \Closure|array $handler): Route
    {
        return $this->add('GET', $path, $handler);
    }

    /** @param \Closure|array<mixed> $handler */
    public function post(string $path, \Closure|array $handler): Route
    {
        return $this->add('POST', $path, $handler);
    }

    /** @param \Closure|array<mixed> $handler */
    public function put(string $path, \Closure|array $handler): Route
    {
        return $this->add('PUT', $path, $handler);
    }

    /** @param \Closure|array<mixed> $handler */
    public function patch(string $path, \Closure|array $handler): Route
    {
        return $this->add('PATCH', $path, $handler);
    }

    /** @param \Closure|array<mixed> $handler */
    public function delete(string $path, \Closure|array $handler): Route
    {
        return $this->add('DELETE', $path, $handler);
    }

    /**
     * Déclare des routes qui partagent un préfixe et des middlewares.
     *
     * Le préfixe et les middlewares précédents sont rétablis à la sortie, même si `$routes`
     * lève une exception : une erreur dans un groupe ne contamine pas les routes suivantes.
     *
     * @param string                $prefix      '' (middlewares seuls), '/' ou '/segment…'
     * @param list<string>          $middlewares
     * @param callable(self): mixed $routes
     */
    public function group(string $prefix, array $middlewares, callable $routes): void
    {
        if ($prefix !== '' && $prefix[0] !== '/') {
            throw new \InvalidArgumentException(sprintf('Préfixe de groupe « %s » : il doit commencer par « / ».', $prefix));
        }
        foreach ($middlewares as $middleware) {
            if (!is_string($middleware) || $middleware === '') {
                throw new \InvalidArgumentException(sprintf('Groupe « %s » : nom de middleware vide ou invalide.', $prefix));
            }
        }

        $previousPrefix = $this->prefix;
        $previousMiddlewares = $this->groupMiddlewares;
        $this->prefix = $this->join($previousPrefix, $prefix);
        $this->groupMiddlewares = [...$previousMiddlewares, ...$middlewares];

        try {
            $routes($this);
        } finally {
            $this->prefix = $previousPrefix;
            $this->groupMiddlewares = $previousMiddlewares;
        }
    }

    /**
     * Route qui correspond à la requête, avec ses paramètres convertis.
     *
     * @throws RouteNotFoundException    chemin inconnu (404)
     * @throws MethodNotAllowedException chemin connu, méthode non prévue (405 + Allow)
     */
    public function match(string $method, string $path): RouteMatch
    {
        $method = strtoupper($method);
        $allowed = [];

        foreach ($this->routes as $route) {
            $params = $route->matchPath($path);
            if ($params === null) {
                continue;
            }
            if ($route->method === $method) {
                return new RouteMatch($route, $params);
            }
            $allowed[$route->method] = true;
        }

        if ($allowed !== []) {
            throw new MethodNotAllowedException(array_keys($allowed));
        }

        throw new RouteNotFoundException();
    }

    /**
     * Toutes les routes, dans l'ordre de déclaration (commande `routes:list`).
     *
     * @return list<Route>
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /** @param \Closure|array<mixed> $handler */
    private function add(string $method, string $path, \Closure|array $handler): Route
    {
        if ($path === '' || $path[0] !== '/') {
            throw new \InvalidArgumentException(sprintf('Chemin de route « %s » : il doit commencer par « / ».', $path));
        }

        $route = new Route($method, $this->join($this->prefix, $path), $handler, $this->groupMiddlewares);

        $key = $route->describe();
        if (isset($this->declared[$key])) {
            throw new \LogicException(sprintf('Route déjà déclarée : %s.', $key));
        }
        $this->declared[$key] = true;
        $this->routes[] = $route;

        return $route;
    }

    /** '/api' + '/items' = '/api/items' ; '/api' + '/' = '/api' ; '' ou '/' + '/x' = '/x'. */
    private function join(string $prefix, string $path): string
    {
        $prefix = rtrim($prefix, '/');
        if ($path === '/' || $path === '') {
            return $prefix === '' ? '/' : $prefix;
        }

        return $prefix . $path;
    }
}
