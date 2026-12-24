<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Journal en mémoire, pour les tests : on vérifie ce qui a été journalisé
 * sans lire la sortie d'erreur.
 */
final class MemoryLogger implements LoggerInterface
{
    /** @var list<array{level: string, message: string, context: array<string, mixed>}> */
    private array $records = [];

    public function error(string $message, array $context = []): void
    {
        $this->records[] = ['level' => 'error', 'message' => $message, 'context' => $context];
    }

    public function warning(string $message, array $context = []): void
    {
        $this->records[] = ['level' => 'warning', 'message' => $message, 'context' => $context];
    }

    public function info(string $message, array $context = []): void
    {
        $this->records[] = ['level' => 'info', 'message' => $message, 'context' => $context];
    }

    /** @return list<array{level: string, message: string, context: array<string, mixed>}> */
    public function records(?string $level = null): array
    {
        if ($level === null) {
            return $this->records;
        }

        return array_values(array_filter($this->records, static fn (array $r): bool => $r['level'] === $level));
    }
}
