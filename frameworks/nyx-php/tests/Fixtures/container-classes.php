<?php

declare(strict_types=1);

/*
 * Classes d'essai du conteneur (PHP-DI-01 à 04), réunies dans un seul fichier pour que les
 * graphes de dépendances se lisent d'un coup d'œil. Chargé par `require_once` dans
 * ContainerTest, avant toute résolution.
 */

namespace Nyx\Tests\Fixtures\Container;

use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;

// Graphe sans configuration : contrôleur → service → dépôt → horloge (liée) + valeurs par défaut.

final class ReportRepository
{
    public function __construct(public readonly ClockInterface $clock, public readonly int $pageSize = 20)
    {
    }
}

final class ReportService
{
    public function __construct(public readonly ReportRepository $repository, public readonly string $title = 'Rapport')
    {
    }
}

final class ReportController
{
    public function __construct(public readonly ReportService $service)
    {
    }

    public function show(Request $request): Response
    {
        return JsonResponse::fromData([
            'title' => $this->service->title,
            'pageSize' => $this->service->repository->pageSize,
            'reportId' => $request->attribute('reportId'),
        ]);
    }
}

final class NoConstructor
{
}

final class Variadic
{
    /** @var list<string> */
    public readonly array $tags;

    public function __construct(public readonly NoConstructor $first, string ...$tags)
    {
        $this->tags = $tags;
    }
}

final class OptionalNotifier
{
    public function __construct(public readonly ?NotifierInterface $notifier = null)
    {
    }
}

// Interfaces et implémentations.

interface NotifierInterface
{
}

final class MailNotifier implements NotifierInterface
{
}

final class SmsNotifier implements NotifierInterface
{
}

abstract class AbstractNotifier implements NotifierInterface
{
}

final class NeedsNotifier
{
    public function __construct(public readonly NotifierInterface $notifier)
    {
    }
}

// Erreurs de configuration.

final class NeedsScalar
{
    public function __construct(public readonly NoConstructor $ok, public readonly string $apiKey)
    {
    }
}

final class NeedsUnion
{
    public function __construct(public readonly NoConstructor|MailNotifier $either)
    {
    }
}

final class NeedsScalarDeep
{
    public function __construct(public readonly NeedsScalar $inner)
    {
    }
}

final class PrivateConstructor
{
    private function __construct()
    {
    }
}

// Cycles.

final class CycleA
{
    public function __construct(public readonly CycleB $b)
    {
    }
}

final class CycleB
{
    public function __construct(public readonly CycleC $c)
    {
    }
}

final class CycleC
{
    public function __construct(public readonly CycleA $a)
    {
    }
}

final class SelfLoop
{
    public function __construct(public readonly SelfLoop $self)
    {
    }
}

interface LoopInterface
{
}

final class LoopImplementation implements LoopInterface
{
    public function __construct(public readonly LoopInterface $inner)
    {
    }
}

final class ThrowingConstructor
{
    public function __construct()
    {
        throw new \DomainException('constructeur en échec');
    }
}
