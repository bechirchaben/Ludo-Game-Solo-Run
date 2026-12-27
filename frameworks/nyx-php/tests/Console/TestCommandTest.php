<?php

declare(strict_types=1);

namespace Nyx\Tests\Console;

use Nyx\Console\ConsoleApplication;
use Nyx\Console\TestCommand;
use Nyx\Testing\TestCase;
use Nyx\Testing\TestRunner;
use Nyx\Tests\Fixtures\CapturedOutput;
use Nyx\Tests\Fixtures\TemporaryDirectory;

require_once dirname(__DIR__) . '/Fixtures/console-classes.php';

/**
 * PHP-CLI-03 : critère du ticket « bin/nyx test affiche réussis/échoués », avec le code de
 * sortie qui fait échouer la CI.
 *
 * Les suites d'essai sont écrites dans un dossier temporaire, hors de tests/ : le lanceur
 * principal ne les découvre jamais. Chaque scénario a son espace de noms (une classe PHP ne
 * se déclare qu'une fois).
 */
final class TestCommandTest extends TestCase
{
    /**
     * @case PHP-CLI-03
     * Une suite avec un succès, un échec, un test ignoré et un avertissement PHP (compté
     * comme un échec) : chaque ligne, le détail des échecs, le bilan, et le code 1.
     */
    public function testReportsPassedAndFailedTests(): void
    {
        $dir = new TemporaryDirectory();
        try {
            $this->writeSuite($dir, 'NyxCliMixed', 'MixedTest', <<<'PHP'
                /** @case DEMO-01 */
                public function testPasses(): void { $this->assertSame(2, 1 + 1); }

                /** @case DEMO-02 */
                public function testFails(): void { $this->assertSame('attendu', 'obtenu'); }

                public function testIsSkipped(): void { $this->markSkipped('service absent'); }

                public function testWarningIsAFailure(): void { $values = []; $this->assertNull($values['absente']); }
                PHP);
            $dir->write('other/SecondTest.php', $this->suiteSource('NyxCliMixed\\other', 'SecondTest', 'public function testAlsoPasses(): void { $this->assertTrue(true); }'));
            require_once $dir->path . '/other/SecondTest.php';

            // Le lanceur convertit les avertissements en exceptions pendant la suite, puis rend
            // le gestionnaire d'erreurs précédent (ici une sentinelle).
            $sentinel = static fn (): bool => false;
            set_error_handler($sentinel);
            try {
                [$code, $out] = $this->runTest(['NyxCliMixed' => $dir->path], []);
            } finally {
                $current = set_error_handler(null);
                restore_error_handler();
                restore_error_handler();
            }
            $this->assertSame($sentinel, $current, 'gestionnaire d\'erreurs rendu après la suite');
            $this->assertSame(1, $code, 'un échec donne le code 1 : la CI échoue');
            $this->assertMatchesRegularExpression('/^  OK +DEMO-01 +MixedTest::testPasses$/m', $out);
            $this->assertMatchesRegularExpression('/^  ÉCHEC +DEMO-02 +MixedTest::testFails$/m', $out);
            $this->assertMatchesRegularExpression('/^  IGNORÉ +MixedTest::testIsSkipped$/m', $out);
            $this->assertMatchesRegularExpression('/^  ÉCHEC +MixedTest::testWarningIsAFailure$/m', $out);
            $this->assertMatchesRegularExpression('/^  OK +SecondTest::testAlsoPasses$/m', $out);
            $this->assertStringContainsString('○ MixedTest::testIsSkipped ignoré : service absent', $out);
            $this->assertStringContainsString('✗ DEMO-02 — MixedTest::testFails', $out);
            $this->assertStringContainsString('Undefined array key "absente"', $out);
            $this->assertMatchesRegularExpression('/^5 test\(s\), 2 réussi\(s\), 2 échec\(s\), 1 ignoré\(s\), \d+ assertion\(s\) — \d+ ms$/m', $out);
        } finally {
            $dir->remove();
        }
    }

    /**
     * @case PHP-CLI-03
     * Tout réussi : code 0. Le filtre (argument) retient un cas ou un nom de test ; s'il ne
     * retient rien, c'est une erreur (code 1), pas un succès vide.
     */
    public function testExitCodeAndFilter(): void
    {
        $dir = new TemporaryDirectory();
        try {
            $this->writeSuite($dir, 'NyxCliGreen', 'GreenTest', <<<'PHP'
                /** @case DEMO-10 */
                public function testFirst(): void { $this->assertTrue(true); }

                /** @case DEMO-11 */
                public function testSecond(): void { $this->assertTrue(true); }
                PHP);

            [$code, $out] = $this->runTest(['NyxCliGreen' => $dir->path], []);
            $this->assertSame(0, $code);
            $this->assertMatchesRegularExpression('/^2 test\(s\), 2 réussi\(s\), 0 échec\(s\), 0 ignoré\(s\)/m', $out);

            [$code, $out] = $this->runTest(['NyxCliGreen' => $dir->path], ['DEMO-11']);
            $this->assertSame(0, $code);
            $this->assertStringNotContainsString('testFirst', $out);
            $this->assertMatchesRegularExpression('/^1 test\(s\), 1 réussi\(s\)/m', $out);

            [$code, $out] = $this->runTest(['NyxCliGreen' => $dir->path], ['AUCUN-99']);
            $this->assertSame(1, $code);
            $this->assertStringContainsString('Aucun test ne correspond au filtre « AUCUN-99 ».', $out);

            [$code, $out] = $this->runTest(['NyxCliEmpty' => $dir->path . '/vide'], []);
            $this->assertSame(1, $code);
            $this->assertStringContainsString('Aucun test trouvé.', $out);
        } finally {
            $dir->remove();
        }
    }

    /**
     * @param array<string, string> $suites
     * @param list<string>          $arguments
     *
     * @return array{0: int, 1: string}
     */
    private function runTest(array $suites, array $arguments): array
    {
        $app = new ConsoleApplication('nyx');
        $app->register(new TestCommand(new TestRunner(), $suites));
        $captured = new CapturedOutput();
        $code = $app->run(['bin/nyx', 'test', ...$arguments], $captured->output);

        return [$code, $captured->out() . $captured->err()];
    }

    private function writeSuite(TemporaryDirectory $dir, string $namespace, string $class, string $methods): void
    {
        $file = $dir->write($class . '.php', $this->suiteSource($namespace, $class, $methods));
        require_once $file;
    }

    private function suiteSource(string $namespace, string $class, string $methods): string
    {
        return "<?php\ndeclare(strict_types=1);\nnamespace {$namespace};\n\nfinal class {$class} extends \\Nyx\\Testing\\TestCase\n{\n{$methods}\n}\n";
    }
}
