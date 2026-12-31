<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Règles de déplacement (règles § 2 à 5), sans état ni hasard : valeur du dé, coups légaux,
 * lancer supplémentaire, pioche, coup automatique.
 *
 * Même logique que `apps/ludo/web/src/game/rules.js`, qui calcule l'aperçu côté client. Les
 * deux passent les cas de `apps/ludo/shared/rule-cases.json` : une divergence fait échouer
 * un test (risque R06).
 *
 * @phpstan-type Piece array{seat: int, character: string, progress: int}
 * @phpstan-type Captured array{seat: int, character: string}
 * @phpstan-type LegalMove array{character: string, to: int, captured: Captured|null}
 */
final class MoveRules
{
    /** Ordre des personnages dans la liste des coups ; départage aussi le coup automatique (§ 8). */
    public const CHARACTERS = ['horse', 'knight', 'mage', 'thief'];

    private const EXIT_VALUE = 6;
    public const HAND_LIMIT = 4;

    public function __construct(private readonly Track $track)
    {
    }

    /** Valeur du dé : le tirage, divisé par 2 (arrondi au supérieur) si le joueur est maudit (§ 4.4). */
    public function dieValue(int $raw, bool $cursed): int
    {
        return $cursed ? intdiv($raw + 1, 2) : $raw;
    }

    /** Un 6 ou une capture donnent un seul lancer supplémentaire (§ 4.3). */
    public function grantsExtraRoll(int $value, bool $captured): bool
    {
        return $value === self::EXIT_VALUE || $captured;
    }

    /** Une main pleine ne pioche pas (§ 4.3). */
    public function drawsCard(int $handCount): bool
    {
        return $handCount < self::HAND_LIMIT;
    }

    /**
     * Suite d'un lancer (§ 4.3) : troisième 6 (le tour finit), aucun coup, ou choix d'un coup.
     *
     * @param list<Piece> $pieces
     * @param bool        $night  pendant le Tour Nocturne (jamais avant S3-08)
     * @param bool        $jump   Saut d'Obstacle joué à ce tour (§ 3.2)
     * @return array{value: int, outcome: 'three_sixes'|'no_move'|'move', moves: list<LegalMove>}
     */
    public function afterRoll(array $pieces, int $seat, int $raw, bool $cursed, int $consecutiveSixes, bool $night = false, bool $jump = false): array
    {
        $value = $this->dieValue($raw, $cursed);
        if ($value === self::EXIT_VALUE && $consecutiveSixes === 2) {
            return ['value' => $value, 'outcome' => 'three_sixes', 'moves' => []];
        }
        $moves = $this->legalMoves($pieces, $seat, $value, $night, $jump);

        return ['value' => $value, 'outcome' => $moves === [] ? 'no_move' : 'move', 'moves' => $moves];
    }

    /**
     * Coups légaux d'un joueur (§ 5.1), au plus un par personnage.
     *
     * @param list<Piece> $pieces
     * @return list<LegalMove>
     */
    public function legalMoves(array $pieces, int $seat, int $value, bool $night = false, bool $jump = false): array
    {
        $moves = [];
        foreach (self::CHARACTERS as $character) {
            foreach ($pieces as $piece) {
                if ($piece['seat'] === $seat && $piece['character'] === $character) {
                    $moves[] = $this->moveOf($pieces, $piece, $value, $night, $jump);
                }
            }
        }

        return array_values(array_filter($moves));
    }

    /**
     * Coup joué à l'expiration du minuteur (§ 8) : le personnage le plus avancé ; à égalité,
     * l'ordre des personnages. Déterministe, donc identique au rejeu.
     *
     * @param list<Piece>               $pieces
     * @param non-empty-list<LegalMove> $moves
     */
    public function automaticMove(array $pieces, int $seat, array $moves): string
    {
        $progress = [];
        foreach ($pieces as $piece) {
            if ($piece['seat'] === $seat) {
                $progress[$piece['character']] = $piece['progress'];
            }
        }
        $best = $moves[0]['character'];
        foreach ($moves as ['character' => $character]) {
            // Strictement plus avancé : à égalité, le premier dans l'ordre des personnages reste.
            if ($progress[$character] > $progress[$best]) {
                $best = $character;
            }
        }

        return $best;
    }

    /**
     * Coup d'un personnage, ou null s'il est illégal.
     *
     * @param list<Piece> $pieces
     * @param Piece       $piece
     * @return LegalMove|null
     */
    private function moveOf(array $pieces, array $piece, int $value, bool $night, bool $jump): ?array
    {
        ['seat' => $seat, 'character' => $character, 'progress' => $from] = $piece;
        if ($from === Track::BASE && $value !== self::EXIT_VALUE) {
            return null;
        }
        // Le 6 est consommé par la sortie : le personnage est posé sur sa case de départ.
        $to = $from === Track::BASE ? 0 : $from + $this->distance($character, $value, $night);
        // Arrivée exacte seulement ; un personnage déjà arrivé dépasse toujours.
        if ($to > Track::FINISH) {
            return null;
        }
        // Saut d'Obstacle : le Cheval franchit un blocage, un seul, sans pouvoir s'y arrêter (§ 3.2).
        $jumps = $jump && $character === 'horse' ? 1 : 0;
        for ($step = $from + 1; $step <= $to; ++$step) {
            if ($this->isBlocked($pieces, $seat, $this->track->squareOf($seat, $step))) {
                if ($jumps === 0 || $step === $to) {
                    return null;
                }
                --$jumps;
            }
        }

        $square = $this->track->squareOf($seat, $to);
        $allies = 0;
        $target = null;
        foreach ($this->occupants($pieces, $square) as $other) {
            if ($other['seat'] === $seat) {
                ++$allies;
            } elseif (!$this->track->isSafe($square)) {
                $target ??= ['seat' => $other['seat'], 'character' => $other['character']];
            }
        }
        // Armure Lourde : un Chevalier ne se capture par déplacement qu'avec un 6 (§ 3.1).
        if ($allies === 2 || ($target !== null && $target['character'] === 'knight' && $value !== self::EXIT_VALUE)) {
            return null;
        }

        return ['character' => $character, 'to' => $to, 'captured' => $target];
    }

    /**
     * Cases parcourues (§ 4.4) : la valeur du dé, plus une pour le Cheval si elle est impaire
     * (Trot), plus une pour le Voleur la nuit (Marche Ombragée).
     */
    private function distance(string $character, int $value, bool $night): int
    {
        return match ($character) {
            'horse' => $value + $value % 2,
            'thief' => $night ? $value + 1 : $value,
            default => $value,
        };
    }

    /**
     * Personnages présents sur une case du circuit ; aucun hors du circuit (case null).
     *
     * @param list<Piece> $pieces
     * @return list<Piece>
     */
    private function occupants(array $pieces, ?int $square): array
    {
        return $square === null ? [] : array_values(array_filter(
            $pieces,
            fn (array $piece): bool => $this->track->squareOf($piece['seat'], $piece['progress']) === $square,
        ));
    }

    /**
     * Vrai si deux personnages d'un même adversaire occupent la case.
     *
     * @param list<Piece> $pieces
     */
    private function isBlocked(array $pieces, int $seat, ?int $square): bool
    {
        $seats = array_filter(array_column($this->occupants($pieces, $square), 'seat'), static fn (int $other): bool => $other !== $seat);

        return count(array_unique($seats)) < count($seats);
    }
}
