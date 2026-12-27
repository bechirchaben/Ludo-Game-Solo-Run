<?php

declare(strict_types=1);

namespace Nyx\Console;

/**
 * Arguments et options d'une commande, lus dans les mots qui suivent son nom :
 * - `--nom=valeur` : option avec valeur (seul le premier « = » sépare) ;
 * - `--drapeau` : option sans valeur (vraie) ;
 * - `--` : fin des options, tout ce qui suit est un argument ;
 * - tout autre mot : argument, dans l'ordre.
 */
final class ConsoleInput
{
    /**
     * @param list<string>               $arguments
     * @param array<string, string|true> $options
     */
    private function __construct(private readonly array $arguments, private readonly array $options)
    {
    }

    /** @param list<string> $tokens */
    public static function fromTokens(array $tokens): self
    {
        $arguments = [];
        $options = [];
        $optionsEnded = false;
        foreach ($tokens as $token) {
            if ($optionsEnded || !str_starts_with($token, '--')) {
                $arguments[] = $token;
            } elseif ($token === '--') {
                $optionsEnded = true;
            } else {
                $parts = explode('=', substr($token, 2), 2);
                $options[$parts[0]] = $parts[1] ?? true;
            }
        }

        return new self($arguments, $options);
    }

    public function argument(int $index): ?string
    {
        return $this->arguments[$index] ?? null;
    }

    /** @return list<string> */
    public function arguments(): array
    {
        return $this->arguments;
    }

    /** Valeur de l'option, true pour un drapeau, null si elle est absente. */
    public function option(string $name): string|bool|null
    {
        return $this->options[$name] ?? null;
    }
}
