<?php

declare(strict_types=1);

namespace Nyx\Console;

/**
 * Sortie de la console : texte simple, sans couleurs (lisible dans les journaux du
 * planificateur comme dans un terminal). Les erreurs partent sur la sortie d'erreur.
 */
final class ConsoleOutput
{
    /**
     * @param resource $stdout
     * @param resource $stderr
     */
    public function __construct(private $stdout, private $stderr)
    {
    }

    /** Sorties standard du processus. */
    public static function standard(): self
    {
        $stdout = fopen('php://stdout', 'w');
        $stderr = fopen('php://stderr', 'w');
        if ($stdout === false || $stderr === false) {
            throw new \RuntimeException('Sorties standard indisponibles.');
        }

        return new self($stdout, $stderr);
    }

    public function writeln(string $line = ''): void
    {
        fwrite($this->stdout, $line . "\n");
    }

    public function error(string $line): void
    {
        fwrite($this->stderr, $line . "\n");
    }

    /**
     * Table alignée : colonnes séparées par deux espaces, chacune à la largeur de son plus
     * long texte (en caractères), ligne de tirets sous l'en-tête.
     *
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     */
    public function table(array $headers, array $rows): void
    {
        $widths = array_map(static fn (string $header): int => mb_strlen($header), $headers);
        foreach ($rows as $row) {
            foreach ($row as $index => $cell) {
                $widths[$index] = max($widths[$index] ?? 0, mb_strlen($cell));
            }
        }
        $widths = array_values($widths);
        $this->writeln(self::line($headers, $widths));
        $this->writeln(self::line(array_map(static fn (int $width): string => str_repeat('-', $width), $widths), $widths));
        foreach ($rows as $row) {
            $this->writeln(self::line($row, $widths));
        }
    }

    /**
     * @param list<string> $cells
     * @param list<int>    $widths
     */
    private static function line(array $cells, array $widths): string
    {
        $padded = [];
        foreach ($cells as $index => $cell) {
            $padded[] = $cell . str_repeat(' ', max(0, $widths[$index] - mb_strlen($cell)));
        }

        return rtrim(implode('  ', $padded));
    }
}
