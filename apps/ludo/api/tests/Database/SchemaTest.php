<?php

declare(strict_types=1);

namespace Ludo\Tests\Database;

use Ludo\Tests\Support\DatabaseTestCase;
use Nyx\Database\QueryException;

/**
 * Schéma du jeu (S2-01) : les 13 tables du modèle de données, leurs données de référence et
 * les contraintes qui servent de dernier filet derrière la validation de l'API.
 */
final class SchemaTest extends DatabaseTestCase
{
    /** @case INT-DATA-01 */
    public function testMigrationsCreateTheThirteenTablesOfTheDataModel(): void
    {
        $tables = $this->db->select(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = 'public' AND table_type = 'BASE TABLE' AND table_name NOT LIKE 'nyx\\_%'
             ORDER BY table_name",
        );

        $this->assertSame([
            'action_logs', 'auth_tokens', 'avatars', 'cards', 'game_players', 'game_states', 'games',
            'invitations', 'message_reports', 'messages', 'moves', 'users', 'webhook_logs',
        ], array_column($tables, 'table_name'));
        $this->assertSame([], $this->container->get(\Nyx\Database\Migrator::class)->migrate(), 'une seconde passe n\'applique rien');
    }

    /** @case INT-DATA-02 */
    public function testReferenceDataMatchesTheRules(): void
    {
        $avatars = $this->db->select('SELECT id, code FROM avatars ORDER BY id');
        $this->assertSame(['renard', 'hibou', 'loup', 'chat', 'corbeau', 'cerf'], array_column($avatars, 'code'));
        $this->assertSame(1, $avatars[0]['id'], 'l\'avatar par défaut des comptes (1) existe');

        $this->assertSame(12, $this->scalar('SELECT COUNT(*) FROM cards'));
        $this->assertSame(30, $this->scalar("SELECT SUM(quantity) FROM cards WHERE deck = 'day'"), 'Paquet Jour (règles § 6.2)');
        $this->assertSame(12, $this->scalar("SELECT SUM(quantity) FROM cards WHERE deck = 'dark'"), 'Paquet Sombre (règles § 6.3)');
    }

