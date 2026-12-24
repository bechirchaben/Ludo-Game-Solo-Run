<?php

declare(strict_types=1);

namespace Nyx\Testing;

/**
 * Assertions du mini lanceur de tests (ADR 008 : aucune bibliothèque de test).
 * Chaque assertion lève AssertionFailedError avec un message qui montre l'attendu et l'obtenu.
 */
trait Assertions
{
    private int $assertionCount = 0;

    public function assertionCount(): int
    {
        return $this->assertionCount;
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->check($expected === $actual, $message, sprintf(
            "attendu : %s\nobtenu  : %s",
            self::export($expected),
            self::export($actual),
        ));
    }

    protected function assertNotSame(mixed $unexpected, mixed $actual, string $message = ''): void
    {
        $this->check($unexpected !== $actual, $message, sprintf('valeur à éviter obtenue : %s', self::export($actual)));
    }

    protected function assertTrue(mixed $value, string $message = ''): void
    {
        $this->check($value === true, $message, sprintf('true attendu, %s obtenu', self::export($value)));
    }

    protected function assertFalse(mixed $value, string $message = ''): void
    {
        $this->check($value === false, $message, sprintf('false attendu, %s obtenu', self::export($value)));
    }

    protected function assertNull(mixed $value, string $message = ''): void
    {
        $this->check($value === null, $message, sprintf('null attendu, %s obtenu', self::export($value)));
    }

    /** @param \Countable|array<mixed> $haystack */
    protected function assertCount(int $expected, \Countable|array $haystack, string $message = ''): void
    {
        $count = count($haystack);
        $this->check($count === $expected, $message, sprintf('%d élément(s) attendu(s), %d obtenu(s)', $expected, $count));
    }

    /** @param array<mixed> $array */
    protected function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->check(array_key_exists($key, $array), $message, sprintf('clé %s absente de %s', self::export($key), self::export($array)));
    }

    /** @param array<mixed> $array */
    protected function assertArrayNotHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->check(!array_key_exists($key, $array), $message, sprintf('clé %s présente alors qu\'elle ne devrait pas', self::export($key)));
    }

    protected function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->check(str_contains($haystack, $needle), $message, sprintf('« %s » introuvable dans %s', $needle, self::export($haystack)));
    }

    protected function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->check(!str_contains($haystack, $needle), $message, sprintf('« %s » ne devrait pas apparaître dans %s', $needle, self::export($haystack)));
    }

    protected function assertMatchesRegularExpression(string $pattern, string $value, string $message = ''): void
    {
        $this->check(preg_match($pattern, $value) === 1, $message, sprintf('%s ne correspond pas à %s', self::export($value), $pattern));
    }

    /** @param class-string $class */
    protected function assertInstanceOf(string $class, mixed $value, string $message = ''): void
    {
        $this->check($value instanceof $class, $message, sprintf('instance de %s attendue, %s obtenu', $class, get_debug_type($value)));
    }

    /**
     * Vérifie que le code lève une exception de la classe donnée, et la renvoie
     * pour inspecter son code, son message ou ses détails.
     *
     * @template T of \Throwable
     * @param class-string<T> $class
     * @return T
     */
    protected function assertThrows(string $class, \Closure $code, string $message = ''): \Throwable
    {
        try {
            $code();
        } catch (AssertionFailedError $failure) {
            throw $failure;
        } catch (\Throwable $error) {
            $this->check($error instanceof $class, $message, sprintf(
                '%s attendue, %s levée : %s',
                $class,
                $error::class,
                $error->getMessage(),
            ));

            /** @var T $error */
            return $error;
        }

        $this->fail($message !== '' ? $message : sprintf('%s attendue, aucune exception levée', $class));
    }

    protected function fail(string $message): never
    {
        throw new AssertionFailedError($message);
    }

    private function check(bool $condition, string $message, string $detail): void
    {
        $this->assertionCount++;
        if (!$condition) {
            throw new AssertionFailedError($message === '' ? $detail : $message . "\n" . $detail);
        }
    }

    private static function export(mixed $value): string
    {
        $text = match (true) {
            is_string($value) => '"' . $value . '"',
            is_object($value) => $value::class,
            default => var_export($value, true),
        };

        return strlen($text) > 400 ? substr($text, 0, 400) . '…' : $text;
    }
}
