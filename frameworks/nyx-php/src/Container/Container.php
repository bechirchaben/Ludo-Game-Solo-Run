<?php

declare(strict_types=1);

namespace Nyx\Container;

/**
 * Conteneur d'injection avec autowiring par Reflection.
 *
 * Quatre façons de déclarer un identifiant (souvent une interface ou une classe) :
 * - `bind(A, B)` : A est fourni par B, un objet neuf à chaque get() ;
 * - `singleton(A, B|fabrique|null)` : un seul objet, créé au premier get(), puis partagé ;
 * - `factory(A, fabrique)` : la fabrique est appelée à chaque get() ;
 * - `instance(A, objet)` : un objet déjà construit, partagé.
 *
 * Tout le reste est **construit automatiquement** : le constructeur est lu par
 * ReflectionClass, et chaque paramètre est résolu par son type, récursivement. Une classe
 * non déclarée donne un objet neuf à chaque get() : seul ce qui est déclaré partagé l'est.
 *
 * Une nouvelle déclaration remplace la précédente (et l'objet déjà partagé).
 *
 * @pattern Dependency Injection (autowiring) ; Singleton géré par le conteneur ; Factory
 */
final class Container implements ContainerInterface
{
    /** @var array<string, array{target: string|\Closure, shared: bool}> */
    private array $definitions = [];

    /** @var array<string, object> objets partagés déjà construits */
    private array $instances = [];

    /** @var list<string> identifiants en cours de résolution, pour détecter les cycles */
    private array $resolving = [];

    public function __construct()
    {
        $this->instances[ContainerInterface::class] = $this;
        $this->instances[self::class] = $this;
    }

    /** @param string $concrete classe (ou interface déclarée ailleurs) qui fournit $abstract */
    public function bind(string $abstract, string $concrete): void
    {
        $this->define($abstract, $this->checkConcrete($abstract, $concrete), false);
    }

    /** @param \Closure(ContainerInterface): object|string|null $concrete null : $abstract construit lui-même */
    public function singleton(string $abstract, \Closure|string|null $concrete = null): void
    {
        $target = $concrete instanceof \Closure ? $concrete : $this->checkConcrete($abstract, $concrete ?? $abstract);
        $this->define($abstract, $target, true);
    }

    /** @param \Closure(ContainerInterface): object $factory */
    public function factory(string $abstract, \Closure $factory): void
    {
        $this->define($abstract, $factory, false);
    }

    public function instance(string $abstract, object $instance): void
    {
        $this->checkType($abstract, $instance);
        unset($this->definitions[$abstract]);
        $this->instances[$abstract] = $instance;
    }

    public function has(string $id): bool
    {
        if (isset($this->instances[$id]) || isset($this->definitions[$id])) {
            return true;
        }

        return class_exists($id) && (new \ReflectionClass($id))->isInstantiable();
    }

    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : object)
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }
        if (in_array($id, $this->resolving, true)) {
            throw new CircularDependencyException([...array_slice($this->resolving, (int) array_search($id, $this->resolving, true)), $id]);
        }

        $definition = $this->definitions[$id] ?? null;
        if ($definition === null && !class_exists($id) && !interface_exists($id)) {
            throw new NotFoundException(sprintf('« %s » : ni déclaré dans le conteneur, ni le nom d\'une classe existante%s.', $id, $this->path()));
        }

        $this->resolving[] = $id;
        try {
            $object = match (true) {
                $definition === null => $this->build($id),
                $definition['target'] instanceof \Closure => ($definition['target'])($this),
                $definition['target'] === $id => $this->build($id),
                default => $this->get($definition['target']),
            };
            $this->checkType($id, $object);
        } finally {
            array_pop($this->resolving);
        }

        if ($definition !== null && $definition['shared']) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    /** Autowiring : crée la classe en résolvant chaque paramètre de son constructeur. */
    private function build(string $class): object
    {
        if (!class_exists($class) && !interface_exists($class)) {
            throw new NotFoundException(sprintf('« %s » : ni déclaré dans le conteneur, ni le nom d\'une classe existante%s.', $class, $this->path()));
        }
        $reflection = new \ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            if ($reflection->isInterface() || $reflection->isAbstract()) {
                throw new ContainerException(sprintf(
                    '%s est %s : la lier à une implémentation avec bind() ou singleton()%s.',
                    $class,
                    $reflection->isInterface() ? 'une interface' : 'une classe abstraite',
                    $this->path(),
                ));
            }
            throw new ContainerException(sprintf('%s n\'a pas de constructeur public : déclarer une fabrique avec factory()%s.', $class, $this->path()));
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->isVariadic()) {
                break;
            }
            $arguments[] = $this->resolveParameter($parameter, $class);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    /**
     * Ordre : un type classe ou interface que le conteneur sait fournir ; sinon la valeur par
     * défaut ; sinon une erreur qui dit quoi faire. Jamais de null implicite.
     */
    private function resolveParameter(\ReflectionParameter $parameter, string $class): mixed
    {
        $type = $parameter->getType();
        if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
            $dependency = $type->getName();
            if ($this->has($dependency)) {
                return $this->get($dependency);
            }
            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }
            $hint = interface_exists($dependency) || (class_exists($dependency) && (new \ReflectionClass($dependency))->isAbstract())
                ? sprintf('%s n\'est liée à aucune implémentation : bind() ou singleton()', $dependency)
                : sprintf('%s est introuvable ou ne peut pas être construite', $dependency);

            throw new ContainerException(sprintf('Paramètre $%s de %s::__construct() : %s%s.', $parameter->getName(), $class, $hint, $this->path()));
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new ContainerException(sprintf(
            'Paramètre $%s (%s) de %s::__construct() : ni classe à construire, ni valeur par défaut. Déclarer %s avec factory()%s.',
            $parameter->getName(),
            $type === null ? 'sans type' : (string) $type,
            $class,
            $class,
            $this->path(),
        ));
    }

    private function define(string $abstract, string|\Closure $target, bool $shared): void
    {
        if ($abstract === '') {
            throw new ContainerException('Identifiant vide.');
        }
        unset($this->instances[$abstract]);
        $this->definitions[$abstract] = ['target' => $target, 'shared' => $shared];
    }

    private function checkConcrete(string $abstract, string $concrete): string
    {
        if (!class_exists($concrete) && !interface_exists($concrete)) {
            throw new ContainerException(sprintf('%s ne peut pas être fourni par %s : classe introuvable.', $abstract, $concrete));
        }
        if ((class_exists($abstract) || interface_exists($abstract)) && !is_a($concrete, $abstract, true)) {
            throw new ContainerException(sprintf('%s ne peut pas être fourni par %s : ce n\'est pas un sous-type.', $abstract, $concrete));
        }

        return $concrete;
    }

    /** Un objet rendu pour une classe ou une interface doit en être une instance. */
    private function checkType(string $id, mixed $object): void
    {
        if (!is_object($object)) {
            throw new ContainerException(sprintf('La fabrique de %s doit rendre un objet, %s reçu.', $id, get_debug_type($object)));
        }
        if ((class_exists($id) || interface_exists($id)) && !$object instanceof $id) {
            throw new ContainerException(sprintf('%s attendu, la fabrique a rendu %s.', $id, $object::class));
        }
    }

    /** « (chemin : A → B) » quand l'erreur survient en profondeur. */
    private function path(): string
    {
        return count($this->resolving) > 1 ? ' (chemin : ' . implode(' → ', $this->resolving) . ')' : '';
    }
}
