<?php

declare(strict_types=1);

namespace Ludo\Seed;

use Nyx\Database\Connection;
use Nyx\Database\SeederInterface;
use Nyx\Support\ClockInterface;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Jeu de données de démonstration (S2-01) : 4 comptes de test (docs/comptes-test.md),
 * 56 joueurs générés et 1 200 parties terminées, avec leur résultat et leur historique.
 *
 * **Déterministe** : un même germe et une même horloge donnent les mêmes comptes, parties et
 * résultats. Les tirages passent par Random\Randomizer avec un moteur à germe (Xoshiro256**),
 * jamais par rand(). Les joueurs générés partagent un mot de passe tiré par random_bytes et
 * connu de personne : seuls les comptes de test permettent de se connecter.
 *
 * **Résultats cohérents avec les règles § 9.3** : victoire (un joueur a ses 4 personnages
 * arrivés) ou limite des 40 tours de table ; classement par personnages arrivés, puis somme
 * des progressions, puis ordre de passage depuis le premier joueur ; un joueur parti (abandon
 * ou exclusion) est classé dernier, ses personnages retirés du plateau.
 *
 * **Historique** : chaque partie a son événement `game_started` (premier joueur, mains de
 * départ, ordre des paquets dans randomness), l'éventuel départ d'un joueur, puis
 * `game_finished`. Les coups intermédiaires ne sont pas inventés : sans moteur de règles
 * (S2-07), ils seraient incohérents et le rejeu les refuserait.
 *
 * @pattern Seeder
 */
final class DemoSeeder implements SeederInterface
{
    public const FINISHED_GAMES = 1200;

    public const GENERATED_PLAYERS = 56;

    /** Germe par défaut : la date de dépôt des rendus. */
    public const DEFAULT_SEED = 20270119;

    /**
     * Comptes de test, documentés dans docs/comptes-test.md (mots de passe de démonstration,
     * sans valeur hors de ce jeu de données).
     */
    public const TEST_ACCOUNTS = [
        ['nickname' => 'demo_rouge', 'email' => 'demo.rouge@exemple.test', 'password' => 'Rouge-Demo-2027', 'role' => 'admin'],
        ['nickname' => 'demo_vert', 'email' => 'demo.vert@exemple.test', 'password' => 'Vert-Demo-2027', 'role' => 'moderator'],
        ['nickname' => 'demo_jaune', 'email' => 'demo.jaune@exemple.test', 'password' => 'Jaune-Demo-2027', 'role' => 'player'],
        ['nickname' => 'demo_bleu', 'email' => 'demo.bleu@exemple.test', 'password' => 'Bleu-Demo-2027', 'role' => 'player'],
    ];

    private const COLORS = [1 => 'red', 2 => 'green', 3 => 'yellow', 4 => 'blue'];

    /** Alphabet des codes de partie privée : A-Z et 2-9 sans 0, O, 1 ni I. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Nombre de cases d'un trajet : un personnage arrivé a une progression de 56. */
    private const FINISH = 56;

    private const NICKNAME_STARTS = ['Ombre', 'Lune', 'Brume', 'Givre', 'Cendre', 'Orage', 'Sylve', 'Rune', 'Nuit', 'Aube', 'Flamme', 'Epine', 'Saule', 'Onyx'];

    private const NICKNAME_ENDS = ['Errante', 'Noire', 'Vive', 'Sage'];

    /** Lignes insérées par requête : assez pour aller vite, loin de la limite de paramètres. */
    private const BATCH = 500;

    public function __construct(
        private readonly ClockInterface $clock,
        private readonly int $seed = self::DEFAULT_SEED,
    ) {
    }

