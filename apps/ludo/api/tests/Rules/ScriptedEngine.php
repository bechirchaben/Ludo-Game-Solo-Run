<?php

declare(strict_types=1);

namespace Ludo\Tests\Rules;

use Random\Engine;

/**
 * Moteur de hasard dont on choisit les prochains lancers : `getInt(1, 6)` calcule
 * `1 + octet modulo 6`, donc l'octet `valeur − 1` donne la valeur voulue.
 */
final class ScriptedEngine implements Engine
{
    /** @var list<int> */
    private array $dice = [];

    /** @param Engine|null $fallback hasard des tirages non prévus (mélanges) ; null : ils sont une erreur */
    public function __construct(private readonly ?Engine $fallback = null)
    {
    }

    public function willRoll(int ...$values): void
    {
        $this->dice = array_values($values);
    }

    public function generate(): string
    {
        $value = array_shift($this->dice);
        if ($value === null) {
            return $this->fallback?->generate() ?? throw new \LogicException('Tirage non prévu par le test.');
        }

        return pack('V', $value - 1);
    }

    public function remaining(): int
    {
        return count($this->dice);
    }
}
