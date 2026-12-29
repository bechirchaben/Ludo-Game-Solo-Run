<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Database\Connection;

/**
 * Comptes en base (PostgreSQL), requêtes préparées uniquement.
 *
 * L'unicité de l'e-mail ne tient pas compte de la casse (index `users_email_lower_key`) ;
 * l'API l'enregistre de toute façon en minuscules.
 *
 * @pattern Repository
 */
final class DatabaseAccountRepository implements AccountRepositoryInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function takenFields(string $email, string $nickname): array
    {
        $row = $this->db->selectOne(
            'SELECT EXISTS (SELECT 1 FROM users WHERE lower(email) = :email) AS email,
                    EXISTS (SELECT 1 FROM users WHERE nickname = :nickname) AS nickname',
            ['email' => $email, 'nickname' => $nickname],
        ) ?? [];

        $taken = [];
        foreach (['email', 'nickname'] as $field) {
            if (($row[$field] ?? false) === true) {
                $taken[] = $field;
            }
        }

        return $taken;
    }

    public function create(string $email, string $nickname, #[\SensitiveParameter] string $passwordHash, \DateTimeImmutable $createdAt): int
    {
        $row = $this->db->selectOne(
            'INSERT INTO users (email, nickname, password_hash, created_at) VALUES (:email, :nickname, :hash, :created) RETURNING id',
            ['email' => $email, 'nickname' => $nickname, 'hash' => $passwordHash, 'created' => $createdAt],
        );

        return self::int($row['id'] ?? null);
    }

    public function findCredentials(string $email): ?array
    {
        $row = $this->db->selectOne(
            'SELECT id, password_hash FROM users WHERE lower(email) = :email AND deleted_at IS NULL',
            ['email' => $email],
        );
        if ($row === null || !is_string($row['password_hash'] ?? null)) {
            return null;
        }

        return ['id' => self::int($row['id'] ?? null), 'passwordHash' => $row['password_hash']];
    }

    public function updatePasswordHash(int $userId, #[\SensitiveParameter] string $passwordHash): void
    {
        $this->db->execute('UPDATE users SET password_hash = :hash WHERE id = :id', ['hash' => $passwordHash, 'id' => $userId]);
    }

    public function nicknameTakenByOther(string $nickname, int $userId): bool
    {
        $row = $this->db->selectOne(
            'SELECT EXISTS (SELECT 1 FROM users WHERE nickname = :nickname AND id <> :id) AS taken',
            ['nickname' => $nickname, 'id' => $userId],
        );

        return ($row['taken'] ?? false) === true;
    }

    public function updateProfile(int $userId, ?string $nickname, ?int $avatarId): void
    {
        // COALESCE : un paramètre null garde la valeur en base (mise à jour partielle, PATCH).
        $this->db->execute(
            'UPDATE users SET nickname = COALESCE(:nickname, nickname), avatar_id = COALESCE(:avatar, avatar_id)
              WHERE id = :id AND deleted_at IS NULL',
            ['nickname' => $nickname, 'avatar' => $avatarId, 'id' => $userId],
        );
    }

    public function avatars(): array
    {
        $avatars = [];
        foreach ($this->db->select('SELECT id, code, label FROM avatars ORDER BY id') as $row) {
            $avatars[] = ['id' => self::int($row['id'] ?? null), 'code' => self::string($row['code'] ?? null), 'label' => self::string($row['label'] ?? null)];
        }

        return $avatars;
    }

    /**
     * Une seule lecture de game_players (index game_players_user_idx) : COUNT(*) compte les
     * parties terminées, et le filtre FILTER (WHERE …) compte, dans le même passage, celles
     * finies à la première place. Une partie terminée après un abandon ou une exclusion compte
     * comme jouée et perdue (le joueur y a un rang, règles § 9.3) ; une partie annulée ou en
     * cours ne compte pas.
     */
    public function stats(int $userId): array
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS games_played,
                    COUNT(*) FILTER (WHERE gp.final_rank = 1) AS wins
               FROM game_players gp
               JOIN games g ON g.id = gp.game_id
              WHERE gp.user_id = :id AND g.status = \'finished\'',
            ['id' => $userId],
        ) ?? [];
        $played = self::int($row['games_played'] ?? null);
        $wins = self::int($row['wins'] ?? null);

        return [
            'gamesPlayed' => $played,
            'wins' => $wins,
            // 0 sans partie (contrat) ; 4 décimales suffisent à afficher un pourcentage.
            'winRate' => $played === 0 ? 0 : round($wins / $played, 4),
        ];
    }

    /**
     * Partie en cours (`currentGameId`) : une partie non terminée (salle d'attente comprise)
     * où le joueur est encore actif ; il peut y revenir après un rechargement de la page.
     * Les statistiques viennent de stats() : une seule définition pour le profil et, plus tard,
     * le profil public (US-23).
     */
    public function profile(int $userId): array
    {
        $row = $this->db->selectOne(
            'SELECT u.id, u.nickname, u.email, u.role, u.created_at,
                    a.id AS avatar_id, a.code AS avatar_code, a.label AS avatar_label,
                    (SELECT g.id FROM game_players gp JOIN games g ON g.id = gp.game_id
                      WHERE gp.user_id = u.id AND gp.status = \'active\' AND g.status IN (\'waiting\', \'ready\', \'in_progress\')
                      ORDER BY g.created_at DESC LIMIT 1) AS current_game_id
               FROM users u
               JOIN avatars a ON a.id = u.avatar_id
              WHERE u.id = :id AND u.deleted_at IS NULL',
            ['id' => $userId],
        );
        if ($row === null) {
            throw new \UnexpectedValueException(sprintf('Compte %d introuvable ou supprimé.', $userId));
        }

        return [
            'id' => self::int($row['id'] ?? null),
            'nickname' => self::string($row['nickname'] ?? null),
            'avatar' => [
                'id' => self::int($row['avatar_id'] ?? null),
                'code' => self::string($row['avatar_code'] ?? null),
                'label' => self::string($row['avatar_label'] ?? null),
            ],
            'email' => self::string($row['email'] ?? null),
            'role' => self::string($row['role'] ?? null),
            'stats' => $this->stats($userId),
            'createdAt' => (new \DateTimeImmutable(self::string($row['created_at'] ?? null)))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'currentGameId' => isset($row['current_game_id']) ? self::int($row['current_game_id']) : null,
        ];
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Valeur entière attendue (users).');
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu (users).');
    }
}
