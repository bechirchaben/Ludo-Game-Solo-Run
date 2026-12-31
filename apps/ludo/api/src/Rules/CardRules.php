<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Cartes du Paquet Jour (règles § 6) : toutes les façons de jouer une carte, avec les
 * déplacements produits. La même liste sert à proposer (client) et à vérifier (serveur) : un
 * choix absent de la liste est refusé. Les effets durables (malédiction, piège, tour bonus,
 * dé choisi) sont appliqués par `GameReducer`.
 *
 * Même logique que `apps/ludo/web/src/game/card-plays.js`, avec les mêmes cas partagés (risque R06).
 *
 * Injouables ici : *Éclipse* et le Paquet Sombre, qui arrivent avec le Tour Nocturne (S3-08).
 *
 * @phpstan-import-type Piece from MoveRules
 * @phpstan-import-type Trap from MoveRules
 * @phpstan-type PlacedPiece array{seat: int, character: string, to: int}
 * @phpstan-type CardChoice array{value: int|null, square: int|null, ownCharacter: string|null, targetSeat: int|null, targetCharacter: string|null}
 * @phpstan-type CardPlay array{value: int|null, square: int|null, ownCharacter: string|null, targetSeat: int|null, targetCharacter: string|null, moves: list<PlacedPiece>}
 */
final class CardRules
{
    /** Tous les codes du contrat (CardCode). */
    public const CODES = [
        'LOADED_DIE', 'DOUBLE_SPRINT', 'REINFORCEMENT', 'CURSED_ROLL', 'FORCE_PUSH', 'STRIKE', 'PIT_TRAP', 'SPIKE_TRAP', 'ECLIPSE',
        'SHADOW_STRIKE', 'MASS_TELEPORT', 'SOUL_PACT',
    ];

    private const EXIT_VALUE = 6;
    private const PUSH = 2;
    private const STRIKE_RANGE = 3;
    private const TRAP_RANGE = 6;
    private const SQUARES = 52;

    public function __construct(
        private readonly Track $track,
        private readonly TargetRules $targets,
        private readonly MoveRules $moves,
    ) {
    }

    /**
     * Façons de jouer une carte ; aucune : carte injouable pour l'instant.
     *
     * @param list<Piece>      $pieces
     * @param list<Trap>       $traps
     * @param array<int, bool> $cursed    joueurs encore en jeu : maudit ou non
     * @param bool             $bonusTurn pendant le tour bonus de Sprint Double
     * @return list<CardPlay>
     */
    public function plays(string $card, int $seat, array $pieces, array $traps, array $cursed, bool $bonusTurn, bool $night = false): array
    {
        return match ($card) {
            'LOADED_DIE' => array_map(static fn (int $value): array => self::play(value: $value), range(1, 6)),
            'DOUBLE_SPRINT' => $bonusTurn ? [] : [self::play()],
            'REINFORCEMENT' => $this->exits($pieces, $seat),
            'CURSED_ROLL' => array_map(
                static fn (int $target): array => self::play(targetSeat: $target),
                array_keys(array_filter($cursed, static fn (bool $already, int $target): bool => $target !== $seat && !$already, ARRAY_FILTER_USE_BOTH)),
            ),
            'FORCE_PUSH' => $this->pushes($pieces, $seat, $night),
            'STRIKE' => $this->strikes($pieces, $seat, $night),
            'PIT_TRAP', 'SPIKE_TRAP' => array_map(static fn (int $square): array => self::play(square: $square), $this->freeSquares($pieces, $traps, $seat)),
            default => [],
        };
    }

    /**
     * Renfort : une sortie de base, possible dans les mêmes conditions qu'avec un 6.
     *
     * @param list<Piece> $pieces
     * @return list<CardPlay>
     */
    private function exits(array $pieces, int $seat): array
    {
        $inBase = array_column(array_filter($pieces, static fn (array $piece): bool => $piece['seat'] === $seat && $piece['progress'] === Track::BASE), 'character');
        $legal = array_column($this->moves->legalMoves($pieces, $seat, self::EXIT_VALUE), 'character');

        return array_map(
            static fn (string $character): array => self::play(ownCharacter: $character, moves: [['seat' => $seat, 'character' => $character, 'to' => 0]]),
            array_values(array_intersect($legal, $inBase)),
        );
    }

