<?php

declare(strict_types=1);

namespace Nyx\Testing;

/**
 * Levée par `TestCase::markSkipped()` : le test ne peut pas s'exécuter ici (service absent).
 * Hérite d'Error, comme AssertionFailedError, pour ne pas être avalée par un `catch (\Exception)`.
 */
final class SkippedTest extends \Error
{
}
