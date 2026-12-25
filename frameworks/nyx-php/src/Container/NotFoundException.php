<?php

declare(strict_types=1);

namespace Nyx\Container;

/** L'identifiant demandé n'est ni déclaré ni le nom d'une classe ou d'une interface existante. */
final class NotFoundException extends ContainerException
{
}
