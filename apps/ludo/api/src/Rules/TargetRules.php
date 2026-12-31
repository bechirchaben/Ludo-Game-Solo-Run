<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Ce qui peut atteindre un personnage en dehors d'une capture par déplacement : cartes et
 * capacités adverses (règles § 3.3), pièges (§ 6.1). Porte deux passifs (§ 3.1) : la
 * Protection Arcanique du Mage et la Marche Ombragée du Voleur. Les deux autres (Trot, Armure
 * Lourde) sont dans `MoveRules`, car ils changent les coups légaux.
 *
 * Même logique que `apps/ludo/web/src/game/targets.js`, avec les mêmes cas partagés (risque R06).
 *
 * @phpstan-import-type Piece from MoveRules
 */
final class TargetRules
{
    private const PROTECTION_RANGE = 3;

    public function __construct(private readonly Track $track)
    {
    }

    /**
     * Protection Arcanique : un Mage du même joueur, sur une case sécurisée, à 3 cases au plus.
     *
     * @param list<Piece> $pieces
     * @param Piece       $target
     */
    public function isProtected(array $pieces, array $target): bool
    {
        $square = $this->track->squareOf($target['seat'], $target['progress']);
        if ($square === null) {
            return false;
        }
        foreach ($pieces as $piece) {
            if ($piece['seat'] !== $target['seat'] || $piece['character'] !== 'mage') {
                continue;
            }
            $mage = $this->track->squareOf($piece['seat'], $piece['progress']);

            return $mage !== null && $this->track->isSafe($mage) && $this->track->distance($mage, $square) <= self::PROTECTION_RANGE;
        }

        return false;
    }

    /**
     * Les 4 conditions pour qu'un adversaire puisse viser ce personnage (§ 3.3).
     *
     * @param list<Piece> $pieces
     * @param Piece       $target
     */
    public function isTargetable(array $pieces, array $target, bool $night): bool
    {
        $square = $this->track->squareOf($target['seat'], $target['progress']);

        return $square !== null
            && !$this->track->isSafe($square)
            && !$this->isProtected($pieces, $target)
            && !($night && $target['character'] === 'thief');
    }

    /** Marche Ombragée : le Voleur ne déclenche aucun piège, posé ou nocturne. */
    public function springsTraps(string $character): bool
    {
        return $character !== 'thief';
    }
}
