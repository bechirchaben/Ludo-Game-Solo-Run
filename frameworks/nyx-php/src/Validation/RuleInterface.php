<?php

declare(strict_types=1);

namespace Nyx\Validation;

/**
 * Une règle de validation : un nom stable (celui du contrat, renvoyé dans `details.fields`),
 * un test et un message en français.
 *
 * `passes()` ne lève jamais d'erreur : une valeur du mauvais type est simplement refusée.
 *
 * @pattern Strategy (chaque règle est un algorithme interchangeable)
 */
interface RuleInterface
{
    public function name(): string;

    public function passes(mixed $value): bool;

    public function message(): string;
}
