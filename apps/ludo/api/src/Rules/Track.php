<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Géométrie du plateau (règles § 2) : 52 cases, un couloir de finition par place.
 *
 * Un personnage est repéré par sa progression, propre à sa couleur : −1 en base, 0 à 50 sur le
 * circuit, 51 à 55 dans son couloir, 56 arrivé. Les règles ne dépendent donc pas de la couleur.
 */
final class Track
{
    public const BASE = -1;
    public const FINISH = 56;

    private const LENGTH = 52;
    private const LAST_ON_TRACK = 50;

    /** Case de départ de chaque place : Rouge, Vert, Jaune, Bleu (§ 2.2). */
    private const START_SQUARES = [1 => 0, 2 => 13, 3 => 26, 4 => 39];

    private const SAFE_SQUARES = [0, 8, 13, 21, 26, 34, 39, 47];

    /** Case absolue du circuit (0 à 51), ou null en base, dans le couloir et à l'arrivée. */
    public function squareOf(int $seat, int $progress): ?int
    {
        $start = self::START_SQUARES[$seat] ?? throw new \InvalidArgumentException('Place inconnue : ' . $seat);

        return $progress >= 0 && $progress <= self::LAST_ON_TRACK ? ($start + $progress) % self::LENGTH : null;
    }

    /** Distance entre deux cases du circuit, dans le sens le plus court (§ 2.4). */
    public function distance(int $a, int $b): int
    {
        $gap = abs($a - $b);

        return min($gap, self::LENGTH - $gap);
    }

    /** Vrai si la case b est devant la case a, par le chemin le plus court (§ 2.4). */
    public function isAhead(int $a, int $b): bool
    {
        return ($a + $this->distance($a, $b)) % self::LENGTH === $b;
    }

    public function isSafe(?int $square): bool
    {
        return in_array($square, self::SAFE_SQUARES, true);
    }
}
