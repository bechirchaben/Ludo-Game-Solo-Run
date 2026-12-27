<?php

declare(strict_types=1);

namespace Nyx\Console;

use Nyx\Routing\Router;

/** `routes:list` : la table des routes, dans l'ordre où le routeur les essaie. */
final class RoutesListCommand implements CommandInterface
{
    public function __construct(private readonly Router $router)
    {
    }

    public function name(): string
    {
        return 'routes:list';
    }

    public function description(): string
    {
        return 'Liste les routes : méthode, chemin, contrôleur, middlewares et limite de débit.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $routes = $this->router->routes();
        if ($routes === []) {
            $output->writeln('Aucune route déclarée.');

            return 0;
        }
        $rows = [];
        foreach ($routes as $route) {
            $limit = $route->rateLimitPerMinute();
            $rows[] = [
                $route->method,
                $route->pattern,
                $route->describeHandler(),
                implode(', ', array_map(self::shortName(...), $route->middlewares())) ?: '—',
                $limit === null ? '—' : $limit . '/min',
            ];
        }
        $output->table(['Méthode', 'Chemin', 'Contrôleur', 'Middlewares', 'Débit'], $rows);
        $output->writeln();
        $output->writeln(sprintf('%d route(s).', count($routes)));

        return 0;
    }

    private static function shortName(string $class): string
    {
        $position = strrpos($class, '\\');

        return $position === false ? $class : substr($class, $position + 1);
    }
}
