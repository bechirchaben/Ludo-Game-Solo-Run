<?php

declare(strict_types=1);

namespace Nyx\Testing;

/**
 * Mini lanceur de tests (ADR 008) :
 * 1. découvre les fichiers `*Test.php` d'un dossier et en déduit la classe par la règle
 *    PSR-4 (dossier de base ↔ espace de noms de base) ;
 * 2. garde les classes concrètes qui héritent de TestCase ;
 * 3. exécute chaque méthode publique `test…` sur une instance neuve, entre setUp et tearDown.
 *
 * Une assertion fausse est un échec ; toute autre exception aussi (le test est cassé).
 */
final class TestRunner
{
    /**
     * @return list<class-string<TestCase>>
     */
    public function discover(string $directory, string $namespace): array
    {
        $directory = rtrim(str_replace('\\', '/', $directory), '/');
        if (!is_dir($directory)) {
            return [];
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
        );

        $classes = [];
        foreach ($files as $file) {
            /** @var \SplFileInfo $file */
            if (!str_ends_with($file->getFilename(), 'Test.php')) {
                continue;
            }
            $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($directory) + 1, -4);
            $class = rtrim($namespace, '\\') . '\\' . str_replace('/', '\\', $relative);

            if (class_exists($class) && is_subclass_of($class, TestCase::class)
                && !(new \ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }
        sort($classes);

        /** @var list<class-string<TestCase>> $classes */
        return $classes;
    }

    /**
     * @param list<class-string<TestCase>>                 $classes
     * @param (callable(string, ?string, ?bool): void)|null $onResult appelé après chaque test
     *        (affichage) ; le troisième argument vaut null pour un test ignoré
     */
    public function run(array $classes, ?string $filter = null, ?callable $onResult = null): TestReport
    {
        $report = new TestReport();

        foreach ($classes as $class) {
            $reflection = new \ReflectionClass($class);
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if (!str_starts_with($method->getName(), 'test') || $method->isStatic()) {
                    continue;
                }
                $name = $reflection->getShortName() . '::' . $method->getName();
                $case = self::caseId($method);
                if ($filter !== null && !str_contains($name, $filter) && !str_contains((string) $case, $filter)) {
                    continue;
                }

                [$passed, $message, $assertions] = $this->runOne($class, $method->getName());
                $report->assertions += $assertions;
                if ($passed === null) {
                    $report->skip($name, $case, $message);
                } else {
                    $report->record($name, $case, $passed, $message);
                }
                if ($onResult !== null) {
                    $onResult($name, $case, $passed);
                }
            }
        }

        return $report;
    }

    /**
     * @param class-string<TestCase> $class
     * @return array{bool|null, string, int} réussite (null : ignoré), message, nombre d'assertions
     */
    private function runOne(string $class, string $method): array
    {
        $test = new $class();
        try {
            $test->setUp();
            try {
                $test->{$method}();
            } finally {
                $test->tearDown();
            }
            if ($test->assertionCount() === 0) {
                return [false, 'Test sans aucune assertion : il ne prouve rien.', 0];
            }

            return [true, '', $test->assertionCount()];
        } catch (SkippedTest $skipped) {
            return [null, $skipped->getMessage(), $test->assertionCount()];
        } catch (AssertionFailedError $failure) {
            return [false, $failure->getMessage(), $test->assertionCount()];
        } catch (\Throwable $error) {
            return [false, sprintf(
                'Exception inattendue %s : %s (%s:%d)',
                $error::class,
                $error->getMessage(),
                $error->getFile(),
                $error->getLine(),
            ), $test->assertionCount()];
        }
    }

    /** Identifiant du cahier de tests, lu dans le commentaire `@case PHP-KER-01`. */
    private static function caseId(\ReflectionMethod $method): ?string
    {
        $doc = $method->getDocComment();

        return $doc !== false && preg_match('/@case\s+([A-Z0-9-]+)/', $doc, $match) === 1 ? $match[1] : null;
    }
}
