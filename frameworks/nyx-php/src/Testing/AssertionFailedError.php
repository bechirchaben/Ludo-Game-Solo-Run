<?php

declare(strict_types=1);

namespace Nyx\Testing;

/**
 * Assertion fausse. Hérite d'Error (et non d'Exception) pour qu'un `catch (\Exception)`
 * du code testé ne l'avale pas par mégarde.
 */
final class AssertionFailedError extends \Error
{
}