    /**
     * Poussée de Force : 2 cases en arrière, seulement vers une case vide, même sécurisée.
     *
     * @param list<Piece> $pieces
     * @return list<CardPlay>
     */
    private function pushes(array $pieces, int $seat, bool $night): array
    {
        $found = [];
        foreach ($this->enemies($pieces, $seat, $night) as $target) {
            $to = max(0, $target['progress'] - self::PUSH);
            if (!$this->moves->isOccupied($pieces, $this->track->squareOf($target['seat'], $to))) {
                $found[] = self::onPiece($target, $to);
            }
        }

        return $found;
    }

    /**
     * Frappe : retour à la base d'un adversaire à 3 cases au plus devant un de ses personnages.
     *
     * @param list<Piece> $pieces
     * @return list<CardPlay>
     */
    private function strikes(array $pieces, int $seat, bool $night): array
    {
        $from = $this->squaresOf($pieces, $seat);
        $found = [];
        foreach ($this->enemies($pieces, $seat, $night) as $target) {
            $square = (int) $this->track->squareOf($target['seat'], $target['progress']);
            foreach ($from as $own) {
                if ($this->track->distance($own, $square) <= self::STRIKE_RANGE && $this->track->isAhead($own, $square)) {
                    $found[] = self::onPiece($target, Track::BASE);
                    break;
                }
            }
        }

        return $found;
    }

    /**
     * Cases où poser un piège (§ 6.1) : ni personnage, ni piège, ni case sécurisée, à 6 cases au
     * plus d'un personnage du poseur.
     *
     * @param list<Piece> $pieces
     * @param list<Trap>  $traps
     * @return list<int>
     */
    private function freeSquares(array $pieces, array $traps, int $seat): array
    {
        $from = $this->squaresOf($pieces, $seat);
        $trapped = array_column($traps, 'square');

        return array_values(array_filter(range(0, self::SQUARES - 1), fn (int $square): bool => $from !== []
            && min(array_map(fn (int $own): int => $this->track->distance($own, $square), $from)) <= self::TRAP_RANGE
            && !$this->track->isSafe($square)
            && !in_array($square, $trapped, true)
            && !$this->moves->isOccupied($pieces, $square)));
    }

    /**
     * Personnages adverses qu'une carte peut viser (§ 3.3).
     *
     * @param list<Piece> $pieces
     * @return list<Piece>
     */
    private function enemies(array $pieces, int $seat, bool $night): array
    {
        return array_values(array_filter($pieces, fn (array $piece): bool => $piece['seat'] !== $seat && $this->targets->isTargetable($pieces, $piece, $night)));
    }

    /**
     * Cases du circuit occupées par les personnages d'une place.
     *
     * @param list<Piece> $pieces
     * @return list<int>
     */
    private function squaresOf(array $pieces, int $seat): array
    {
        $squares = [];
        foreach ($pieces as $piece) {
            $square = $this->track->squareOf($piece['seat'], $piece['progress']);
            if ($piece['seat'] === $seat && $square !== null) {
                $squares[] = $square;
            }
        }

        return $squares;
    }

    /**
     * @param Piece $target
     * @return CardPlay
     */
    private static function onPiece(array $target, int $to): array
    {
        return self::play(targetSeat: $target['seat'], targetCharacter: $target['character'], moves: [['seat' => $target['seat'], 'character' => $target['character'], 'to' => $to]]);
    }

    /**
     * @param list<PlacedPiece> $moves
     * @return CardPlay
     */
    private static function play(?int $value = null, ?int $square = null, ?string $ownCharacter = null, ?int $targetSeat = null, ?string $targetCharacter = null, array $moves = []): array
    {
        return ['value' => $value, 'square' => $square, 'ownCharacter' => $ownCharacter, 'targetSeat' => $targetSeat, 'targetCharacter' => $targetCharacter, 'moves' => $moves];
    }
}
