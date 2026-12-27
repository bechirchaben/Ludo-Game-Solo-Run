<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Présent et non vide (null, chaîne vide et tableau vide sont refusés ; 0 et false sont des valeurs). */
final class RequiredRule implements RuleInterface
{
    public function name(): string
    {
        return 'required';
    }

    public function passes(mixed $value): bool
    {
        return !($value === null || $value === '' || $value === []);
    }

    public function message(): string
    {
        return 'Ce champ est obligatoire.';
    }
}
