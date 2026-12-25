<?php

declare(strict_types=1);

namespace Nyx\Container;

/**
 * Erreur de câblage : le code ou la configuration du conteneur est faux, pas la requête.
 * Elle hérite de LogicException et donne donc un 500 générique, journalisé.
 */
class ContainerException extends \LogicException
{
}
