<?php

declare(strict_types=1);

namespace Ludo\Tests\Rules;

use Ludo\Game\InitialDealer;
use Ludo\Rules\AbilityRules;
use Ludo\Rules\CardRules;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameReducer;
use Ludo\Rules\GameState;
use Ludo\Rules\IllegalActionException;
use Ludo\Rules\MoveRules;
use Ludo\Rules\TargetRules;
use Ludo\Rules\Track;
use Ludo\Rules\Transition;
use Nyx\Testing\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Moteur de règles (S2-07) : déroulement du tour, action automatique, départs, fin de partie,
 * sérialisation et rejeu. Aucun accès à la base ni au réseau.
 */
final class GameEngineTest extends TestCase
{
    private const DECKS = [
        'day' => ['STRIKE', 'STRIKE', 'STRIKE', 'ECLIPSE', 'ECLIPSE', 'REINFORCEMENT', 'REINFORCEMENT', 'CURSED_ROLL', 'CURSED_ROLL', 'PIT_TRAP', 'PIT_TRAP', 'SPIKE_TRAP', 'LOADED_DIE', 'DOUBLE_SPRINT', 'FORCE_PUSH'],
        'dark' => ['SOUL_PACT', 'SOUL_PACT', 'SHADOW_STRIKE'],
    ];

    private ScriptedEngine $dice;
    private GameReducer $reducer;
    private GameEngine $engine;

    public function setUp(): void
    {
        $this->dice = new ScriptedEngine();
        $rules = $this->moves();
        $this->reducer = new GameReducer($rules, new Track());
        $this->engine = new GameEngine($rules, $this->abilities(), $this->cards(), $this->reducer, new Randomizer($this->dice));
    }

    /** RULE-TURN-01 : lancement, puis pioche du premier joueur (P5, T4). @case RULE-TURN-01 */
    public function testStart(): void
    {
        $started = $this->started(3, 2);

        $this->assertSame(['game_started', 'card_drawn'], $this->types($started));
        $this->assertSame([1, 2, 'action'], [$started->state->round, $started->state->turn['seat'], $started->state->turn['state']]);
        $this->assertSame([2, 3, 2], $this->handCounts($started->state));
        $this->assertCount(12, $started->state->pieces);
        $this->assertSame([-1], array_values(array_unique(array_column($started->state->pieces, 'progress'))));
        // La carte piochée reste secrète.
        $this->assertSame([], $started->events[1]->params);
        $this->assertSame('PIT_TRAP', ($started->events[1]->randomness ?? [])['card'] ?? null);
    }

    /** RULE-TURN-02 : sans 6 et tout en base, le tour passe au suivant, qui pioche (T12). @case RULE-TURN-02 */
    public function testNoLegalMoveEndsTheTurn(): void
    {
        $after = $this->roll($this->started(3, 3)->state, 3, 5);

        $this->assertSame(['dice_rolled', 'turn_ended', 'card_drawn'], $this->types($after));
        $this->assertSame(['reason' => 'no_move'], $after->events[1]->params);
        $this->assertSame([1, 'action', null], [$after->state->turn['seat'], $after->state->turn['state'], $after->state->turn['dice']]);
        // Le tour de table part du premier joueur (place 3), pas de la place 1.
        $this->assertSame(1, $after->state->round);
        $this->assertSame(2, $this->roll($this->roll($after->state, 1, 1)->state, 2, 1)->state->round);
    }

    /** RULE-TURN-03 : un 6 sort un personnage, puis donne un lancer supplémentaire sans pioche (T17). @case RULE-TURN-03 */
    public function testSixGrantsAnExtraRoll(): void
    {
        $rolled = $this->roll($this->started()->state, 1, 6);
        $this->assertSame(['move', ['raw' => 6, 'value' => 6, 'forced' => false]], [$rolled->state->turn['state'], $rolled->state->turn['dice']]);

        $moved = $this->engine->move($rolled->state, 1, 'mage');
        $this->assertSame(['piece_moved'], $this->types($moved));
        $this->assertSame(['bonus_roll', 0, 3], [$moved->state->turn['state'], $this->progress($moved->state, 1, 'mage'), $this->handCounts($moved->state)[0]]);

        $second = $this->engine->move($this->roll($moved->state, 1, 4)->state, 1, 'mage');
        $this->assertSame(['piece_moved', 'turn_ended', 'card_drawn'], $this->types($second));
        $this->assertSame([4, 2], [$this->progress($second->state, 1, 'mage'), $second->state->turn['seat']]);
    }

    /** RULE-TURN-04 : 6, 6, 6 : le 3e n'est pas joué, les deux premiers restent acquis (T11). @case RULE-T6-01 RULE-TURN-04 */
    public function testThreeSixes(): void
    {
        $state = $this->started()->state;
        $state = $this->engine->move($this->roll($state, 1, 6)->state, 1, 'mage')->state;
        $state = $this->engine->move($this->roll($state, 1, 6)->state, 1, 'mage')->state;
        $third = $this->roll($state, 1, 6);

        $this->assertSame(['dice_rolled', 'turn_ended', 'card_drawn'], $this->types($third));
        $this->assertSame(['reason' => 'three_sixes'], $third->events[1]->params);
        $this->assertSame([6, 2], [$this->progress($third->state, 1, 'mage'), $third->state->turn['seat']]);
    }

    /** RULE-TURN-05 : un lancer sans 6 entre deux remet la série à zéro. @case RULE-TURN-05 */
    public function testSixesMustBeConsecutive(): void
    {
        // 6, 6, puis 4 avec capture : le lancer supplémentaire vient de la capture.
        $state = $this->board([[1, 'mage', 16], [2, 'mage', 7]]);
        $state->turn['consecutiveSixes'] = 2;
        $captured = $this->engine->move($this->roll($state, 1, 4)->state, 1, 'mage');
        $this->assertSame(['bonus_roll', 0], [$captured->state->turn['state'], $captured->state->turn['consecutiveSixes']]);
        // Le 6 suivant est donc le premier d'une nouvelle série : il se joue.
        $this->assertSame('move', $this->roll($captured->state, 1, 6)->state->turn['state']);
    }