    public function run(Connection $db): void
    {
        $existing = $db->table('users')->count();
        if ($existing > 0) {
            throw new \RuntimeException(sprintf(
                'Jeu de démonstration refusé : la base contient déjà %d compte(s). Il se charge sur une base neuve, juste après bin/nyx migrate.',
                $existing,
            ));
        }

        $random = new Randomizer(new Xoshiro256StarStar($this->seed));
        $now = $this->clock->now();
        $users = $this->seedUsers($db, $random, $now);
        if ($users === []) {
            throw new \LogicException('Aucun compte chargé : impossible de composer des parties.');
        }
        $this->seedFinishedGames($db, $random, $now, $users, $this->decks($db));
    }

    /**
     * Comptes de test puis joueurs générés ; renvoie leurs identifiants dans l'ordre d'insertion.
     *
     * @return list<int>
     */
    private function seedUsers(Connection $db, Randomizer $random, \DateTimeImmutable $now): array
    {
        $avatars = $this->ints($db->select('SELECT id FROM avatars ORDER BY id'), 'id');
        $rows = [];
        foreach (self::TEST_ACCOUNTS as $index => $account) {
            $rows[] = [
                'email' => $account['email'],
                'nickname' => $account['nickname'],
                'password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
                'avatar_id' => $avatars[$index % count($avatars)],
                'role' => $account['role'],
                'created_at' => $this->minutesBefore($now, 200 * 1440),
            ];
        }

        // Un seul hachage pour tous les joueurs générés : bcrypt est lent exprès, et leur mot
        // de passe ne sert à personne.
        $unusable = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        foreach ($this->nicknames($random) as $index => $nickname) {
            $rows[] = [
                'email' => sprintf('joueur%02d@exemple.test', $index + 1),
                'nickname' => $nickname,
                'password_hash' => $unusable,
                'avatar_id' => $avatars[$random->getInt(0, count($avatars) - 1)],
                'role' => 'player',
                'created_at' => $this->minutesBefore($now, $random->getInt(181 * 1440, 199 * 1440)),
            ];
        }
        $db->table('users')->insert($rows);

        return $this->ints($db->select('SELECT id FROM users ORDER BY id'), 'id');
    }

    /**
     * Pseudonymes uniques des joueurs générés (`Ombre_Errante`…), dans un ordre tiré.
     *
     * @return list<string>
     */
    private function nicknames(Randomizer $random): array
    {
        $names = [];
        foreach (self::NICKNAME_STARTS as $start) {
            foreach (self::NICKNAME_ENDS as $end) {
                $names[] = $start . '_' . $end;
            }
        }

        return array_slice($random->shuffleArray($names), 0, self::GENERATED_PLAYERS);
    }

    /**
     * Cartes des deux paquets, un code par exemplaire, lues dans le catalogue.
     *
     * @return array{day: list<string>, dark: list<string>}
     */
    private function decks(Connection $db): array
    {
        $decks = ['day' => [], 'dark' => []];
        foreach ($db->select('SELECT code, deck, quantity FROM cards ORDER BY id') as $card) {
            $deck = $card['deck'] === 'dark' ? 'dark' : 'day';
            $quantity = is_numeric($card['quantity']) ? (int) $card['quantity'] : 0;
            for ($copy = 0; $copy < $quantity; $copy++) {
                $decks[$deck][] = is_string($card['code']) ? $card['code'] : '';
            }
        }

        return $decks;
    }

