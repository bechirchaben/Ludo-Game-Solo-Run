<?php

declare(strict_types=1);

namespace Nyx\Tests\Http;

use Nyx\Http\JsonExceptionHandler;
use Nyx\Testing\TestCase;

/**
 * Les erreurs fatales arrêtent le processus : chaque scénario tourne donc dans un
 * processus PHP séparé, dont on lit la sortie standard (la réponse) et la sortie
 * d'erreur (le journal).
 */
final class ErrorGuardTest extends TestCase
{
    private const EXPECTED_BODY = ['error' => ['code' => 'INTERNAL_ERROR', 'message' => JsonExceptionHandler::INTERNAL_MESSAGE]];

    /**
     * @case PHP-KER-03
     * Mémoire épuisée : aucune exception n'est levée, et pourtant la réponse reste du JSON.
     */
    public function testFatalErrorStillProducesJson(): void
    {
        [$stdout, $stderr] = $this->runScenario('fatal');

        $this->assertSame(self::EXPECTED_BODY, json_decode($stdout, true), 'sortie : ' . $stdout);
        $this->assertStringContainsString('Erreur fatale', $stderr);
        $this->assertStringContainsString('memory size', $stderr);
    }

    /**
     * @case PHP-KER-03
     * Exception levée hors du noyau : JSON générique, la sortie partielle est effacée,
     * et le détail ne va qu'au journal.
     */
    public function testUncaughtExceptionOutsideTheKernelProducesJson(): void
    {
        [$stdout, $stderr] = $this->runScenario('uncaught');

        $this->assertSame(self::EXPECTED_BODY, json_decode($stdout, true), 'sortie : ' . $stdout);
        $this->assertStringNotContainsString('SQLSTATE', $stdout);
        $this->assertStringNotContainsString('sortie partielle', $stdout);
        $this->assertStringContainsString('SQLSTATE', $stderr);
    }

    /**
     * @case PHP-KER-03
     * Un simple avertissement de PHP n'est pas ignoré : il devient une exception, donc du JSON.
     */
    public function testWarningIsTurnedIntoAnException(): void
    {
        [$stdout, $stderr] = $this->runScenario('warning');

        $this->assertSame(self::EXPECTED_BODY, json_decode($stdout, true), 'sortie : ' . $stdout);
        $this->assertStringContainsString('ErrorException', $stderr);
        $this->assertStringNotContainsString('jamais être atteint', $stdout);
    }

    /** @return array{string, string} sortie standard, sortie d'erreur */
    private function runScenario(string $scenario): array
    {
        $root = dirname(__DIR__, 4);
        $command = [PHP_BINARY, dirname(__DIR__) . '/Fixtures/error-guard-scenario.php', $root . '/vendor/autoload.php', $scenario];

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            $this->fail('Impossible de lancer le processus PHP du scénario.');
        }
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return [$stdout, $stderr];
    }
}
