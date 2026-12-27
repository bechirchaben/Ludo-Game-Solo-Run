<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Ligne SQL ↔ objet typé, en passant par le **constructeur** de la classe.
 *
 * - Chaque paramètre du constructeur lit la colonne de même nom en `snake_case`
 *   (`$publishedAt` ← `published_at`). Les colonnes en plus sont ignorées (jointures).
 * - Colonne absente : valeur par défaut du paramètre, sinon erreur.
 * - Conversions, pour accepter ce que renvoient PostgreSQL et SQLite :
 *   - `int` : entier, ou texte d'entier ;
 *   - `float` : nombre, ou texte numérique (`numeric` de PostgreSQL) ;
 *   - `string` : texte seulement ;
 *   - `bool` : booléen, 0/1, ou « t », « f », « true », « false », « 1 », « 0 » ;
 *   - `array` : tableau, ou texte JSON (`jsonb`) d'un tableau ou d'un objet ;
 *   - `DateTimeImmutable` (ou `DateTimeInterface`) : texte de date (`timestamptz`) ;
 *   - énumération adossée (`BackedEnum`) : sa valeur ;
 *   - `mixed` : valeur brute.
 * - Tout autre type (union, objet quelconque) est refusé : l'erreur se voit au premier essai.
 *
 * Les constructeurs analysés sont gardés en mémoire pendant la requête (une instance
 * partagée par le conteneur).
 *
 * @pattern Strategy
 */
final class ReflectionHydrator implements HydratorInterface
{
    /** @var array<class-string, list<\ReflectionParameter>> */
    private array $parameters = [];

    public function hydrate(string $class, array $row): object
    {
        $arguments = [];
        foreach ($this->parametersOf($class) as $parameter) {
            $column = self::column($parameter->getName());
            if (!array_key_exists($column, $row)) {
                if ($parameter->isDefaultValueAvailable()) {
                    continue;
                }
                throw new HydrationException(sprintf('%s : colonne « %s » absente pour le paramètre $%s.', $class, $column, $parameter->getName()));
            }
            $arguments[$parameter->getName()] = $this->convert($class, $parameter, $column, $row[$column]);
        }

        return new $class(...$arguments);
    }

    public function extract(object $entity): array
    {
        $class = $entity::class;
        $reflection = new \ReflectionObject($entity);
        $columns = [];
        foreach ($this->parametersOf($class) as $parameter) {
            $name = $parameter->getName();
            if (!$reflection->hasProperty($name)) {
                throw new HydrationException(sprintf('%s : aucune propriété $%s pour le paramètre de même nom du constructeur.', $class, $name));
            }
            $columns[self::column($name)] = $reflection->getProperty($name)->getValue($entity);
        }

        return $columns;
    }

    /**
     * @param class-string|string $class
     *
     * @return list<\ReflectionParameter>
     */
    private function parametersOf(string $class): array
    {
        if (isset($this->parameters[$class])) {
            return $this->parameters[$class];
        }
        if (!class_exists($class)) {
            throw new HydrationException(sprintf('Classe d\'entité inconnue : %s.', $class));
        }
        $constructor = (new \ReflectionClass($class))->getConstructor();
        if ($constructor === null || !$constructor->isPublic()) {
            throw new HydrationException(sprintf('%s : un constructeur public est nécessaire pour l\'hydratation.', $class));
        }

        return $this->parameters[$class] = $constructor->getParameters();
    }

    private function convert(string $class, \ReflectionParameter $parameter, string $column, mixed $value): mixed
    {
        $type = $parameter->getType();
        $fail = static fn (string $reason): HydrationException => new HydrationException(
            sprintf('%s : paramètre $%s (colonne « %s ») : %s.', $class, $parameter->getName(), $column, $reason),
        );

        if (!$type instanceof \ReflectionNamedType) {
            throw $fail('type non pris en charge (union ou intersection)');
        }
        $name = $type->getName();
        if ($name === 'mixed') {
            return $value;
        }
        if ($value === null) {
            return $type->allowsNull() ? null : throw $fail('null reçu pour un type non nullable');
        }

        $converted = match (true) {
            $name === 'int' => self::toInt($value),
            $name === 'float' => is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)) ? (float) $value : null,
            $name === 'string' => is_string($value) ? $value : null,
            $name === 'bool' => self::toBool($value),
            $name === 'array' => self::toArray($value),
            $name === \DateTimeImmutable::class, $name === \DateTimeInterface::class => self::toDate($value),
            is_subclass_of($name, \BackedEnum::class) => self::toEnum($name, $value),
            default => throw $fail(sprintf('type %s non pris en charge', $name)),
        };

        return $converted ?? throw $fail(sprintf('valeur de type %s incompatible avec %s', get_debug_type($value), $name));
    }

    private static function toInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^-?(0|[1-9][0-9]*)$/', $value) === 1) {
            $int = filter_var($value, FILTER_VALIDATE_INT);

            return is_int($int) ? $int : null;
        }

        return null;
    }

    private static function toBool(mixed $value): ?bool
    {
        return match (true) {
            is_bool($value) => $value,
            $value === 1, $value === '1', $value === 't', $value === 'true' => true,
            $value === 0, $value === '0', $value === 'f', $value === 'false' => false,
            default => null,
        };
    }

    /** @return array<array-key, mixed>|null */
    private static function toArray(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value)) {
            return null;
        }
        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private static function toDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }

    /** @param class-string<\BackedEnum> $enum */
    private static function toEnum(string $enum, mixed $value): ?\BackedEnum
    {
        $backing = (new \ReflectionEnum($enum))->getBackingType()?->getName();
        if ($backing === 'int') {
            $value = self::toInt($value);

            return $value === null ? null : $enum::tryFrom($value);
        }

        return is_string($value) ? $enum::tryFrom($value) : null;
    }

    /** `publishedAt` → `published_at`. */
    private static function column(string $parameter): string
    {
        return strtolower((string) preg_replace('/[A-Z]/', '_$0', $parameter));
    }
}