    /**
     * @param non-empty-list<int> $users
     * @param array{day: list<string>, dark: list<string>} $decks
     */
    private function seedFinishedGames(Connection $db, Randomizer $random, \DateTimeImmutable $now, array $users, array $decks): void
    {
        $codes = [];
        $players = [];
        $moves = [];
        for ($index = 0; $index < self::FINISHED_GAMES; $index++) {
            $count = $random->getInt(3, 4);
            $participants = $random->shuffleArray(array_map(
                static fn (int $key): int => $users[$key],
                $random->pickArrayKeys($users, $count),
            ));
            $createdAt = $this->minutesBefore($now, $random->getInt(60, 180 * 1440));
            $startedAt = $this->minutesAfter($createdAt, $random->getInt(2, 15));
            $finishedAt = $this->minutesAfter($startedAt, $random->getInt(15, 70));
            $private = $random->getInt(1, 100) <= 20;
            $firstSeat = $random->getInt(1, $count);
            $roundLimit = $random->getInt(1, 100) <= 10;
            $lastRound = $roundLimit ? 40 : $random->getInt(18, 39);
            $leaver = $random->getInt(1, 100) <= 8 ? $random->getInt(1, $count) : null;

            $results = $this->results($random, $count, $firstSeat, $roundLimit, $leaver);
            $events = [['type' => 'game_started', 'round' => 0, 'user_id' => null, 'params' => '{}',
                'randomness' => $this->deal($random, $decks, $count, $firstSeat), 'created_at' => $startedAt]];
            $leftAt = null;
            if ($leaver !== null) {
                $leftRound = $random->getInt(1, $lastRound);
                $leftAt = $this->minutesAfter($startedAt, intdiv(($this->minutesBetween($startedAt, $finishedAt)) * $leftRound, $lastRound));
                $abandoned = $random->getInt(0, 1) === 1;
                // Un abandon est une intention du joueur ; une exclusion (3 tours automatiques), un événement du serveur.
                $events[] = ['type' => $abandoned ? 'player_abandoned' : 'player_excluded', 'round' => $leftRound,
                    'user_id' => $abandoned ? $participants[$leaver - 1] : null,
                    'params' => $abandoned ? '{}' : ['seat' => $leaver], 'randomness' => null, 'created_at' => $leftAt];
            }
            $events[] = ['type' => 'game_finished', 'round' => $lastRound, 'user_id' => null, 'params' => '{}',
                'randomness' => null, 'created_at' => $finishedAt];

            $gameId = (int) $db->table('games')->insertGetId([
                'code' => $private ? $this->uniqueCode($random, $codes) : null,
                'visibility' => $private ? 'private' : 'public',
                'status' => 'finished',
                'host_user_id' => $participants[0],
                // Une version par arrivée, par « prêt » et par événement de la partie.
                'version' => 2 * $count + count($events),
                'created_at' => $createdAt,
                'updated_at' => $finishedAt,
                'started_at' => $startedAt,
                'finished_at' => $finishedAt,
            ]);

            foreach ($participants as $position => $userId) {
                $seat = $position + 1;
                $left = $seat === $leaver;
                $players[] = [
                    'game_id' => $gameId,
                    'user_id' => $userId,
                    'color' => self::COLORS[$seat],
                    'seat' => $seat,
                    'is_ready' => true,
                    'status' => $left ? ($events[1]['type'] === 'player_abandoned' ? 'abandoned' : 'excluded') : 'active',
                    'joined_at' => $this->minutesAfter($createdAt, $position),
                    'left_at' => $left ? $leftAt : null,
                    'final_rank' => $results[$seat]['rank'],
                    'pieces_arrived' => $results[$seat]['pieces'],
                    'final_progress' => $results[$seat]['progress'],
                ];
            }
            foreach ($events as $seq => $event) {
                $moves[] = ['game_id' => $gameId, 'seq' => $seq + 1] + $event;
            }

            if (count($moves) >= self::BATCH) {
                $this->flush($db, $players, $moves);
            }
        }
        $this->flush($db, $players, $moves);
    }

