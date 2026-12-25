<?php

declare(strict_types=1);

namespace Nyx\Routing;

/**
 * Types admis pour un paramètre de route : `{itemId:int}`, `{code:alpha}`…
 *
 * Chaque type donne une expression régulière (le motif d'un segment) et une conversion.
 * Une valeur qui passe le motif mais pas la conversion (entier trop grand) ne correspond
 * pas : le routeur répond 404 au lieu d'appeler le contrôleur avec une valeur fausse.
 */
enum ParameterType: string
{
    /** Entier positif ou nul, sans zéro initial (« 042 » est refusé : une seule écriture par valeur). */
    case INT = 'int';
    /** Lettres ASCII seules, majuscules ou minuscules. */
    case ALPHA = 'alpha';
    /** UUID écrit en 8-4-4-4-12 chiffres hexadécimaux, rendu en minuscules. */
    case UUID = 'uuid';
    /** Minuscules et chiffres, groupes séparés par un seul tiret : « regles-v2 ». */
    case SLUG = 'slug';

    /** Motif d'un segment, sans délimiteur ni ancre (le routeur assemble le chemin entier). */
    public function regex(): string
    {
        return match ($this) {
            self::INT => '0|[1-9][0-9]{0,18}',
            self::ALPHA => '[A-Za-z]+',
            self::UUID => '[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}',
            self::SLUG => '[a-z0-9]+(?:-[a-z0-9]+)*',
        };
    }

    /** Convertit une valeur qui a passé le motif ; null si elle reste invalide (dépassement d'entier). */
    public function cast(string $raw): int|string|null
    {
        return match ($this) {
            self::INT => self::toInt($raw),
            self::UUID => strtolower($raw),
            self::ALPHA, self::SLUG => $raw,
        };
    }

    private static function toInt(string $raw): ?int
    {
        // 19 chiffres peuvent dépasser PHP_INT_MAX : filter_var le détecte, un (int) l'aurait tronqué.
        $value = filter_var($raw, FILTER_VALIDATE_INT);

        return is_int($value) ? $value : null;
    }
}
