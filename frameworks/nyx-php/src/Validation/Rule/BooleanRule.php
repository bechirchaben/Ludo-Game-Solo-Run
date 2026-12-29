<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Un booléen JSON : true ou false, sans conversion (1, « true » et « on » sont refusés). */
final class BooleanRule implements RuleInterface
{
    public function name(): string
    {
        return 'boolean';
    }

    public function passes(mixed $value): bool
    {
        return is_bool($value);
    }

    public function message(): string
    {
        return 'Doit être vrai ou faux.';
    }
}
