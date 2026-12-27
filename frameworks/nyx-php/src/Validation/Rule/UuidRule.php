<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** UUID sous la forme 8-4-4-4-12 chiffres hexadécimaux (majuscules acceptées). */
final class UuidRule implements RuleInterface
{
    public function name(): string
    {
        return 'uuid';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    public function message(): string
    {
        return 'Identifiant (UUID) invalide.';
    }
}
