<?php

declare(strict_types=1);

namespace Nyx\Tests\Container;

use Nyx\Container\CircularDependencyException;
use Nyx\Container\Container;
use Nyx\Container\ContainerException;
use Nyx\Container\ContainerInterface;
use Nyx\Container\NotFoundException;
use Nyx\Http\Request;
use Nyx\Routing\ControllerInvoker;
use Nyx\Routing\Router;
use Nyx\Routing\RoutingHandler;
use Nyx\Support\ClockInterface;
use Nyx\Support\FrozenClock;
use Nyx\Support\SystemClock;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\Container\AbstractNotifier;
use Nyx\Tests\Fixtures\Container\CycleA;
use Nyx\Tests\Fixtures\Container\CycleB;
use Nyx\Tests\Fixtures\Container\CycleC;
use Nyx\Tests\Fixtures\Container\LoopImplementation;
use Nyx\Tests\Fixtures\Container\LoopInterface;
use Nyx\Tests\Fixtures\Container\MailNotifier;
use Nyx\Tests\Fixtures\Container\NeedsNotifier;
use Nyx\Tests\Fixtures\Container\NeedsScalar;
use Nyx\Tests\Fixtures\Container\NeedsScalarDeep;
use Nyx\Tests\Fixtures\Container\NeedsUnion;
use Nyx\Tests\Fixtures\Container\NoConstructor;
use Nyx\Tests\Fixtures\Container\NotifierInterface;
use Nyx\Tests\Fixtures\Container\OptionalNotifier;
use Nyx\Tests\Fixtures\Container\PrivateConstructor;
use Nyx\Tests\Fixtures\Container\ReportController;
use Nyx\Tests\Fixtures\Container\ReportRepository;
use Nyx\Tests\Fixtures\Container\ReportService;
use Nyx\Tests\Fixtures\Container\SelfLoop;
use Nyx\Tests\Fixtures\Container\SmsNotifier;
use Nyx\Tests\Fixtures\Container\ThrowingConstructor;
use Nyx\Tests\Fixtures\Container\Variadic;

require_once __DIR__ . '/../Fixtures/container-classes.php';

final class ContainerTest extends TestCase
{
    /**
     * @case PHP-DI-01
     * Un contrôleur est créé avec toute sa chaîne de dépendances sans aucune configuration
     * pour lui : contrôleur → service → dépôt → horloge. Seule l'interface de l'horloge est
     * liée. Les paramètres scalaires prennent leur valeur par défaut.
     */
    public function testControllerIsBuiltRecursivelyWithoutConfiguration(): void
    {
        $container = new Container();
        $clock = new FrozenClock();
        $container->instance(ClockInterface::class, $clock);

        $controller = $container->get(ReportController::class);

        $this->assertInstanceOf(ReportController::class, $controller);
        $this->assertSame('Rapport', $controller->service->title);
        $this->assertSame(20, $controller->service->repository->pageSize);
        $this->assertSame($clock, $controller->service->repository->clock);
        $this->assertInstanceOf(NoConstructor::class, $container->get(NoConstructor::class));

        $variadic = $container->get(Variadic::class);
        $this->assertInstanceOf(NoConstructor::class, $variadic->first);
        $this->assertSame([], $variadic->tags);
    }

    /**
     * @case PHP-DI-01
     * Sans déclaration, chaque get() construit un objet neuf : seul ce qui est déclaré
     * partagé l'est. Une dépendance absente mais facultative garde sa valeur par défaut.
     */
    public function testAutowiredClassesAreNotSharedByDefault(): void
    {
        $container = new Container();
        $container->instance(ClockInterface::class, new FrozenClock());

        $this->assertNotSame($container->get(ReportService::class), $container->get(ReportService::class));
        $this->assertNull($container->get(OptionalNotifier::class)->notifier);

        $container->bind(NotifierInterface::class, MailNotifier::class);
        $this->assertInstanceOf(MailNotifier::class, $container->get(OptionalNotifier::class)->notifier, 'le conteneur passe avant la valeur par défaut');
    }

    /**
     * @case PHP-DI-01
     * Branché sur le routeur, le conteneur crée le contrôleur de la route avec ses
     * dépendances : c'est le chemin d'une vraie requête.
     */
    public function testContainerResolvesControllersForTheRouter(): void
    {
        $container = new Container();
        $container->instance(ClockInterface::class, new FrozenClock());

        $router = new Router();
        $router->get('/api/reports/{reportId:int}', [ReportController::class, 'show']);
        $handler = new RoutingHandler($router, new ControllerInvoker(static fn (string $class): object => $container->get($class)));

        $response = $handler->handle(Request::create('GET', '/api/reports/3'));
        $this->assertSame(['title' => 'Rapport', 'pageSize' => 20, 'reportId' => 3], json_decode($response->body, true));
    }

