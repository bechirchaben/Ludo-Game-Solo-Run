<?php

declare(strict_types=1);

namespace Nyx\Console;

use Nyx\Testing\TestRunner;

/**
 * `test [filtre]` : lance les tests (lanceur maison, aucune bibliothèque) et affiche chaque
 * résultat, le détail des échecs et le bilan. Code 0 si tout passe, 1 sinon : la CI échoue.
 *
 * - Le filtre retient un identifiant de cas (`PHP-DAL-03`) ou un morceau de nom de test.
 * - Aucun test exécuté (dossier vide, filtre sans correspondance) : code 1. Un « succès »
 *   sans aucun test cacherait une erreur de configuration.
 * - Pendant la suite, un avertissement PHP devient une exception : le test échoue.
 */
final class TestCommand implements CommandInterface
{
    /** @param array<string, string> $suites espace de noms → dossier des tests */
    public function __construct(private readonly TestRunner $runner, private readonly array $suites)
    {
    }

    public function name(): string
    {
        return 'test';
    }

    public function description(): string
    {
        return 'Lance les tests (filtre facultatif : identifiant de cas ou nom de test).';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $filter = $input->argument(0);
        $classes = [];
        foreach ($this->suites as $namespace => $directory) {
            $classes = [...$classes, ...$this->runner->discover($directory, $namespace)];
        }
        if ($classes === []) {
            $output->error('Aucun test trouvé.');

            return 1;
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        $start = hrtime(true);
        try {
            $report = $this->runner->run($classes, $filter, static function (string $name, ?string $case, ?bool $passed) use ($output): void {
                $output->writeln(sprintf('  %s %-10s %s', match ($passed) { true => 'OK    ', false => 'ÉCHEC ', null => 'IGNORÉ' }, $case ?? '', $name));
            });
        } finally {
            restore_error_handler();
        }
        $milliseconds = (hrtime(true) - $start) / 1e6;

        if ($report->total() + $report->skipped === 0) {
            $output->error(sprintf('Aucun test ne correspond au filtre « %s ».', (string) $filter));

            return 1;
        }
        foreach ($report->skips as $skip) {
            $output->writeln(sprintf("\n○ %s%s ignoré : %s", $skip['case'] !== null ? $skip['case'] . ' — ' : '', $skip['test'], $skip['reason']));
        }
        foreach ($report->failures as $failure) {
            $output->writeln(sprintf("\n✗ %s%s\n  %s", $failure['case'] !== null ? $failure['case'] . ' — ' : '', $failure['test'], str_replace("\n", "\n  ", $failure['message'])));
        }
        $output->writeln(sprintf(
            "\n%d test(s), %d réussi(s), %d échec(s), %d ignoré(s), %d assertion(s) — %.0f ms",
            $report->total() + $report->skipped,
            $report->passed,
            $report->failed,
            $report->skipped,
            $report->assertions,
            $milliseconds,
        ));

        return $report->isSuccessful() ? 0 : 1;
    }
}
