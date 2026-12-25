<?php

declare(strict_types=1);

namespace Nyx\Testing;

/** Résultat d'une exécution : ce que la commande affiche et d'où vient le code de sortie. */
final class TestReport
{
    public int $passed = 0;
    public int $failed = 0;
    public int $skipped = 0;
    public int $assertions = 0;

    /** @var list<array{test: string, case: string|null, message: string}> */
    public array $failures = [];

    /** @var list<array{test: string, case: string|null, reason: string}> */
    public array $skips = [];

    /** @var list<array{test: string, case: string|null, passed: bool}> */
    public array $results = [];

    public function skip(string $test, ?string $case, string $reason): void
    {
        $this->skipped++;
        $this->skips[] = ['test' => $test, 'case' => $case, 'reason' => $reason];
    }

    public function record(string $test, ?string $case, bool $passed, string $message = ''): void
    {
        $this->results[] = ['test' => $test, 'case' => $case, 'passed' => $passed];
        if ($passed) {
            $this->passed++;

            return;
        }
        $this->failed++;
        $this->failures[] = ['test' => $test, 'case' => $case, 'message' => $message];
    }

    public function total(): int
    {
        return $this->passed + $this->failed;
    }

    public function isSuccessful(): bool
    {
        return $this->failed === 0 && $this->total() > 0;
    }
}