    /** RULE-TURN-06 : capture : retour à la base, une carte et un lancer supplémentaire (§ 5.2). @case RULE-TURN-06 */
    public function testCaptureReward(): void
    {
        $state = $this->board([[1, 'mage', 16], [2, 'mage', 7]]);
        $captured = $this->engine->move($this->roll($state, 1, 4)->state, 1, 'mage');

        $this->assertSame(['piece_moved', 'card_drawn'], $this->types($captured));
        $this->assertSame(['character' => 'mage', 'to' => 20, 'captured' => ['seat' => 2, 'character' => 'mage'], 'trap' => null], $captured->events[0]->params);
        $this->assertSame([20, -1, 'bonus_roll'], [$this->progress($captured->state, 1, 'mage'), $this->progress($captured->state, 2, 'mage'), $captured->state->turn['state']]);

        // Main pleine : le lancer supplémentaire reste, la carte non.
        $state->players[1]['hand'] = ['STRIKE', 'STRIKE', 'ECLIPSE', 'ECLIPSE'];
        $full = $this->engine->move($this->roll($state, 1, 4)->state, 1, 'mage');
        $this->assertSame([['piece_moved'], 'bonus_roll'], [$this->types($full), $full->state->turn['state']]);
    }

    /** RULE-TURN-07 : la malédiction ne vaut que pour un lancer (T7). @case RULE-T7-01 RULE-TURN-07 */
    public function testCurseLastsOneRoll(): void
    {
        $state = $this->board([[1, 'mage', 10]]);
        $state->players[1]['cursed'] = true;
        $rolled = $this->roll($state, 1, 6);

        $this->assertSame(['raw' => 6, 'value' => 3, 'forced' => false], $rolled->events[0]->params);
        $this->assertSame([['raw' => 6, 'value' => 3, 'forced' => false], false], [$rolled->state->turn['dice'], $rolled->state->players[1]['cursed']]);
        $this->assertSame('turn_ended', $this->types($this->engine->move($rolled->state, 1, 'mage'))[1] ?? null);
    }

    /** RULE-TURN-08 : main pleine, pas de pioche ; paquet vide, la défausse est remélangée (§ 6.1). @case RULE-T5-01 RULE-TURN-08 */
    public function testDrawing(): void
    {
        $state = $this->started()->state;
        $state->players[2]['hand'] = ['STRIKE', 'STRIKE', 'ECLIPSE', 'ECLIPSE'];
        $this->assertSame(['dice_rolled', 'turn_ended'], $this->types($this->roll($state, 1, 1)));

        $state = $this->started()->state;
        $state->decks['day'] = ['draw' => [], 'discard' => ['ECLIPSE', 'STRIKE']];
        $this->dice->willRoll(1, 1);
        $drawn = $this->engine->roll($state, 1);
        $randomness = $drawn->events[2]->randomness ?? [];
        $this->assertCount(2, (array) ($randomness['reshuffled'] ?? null));
        $this->assertSame([1, 0], [count($drawn->state->decks['day']['draw']), count($drawn->state->decks['day']['discard'])]);
        $this->assertSame($drawn->state->toArray()['decks'], $this->reducer->apply($this->reducer->apply($this->reducer->apply($state, $drawn->events[0]), $drawn->events[1]), $drawn->events[2])->decks);

        // Ni pioche ni défausse : le tour commence quand même, sans carte.
        $state->decks['day'] = ['draw' => [], 'discard' => []];
        $this->assertSame(['dice_rolled', 'turn_ended'], $this->types($this->roll($state, 1, 1)));
    }

    /** RULE-TURN-09 : actions refusées, dans l'ordre des contrôles, sans aucun tirage (X1, X2, X5, X6, X11, X16). @case RULE-TURN-09 */
    public function testIllegalActions(): void
    {
        $state = $this->board([[1, 'mage', 54], [1, 'thief', 10]]);
        $this->assertRefused('NOT_YOUR_TURN', fn () => $this->engine->roll($state, 2));
        $this->assertRefused('WRONG_PHASE', fn () => $this->engine->move($state, 1, 'thief'));
        $this->assertRefused('PLAYER_NOT_ACTIVE', fn () => $this->engine->roll($state, 4));

        $rolled = $this->roll($state, 1, 3)->state;
        $this->assertRefused('WRONG_PHASE', fn () => $this->engine->roll($rolled, 1));
        $this->assertRefused('NOT_YOUR_TURN', fn () => $this->engine->move($rolled, 3, 'mage'));
        $this->assertRefused('ILLEGAL_MOVE', fn () => $this->engine->move($rolled, 1, 'mage'));
        $this->assertRefused('ILLEGAL_MOVE', fn () => $this->engine->move($rolled, 1, 'dragon'));

        $finished = $this->engine->abandon($this->engine->abandon($state, 2)->state, 3)->state;
        $this->assertRefused('GAME_NOT_IN_PROGRESS', fn () => $this->engine->roll($finished, 1));
        $this->assertRefused('GAME_NOT_IN_PROGRESS', fn () => $this->engine->timeout($finished));
        $this->assertRefused('GAME_NOT_IN_PROGRESS', fn () => $this->engine->abandon($finished, 1));
    }

    /** RULE-AUTO-01 : à l'expiration, lancer puis coup du plus avancé ; égalité : Cheval d'abord (§ 8). @case RULE-AUTO-01 */
    public function testAutomaticAction(): void
    {
        $state = $this->board([[1, 'horse', -1], [1, 'knight', 10], [1, 'mage', 30], [1, 'thief', 30]]);
        $this->dice->willRoll(6);
        $rolled = $this->engine->timeout($state);
        $this->assertSame([['dice_rolled'], true, 'move'], [$this->types($rolled), $rolled->events[0]->isAutomatic, $rolled->state->turn['state']]);

        $moved = $this->engine->timeout($rolled->state);
        $this->assertSame([['piece_moved'], true, 36, 30], [$this->types($moved), $moved->events[0]->isAutomatic, $this->progress($moved->state, 1, 'mage'), $this->progress($moved->state, 1, 'thief')]);
        // Lancer supplémentaire : lui aussi automatique.
        $this->dice->willRoll(2);
        $this->assertSame(['dice_rolled'], $this->types($this->engine->timeout($moved->state)));

        // Le plus avancé ne peut pas bouger : le suivant joue.
        $blocked = $this->board([[1, 'knight', 10], [1, 'mage', 55]]);
        $this->assertSame(13, $this->progress($this->engine->timeout($this->roll($blocked, 1, 3)->state)->state, 1, 'knight'));
    }

