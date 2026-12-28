<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Validation\RuleInterface;

/**
 * Longueur maximale en **octets** (UTF-8), pour le mot de passe : bcrypt, l'algorithme par
 * défaut de password_hash, ignore tout ce qui dépasse 72 octets. Sans cette règle, deux mots
 * de passe qui ne diffèrent qu'après le 72e octet seraient acceptés l'un pour l'autre.
 *
 * Son nom est `max_length`, comme la règle des caractères : le contrat ne connaît qu'un nom
 * pour « trop long » (registre RGPD § 5), et le message précise la limite.
 *
 * @pattern Strategy
 */
final class MaxBytesRule implements RuleInterface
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
        return is_string($value) && strlen($value) <= $this->max;
    }

    public function message(): string
    {
        return sprintf('%d octets au plus : un caractère accentué en compte deux.', $this->max);
    }
}