    /** @case INT-DATA-03 */
    public function testConstraintsRejectRowsTheApiWouldRefuse(): void
    {
        $user = $this->user('alice');
        $other = $this->user('bruno');
        $game = $this->game($user);
        $this->db->execute("INSERT INTO game_players (game_id, user_id, color, seat, final_rank) VALUES (?, ?, 'red', 1, 1)", [$game, $user]);
        $this->db->execute("INSERT INTO moves (game_id, seq, round, type, idempotency_key) VALUES (?, 1, 0, 'game_started', '7d1f0b4e-3c2a-4b8e-9f6d-0a1b2c3d4e5f')", [$game]);

        // [contrainte attendue, requête refusée, paramètres]
        $cases = [
            ['users_email_lowercase_chk', "INSERT INTO users (email, nickname, password_hash) VALUES ('Carla@exemple.test', 'carla', 'x')", []],
            ['users_email_lower_key', "INSERT INTO users (email, nickname, password_hash) VALUES ('alice@exemple.test', 'alice2', 'x')", []],
            ['users_nickname_key', "INSERT INTO users (email, nickname, password_hash) VALUES ('autre@exemple.test', 'alice', 'x')", []],
            ['users_nickname_chk', "INSERT INTO users (email, nickname, password_hash) VALUES ('dan@exemple.test', 'd a', 'x')", []],
            ['users_role_chk', "INSERT INTO users (email, nickname, password_hash, role) VALUES ('eve@exemple.test', 'eve', 'x', 'root')", []],
            ['users_deleted_chk', "INSERT INTO users (email, nickname, password_hash) VALUES (NULL, 'fred', NULL)", []],
            ['auth_tokens_expiry_chk', "INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (?, repeat('a', 64), now() - INTERVAL '1 second')", [$user]],
            ['games_code_chk', "INSERT INTO games (visibility, host_user_id) VALUES ('private', ?)", [$user]],
            ['games_code_chk', "INSERT INTO games (code, host_user_id) VALUES ('ABCDEF', ?)", [$user]],
            ['games_code_format_chk', "INSERT INTO games (code, visibility, host_user_id) VALUES ('ABCDE0', 'private', ?)", [$user]],
            ['games_status_chk', "INSERT INTO games (status, host_user_id) VALUES ('paused', ?)", [$user]],
            ['games_turn_deadline_chk', "INSERT INTO games (status, turn_deadline, host_user_id) VALUES ('finished', now(), ?)", [$user]],
            ['games_finished_at_chk', "INSERT INTO games (started_at, finished_at, host_user_id) VALUES (now(), now() - INTERVAL '1 minute', ?)", [$user]],
            ['game_players_seat_color_chk', "INSERT INTO game_players (game_id, user_id, color, seat) VALUES (?, ?, 'red', 2)", [$game, $other]],
            ['game_players_final_rank_key', "INSERT INTO game_players (game_id, user_id, color, seat, final_rank) VALUES (?, ?, 'green', 2, 1)", [$game, $other]],
            ['game_players_left_at_chk', "INSERT INTO game_players (game_id, user_id, color, seat, status) VALUES (?, ?, 'green', 2, 'abandoned')", [$game, $other]],
            ['game_players_final_progress_chk', "INSERT INTO game_players (game_id, user_id, color, seat, final_progress) VALUES (?, ?, 'green', 2, 225)", [$game, $other]],
            ['moves_game_seq_key', "INSERT INTO moves (game_id, seq, round, type) VALUES (?, 1, 0, 'turn_ended')", [$game]],
            ['moves_idempotency_key', "INSERT INTO moves (game_id, seq, round, type, idempotency_key) VALUES (?, 2, 1, 'dice_rolled', '7d1f0b4e-3c2a-4b8e-9f6d-0a1b2c3d4e5f')", [$game]],
            ['moves_type_chk', "INSERT INTO moves (game_id, seq, round, type) VALUES (?, 2, 1, 'cheat')", [$game]],
            ['moves_round_chk', "INSERT INTO moves (game_id, seq, round, type) VALUES (?, 2, 41, 'turn_ended')", [$game]],
            ['moves_params_chk', "INSERT INTO moves (game_id, seq, round, type, params) VALUES (?, 2, 1, 'turn_ended', '[]')", [$game]],
            ['invitations_self_chk', 'INSERT INTO invitations (game_id, user_id, invited_by) VALUES (?, ?, ?)', [$game, $user, $user]],
            ['messages_body_chk', "INSERT INTO messages (game_id, user_id, body) VALUES (?, ?, '   ')", [$game, $user]],
            ['messages_hidden_chk', "INSERT INTO messages (game_id, user_id, body, hidden_at) VALUES (?, ?, 'bonjour', now())", [$game, $user]],
            ['message_reports_reason_chk', "INSERT INTO message_reports (message_id, reporter_id, reason) VALUES (1, ?, 'bored')", [$user]],
            ['webhook_logs_attempt_chk', "INSERT INTO webhook_logs (event, payload, attempt) VALUES ('game.finished', '{}', 6)", []],
            ['action_logs_http_status_chk', "INSERT INTO action_logs (method, path, http_status, error_code) VALUES ('GET', '/api/v1/games', 302, 'X')", []],
        ];
        $this->db->execute("INSERT INTO messages (game_id, user_id, body) VALUES (?, ?, 'premier message')", [$game, $user]);

        foreach ($cases as [$constraint, $sql, $params]) {
            $error = $this->assertThrows(QueryException::class, fn () => $this->db->execute($sql, $params), sprintf('%s : ligne acceptée', $constraint));
            $this->assertStringContainsString('"' . $constraint . '"', $error->getMessage(), sprintf('%s attendue', $constraint));
        }
    }

    /** @case INT-DATA-04 */
    public function testDeletionRulesProtectHistoryAndAccounts(): void
    {
        $user = $this->user('alice');
        $game = $this->game($user);
        $this->db->execute("INSERT INTO game_players (game_id, user_id, color, seat) VALUES (?, ?, 'red', 1)", [$game, $user]);
        $this->db->execute("INSERT INTO moves (game_id, seq, round, type) VALUES (?, 1, 0, 'game_started')", [$game]);
        $this->db->execute("INSERT INTO action_logs (user_id, game_id, method, path, http_status, error_code) VALUES (?, ?, 'POST', '/api/v1/games/1/moves', 409, 'NOT_YOUR_TURN')", [$user, $game]);

        // Un compte n'est jamais supprimé physiquement tant qu'il a un historique (RESTRICT) : il est anonymisé.
        $error = $this->assertThrows(QueryException::class, fn () => $this->db->execute('DELETE FROM users WHERE id = ?', [$user]));
        $this->assertSame('23503', $error->sqlState);

        // Supprimer une partie emporte sa participation et son historique, le journal de sécurité reste.
        $this->db->execute('DELETE FROM games WHERE id = ?', [$game]);
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM game_players'));
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM moves'));
        $this->assertSame(1, $this->scalar('SELECT COUNT(*) FROM action_logs WHERE game_id IS NULL'));
    }

    private function user(string $nickname): int
    {
        return (int) $this->db->table('users')->insertGetId([
            'email' => $nickname . '@exemple.test',
            'nickname' => $nickname,
            'password_hash' => password_hash('mot-de-passe-de-test', PASSWORD_DEFAULT),
        ]);
    }

    private function game(int $host): int
    {
        return (int) $this->db->table('games')->insertGetId(['host_user_id' => $host]);
    }
}
