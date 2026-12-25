<?php

declare(strict_types=1);

namespace Nyx\Validation\Rule;

use Nyx\Validation\RuleInterface;

/** Texte conforme à une expression régulière PCRE complète (délimiteurs compris), vérifiée dès la construction. */
final class PatternRule implements RuleInterface
{
    public function __construct(private readonly string $pattern)
    {
        // @ : l'avertissement de PHP est remplacé par une exception qui nomme la règle.
        if ($pattern === '' || @preg_match($pattern, '') === false) {
            throw new \InvalidArgumentException(sprintf('La règle « pattern » a reçu une expression régulière invalide : « %s ».', $pattern));
        }
    }

    public function name(): string
    {
        return 'pattern';
    }

    public function passes(mixed $value): bool
    {
        return is_string($value) && preg_match($this->pattern, $value) === 1;
    }

    public function message(): string
    {
        return 'Format invalide.';
    }
}