    /** RULE-AUTO-02 : trois tours automatiques de suite excluent le joueur, la partie continue (§ 9.1). @case RULE-AUTO-02 */
    public function testExclusionAfterThreeAutomaticTurns(): void
    {
        $state = $this->started()->state;
        for ($turn = 1; $turn <= 2; ++$turn) {
            $state = $this->auto($state, 1)->state;
            $this->assertSame($turn, $state->players[1]['autoTurns']);
            $state = $this->roll($this->roll($state, 2, 1)->state, 3, 1)->state;
        }
        $excluded = $this->auto($state, 1);

        // La place 2 a déjà 4 cartes : elle ne pioche pas.
        $this->assertSame(['dice_rolled', 'player_excluded', 'turn_ended'], $this->types($excluded));
        $this->assertSame(['excluded', [], [2, 3]], [$excluded->state->players[1]['status'], $excluded->state->players[1]['hand'], $excluded->state->activeSeats()]);
        $this->assertSame([2, null], [$excluded->state->turn['seat'], $excluded->state->result]);
        $this->assertCount(8, $excluded->state->pieces);
        // Le tour de table repart de la place 2, sans le joueur exclu.
        $next = $this->roll($this->roll($excluded->state, 2, 1)->state, 3, 1)->state;
        $this->assertSame([2, 4], [$next->turn['seat'], $next->round]);
    }

    /** RULE-AUTO-03 : une seule décision dans le tour remet le compteur à zéro (§ 9.1). @case RULE-AUTO-03 */
    public function testOneDecisionResetsTheCounter(): void
    {
        $state = $this->board([[1, 'mage', 10]]);
        $state->players[1]['autoTurns'] = 2;
        $this->dice->willRoll(3);
        $rolledByServer = $this->engine->timeout($state)->state;
        $after = $this->engine->move($rolledByServer, 1, 'mage')->state;
        $this->assertSame([0, 'active'], [$after->players[1]['autoTurns'], $after->players[1]['status']]);

        $rolledByPlayer = $this->roll($state, 1, 3)->state;
        $this->assertSame(0, $this->engine->timeout($rolledByPlayer)->state->players[1]['autoTurns']);

        // Le joueur décide, puis laisse passer son lancer supplémentaire : le tour reste décidé.
        $bonus = $this->engine->move($this->roll($state, 1, 6)->state, 1, 'mage')->state;
        $this->dice->willRoll(3);
        $this->assertSame([0, 2], [($end = $this->engine->timeout($this->engine->timeout($bonus)->state)->state)->players[1]['autoTurns'], $end->turn['seat']]);
    }

    /** RULE-END-01 : le 2e personnage arrivé termine la partie, même sur un 6 (§ 9.3). @case RULE-END-01 */
    public function testVictory(): void
    {
        $state = $this->board([[1, 'horse', -1], [1, 'knight', 10], [1, 'mage', 56], [1, 'thief', 50], [2, 'mage', 30], [2, 'thief', 40], [3, 'mage', 56], [3, 'horse', -1]]);
        $won = $this->engine->move($this->roll($state, 1, 6)->state, 1, 'thief');

        $this->assertSame(['piece_moved', 'game_finished'], $this->types($won));
        $this->assertSame(['endReason' => 'pieces_arrived', 'ranking' => [
            ['rank' => 1, 'seat' => 1, 'piecesArrived' => 2, 'finalProgress' => 122],
            ['rank' => 2, 'seat' => 3, 'piecesArrived' => 1, 'finalProgress' => 56],
            ['rank' => 3, 'seat' => 2, 'piecesArrived' => 0, 'finalProgress' => 70],
        ]], $won->state->result);

        // Le 1er personnage arrivé ne suffit pas.
        $first = $this->engine->move($this->roll($this->board([[1, 'mage', 53], [2, 'mage', 30], [3, 'mage', 40]]), 1, 3)->state, 1, 'mage');
        $this->assertSame([['piece_moved', 'turn_ended', 'card_drawn'], null], [$this->types($first), $first->state->result]);
    }

    /** RULE-END-02 : fin du 40e tour de table ; égalité départagée par l'ordre de passage (§ 9.3). @case RULE-END-02 */
    public function testRoundLimit(): void
    {
        $state = $this->board([[1, 'mage', 20], [2, 'mage', 20], [3, 'mage', 21]], 2);
        $state->round = 40;
        // Ordre de jeu : 2, 3, 1. La fin du tour de la place 3 ne termine pas le tour de table.
        $state->turn['seat'] = 3;
        $before = $this->engine->move($this->roll($state, 3, 1)->state, 3, 'mage');
        $this->assertSame([40, 1, null], [$before->state->round, $before->state->turn['seat'], $before->state->result]);

        $state->turn['seat'] = 1;
        $state->pieces = array_values(array_filter($state->pieces, static fn (array $piece): bool => $piece['character'] === 'mage'));
        $state->pieces[0]['progress'] = 19;
        $end = $this->engine->move($this->roll($state, 1, 1)->state, 1, 'mage');
        $this->assertSame(['piece_moved', 'game_finished'], $this->types($end));
        $this->assertSame([40, 'round_limit', [3, 2, 1]], [$end->state->round, $end->state->result['endReason'] ?? null, array_column($end->state->result['ranking'] ?? [], 'seat')]);
    }

    /** RULE-END-03 : abandon hors de son tour, puis pendant son tour ; le dernier présent gagne (§ 9.2). @case RULE-END-03 */
    public function testAbandon(): void
    {
        $state = $this->engine->abandon($this->started(4)->state, 3);
        $this->assertSame([['player_abandoned'], 1], [$this->types($state), $state->state->turn['seat']]);
        $this->assertCount(12, $state->state->pieces);
        $this->assertCount(2, $state->state->decks['day']['discard']);

        $during = $this->engine->abandon($state->state, 1);
        $this->assertSame([['player_abandoned', 'turn_ended', 'card_drawn'], 2], [$this->types($during), $during->state->turn['seat']]);

        $last = $this->engine->abandon($during->state, 4);
        $this->assertSame(['player_abandoned', 'game_finished'], $this->types($last));
        // Le premier parti est le dernier du classement.
        $this->assertSame(['last_player_standing', [2, 4, 1, 3]], [$last->state->result['endReason'] ?? null, array_column($last->state->result['ranking'] ?? [], 'seat')]);
    }

