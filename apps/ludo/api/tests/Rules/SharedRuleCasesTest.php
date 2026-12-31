<?php

declare(strict_types=1);

namespace Ludo\Tests\Rules;

use Ludo\Rules\AbilityRules;
use Ludo\Rules\CardRules;
use Ludo\Rules\MoveRules;
use Ludo\Rules\TargetRules;
use Ludo\Rules\Track;
use Nyx\Testing\TestCase;

/**
 * Cas de règles partagés avec le client (S2-07, ADR 008) : mêmes données, même résultat
 * attendu qu'en JavaScript (apps/ludo/web/tests/rules.test.js), risque R06.
 */
final class SharedRuleCasesTest extends TestCase
{
    /** @case RULE-T1-01 RULE-T2-01 RULE-T3-01 RULE-T4-01 RULE-T5-01 RULE-T6-01 RULE-T7-01 */
    public function testExamplesOfTheRules(): void
    {
        $this->assertSame(22, $this->check('RULE-T'), 'Nombre d\'exemples T1 à T7.');
    }

    /** @case RULE-MOVE-01 */
    public function testMovementCases(): void
    {
        $this->assertSame(20, $this->check('RULE-MOVE'), 'Nombre de cas de déplacement.');
    }

    /** Les 4 passifs, US-24 (S3-01). @case RULE-PASSIVE-01 RULE-PASSIVE-02 RULE-PASSIVE-03 RULE-PASSIVE-04 */
    public function testPassives(): void
    {
        $this->assertSame(30, $this->check('RULE-PASSIVE'), 'Nombre de cas des passifs.');
    }

    /** Les 4 capacités et leurs ciblages impossibles, US-09 (S3-02). @case RULE-ABIL-01 RULE-ABIL-02 RULE-ABIL-03 RULE-ABIL-04 */
    public function testAbilities(): void
    {
        $this->assertSame(49, $this->check('RULE-ABIL'), 'Nombre de cas des capacités.');
    }

    /** Les cartes du Paquet Jour et les pièges, US-09 (S3-03). @case RULE-CARD-01 RULE-CARD-02 RULE-CARD-03 RULE-CARD-04 */
    public function testCards(): void
    {
        $this->assertSame(52, $this->check('RULE-CARD'), 'Nombre de cas des cartes.');
    }

    /** RULE-MOVE-21 : départs, boucle du circuit et hors circuit (règles § 2.3). @case RULE-MOVE-21 */
    public function testSquares(): void
    {
        $track = new Track();
        $this->assertSame([0, 13, 26, 39], array_map(static fn (int $seat): ?int => $track->squareOf($seat, 0), [1, 2, 3, 4]));
        $this->assertSame([50, 11, 24, 37], array_map(static fn (int $seat): ?int => $track->squareOf($seat, 50), [1, 2, 3, 4]));
        $this->assertSame([null, null, null], array_map(static fn (int $progress): ?int => $track->squareOf(1, $progress), [-1, 51, 56]));
    }

    /** RULE-MOVE-22 : sur les 52 cases, on capture partout sauf sur les 8 cases sécurisées (§ 2.2). @case RULE-MOVE-22 */
    public function testCapturesEverywhereExceptOnSafeSquares(): void
    {
        $rules = new MoveRules(new Track(), new TargetRules(new Track()));
        $safe = [];
        for ($square = 0; $square < 52; ++$square) {
            // Attaquant de la place 1 ou 3, posé une case avant : l'une des deux y passe toujours.
            [$seat, $from, $other] = $square >= 1 && $square <= 50 ? [1, $square - 1, 4] : [3, ($square + 25) % 52, 2];
            $target = ['seat' => $other, 'character' => 'thief', 'progress' => ($square - [2 => 13, 4 => 39][$other] + 52) % 52];
            if ($target['progress'] === 51) {
                continue; // Cette couleur n'occupe jamais cette case.
            }
            $moves = $rules->legalMoves([['seat' => $seat, 'character' => 'mage', 'progress' => $from], $target], $seat, 1);
            if ($moves[0]['captured'] === null) {
                $safe[] = $square;
            }
        }
        $this->assertSame([0, 8, 13, 21, 26, 34, 39, 47], $safe);
    }

    private function check(string $family): int
    {
        $targets = new TargetRules(new Track());
        $rules = new MoveRules(new Track(), $targets);
        $cards = new CardRules(new Track(), $targets, $rules);
        $abilities = new AbilityRules(new Track(), $targets);
        $json = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/shared/rule-cases.json'), true, 16, JSON_THROW_ON_ERROR);
        $cases = array_filter($json['cases'], static fn (array $case): bool => str_starts_with($case['id'], $family));
        foreach ($cases as ['id' => $id, 'title' => $title, 'kind' => $kind, 'given' => $given, 'expected' => $expected]) {
            $actual = match ($kind) {
                'roll' => $rules->afterRoll($given['pieces'], $given['seat'], $given['raw'], $given['cursed'], $given['consecutiveSixes'], $given['night'] ?? false, $given['jump'] ?? false, $given['traps'] ?? []),
                'draw' => ['draws' => $rules->drawsCard($given['handCount'])],
                'extra' => ['extraRoll' => $rules->grantsExtraRoll($given['value'], $given['captured'], $given['forced'] ?? false)],
                'target' => [
                    'protected' => $targets->isProtected($given['pieces'], $given['target']),
                    'targetable' => $targets->isTargetable($given['pieces'], $given['target'], $given['night']),
                ],
                'ability' => ['targets' => $abilities->targets($given['pieces'], $given['seat'], $given['character'], $given['hands'], $given['night'])],
                'card' => ['plays' => array_map(
                    static fn (array $play): array => array_filter($play, static fn (mixed $value): bool => $value !== null),
                    $cards->plays($given['card'], $given['seat'], $given['pieces'], $given['traps'], $given['cursed'], $given['bonusTurn'], $given['night']),
                )],
                'trap' => ['springs' => $targets->springsTraps($given['character'])],
            };
            $this->assertSame($expected, $actual, $id . ' ' . $title);
        }

        return count($cases);
    }
}
