<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Conversion entre une ligne SQL et un objet typé.
 *
 * @pattern Strategy
 */
interface HydratorInterface
{
    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $row
     *
     * @return T
     *
     * @throws HydrationException
     */
    public function hydrate(string $class, array $row): object;

    /**
     * Chemin inverse : les colonnes d'un objet, prêtes pour insert() ou update().
     *
     * @return array<string, mixed>
     *
     * @throws HydrationException
     */
    public function extract(object $entity): array;
}
