<?php

declare(strict_types=1);

namespace Nyx\Event;

/**
 * Répartiteur d'événements (idée de PSR-14) : remet un événement à ses écouteurs et le
 * renvoie, éventuellement complété par eux.
 */
interface EventDispatcherInterface
{
    /**
     * @template T of object
     * @param T $event
     * @return T
     */
    public function dispatch(object $event): object;
}