    /** RULE-ABIL-50 : le Saut d'Obstacle attend le Cheval pendant tout le tour, et ne sert qu'une fois (T6). @case RULE-ABIL-50 */
    public function testJumpWaitsForTheHorse(): void
    {
        // Blocages de la place 3 sur les cases 12 et 22.
        $state = $this->board([[1, 'horse', 10], [1, 'mage', 0], [3, 'knight', 38], [3, 'mage', 38], [3, 'horse', 48], [3, 'thief', 48]]);
        $this->assertSame('turn_ended', $this->types($this->roll($this->board([[1, 'horse', 10], [3, 'knight', 38], [3, 'mage', 38]]), 1, 3))[1], 'Sans capacité, le Cheval est bloqué.');

        $used = $this->engine->useAbility($state, 1, 'horse');
        $this->assertSame(['ability_used'], $this->types($used));
        $this->assertSame(['character' => 'horse', 'targetSeat' => null, 'targetCharacter' => null, 'moves' => []], $used->events[0]->params);
        $this->assertSame(['action', true, true, true], [$used->state->turn['state'], $used->state->turn['abilityUsed'], $used->state->turn['jump'], $used->state->turn['decided']]);

        // Un 6 joué avec un autre personnage : le saut reste prêt pour le lancer supplémentaire.
        $other = $this->engine->move($this->roll($used->state, 1, 6)->state, 1, 'mage');
        $this->assertSame(['bonus_roll', true, true], [$other->state->turn['state'], $other->state->turn['jump'], $other->state->turn['abilityUsed']]);
        $jumped = $this->engine->move($this->roll($other->state, 1, 6)->state, 1, 'horse');
        $this->assertSame([16, false, true], [$this->progress($jumped->state, 1, 'horse'), $jumped->state->turn['jump'], $jumped->state->turn['abilityUsed']]);

        // Le tour suivant repart sans saut ni capacité utilisée.
        $next = $this->engine->move($this->roll($used->state, 1, 2)->state, 1, 'mage')->state;
        $this->assertSame([2, false, false], [$next->turn['seat'], $next->turn['jump'], $next->turn['abilityUsed']]);
    }

    /** RULE-ABIL-51 : Coup de Bouclier et Échange Téléporté déplacent sans capture, ni carte, ni fin de tour. @case RULE-ABIL-51 */
    public function testPushAndSwap(): void
    {
        $state = $this->board([[1, 'knight', 17], [1, 'mage', 20], [2, 'mage', 5], [3, 'thief', 41]]);
        $pushed = $this->engine->useAbility($state, 1, 'knight', 2, 'mage');
        $this->assertSame([-1, -1, 'action'], [$this->progress($pushed->state, 2, 'mage'), $this->progress($pushed->state, 3, 'thief'), $pushed->state->turn['state']]);
        $this->assertSame([$this->handCounts($state), null], [$this->handCounts($pushed->state), $pushed->events[0]->randomness]);
        $this->assertSame([['seat' => 2, 'character' => 'mage', 'to' => -1], ['seat' => 3, 'character' => 'thief', 'to' => -1]], $pushed->events[0]->params['moves']);

        $swapped = $this->engine->useAbility($state, 1, 'mage', 2, 'mage');
        $this->assertSame([18, 7], [$this->progress($swapped->state, 1, 'mage'), $this->progress($swapped->state, 2, 'mage')]);
        $this->assertFalse($swapped->state->turn['jump']);
    }

    /** RULE-ABIL-52 : Vol à la Tire, carte tirée au hasard ; seul l'index est enregistré, et jamais en public. @case RULE-ABIL-52 */
    public function testSteal(): void
    {
        $state = $this->board([[1, 'thief', 20], [2, 'mage', 7]]);
        $state->players[2]['hand'] = ['ECLIPSE', 'STRIKE', 'SPIKE_TRAP'];
        $mine = $state->players[1]['hand'];
        $this->dice->willRoll(2);

        $stolen = $this->engine->useAbility($state, 1, 'thief', 2);

        $this->assertSame([['ECLIPSE', 'SPIKE_TRAP'], [...$mine, 'STRIKE']], [$stolen->state->players[2]['hand'], $stolen->state->players[1]['hand']]);
        $this->assertSame(['STRIKE', 'STRIKE', null], array_values(array_column($stolen->state->players, 'stolenCard')));
        $this->assertSame([['character' => 'thief', 'targetSeat' => 2, 'targetCharacter' => null, 'moves' => []], ['index' => 1]], [$stolen->events[0]->params, $stolen->events[0]->randomness]);
    }

    /** RULE-ABIL-53 : refus X4, X8 et X10, sans rien changer. @case RULE-ABIL-53 */
    public function testRefusedAbilities(): void
    {
        $state = $this->board([[1, 'horse', 10], [1, 'knight', 17], [2, 'mage', 5], [2, 'horse', 8]]);
        $refused = fn (GameState $from, int $seat, string $character, ?int $target = null, ?string $piece = null): string => $this->assertThrows(
            IllegalActionException::class,
            fn () => $this->engine->useAbility($from, $seat, $character, $target, $piece),
        )->errorCode;

        $this->assertSame('NOT_YOUR_TURN', $refused($state, 2, 'horse'));
        $this->assertSame('WRONG_PHASE', $refused($this->roll($state, 1, 6)->state, 1, 'horse'), 'X4 : après le lancer');
        $this->assertSame('WRONG_PHASE', $refused($this->engine->move($this->roll($state, 1, 6)->state, 1, 'horse')->state, 1, 'horse'), 'X4 : lancer supplémentaire');
        $this->assertSame('ABILITY_ALREADY_USED', $refused($this->engine->useAbility($state, 1, 'horse')->state, 1, 'knight', 2, 'mage'), 'X8');
        $this->assertSame(array_fill(0, 5, 'INVALID_TARGET'), [
            $refused($state, 1, 'mage', 2, 'mage'),
            $refused($state, 1, 'knight', 2, 'horse'),
            $refused($state, 1, 'knight', 1, 'horse'),
            $refused($state, 1, 'knight', 3, 'mage'),
            $refused($state, 1, 'knight'),
        ], 'X10');
    }

    /** RULE-ABIL-54 : une capacité est une décision, même si le lancer est ensuite automatique (§ 8). @case RULE-ABIL-54 */
    public function testAbilityIsADecision(): void
    {
        $state = $this->board([[1, 'horse', 10]]);
        $state->players[1]['autoTurns'] = 2;
        $used = $this->engine->useAbility($state, 1, 'horse')->state;
        $this->dice->willRoll(4);
        $after = $this->engine->timeout($this->engine->timeout($used)->state);
        $this->assertSame([0, 'active'], [$after->state->players[1]['autoTurns'], $after->state->players[1]['status']]);
        // L'action automatique ne joue jamais de capacité, et profite du saut déjà joué.
        $blocked = $this->board([[1, 'horse', 10], [3, 'knight', 38], [3, 'mage', 38]]);
        $this->dice->willRoll(3);
        $auto = $this->engine->timeout($this->engine->timeout($this->engine->useAbility($blocked, 1, 'horse')->state)->state);
        $this->assertSame(14, $this->progress($auto->state, 1, 'horse'));
    }

