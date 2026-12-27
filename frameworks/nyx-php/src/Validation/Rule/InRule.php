<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Une valeur de la liste. Comparaison exacte du texte : l'entier 2 correspond à « 2 », mais « 02 », 2.0 et true sont refusés. */
final class InRule implements RuleInterface
{
    /** @param list<string> $allowed */
    public function __construct(private readonly array $allowed)
    {
    }

    public function name(): string
    {
        return 'in';
    }

    public function passes(mixed $value): bool
    {
        return (is_string($value) || is_int($value)) && in_array((string) $value, $this->allowed, true);
    }

    public function message(): string
    {
        return 'Valeur non autorisée.';
    }
}