    /**
     * @case PHP-DI-02
     * Une interface liée par bind() est remplacée par son implémentation, partout où elle est
     * demandée. Une nouvelle liaison remplace la précédente. Une liaison incohérente
     * (classe inconnue, classe qui n'implémente pas l'interface) est refusée tout de suite.
     */
    public function testInterfaceBindingsAreResolvedAndChecked(): void
    {
        $container = new Container();
        $container->bind(NotifierInterface::class, MailNotifier::class);

        $this->assertInstanceOf(MailNotifier::class, $container->get(NotifierInterface::class));
        $this->assertInstanceOf(MailNotifier::class, $container->get(NeedsNotifier::class)->notifier);
        $this->assertNotSame($container->get(NotifierInterface::class), $container->get(NotifierInterface::class));

        $container->bind(NotifierInterface::class, SmsNotifier::class);
        $this->assertInstanceOf(SmsNotifier::class, $container->get(NeedsNotifier::class)->notifier);

        $this->assertThrows(ContainerException::class, fn () => $container->bind(NotifierInterface::class, 'Nyx\Tests\Nothing'));
        $wrong = $this->assertThrows(ContainerException::class, fn () => $container->bind(NotifierInterface::class, NoConstructor::class));
        $this->assertStringContainsString(NotifierInterface::class, $wrong->getMessage());
    }

    /**
     * @case PHP-DI-02
     * singleton() : une instance partagée, créée au premier get() (par autowiring, par une
     * classe liée ou par une fabrique). factory() : une fabrique appelée à chaque get().
     * instance() : un objet déjà construit. Le conteneur se fournit lui-même.
     */
    public function testSingletonsFactoriesAndInstances(): void
    {
        $container = new Container();

        $calls = 0;
        $container->singleton(ClockInterface::class, function (ContainerInterface $c) use (&$calls): ClockInterface {
            ++$calls;

            return new FrozenClock();
        });
        $this->assertSame(0, $calls, 'création paresseuse');
        $this->assertSame($container->get(ClockInterface::class), $container->get(ClockInterface::class));
        $this->assertSame($container->get(ClockInterface::class), $container->get(ReportRepository::class)->clock);
        $this->assertSame(1, $calls);

        $container->singleton(ReportService::class);
        $this->assertSame($container->get(ReportService::class), $container->get(ReportController::class)->service);

        $container->singleton(NotifierInterface::class, MailNotifier::class);
        $this->assertSame($container->get(NotifierInterface::class), $container->get(NeedsNotifier::class)->notifier);

        $built = 0;
        $container->factory(NeedsScalar::class, function (ContainerInterface $c) use (&$built): NeedsScalar {
            ++$built;

            return new NeedsScalar($c->get(NoConstructor::class), 'clé-de-test');
        });
        $this->assertNotSame($container->get(NeedsScalar::class), $container->get(NeedsScalar::class));
        $this->assertSame(2, $built);
        $this->assertSame('clé-de-test', $container->get(NeedsScalarDeep::class)->inner->apiKey);

        $clock = new SystemClock();
        $container->instance(ClockInterface::class, $clock);
        $this->assertSame($clock, $container->get(ClockInterface::class), 'une déclaration remplace la précédente');

        $this->assertSame($container, $container->get(ContainerInterface::class));
        $this->assertSame($container, $container->get(Container::class));
    }

    /**
     * @case PHP-DI-02
     * Une fabrique doit rendre un objet du type demandé : sinon l'erreur est signalée au
     * get(), pas plus loin dans le code qui l'utilise.
     */
    public function testFactoryResultMustMatchTheRequestedType(): void
    {
        $container = new Container();
        $container->factory(NotifierInterface::class, fn (): object => new NoConstructor());

        $error = $this->assertThrows(ContainerException::class, fn () => $container->get(NotifierInterface::class));
        $this->assertStringContainsString(NoConstructor::class, $error->getMessage());

        $container->instance('mailer.default', new MailNotifier());
        $this->assertInstanceOf(MailNotifier::class, $container->get('mailer.default'), 'identifiant libre');
    }

    /**
     * @case PHP-DI-03
     * Une dépendance circulaire est détectée avant que PHP ne s'épuise en récursion, avec la
     * chaîne complète dans le message et dans l'exception : A → B → C → A.
     */
    public function testCircularDependencyIsReportedWithTheFullChain(): void
    {
        $container = new Container();

        $error = $this->assertThrows(CircularDependencyException::class, fn () => $container->get(CycleA::class));
        $this->assertInstanceOf(ContainerException::class, $error);
        $this->assertSame([CycleA::class, CycleB::class, CycleC::class, CycleA::class], $error->chain);
        $this->assertStringContainsString(CycleA::class . ' → ' . CycleB::class . ' → ' . CycleC::class . ' → ' . CycleA::class, $error->getMessage());

        $fromMiddle = $this->assertThrows(CircularDependencyException::class, fn () => $container->get(CycleB::class));
        $this->assertSame([CycleB::class, CycleC::class, CycleA::class, CycleB::class], $fromMiddle->chain);

        $self = $this->assertThrows(CircularDependencyException::class, fn () => $container->get(SelfLoop::class));
        $this->assertSame([SelfLoop::class, SelfLoop::class], $self->chain);
    }

