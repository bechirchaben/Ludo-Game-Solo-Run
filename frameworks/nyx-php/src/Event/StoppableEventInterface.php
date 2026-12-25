<?php

declare(strict_types=1);

namespace Nyx\Event;

/**
 * Événement dont un écouteur peut arrêter la propagation (idée de PSR-14) : les écouteurs
 * suivants ne le reçoivent pas.
 */
interface StoppableEventInterface
{
    public function isPropagationStopped(): bool;
}
