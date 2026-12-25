<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Texte de n caractères au plus (comptés en UTF-8). */
final class MaxLengthRule implements RuleInterface
{
    public function __construct(private readonly int $max)
    {
    }

    public function name(): string
    {
        return 'max_length';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value, 'UTF-8') <= $this->max;
    }

    public function message(): string
    {
        return sprintf('%d caractère%s au plus.', $this->max, $this->max > 1 ? 's' : '');
    }
}
