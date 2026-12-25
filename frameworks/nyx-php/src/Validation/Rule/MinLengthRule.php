<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Texte d'au moins n caractères (comptés en UTF-8 : « é » compte pour un). */
final class MinLengthRule implements RuleInterface
{
    public function __construct(private readonly int $min)
    {
    }

    public function name(): string
    {
        return 'min_length';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value, 'UTF-8') >= $this->min;
    }

    public function message(): string
    {
        return sprintf('Au moins %d caractère%s.', $this->min, $this->min > 1 ? 's' : '');
    }
}
