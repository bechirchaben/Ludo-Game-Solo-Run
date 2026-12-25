<?php

declare(strict_types=1);

namespace Nyx\Container;

/**
 * A dépend de B, qui dépend de… A. Sans détection, PHP tournerait jusqu'à épuiser la pile ;
 * ici l'erreur arrive tout de suite, avec la chaîne complète.
 */
final class CircularDependencyException extends ContainerException
{
    /** @param list<string> $chain identifiants dans l'ordre de résolution, le premier répété à la fin */
    public function __construct(public readonly array $chain)
    {
        parent::__construct('Dépendance circulaire : ' . implode(' → ', $chain) . '. Casser le cycle (une dépendance de moins, ou une fabrique).');
    }
}
