<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Capacités actives des personnages (règles § 3.2) : cibles possibles et effet de chacune,
 * sans état ni hasard.
 *
 * Une seule méthode sert à proposer les cibles et à vérifier celle qui est demandée : une cible
 * acceptée est toujours une cible proposée.
 *
 * Même logique que `apps/ludo/web/src/game/abilities.js`, avec les mêmes cas partagés
 * (`RULE-ABIL-`, risque R06).
 *
 * @phpstan-import-type Piece from MoveRules
 * @phpstan-type AbilityTarget array{seat: int|null, character: string|null, moves: list<Placement>}
 * @phpstan-type Placement array{seat: int, character: string, to: int}
 */
final class AbilityRules
{
    private const PUSH = 3;
    private const SWAP_RANGE = 6;
    private const STEAL_RANGE = 4;

    public function __construct(private readonly Track $track, private readonly TargetRules $targets)
    {
    }

    /**
     * Cibles possibles de la capacité d'un personnage ; aucune : capacité impossible.
     *
     * - Cheval : une seule entrée, sans place ni personnage (aucune cible à choisir) ;
     * - Chevalier et Mage : un personnage par entrée, avec les déplacements produits ;
     * - Voleur : une place par entrée, sans personnage.
     *
     * @param list<Piece>     $pieces
     * @param array<int, int> $hands  nombre de cartes par place
     * @return list<AbilityTarget>
     */
    public function targets(array $pieces, int $seat, string $character, array $hands, bool $night = false): array
    {
        foreach ($pieces as $piece) {
            if ($piece['seat'] === $seat && $piece['character'] === $character) {
                $square = $this->track->squareOf($seat, $piece['progress']);

                return $square === null ? [] : match ($character) {
                    'horse' => [['seat' => null, 'character' => null, 'moves' => []]],
                    'knight' => $this->pushes($pieces, $seat, $square, $night),
                    'mage' => $this->swaps($pieces, $piece, $square, $night),
                    'thief' => $this->victims($pieces, $seat, $square, $hands, $night),
                    default => [],
                };
            }
        }

        return [];
    }

    /**
     * Coup de Bouclier : un adversaire adjacent recule de 3 cases.
     *
     * @param list<Piece> $pieces
     * @return list<AbilityTarget>
     */
    private function pushes(array $pieces, int $seat, int $square, bool $night): array
    {
        $found = [];
        foreach ($pieces as $target) {
            $from = $this->track->squareOf($target['seat'], $target['progress']);
            if ($from === null || $target['seat'] === $seat || $this->track->distance($square, $from) !== 1 || !$this->targets->isTargetable($pieces, $target, $night)) {
                continue;
            }
            $to = max(0, $target['progress'] - self::PUSH);
            $arrival = $this->track->squareOf($target['seat'], $to);
            $present = $this->others($pieces, $arrival, [$target]);
            if ($present !== [] && !$this->track->isSafe($arrival)) {
                $found[] = self::target($target, array_map(static fn (array $piece): array => self::placed($piece, Track::BASE), [$target, ...$present]));
            } elseif ($this->canShare($present, $target['seat'], $arrival)) {
                $found[] = self::target($target, [self::placed($target, $to)]);
            }
        }

        return $found;
    }

    /**
     * Échange Téléporté : le Mage et un autre personnage, à 6 cases au plus. Chacun avance ou
     * recule sur **son** trajet : personne ne passe par-dessus sa case de départ.
     *
     * @param list<Piece> $pieces
     * @param Piece       $mage
     * @return list<AbilityTarget>
     */
    private function swaps(array $pieces, array $mage, int $square, bool $night): array
    {
        $found = [];
        foreach ($pieces as $target) {
            $from = $this->track->squareOf($target['seat'], $target['progress']);
            $distance = $from === null ? 0 : $this->track->distance($square, $from);
            // Distance 0 : le Mage lui-même, ou un allié sur sa case (l'échange n'aurait aucun effet).
            if ($distance === 0 || $distance > self::SWAP_RANGE || ($target['seat'] !== $mage['seat'] && !$this->targets->isTargetable($pieces, $target, $night))) {
                continue;
            }
            $step = $this->track->isAhead($square, $from) ? $distance : -$distance;
            $mageTo = $mage['progress'] + $step;
            $targetTo = $target['progress'] - $step;
            if (
                $this->track->squareOf($mage['seat'], $mageTo) !== null
                && $this->track->squareOf($target['seat'], $targetTo) !== null
                && $this->canShare($this->others($pieces, $from, [$mage, $target]), $mage['seat'], $from)
                && $this->canShare($this->others($pieces, $square, [$mage, $target]), $target['seat'], $square)
            ) {
                $found[] = self::target($target, [self::placed($mage, $mageTo), self::placed($target, $targetTo)]);
            }
        }

        return $found;
    }

    /**
     * Vol à la Tire : les adversaires qui ont une carte et un personnage ciblable à 4 cases au plus.
     *
     * @param list<Piece>     $pieces
     * @param array<int, int> $hands
     * @return list<AbilityTarget>
     */
    private function victims(array $pieces, int $seat, int $square, array $hands, bool $night): array
    {
        if (($hands[$seat] ?? 0) >= MoveRules::HAND_LIMIT) {
            return [];
        }
        $seats = [];
        foreach ($pieces as $target) {
            $from = $this->track->squareOf($target['seat'], $target['progress']);
            if (
                $from !== null && $target['seat'] !== $seat && ($hands[$target['seat']] ?? 0) > 0
                && $this->track->distance($square, $from) <= self::STEAL_RANGE && $this->targets->isTargetable($pieces, $target, $night)
            ) {
                $seats[] = $target['seat'];
            }
        }

        return array_map(static fn (int $victim): array => ['seat' => $victim, 'character' => null, 'moves' => []], array_values(array_unique($seats)));
    }

    /**
     * Un personnage de cette place peut-il rejoindre ceux-ci ? Jamais trois du même joueur sur
     * une case, et jamais deux joueurs ensemble hors d'une case sécurisée (§ 5.1 et 5.2).
     *
     * @param list<Piece> $present
     */
    private function canShare(array $present, int $seat, ?int $square): bool
    {
        $allies = count(array_filter($present, static fn (array $piece): bool => $piece['seat'] === $seat));

        return $allies < 2 && ($allies === count($present) || $this->track->isSafe($square));
    }

    /**
     * Personnages d'une case, sans ceux que la capacité déplace.
     *
     * @param list<Piece> $pieces
     * @param list<Piece> $moving
     * @return list<Piece>
     */
    private function others(array $pieces, ?int $square, array $moving): array
    {
        return array_values(array_filter(
            $pieces,
            fn (array $piece): bool => !in_array($piece, $moving, true) && $this->track->squareOf($piece['seat'], $piece['progress']) === $square,
        ));
    }

    /**
     * @param Piece        $piece
     * @param list<Placement> $moves
     * @return AbilityTarget
     */
    private static function target(array $piece, array $moves): array
    {
        return ['seat' => $piece['seat'], 'character' => $piece['character'], 'moves' => $moves];
    }

    /**
     * @param Piece $piece
     * @return Placement
     */
    private static function placed(array $piece, int $to): array
    {
        return ['seat' => $piece['seat'], 'character' => $piece['character'], 'to' => $to];
    }
}
