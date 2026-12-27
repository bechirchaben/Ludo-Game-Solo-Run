<?php

declare(strict_types=1);

namespace Nyx\Container;

/**
 * Conteneur d'injection, sur l'idée de PSR-11 (sans l'importer).
 *
 * Différence assumée : get() renvoie toujours un objet. Les valeurs scalaires (clé d'API,
 * durée) se lisent dans Config ; elles ne sont pas rangées dans le conteneur.
 */
interface ContainerInterface
{
    /**
     * Le type rendu est vérifié (checkType) : get(Foo::class) renvoie toujours un Foo.
     *
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : object)
     *
     * @throws NotFoundException  identifiant inconnu
     * @throws ContainerException objet impossible à construire (cycle, paramètre non résolu…)
     */
    public function get(string $id): object;

    /** Vrai si get() sait fournir cet identifiant (sans garantir que sa construction réussira). */
    public function has(string $id): bool;
}