    /**
     * @case PHP-DI-03
     * Le cycle est aussi vu à travers une liaison d'interface et une fabrique de singleton.
     * Après une erreur, le conteneur reste utilisable : la pile de résolution est vidée.
     */
    public function testCircularDependencyThroughBindingsAndFactories(): void
    {
        $container = new Container();
        $container->bind(LoopInterface::class, LoopImplementation::class);

        $error = $this->assertThrows(CircularDependencyException::class, fn () => $container->get(LoopInterface::class));
        $this->assertSame([LoopInterface::class, LoopImplementation::class, LoopInterface::class], $error->chain);

        $container->singleton(NotifierInterface::class, fn (ContainerInterface $c): object => $c->get(NeedsNotifier::class)->notifier);
        $viaFactory = $this->assertThrows(CircularDependencyException::class, fn () => $container->get(NeedsNotifier::class));
        $this->assertSame([NeedsNotifier::class, NotifierInterface::class, NeedsNotifier::class], $viaFactory->chain);

        $this->assertThrows(\DomainException::class, fn () => $container->get(ThrowingConstructor::class), 'exception du constructeur transmise telle quelle');

        $container->bind(NotifierInterface::class, MailNotifier::class);
        $this->assertInstanceOf(MailNotifier::class, $container->get(NeedsNotifier::class)->notifier, 'conteneur utilisable après les erreurs');
    }

    /**
     * @case PHP-DI-04
     * Chaque cas impossible donne une erreur qui dit quoi faire : interface non liée,
     * classe abstraite, constructeur privé, paramètre scalaire sans valeur par défaut, type
     * union. Le chemin de résolution est rappelé quand l'erreur est profonde.
     */
    public function testUnresolvableDependenciesGiveActionableErrors(): void
    {
        $container = new Container();

        $interface = $this->assertThrows(ContainerException::class, fn () => $container->get(NeedsNotifier::class));
        $this->assertStringContainsString(NotifierInterface::class, $interface->getMessage());
        $this->assertStringContainsString('bind()', $interface->getMessage());

        $this->assertStringContainsString('bind()', $this->assertThrows(ContainerException::class, fn () => $container->get(AbstractNotifier::class))->getMessage());
        $this->assertThrows(ContainerException::class, fn () => $container->get(PrivateConstructor::class));

        $scalar = $this->assertThrows(ContainerException::class, fn () => $container->get(NeedsScalarDeep::class));
        $this->assertStringContainsString('$apiKey', $scalar->getMessage());
        $this->assertStringContainsString('factory()', $scalar->getMessage());
        $this->assertStringContainsString(NeedsScalarDeep::class . ' → ' . NeedsScalar::class, $scalar->getMessage());

        $union = $this->assertThrows(ContainerException::class, fn () => $container->get(NeedsUnion::class));
        $this->assertStringContainsString('$either', $union->getMessage());
    }

    /**
     * @case PHP-DI-04
     * has() dit si get() peut fournir l'identifiant ; un identifiant inconnu lève une
     * NotFoundException, sous-classe de ContainerException (idée de PSR-11).
     */
    public function testHasAndNotFound(): void
    {
        $container = new Container();
        $container->instance('mailer.default', new MailNotifier());
        $container->bind(NotifierInterface::class, MailNotifier::class);

        $this->assertTrue($container->has('mailer.default'));
        $this->assertTrue($container->has(NotifierInterface::class));
        $this->assertTrue($container->has(ReportService::class), 'classe instanciable');
        $this->assertTrue($container->has(ContainerInterface::class));
        $this->assertFalse($container->has(LoopInterface::class), 'interface non liée');
        $this->assertFalse($container->has(AbstractNotifier::class));
        $this->assertFalse($container->has('Nyx\Tests\Nothing'));
        $this->assertFalse($container->has('mailer.unknown'));

        $missing = $this->assertThrows(NotFoundException::class, fn () => $container->get('mailer.unknown'));
        $this->assertInstanceOf(ContainerException::class, $missing);
        $this->assertStringContainsString('mailer.unknown', $missing->getMessage());
        $this->assertThrows(NotFoundException::class, fn () => $container->get('Nyx\Tests\Nothing'));
    }
}
