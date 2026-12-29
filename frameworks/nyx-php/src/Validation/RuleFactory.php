<?php

declare(strict_types=1);

namespace Nyx\Validation;

use Nyx\Validation\Rule\BooleanRule;
use Nyx\Validation\Rule\EmailRule;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\Rule\IntegerBetweenRule;
use Nyx\Validation\Rule\MaxLengthRule;
use Nyx\Validation\Rule\MinLengthRule;
use Nyx\Validation\Rule\PatternRule;
use Nyx\Validation\Rule\RequiredRule;
use Nyx\Validation\Rule\StringRule;
use Nyx\Validation\Rule\UuidRule;

/**
 * Transforme un texte (« min_length:3 ») en objet règle.
 *
 * Écriture : `nom` ou `nom:paramètres`. Tout ce qui suit le premier « : » est découpé aux
 * virgules (`in:public,private`, `integer_between:1,6`) ; une expression régulière garde
 * ses virgules et ses deux-points (`pattern:/^[a-z]{1,3}:\d+$/`).
 *
 * L'application ajoute ses propres règles avec `register()` sans toucher au framework ;
 * une règle fournie ne peut pas être remplacée.
 *
 * @pattern Factory
 */
final class RuleFactory
{
    /** @var array<string, \Closure(list<string>): RuleInterface> */
    private array $factories;

    public function __construct()
    {
        $this->factories = [
            'required' => static fn (array $p): RuleInterface => self::none('required', $p, new RequiredRule()),
            'string' => static fn (array $p): RuleInterface => self::none('string', $p, new StringRule()),
            'boolean' => static fn (array $p): RuleInterface => self::none('boolean', $p, new BooleanRule()),
            'min_length' => static fn (array $p): RuleInterface => new MinLengthRule(self::natural('min_length', self::one('min_length', $p))),
            'max_length' => static fn (array $p): RuleInterface => new MaxLengthRule(self::natural('max_length', self::one('max_length', $p))),
            'email' => static fn (array $p): RuleInterface => self::none('email', $p, new EmailRule()),
            'pattern' => static fn (array $p): RuleInterface => new PatternRule(self::atLeastOne('pattern', $p) ? implode(',', $p) : ''),
            'in' => static fn (array $p): RuleInterface => new InRule(self::atLeastOne('in', $p) ? $p : []),
            'integer_between' => static fn (array $p): RuleInterface => self::between($p),
            'uuid' => static fn (array $p): RuleInterface => self::none('uuid', $p, new UuidRule()),
        ];
    }

    /** @param \Closure(list<string>): RuleInterface $factory reçoit les paramètres découpés */
    public function register(string $name, \Closure $factory): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('Nom de règle invalide : « %s » (minuscules, chiffres et _ ; commence par une lettre).', $name));
        }
        if (isset($this->factories[$name])) {
            throw new \InvalidArgumentException(sprintf('La règle « %s » existe déjà.', $name));
        }
        $this->factories[$name] = $factory;
    }

    public function create(string $spec): RuleInterface
    {
        [$name, $raw] = str_contains($spec, ':') ? explode(':', $spec, 2) : [$spec, null];
        $factory = $this->factories[$name] ?? throw new \InvalidArgumentException(sprintf('Règle de validation inconnue : « %s ».', $name));

        $rule = $factory($raw === null ? [] : explode(',', $raw));
        if (!$rule instanceof RuleInterface || $rule->name() !== $name) {
            throw new \LogicException(sprintf('La fabrique de la règle « %s » doit renvoyer une RuleInterface nommée « %s ».', $name, $name));
        }

        return $rule;
    }

    /** @return list<string> noms des règles connues, fournies d'abord */
    public function names(): array
    {
        return array_keys($this->factories);
    }

    /** @param list<string> $params */
    private static function none(string $name, array $params, RuleInterface $rule): RuleInterface
    {
        if ($params !== []) {
            throw new \InvalidArgumentException(sprintf('La règle « %s » ne prend pas de paramètre.', $name));
        }

        return $rule;
    }

    /** @param list<string> $params */
    private static function one(string $name, array $params): string
    {
        if (count($params) !== 1) {
            throw new \InvalidArgumentException(sprintf('La règle « %s » attend un seul paramètre (%s:n).', $name, $name));
        }

        return $params[0];
    }

    /** @param list<string> $params */
    private static function atLeastOne(string $name, array $params): bool
    {
        if ($params === [] || $params === ['']) {
            throw new \InvalidArgumentException(sprintf('La règle « %s » attend au moins un paramètre.', $name));
        }

        return true;
    }

    private static function natural(string $name, string $value): int
    {
        if (preg_match('/^(0|[1-9][0-9]{0,8})$/', $value) !== 1) {
            throw new \InvalidArgumentException(sprintf('La règle « %s » attend un entier positif ou nul, « %s » reçu.', $name, $value));
        }

        return (int) $value;
    }

    /** @param list<string> $params */
    private static function between(array $params): RuleInterface
    {
        $integer = static fn (string $v): ?int => preg_match('/^-?(0|[1-9][0-9]{0,17})$/', $v) === 1 ? (int) $v : null;
        if (count($params) !== 2 || ($min = $integer($params[0])) === null || ($max = $integer($params[1])) === null || $min > $max) {
            throw new \InvalidArgumentException(sprintf('La règle « integer_between » attend deux entiers min,max avec min ≤ max, « %s » reçu.', implode(',', $params)));
        }

        return new IntegerBetweenRule($min, $max);
    }
}
