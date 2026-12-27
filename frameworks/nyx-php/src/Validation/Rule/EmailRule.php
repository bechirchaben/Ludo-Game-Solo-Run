<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Adresse e-mail au format de filter_var (FILTER_VALIDATE_EMAIL). */
final class EmailRule implements RuleInterface
{
    public function name(): string
    {
        return 'email';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function message(): string
    {
        return 'Adresse e-mail invalide.';
    }
}
