<?php

declare(strict_types=1);

namespace Nyx\Validation;

/**
 * Vérifie un tableau de données (le corps JSON) contre une description par champ :
 *
 * ```php
 * $data = $validator->validate($request->body(), [
 *     'nickname' => ['required', 'string', 'min_length:3', 'max_length:20', 'pattern:/^[A-Za-z0-9_-]+$/'],
 *     'avatar'   => ['in:1,2,3'],
 * ]);
 * ```
 *
 * Règles de fonctionnement :
 * - la description entière est compilée d'abord : une règle inconnue ou mal écrite est une
 *   erreur du code (InvalidArgumentException), même si les données sont valides ;
 * - **tous** les champs sont vérifiés, puis une seule ValidationException (422) les liste ;
 * - pour un champ, les règles s'appliquent dans l'ordre et **la première en échec** est retenue ;
 * - un champ absent ou `null` n'est vérifié que s'il est `required` (seule cette erreur sort) ;
 * - seuls les champs décrits et présents sont renvoyés : un champ en trop (« isAdmin ») est
 *   écarté, ce qui protège de l'affectation de masse ;
 * - rien n'est transformé : la normalisation (espaces, casse) revient à l'appelant.
 */
final class Validator
{
    public function __construct(private readonly RuleFactory $rules)
    {
    }

    /**
     * @param array<array-key, mixed>                    $data
     * @param array<string, list<string|RuleInterface>> $spec
     * @return array<string, mixed> les champs décrits et présents, inchangés
     * @throws ValidationException 422 si au moins un champ est invalide
     */
    public function validate(array $data, array $spec): array
    {
        $compiled = [];
        foreach ($spec as $field => $rules) {
            $compiled[$field] = $this->compile((string) $field, $rules);
        }

        $valid = [];
        $fields = [];
        $messages = [];
        foreach ($compiled as $field => $rules) {
            $value = $data[$field] ?? null;

            $failed = $value === null ? self::requiredRule($rules) : self::firstFailure($rules, $value);
            if ($failed !== null) {
                $fields[$field] = [$failed->name()];
                $messages[$field] = [$failed->message()];
            } elseif ($value !== null) {
                $valid[$field] = $value;
            }
        }

        if ($fields !== []) {
            throw new ValidationException($fields, $messages);
        }

        return $valid;
    }

    /** @return list<RuleInterface> */
    private function compile(string $field, mixed $rules): array
    {
        if (!is_array($rules)) {
            throw new \InvalidArgumentException(sprintf('Validation du champ « %s » : une liste de règles est attendue, %s reçu.', $field, get_debug_type($rules)));
        }

        $compiled = [];
        foreach ($rules as $rule) {
            $compiled[] = match (true) {
                $rule instanceof RuleInterface => $rule,
                is_string($rule) => $this->rules->create($rule),
                default => throw new \InvalidArgumentException(sprintf('Validation du champ « %s » : règle invalide (%s), texte ou RuleInterface attendu.', $field, get_debug_type($rule))),
            };
        }

        return $compiled;
    }

    /** @param list<RuleInterface> $rules */
    private static function requiredRule(array $rules): ?RuleInterface
    {
        foreach ($rules as $rule) {
            if ($rule->name() === 'required') {
                return $rule;
            }
        }

        return null;
    }

    /** @param list<RuleInterface> $rules */
    private static function firstFailure(array $rules, mixed $value): ?RuleInterface
    {
        foreach ($rules as $rule) {
            if (!$rule->passes($value)) {
                return $rule;
            }
        }

        return null;
    }
}
