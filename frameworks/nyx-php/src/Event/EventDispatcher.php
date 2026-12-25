<?php

declare(strict_types=1);

namespace Nyx\Event;

/**
 * Répartiteur d'événements, avec écouteurs prioritaires.
 *
 * - Un écouteur s'inscrit pour une classe ou une interface : il reçoit aussi les événements
 *   des classes filles et des classes qui implémentent l'interface (`instanceof`).
 * - Ordre d'appel : priorité la plus haute d'abord ; à priorité égale, ordre d'inscription.
 *   Il est calculé sur l'ensemble des écouteurs concernés, quel que soit le type écouté.
 * - Un écouteur est une fonction (`Closure`) ou un nom de classe invocable (`__invoke`).
 *   La classe n'est créée qu'au premier envoi qui la concerne, par la fonction de résolution
 *   (le conteneur dans l'application) : inscrire un écouteur ne coûte rien.
 * - Un événement `StoppableEventInterface` arrêté n'est plus remis aux écouteurs suivants.
 * - L'exception d'un écouteur remonte telle quelle (PSR-14) : à l'appelant de décider.
 *   Un écouteur lent (webhook) confie son travail à DeferredTaskQueue.
 *
 * @pattern Observer
 */
final class EventDispatcher implements EventDispatcherInterface
{
    /** @var list<array{type: class-string, listener: \Closure|class-string, priority: int, order: int}> */
    private array $listeners = [];

    /** @var \Closure(class-string): object */
    private readonly \Closure $resolve;

    /** @param (\Closure(class-string): object)|null $resolve fabrique des écouteurs donnés par nom de classe */
    public function __construct(?\Closure $resolve = null)
    {
        $this->resolve = $resolve ?? static fn (string $class): object => new $class();
    }

    /**
     * @param class-string          $eventType classe ou interface écoutée
     * @param \Closure|class-string $listener  fonction, ou classe invocable créée à l'envoi
     */
    public function listen(string $eventType, \Closure|string $listener, int $priority = 0): void
    {
        if (!class_exists($eventType) && !interface_exists($eventType)) {
            throw new \InvalidArgumentException(sprintf('Type d\'événement inconnu : « %s ».', $eventType));
        }
        if (is_string($listener)) {
            if (!class_exists($listener)) {
                throw new \InvalidArgumentException(sprintf('Écouteur inconnu : « %s ».', $listener));
            }
            if (!method_exists($listener, '__invoke')) {
                throw new \InvalidArgumentException(sprintf('L\'écouteur %s doit définir __invoke(object $event).', $listener));
            }
        }

        $this->listeners[] = [
            'type' => $eventType,
            'listener' => $listener,
            'priority' => $priority,
            'order' => count($this->listeners),
        ];
    }

    public function dispatch(object $event): object
    {
        $concerned = array_values(array_filter(
            $this->listeners,
            static fn (array $entry): bool => $event instanceof $entry['type'],
        ));
        usort($concerned, static fn (array $a, array $b): int => [$b['priority'], $a['order']] <=> [$a['priority'], $b['order']]);

        foreach ($concerned as $entry) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                break;
            }
            $this->callable($entry['listener'])($event);
        }

        return $event;
    }

    /** @param \Closure|class-string $listener */
    private function callable(\Closure|string $listener): callable
    {
        if ($listener instanceof \Closure) {
            return $listener;
        }

        $object = ($this->resolve)($listener);
        if (!is_callable($object)) {
            throw new \LogicException(sprintf('L\'écouteur %s a été résolu en %s, qui n\'est pas invocable.', $listener, get_debug_type($object)));
        }

        return $object;
    }
}
