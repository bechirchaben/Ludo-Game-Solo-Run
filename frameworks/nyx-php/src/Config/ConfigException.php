<?php

declare(strict_types=1);

namespace Nyx\Config;

/** Configuration absente ou mal formée : l'application ne doit pas démarrer à moitié. */
final class ConfigException extends \RuntimeException
{
}