    /**
     * Personnages arrivés, somme des progressions et rang de chaque place.
     *
     * @return array<int, array{pieces: int, progress: int, rank: int}>
     */
    private function results(Randomizer $random, int $count, int $firstSeat, bool $roundLimit, ?int $leaver): array
    {
        $active = array_values(array_filter(range(1, $count), static fn (int $seat): bool => $seat !== $leaver));
        $winner = $roundLimit ? null : $active[$random->getInt(0, count($active) - 1)];
        $scores = [];
        foreach ($active as $seat) {
            // Le gagnant a ses 4 personnages arrivés ; les autres, au plus 3 (la partie s'arrête à la victoire).
            $pieces = $seat === $winner ? 4 : $random->getInt(0, 3);
            // Un personnage arrivé compte 56, un autre de 0 (en base) à 55.
            $scores[$seat] = [$pieces, $pieces * self::FINISH + $random->getInt(0, (4 - $pieces) * (self::FINISH - 1))];
        }

        // Une partie sur dix a deux suivants à égalité parfaite : le 3e critère (ordre de passage)
        // les départage, et la démonstration le montre.
        $followers = array_values(array_filter($active, static fn (int $seat): bool => $seat !== $winner));
        if (count($followers) >= 2 && $random->getInt(1, 100) <= 10) {
            $scores[$followers[1]] = $scores[$followers[0]];
        }

        // Ordre de passage depuis le premier joueur : 0 pour lui, puis dans l'ordre des places.
        $turnOrder = static fn (int $seat): int => ($seat - $firstSeat + $count) % $count;
        usort($active, static fn (int $a, int $b): int => [$scores[$b][0], $scores[$b][1], $turnOrder($a)]
            <=> [$scores[$a][0], $scores[$a][1], $turnOrder($b)]);
        $results = [];
        foreach ($active as $position => $seat) {
            $results[$seat] = ['pieces' => $scores[$seat][0], 'progress' => $scores[$seat][1], 'rank' => $position + 1];
        }
        if ($leaver !== null) {
            // Abandon (règles § 9.2) : ses personnages sont retirés du plateau ; il est classé dernier.
            $results[$leaver] = ['pieces' => 0, 'progress' => 0, 'rank' => $count];
        }

        return $results;
    }

    /**
     * Aléas du lancement (`game_started`) : premier joueur, deux cartes Jour par joueur
     * (distribuées par place depuis le dessus du paquet mélangé), ordre des deux pioches.
     * Format provisoire : le moteur de règles (S2-07) le fixera.
     *
     * @param array{day: list<string>, dark: list<string>} $decks
     * @return array{firstSeat: int, hands: array<int, list<string>>, decks: array{day: list<string>, dark: list<string>}}
     */
    private function deal(Randomizer $random, array $decks, int $count, int $firstSeat): array
    {
        $day = $random->shuffleArray($decks['day']);
        $hands = [];
        for ($seat = 1; $seat <= $count; $seat++) {
            $hands[$seat] = array_splice($day, 0, 2);
        }

        return ['firstSeat' => $firstSeat, 'hands' => $hands, 'decks' => ['day' => $day, 'dark' => $random->shuffleArray($decks['dark'])]];
    }

    /** @param array<string, true> $used */
    private function uniqueCode(Randomizer $random, array &$used): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[$random->getInt(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (isset($used[$code]));
        $used[$code] = true;

        return $code;
    }

    /**
     * @param list<array<string, mixed>> $players
     * @param list<array<string, mixed>> $moves
     */
    private function flush(Connection $db, array &$players, array &$moves): void
    {
        if ($players !== []) {
            $db->table('game_players')->insert($players);
        }
        if ($moves !== []) {
            $db->table('moves')->insert($moves);
        }
        $players = [];
        $moves = [];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<int>
     */
    private function ints(array $rows, string $column): array
    {
        return array_map(static fn (array $row): int => is_numeric($row[$column] ?? null) ? (int) $row[$column] : 0, $rows);
    }

    private function minutesBefore(\DateTimeImmutable $moment, int $minutes): \DateTimeImmutable
    {
        return $moment->sub(new \DateInterval('PT' . $minutes . 'M'));
    }

    private function minutesAfter(\DateTimeImmutable $moment, int $minutes): \DateTimeImmutable
    {
        return $moment->add(new \DateInterval('PT' . $minutes . 'M'));
    }

    private function minutesBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return intdiv($to->getTimestamp() - $from->getTimestamp(), 60);
    }
}
