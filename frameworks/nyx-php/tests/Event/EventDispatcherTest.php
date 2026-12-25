<?php

declare(strict_types=1);

namespace Nyx\Tests\Event;

use Nyx\Event\EventDispatcher;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\Middleware\AuditableEvent;
use Nyx\Tests\Fixtures\Middleware\InvokableListener;
use Nyx\Tests\Fixtures\Middleware\ItemFlagged;
use Nyx\Tests\Fixtures\Middleware\ItemPublished;
use Nyx\Tests\Fixtures\Middleware\ItemSaved;
use Nyx\Tests\Fixtures\Middleware\NotAListener;
use Nyx\Tests\Fixtures\Middleware\Trace;

require_once dirname(__DIR__) . '/Fixtures/middleware-classes.php';

/**
 * PHP-MW-04 : répartiteur d'événements (Observer), écouteurs prioritaires.
 */
final class EventDispatcherTest extends TestCase
{
    private Trace $trace;

    public function setUp(): void
    {
        $this->trace = new Trace();
    }

    /**
     * @case PHP-MW-04
     * Critère du ticket : la priorité la plus haute passe en premier ; à priorité égale,
     * l'ordre d'inscription. dispatch() renvoie l'événement reçu.
     */
    public function testListenersRunByPriorityThenRegistrationOrder(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->listen(ItemSaved::class, $this->note('défaut-1'));
        $dispatcher->listen(ItemSaved::class, $this->note('basse'), -10);
        $dispatcher->listen(ItemSaved::class, $this->note('haute'), 100);
        $dispatcher->listen(ItemSaved::class, $this->note('défaut-2'));
        $dispatcher->listen(ItemSaved::class, $this->note('moyenne'), 10);

        $event = new ItemSaved(5);
        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['haute', 'moyenne', 'défaut-1', 'défaut-2', 'basse'], $this->trace->entries);
    }

    /**
     * @case PHP-MW-04
     * Un écouteur reçoit aussi les événements des classes filles et des classes qui
     * implémentent l'interface écoutée ; l'ordre global reste celui des priorités. Un
     * événement sans écouteur est renvoyé tel quel.
     */
    public function testListenersMatchParentClassesAndInterfaces(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->listen(ItemPublished::class, $this->note('publié'));
        $dispatcher->listen(AuditableEvent::class, $this->note('audit'), 50);
        $dispatcher->listen(ItemSaved::class, $this->note('enregistré'), 5);

        $dispatcher->dispatch(new ItemPublished(1));
        $this->assertSame(['audit', 'enregistré', 'publié'], $this->trace->entries);

        $this->trace->entries = [];
        $dispatcher->dispatch(new ItemSaved(2));
        $this->assertSame(['audit', 'enregistré'], $this->trace->entries);

        $flagged = new ItemFlagged();
        $this->assertSame($flagged, $dispatcher->dispatch($flagged));
    }

    /**
     * @case PHP-MW-04
     * Un écouteur prioritaire peut arrêter la propagation (PSR-14) ; un événement déjà
     * arrêté n'est remis à personne.
     */
    public function testAPriorityListenerCanStopPropagation(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->listen(ItemFlagged::class, $this->note('après'));
        $dispatcher->listen(ItemFlagged::class, function (ItemFlagged $event): void {
            $this->trace->add('modération');
            $event->stopped = true;
        }, 10);

        $dispatcher->dispatch(new ItemFlagged());
        $this->assertSame(['modération'], $this->trace->entries);

        $stopped = new ItemFlagged();
        $stopped->stopped = true;
        $dispatcher->dispatch($stopped);
        $this->assertSame(['modération'], $this->trace->entries);
    }

    /**
     * @case PHP-MW-04
     * Un écouteur peut être un nom de classe : elle est créée au moment de l'envoi, par la
     * fonction de résolution (le conteneur dans l'application), et seulement si un
     * événement la concerne. L'exception d'un écouteur remonte telle quelle et arrête l'envoi.
     */
    public function testClassListenersAreResolvedLazilyAndExceptionsPropagate(): void
    {
        $resolved = [];
        $dispatcher = new EventDispatcher(function (string $class) use (&$resolved): object {
            $resolved[] = $class;

            return new $class($this->trace);
        });
        $dispatcher->listen(ItemSaved::class, InvokableListener::class);
        $dispatcher->listen(ItemFlagged::class, InvokableListener::class);
        $this->assertSame([], $resolved);

        $dispatcher->dispatch(new ItemSaved(3));
        $this->assertSame([InvokableListener::class], $resolved);
        $this->assertSame(['classe:' . ItemSaved::class], $this->trace->entries);

        $failing = new EventDispatcher();
        $failing->listen(ItemSaved::class, function (): void {
            throw new \DomainException('échec de l\'écouteur');
        }, 1);
        $failing->listen(ItemSaved::class, $this->note('jamais'));
        $error = $this->assertThrows(\DomainException::class, fn () => $failing->dispatch(new ItemSaved(4)));
        $this->assertSame('échec de l\'écouteur', $error->getMessage());
        $this->assertSame(['classe:' . ItemSaved::class], $this->trace->entries);
    }

    /**
     * @case PHP-MW-04
     * Erreurs de câblage refusées à l'inscription : type d'événement inconnu, classe
     * d'écouteur inconnue ou sans __invoke ; et à l'envoi : objet résolu qui n'est pas
     * appelable.
     */
    public function testWiringMistakesAreRefused(): void
    {
        $dispatcher = new EventDispatcher();
        $this->assertThrows(\InvalidArgumentException::class, fn () => $dispatcher->listen('Nyx\\Tests\\Fixtures\\Middleware\\Unknown', $this->note('x')));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $dispatcher->listen(ItemSaved::class, 'Nyx\\Tests\\Fixtures\\Middleware\\UnknownListener'));
        $error = $this->assertThrows(\InvalidArgumentException::class, fn () => $dispatcher->listen(ItemSaved::class, NotAListener::class));
        $this->assertStringContainsString('__invoke', $error->getMessage());

        $lying = new EventDispatcher(fn (string $class): object => new NotAListener());
        $lying->listen(ItemSaved::class, InvokableListener::class);
        $this->assertThrows(\LogicException::class, fn () => $lying->dispatch(new ItemSaved(6)));
    }

    private function note(string $label): \Closure
    {
        return function () use ($label): void {
            $this->trace->add($label);
        };
    }
}
