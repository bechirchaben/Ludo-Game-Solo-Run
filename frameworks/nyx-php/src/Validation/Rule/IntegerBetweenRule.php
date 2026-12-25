<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Entier entre deux bornes incluses. Un texte d'entier (« 4 », paramètre d'adresse) est accepté s'il est écrit sans zéro initial ni signe + ; « 1.0 », 1.5 et true sont refusés. */
final class IntegerBetweenRule implements RuleInterface
{
    public function __construct(private readonly int $min, private readonly int $max)
    {
    }

    private static function toInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (!is_string($value) || $value === '-0' || preg_match('/^-?(0|[1-9][0-9]*)$/', $value) !== 1) {
            return null;
        }
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }

    public function name(): string
    {
        return 'integer_between';
    }

    public function passes(mixed $value): bool
    {
        return self::toInt($value) !== null && self::toInt($value) >= $this->min && self::toInt($value) <= $this->max;
    }

    public function message(): string
    {
        return sprintf('Doit être un entier entre %d et %d.', $this->min, $this->max);
    }
}