    /** RULE-ABIL-55 : une partie enregistrée avant les capacités se relit : rien n'a encore été joué. @case RULE-ABIL-55 */
    public function testStateFromBeforeAbilities(): void
    {
        $state = $this->board([[1, 'horse', 10]]);
        $old = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR);
        unset($old['turn']['abilityUsed'], $old['turn']['jump']);
        foreach (array_keys($old['players']) as $seat) {
            unset($old['players'][$seat]['stolenCard']);
        }
        $this->assertSame(var_export($state, true), var_export(GameState::fromArray($old), true));
        $old['turn']['jump'] = 'oui';
        $this->assertThrows(\UnexpectedValueException::class, static fn () => GameState::fromArray($old));
    }

    /** RULE-CARD-70 : une carte jouée va à la défausse, une seule par tour, avec une capacité dans l'ordre voulu (T5). @case RULE-CARD-70 */
    public function testPlayingACard(): void
    {
        $state = $this->board([[1, 'horse', 10], [2, 'mage', 10]]);
        $state->players[1]['hand'] = ['FORCE_PUSH', 'STRIKE', 'FORCE_PUSH'];
        $played = $this->play($state, 1, 'FORCE_PUSH', ['targetSeat' => 2, 'targetCharacter' => 'mage']);

        $this->assertSame(['card_played'], $this->types($played));
        $this->assertSame([
            'card' => 'FORCE_PUSH', 'targetSeat' => 2, 'targetCharacter' => 'mage', 'moves' => [['seat' => 2, 'character' => 'mage', 'to' => 8]],
        ], $played->events[0]->params);
        $this->assertSame([null, false], [$played->events[0]->randomness, $played->events[0]->isAutomatic]);
        $after = $played->state;
        $this->assertSame([['STRIKE', 'FORCE_PUSH'], ['FORCE_PUSH'], 8, 'action', true, true], [
            $after->players[1]['hand'], $after->decks['day']['discard'], $this->progress($after, 2, 'mage'), $after->turn['state'], $after->turn['cardPlayed'], $after->turn['decided'],
        ]);
        $this->assertRefused('CARD_ALREADY_PLAYED', fn () => $this->play($after, 1, 'STRIKE'));
        $this->assertSame('action', $this->engine->useAbility($after, 1, 'horse')->state->turn['state']);
        // Au tour suivant, une nouvelle carte est permise.
        $next = $this->engine->move($this->roll($after, 1, 2)->state, 1, 'horse')->state->turn;
        $this->assertSame([2, false], [$next['seat'], $next['cardPlayed']]);
    }

    /** RULE-CARD-71 : refus X1, X5, X7, X9 et X10, dans l'ordre des contrôles, sans rien changer. @case RULE-CARD-71 */
    public function testRefusedCards(): void
    {
        $state = $this->board([[1, 'mage', 10], [2, 'mage', 8]]);
        $state->players[1]['hand'] = ['FORCE_PUSH', 'LOADED_DIE'];
        $before = $state->toArray();
        $this->assertRefused('NOT_YOUR_TURN', fn () => $this->play($state, 2, 'STRIKE'));
        $this->assertRefused('CARD_NOT_IN_HAND', fn () => $this->play($state, 1, 'DOUBLE_SPRINT'));
        $this->assertRefused('INVALID_TARGET', fn () => $this->play($state, 1, 'FORCE_PUSH', ['targetSeat' => 2, 'targetCharacter' => 'mage']));
        $this->assertRefused('INVALID_TARGET', fn () => $this->play($state, 1, 'LOADED_DIE', ['value' => 7]));
        $this->assertRefused('INVALID_TARGET', fn () => $this->play($state, 1, 'LOADED_DIE'));
        $this->assertSame(json_encode($before, JSON_THROW_ON_ERROR), json_encode($state->toArray(), JSON_THROW_ON_ERROR));
        $moving = $this->roll($state, 1, 4)->state;
        $this->assertRefused('WRONG_PHASE', fn () => $this->play($moving, 1, 'LOADED_DIE', ['value' => 3]));
    }

    /** RULE-CARD-72 : Dé Pipé : valeur choisie, publique, sans tirage ; un 6 sort de la base mais ne relance pas (§ 6.2). @case RULE-CARD-72 */
    public function testLoadedDie(): void
    {
        $state = $this->board([]);
        $state->players[1]['hand'] = ['LOADED_DIE'];
        $loaded = $this->play($state, 1, 'LOADED_DIE', ['value' => 6])->state;
        // Aucun lancer préparé : un tirage ferait échouer le test.
        $rolled = $this->engine->roll($loaded, 1);
        $this->assertSame([['raw' => 6, 'value' => 6, 'forced' => true], null], [$rolled->events[0]->params, $rolled->events[0]->randomness]);
        $this->assertSame([null, true], [$rolled->state->turn['forced'], $rolled->state->turn['dice']['forced'] ?? null]);
        $this->assertSame(['piece_moved', 'turn_ended', 'card_drawn'], $this->types($this->engine->move($rolled->state, 1, 'mage')));

        // Une capture relance quand même, et ce lancer-là est tiré au hasard.
        $hunting = $this->board([[1, 'mage', 16], [2, 'mage', 7]]);
        $hunting->players[1]['hand'] = ['LOADED_DIE'];
        $captured = $this->engine->move($this->engine->roll($this->play($hunting, 1, 'LOADED_DIE', ['value' => 4])->state, 1)->state, 1, 'mage')->state;
        $this->assertSame('bonus_roll', $captured->turn['state']);
        $this->assertSame(['raw' => 2, 'value' => 2, 'forced' => false], $this->roll($captured, 1, 2)->events[0]->params);

        // Maudit : la valeur choisie est divisée aussi (§ 4.4) ; l'action automatique la respecte.
        $loaded->players[1]['cursed'] = true;
        $this->assertSame(['raw' => 6, 'value' => 3, 'forced' => true], $this->engine->timeout($loaded)->events[0]->params);
    }

    /** RULE-CARD-73 : Sprint Double : le même joueur rejoue sans pioche, dans le même tour de table (T3). @case RULE-CARD-73 */
    public function testDoubleSprint(): void
    {
        $state = $this->board([[3, 'mage', 10]], 1);
        $state->turn['seat'] = 3;
        $state->players[3]['hand'] = ['DOUBLE_SPRINT', 'DOUBLE_SPRINT'];
        $sprinting = $this->play($state, 3, 'DOUBLE_SPRINT')->state;
        $ended = $this->engine->move($this->roll($sprinting, 3, 2)->state, 3, 'mage');

        $this->assertSame(['piece_moved', 'turn_ended'], $this->types($ended));
        $turn = $ended->state->turn;
        $this->assertSame([3, 'action', true, false, false, 1, 1], [$turn['seat'], $turn['state'], $turn['bonus'], $turn['sprint'], $turn['cardPlayed'], $ended->state->round, count($ended->state->players[3]['hand'])]);
        $this->assertRefused('INVALID_TARGET', fn () => $this->play($ended->state, 3, 'DOUBLE_SPRINT'));

        // Après le tour bonus, le tour de table continue normalement.
        $next = $this->engine->move($this->roll($ended->state, 3, 2)->state, 3, 'mage');
        $this->assertSame([['piece_moved', 'turn_ended', 'card_drawn'], 1, false, 2], [$this->types($next), $next->state->turn['seat'], $next->state->turn['bonus'], $next->state->round]);

        // Un joueur qui abandonne ne rejoue pas.
        $this->assertSame([1, false], [$this->engine->abandon($sprinting, 3)->state->turn['seat'], $this->engine->abandon($sprinting, 3)->state->turn['bonus']]);
    }

    /** RULE-CARD-74 : Sprint Double au dernier tour de table : le tour bonus est joué avant la fin (§ 7, § 9.3). @case RULE-CARD-74 */
    public function testSprintOnTheLastRound(): void
    {
        $state = $this->board([]);
        $state->round = 40;
        $state->turn['seat'] = 3;
        $state->players[3]['hand'] = ['DOUBLE_SPRINT'];
        $bonus = $this->roll($this->play($state, 3, 'DOUBLE_SPRINT')->state, 3, 1);
        $this->assertSame([null, 3], [$bonus->state->result, $bonus->state->turn['seat']]);
        $this->assertSame(['dice_rolled', 'game_finished'], $this->types($this->roll($bonus->state, 3, 1)));
    }

    /** RULE-CARD-75 : pièges posés, visibles, retirés après avoir servi ; Case à Pics (§ 6.1). @case RULE-CARD-75 */
    public function testSpikeTrap(): void
    {
        $state = $this->board([[1, 'mage', 10], [2, 'horse', 48]]);
        $state->players[1]['hand'] = ['SPIKE_TRAP'];
        $posed = $this->play($state, 1, 'SPIKE_TRAP', ['square' => 14]);
        $this->assertSame([['square' => 14, 'ownerSeat' => 1, 'card' => 'SPIKE_TRAP']], $posed->state->traps);
        $this->assertSame(['card' => 'SPIKE_TRAP', 'square' => 14, 'moves' => []], $posed->events[0]->params);

        $two = $this->board([[1, 'mage', 10]]);
        $two->traps = [['square' => 14, 'ownerSeat' => 2, 'card' => 'SPIKE_TRAP'], ['square' => 15, 'ownerSeat' => 2, 'card' => 'PIT_TRAP']];
        $sprung = $this->engine->move($this->roll($two, 1, 4)->state, 1, 'mage');
        $this->assertSame(['card' => 'SPIKE_TRAP', 'to' => 9], $sprung->events[0]->params['trap']);
        $this->assertSame([9, [15], false], [$this->progress($sprung->state, 1, 'mage'), array_column($sprung->state->traps, 'square'), $sprung->state->players[1]['skip']]);
        // Un piège évité reste en place.
        $this->assertCount(2, $this->engine->move($this->roll($two, 1, 3)->state, 1, 'mage')->state->traps);
    }

    /** RULE-CARD-76 : Fosse Piégée : le prochain tour est passé en entier, une seule fois (T1). @case RULE-CARD-76 */
    public function testPitTrap(): void
    {
        $state = $this->board([[1, 'mage', 10]]);
        $state->traps = [['square' => 14, 'ownerSeat' => 2, 'card' => 'PIT_TRAP']];
        $state->players[1]['autoTurns'] = 2;
        $sprung = $this->engine->move($this->roll($state, 1, 4)->state, 1, 'mage')->state;
        $this->assertSame([14, true, [], 2], [$this->progress($sprung, 1, 'mage'), $sprung->players[1]['skip'], $sprung->traps, $sprung->turn['seat']]);

        $sprung->players[1]['autoTurns'] = 2;
        $third = $this->roll($sprung, 2, 1)->state;
        $skipped = $this->roll($third, 3, 1);
        $this->assertSame(['dice_rolled', 'turn_ended', 'turn_skipped', 'card_drawn'], $this->types($skipped));
        $this->assertSame([1, 2, 2, false, 2], [$skipped->events[2]->seat, $skipped->state->turn['seat'], $skipped->state->round, $skipped->state->players[1]['skip'], $skipped->state->players[1]['autoTurns']]);
        $this->assertSame(count($third->players[1]['hand']), count($skipped->state->players[1]['hand']), 'Pas de pioche pendant un tour passé.');
        // Un six relance dans le tour en cours : seul le tour suivant est passé.
        $state->traps = [['square' => 16, 'ownerSeat' => 2, 'card' => 'PIT_TRAP']];
        $this->assertSame([1, 'bonus_roll'], array_values(array_intersect_key($this->engine->move($this->roll($state, 1, 6)->state, 1, 'mage')->state->turn, ['seat' => 0, 'state' => 0])));
    }

    /** RULE-CARD-77 : tours passés à la suite, tour bonus passé, et limite de 40 tours respectée. @case RULE-CARD-77 */
    public function testSkippedTurnsInARow(): void
    {
        $state = $this->board([]);
        $state->players[2]['skip'] = true;
        $state->players[3]['skip'] = true;
        $skipped = $this->roll($state, 1, 1);
        $this->assertSame([['dice_rolled', 'turn_ended', 'turn_skipped', 'turn_skipped', 'card_drawn'], 1, 2], [$this->types($skipped), $skipped->state->turn['seat'], $skipped->state->round]);

        $state->round = 40;
        // Le tour passé de la dernière place clôt la partie : la fin remplace son événement.
        $this->assertSame(['dice_rolled', 'turn_ended', 'turn_skipped', 'game_finished'], $this->types($this->roll($state, 1, 1)));

        $bonus = $this->board([]);
        $bonus->turn['sprint'] = true;
        $bonus->players[1]['skip'] = true;
        $passed = $this->roll($bonus, 1, 1);
        $this->assertSame([['dice_rolled', 'turn_ended', 'turn_skipped', 'card_drawn'], 2], [$this->types($passed), $passed->state->turn['seat']]);
    }

    /** RULE-CARD-78 : Renfort, Lancer Maudit et Frappe ; aucun bonus de capture (§ 6.2). @case RULE-CARD-78 */
    public function testImmediateEffects(): void
    {
        $state = $this->board([[1, 'mage', 20], [2, 'knight', 10]]);
        $state->players[1]['hand'] = ['REINFORCEMENT', 'CURSED_ROLL', 'STRIKE'];
        $this->assertSame(0, $this->progress($this->play($state, 1, 'REINFORCEMENT', ['ownCharacter' => 'thief'])->state, 1, 'thief'));
        $this->assertSame([false, false, true], array_values($this->play($state, 1, 'CURSED_ROLL', ['targetSeat' => 3])->state->curses()));
        $struck = $this->play($state, 1, 'STRIKE', ['targetSeat' => 2, 'targetCharacter' => 'knight']);
        $this->assertSame([['card_played'], -1, 'action', 2], [$this->types($struck), $this->progress($struck->state, 2, 'knight'), $struck->state->turn['state'], count($struck->state->players[1]['hand'])]);
    }

    /** RULE-CARD-79 : un départ retire les pièges du joueur ; une partie d'avant les cartes se relit. @case RULE-CARD-79 */
    public function testDepartureAndOlderStates(): void
    {
        $state = $this->board([]);
        $state->traps = [['square' => 14, 'ownerSeat' => 2, 'card' => 'PIT_TRAP'], ['square' => 15, 'ownerSeat' => 3, 'card' => 'PIT_TRAP']];
        $this->assertSame([3], array_column($this->engine->abandon($state, 2)->state->traps, 'ownerSeat'));

        $state->traps = [];
        $rolled = $this->roll($this->board([[1, 'mage', 10]]), 1, 4)->state;
        foreach ([$state, $rolled] as $current) {
            $old = json_decode(json_encode($current->toArray(), JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR);
            unset($old['traps'], $old['turn']['bonus'], $old['turn']['cardPlayed'], $old['turn']['forced'], $old['turn']['sprint'], $old['turn']['dice']['forced']);
            foreach (array_keys($old['players']) as $seat) {
                unset($old['players'][$seat]['skip']);
            }
            $this->assertSame(var_export($current, true), var_export(GameState::fromArray($old), true));
        }
    }

    /**
     * RULE-REPLAY-01 : 60 parties entières jouées au hasard, une sur trois sans la limite de
     * 40 tours (pour rejouer aussi de longues parties). À chaque événement : l'historique
     * relu depuis du JSON redonne le même état, et le plateau reste cohérent.
     *
     * @case RULE-REPLAY-01
     */
    public function testWholeGamesCanBeReplayed(): void
    {
        $reasons = [];
        $used = [];
        $facts = [];
        for ($seed = 1; $seed <= 60; ++$seed) {
            $random = new Randomizer(new Xoshiro256StarStar($seed));
            $rules = $this->moves();
            $maxRounds = $seed % 3 === 0 ? 500 : 40;
            $engine = new GameEngine($rules, $this->abilities(), $this->cards(), $this->reducer, $random, $maxRounds);
            $seats = range(1, 3 + $seed % 2);
            $dealer = new InitialDealer($random);
            $current = $engine->start($dealer->deal(self::DECKS, $seats, $dealer->drawFirstSeat($seats)));
            $history = $current->events;
            $state = $current->state;
            for ($step = 0; $state->result === null; ++$step) {
                $this->assertTrue($step < 5000, 'La partie doit se terminer (graine ' . $seed . ').');
                $before = json_encode($state->toArray(), JSON_THROW_ON_ERROR);
                $current = $this->playRandomly($engine, $rules, $random, $state);
                $this->assertSame($before, json_encode($state->toArray(), JSON_THROW_ON_ERROR), 'Le moteur ne modifie pas l\'état reçu.');
                array_push($history, ...$current->events);
                foreach ($current->events as $event) {
                    if ($event->type === 'card_played') {
                        $facts[(string) $event->params['card']] = true;
                    }
                    if ($event->type === 'turn_skipped' || is_array($event->params['trap'] ?? null)) {
                        $facts[$event->type === 'turn_skipped' ? 'skipped' : 'sprung'] = true;
                    }
                    if ($event->type === 'ability_used') {
                        $used[(string) $event->params['character']] = true;
                    }
                }
                $state = $current->state;
                $this->assertBoardIsConsistent($state);
                $this->assertTrue($state->round <= $maxRounds, 'La limite de tours est respectée.');
            }
            $reasons[$state->result['endReason']] = true;

            $replayed = $this->reducer->replay(array_map($this->throughJson(...), $history));
            $this->assertSame($state->toArray()['result'], $replayed->toArray()['result']);
            $this->assertSame(json_encode($state->toArray(), JSON_THROW_ON_ERROR), json_encode($replayed->toArray(), JSON_THROW_ON_ERROR), 'Rejeu identique (graine ' . $seed . ').');
        }
        ksort($reasons);
        $this->assertSame(['last_player_standing', 'pieces_arrived', 'round_limit'], array_keys($reasons), 'Les trois fins possibles sont rencontrées.');
        ksort($used);
        $this->assertSame(['horse', 'knight', 'mage', 'thief'], array_keys($used), 'Les quatre capacités sont jouées.');
        ksort($facts);
        $this->assertSame(['CURSED_ROLL', 'DOUBLE_SPRINT', 'FORCE_PUSH', 'LOADED_DIE', 'PIT_TRAP', 'REINFORCEMENT', 'SPIKE_TRAP', 'STRIKE', 'skipped', 'sprung'], array_keys($facts), 'Chaque carte jouable est jouée, des pièges se déclenchent, des tours sont passés.');
    }

    /** RULE-REPLAY-02 : l'état relu depuis JSONB est identique, même si l'ordre des clés a changé. @case RULE-REPLAY-02 */
    public function testStateSurvivesJsonb(): void
    {
        $state = $this->board([[1, 'mage', 16], [2, 'mage', 7]]);
        $rolled = $this->roll($state, 1, 4)->state;
        $finished = $this->engine->abandon($this->engine->abandon($rolled, 2)->state, 1)->state;
        foreach ([$state, $rolled, $finished] as $original) {
            $decoded = json_decode(json_encode($original->toArray(), JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR);
            $this->assertSame(var_export($original, true), var_export(GameState::fromArray($this->reversedKeys($decoded)), true));
        }

        $broken = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR);
        unset($broken['turn']['dice']);
        $this->assertStringContainsString('dice', $this->assertThrows(\UnexpectedValueException::class, static fn () => GameState::fromArray($broken))->getMessage());
        $this->assertThrows(\LogicException::class, fn () => $this->reducer->replay([]));
    }

    private function playRandomly(GameEngine $engine, MoveRules $rules, Randomizer $random, GameState $state): Transition
    {
        $seat = $state->turn['seat'];
        $chance = $random->getInt(1, 1000);
        if ($chance <= 2) {
            $seats = $state->activeSeats();

            return $engine->abandon($state, $seats[$random->getInt(0, count($seats) - 1)]);
        }
        if ($chance <= 100) {
            return $engine->timeout($state);
        }
        if ($state->turn['state'] === 'action' && !$state->turn['cardPlayed'] && $random->getInt(1, 10) <= 6) {
            $hand = $state->players[$seat]['hand'];
            $card = $hand === [] ? 'ECLIPSE' : $hand[$random->getInt(0, count($hand) - 1)];
            $plays = $this->cards()->plays($card, $seat, $state->pieces, $state->traps, $state->curses(), $state->turn['bonus']);
            if ($plays !== []) {
                $play = $plays[$random->getInt(0, count($plays) - 1)];
                unset($play['moves']);

                return $engine->playCard($state, $seat, $card, $play);
            }
        }
        if ($state->turn['state'] === 'action' && !$state->turn['abilityUsed'] && $chance <= 600) {
            $hands = array_map(static fn (array $player): int => count($player['hand']), $state->players);
            $character = MoveRules::CHARACTERS[$random->getInt(0, 3)];
            $targets = $this->abilities()->targets($state->pieces, $seat, $character, $hands);
            if ($targets !== []) {
                $target = $targets[$random->getInt(0, count($targets) - 1)];

                return $engine->useAbility($state, $seat, $character, $target['seat'], $target['character']);
            }
        }
        if ($state->turn['state'] !== 'move') {
            return $engine->roll($state, $seat);
        }
        $moves = $rules->legalMoves($state->pieces, $seat, $state->turn['dice']['value'] ?? 0, false, $state->turn['jump'], $state->traps);

        return $engine->move($state, $seat, $moves[$random->getInt(0, count($moves) - 1)]['character']);
    }

    private function abilities(): AbilityRules
    {
        return new AbilityRules(new Track(), new TargetRules(new Track()));
    }

    private function moves(): MoveRules
    {
        return new MoveRules(new Track(), new TargetRules(new Track()));
    }

    private function cards(): CardRules
    {
        return new CardRules(new Track(), new TargetRules(new Track()), $this->moves());
    }

    /** @param array<string, int|string> $choice seulement ce que la carte demande */
    private function play(GameState $state, int $seat, string $card, array $choice = []): Transition
    {
        return $this->engine->playCard($state, $seat, $card, array_replace(['value' => null, 'square' => null, 'ownCharacter' => null, 'targetSeat' => null, 'targetCharacter' => null], $choice));
    }

    private function assertBoardIsConsistent(GameState $state): void
    {
        $track = new Track();
        $squares = [];
        foreach ($state->pieces as $piece) {
            $square = $track->squareOf($piece['seat'], $piece['progress']);
            if ($square !== null) {
                $squares[$square][] = $piece['seat'];
            }
        }
        foreach ($squares as $square => $seats) {
            $this->assertTrue(max(array_count_values($seats)) <= 2, 'Au plus deux alliés sur la case ' . $square);
            $this->assertTrue($track->isSafe($square) || count(array_unique($seats)) === 1, 'Adversaires ensemble hors case sécurisée : ' . $square);
        }
        $cards = count($state->decks['day']['draw']) + count($state->decks['day']['discard']) + array_sum(array_map(static fn (array $player): int => count($player['hand']), $state->players));
        $this->assertSame(count(self::DECKS['day']), $cards, 'Aucune carte perdue ni créée.');
        $this->assertSame(count($state->traps), count(array_unique(array_column($state->traps, 'square'))), 'Un seul piège par case.');
        $this->assertSame([], array_diff(array_column($state->traps, 'ownerSeat'), $state->activeSeats()), 'Les pièges d\'un joueur parti sont retirés.');
        $this->assertTrue($state->result !== null || in_array($state->turn['seat'], $state->activeSeats(), true), 'Le tour est à un joueur actif.');
    }

    private function throughJson(GameEvent $event): GameEvent
    {
        $copy = fn (?array $data): ?array => $data === null ? null : $this->reversedKeys(json_decode(json_encode($data, JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR));

        return new GameEvent($event->type, $event->round, $event->seat, $copy($event->params) ?? [], $copy($event->randomness), $event->isAutomatic);
    }

    /** @return array<mixed> même contenu, clés des objets dans l'ordre inverse */
    private function reversedKeys(array $data): array
    {
        $mapped = array_map(fn (mixed $value): mixed => is_array($value) ? $this->reversedKeys($value) : $value, $data);

        return array_is_list($mapped) ? $mapped : array_reverse($mapped, true);
    }

    private function started(int $players = 3, int $firstSeat = 1): Transition
    {
        $day = self::DECKS['day'];
        $hands = [];
        foreach (range(1, $players) as $seat) {
            $hands[$seat] = array_splice($day, 0, 2);
        }
        // Dessus du paquet connu : il sert à vérifier la carte piochée.
        array_unshift($day, 'PIT_TRAP');

        return $this->engine->start(['firstSeat' => $firstSeat, 'hands' => $hands, 'decks' => ['day' => $day, 'dark' => self::DECKS['dark']]]);
    }

    /** @param list<array{int, string, int}> $pieces les autres personnages restent en base */
    private function board(array $pieces, int $firstSeat = 1): GameState
    {
        $state = clone $this->started(3, $firstSeat)->state;
        foreach ($pieces as [$seat, $character, $progress]) {
            foreach ($state->pieces as $index => $piece) {
                if ($piece['seat'] === $seat && $piece['character'] === $character) {
                    $state->pieces[$index]['progress'] = $progress;
                }
            }
        }

        return $state;
    }

    private function roll(GameState $state, int $seat, int $value): Transition
    {
        $this->dice->willRoll($value);

        return $this->engine->roll($state, $seat);
    }

    private function auto(GameState $state, int $seat): Transition
    {
        $this->assertSame($seat, $state->turn['seat']);
        $this->dice->willRoll(1);

        return $this->engine->timeout($state);
    }

    private function assertRefused(string $code, \Closure $action): void
    {
        $error = $this->assertThrows(IllegalActionException::class, $action);
        $this->assertSame($code, $error instanceof IllegalActionException ? $error->errorCode : null);
    }

    private function progress(GameState $state, int $seat, string $character): ?int
    {
        foreach ($state->pieces as $piece) {
            if ($piece['seat'] === $seat && $piece['character'] === $character) {
                return $piece['progress'];
            }
        }

        return null;
    }

    /** @return list<string> */
    private function types(Transition $transition): array
    {
        return array_map(static fn (GameEvent $event): string => $event->type, $transition->events);
    }

    /** @return list<int> */
    private function handCounts(GameState $state): array
    {
        return array_values(array_map(static fn (array $player): int => count($player['hand']), $state->players));
    }
}
