<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Une chaîne de caractères (un nombre JSON est refusé). */
final class StringRule implements RuleInterface
{
    public function name(): string
    {
        return 'string';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value);
    }

    public function message(): string
    {
        return 'Doit être un texte.';
    }
}
