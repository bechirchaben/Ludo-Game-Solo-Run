<?php

declare(strict_types=1);

/*
 * Lance les tests du framework seul : php frameworks/nyx-php/bin/run-tests.php [filtre]
 *
 * Exemple : `… run-tests.php PHP-KER-03` ne lance que ce cas. Code de sortie 0 si tout
 * passe, 1 sinon (la CI échoue). La commande `bin/nyx test` de l'application (S1-08)
 * reprendra le même TestRunner pour lancer aussi les tests du jeu.
 */

use Nyx\Testing\TestRunner;

$autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Autochargeur absent : lancer « composer install » à la racine du dépôt.\n");
    exit(2);
}
require $autoload;

// Un avertissement de PHP pendant un test est une erreur, pas un détail.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$filter = $argv[1] ?? null;
$runner = new TestRunner();
$classes = $runner->discover(dirname(__DIR__) . '/tests', 'Nyx\\Tests');

$start = hrtime(true);
$report = $runner->run($classes, $filter, static function (string $name, ?string $case, ?bool $passed): void {
    printf("  %s %-10s %s\n", match ($passed) { true => 'OK    ', false => 'ÉCHEC ', null => 'IGNORÉ' }, $case ?? '', $name);
});
$milliseconds = (hrtime(true) - $start) / 1e6;

foreach ($report->skips as $skip) {
    printf("\n○ %s%s ignoré : %s\n", $skip['case'] !== null ? $skip['case'] . ' — ' : '', $skip['test'], $skip['reason']);
}

foreach ($report->failures as $failure) {
    printf("\n✗ %s%s\n  %s\n", $failure['case'] !== null ? $failure['case'] . ' — ' : '', $failure['test'], str_replace("\n", "\n  ", $failure['message']));
}

printf(
    "\n%d test(s), %d réussi(s), %d échec(s), %d ignoré(s), %d assertion(s) — %.0f ms\n",
    $report->total() + $report->skipped,
    $report->passed,
    $report->failed,
    $report->skipped,
    $report->assertions,
    $milliseconds,
);

exit($report->isSuccessful() ? 0 : 1);
