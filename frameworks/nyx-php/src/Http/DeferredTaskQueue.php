<?php

declare(strict_types=1);

namespace Nyx\Http;

use Nyx\Support\LoggerInterface;

/**
 * Travaux à faire **après** l'envoi de la réponse : webhooks vers n8n, appel à l'IA.
 *
 * Le client n'attend pas ces appels réseau, et ils ne tournent jamais dans une transaction
 * (docs/donnees/concurrence.md). Une tâche qui échoue est journalisée ; elle n'empêche pas
 * les suivantes et ne remonte jamais au client, qui a déjà sa réponse.
 */
final class DeferredTaskQueue
{
    /** @var list<callable(): mixed> */
    private array $tasks = [];

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    /** @param callable(): mixed $task */
    public function defer(callable $task): void
    {
        $this->tasks[] = $task;
    }

    public function count(): int
    {
        return count($this->tasks);
    }

    /** Exécute les tâches dans l'ordre, y compris celles ajoutées pendant l'exécution. */
    public function run(): void
    {
        while ($this->tasks !== []) {
            $task = array_shift($this->tasks);
            try {
                $task();
            } catch (\Throwable $error) {
                $this->logger->error('Tâche différée en échec', ['exception' => $error]);
            }
        }
    }
}
