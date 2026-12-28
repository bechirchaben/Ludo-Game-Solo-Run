<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Database\Connection;
use Nyx\Support\ClockInterface;

/**
 * Sessions stockées dans `auth_tokens` (ADR 003).
 *
 * - **Jeton** : 32 octets de random_bytes, en hexadécimal (64 caractères). La base ne garde
 *   que son empreinte SHA-256 : une fuite de la table ne donne aucune session utilisable.
 *   Un SHA-256 simple suffit, car 256 bits d'aléa ne se retrouvent pas par force brute.
 * - **Expiration glissante plafonnée** : à chaque vérification, s'il reste moins de la
 *   moitié de la durée (1 h sur 2 h), l'échéance passe à maintenant + durée, sans jamais
 *   dépasser la création + AUTH_TOKEN_MAX_AGE (24 h). Un joueur en pleine partie ne perd
 *   donc pas sa session, et une session volée ne vit pas indéfiniment.
 * - **Présence** : `users.last_seen_at` est écrit au plus une fois par minute (dictionnaire),
 *   pour l'indicateur « en ligne » du salon (S2-04).
 *
 * Toutes les dates viennent de l'horloge injectée, jamais de now() en SQL : les tests
 * peuvent faire vieillir un jeton, et la base et l'API ne se contredisent pas.
 *
 * @pattern Repository
 */
final class DatabaseSessionTokens implements SessionTokensInterface
{
    private const TOKEN_PATTERN = '/^[0-9a-f]{64}$/';
    private const PRESENCE_INTERVAL_SECONDS = 60;

    public function __construct(
        private readonly Connection $db,
        private readonly ClockInterface $clock,
        private readonly int $ttlSeconds = 7200,
        private readonly int $maxAgeSeconds = 86400,
    ) {
        if ($ttlSeconds < 60 || $maxAgeSeconds < $ttlSeconds) {
            throw new \InvalidArgumentException(sprintf('Durées de session invalides : %d s, plafond %d s.', $ttlSeconds, $maxAgeSeconds));
        }
    }

    public function issue(int $userId): IssuedToken
    {
        $token = bin2hex(random_bytes(32));
        $now = $this->clock->now();
        $expiresAt = $now->modify(sprintf('+%d seconds', $this->ttlSeconds));

        $this->db->execute(
            'INSERT INTO auth_tokens (user_id, token_hash, created_at, expires_at) VALUES (:user, :hash, :created, :expires)',
            ['user' => $userId, 'hash' => hash('sha256', $token), 'created' => $now, 'expires' => $expiresAt],
        );

        return new IssuedToken($token, $expiresAt);
    }

    public function verify(#[\SensitiveParameter] string $token): ?AuthenticatedUser
    {
        // Un texte qui ne peut pas être un jeton n'interroge même pas la base.
        if (preg_match(self::TOKEN_PATTERN, $token) !== 1) {
            return null;
        }

        $now = $this->clock->now();
        $row = $this->db->selectOne(
            'SELECT t.id, t.user_id, t.created_at, t.expires_at, u.role, u.last_seen_at
               FROM auth_tokens t
               JOIN users u ON u.id = t.user_id
              WHERE t.token_hash = :hash
                AND t.revoked_at IS NULL
                AND t.expires_at > :now
                AND u.deleted_at IS NULL',
            ['hash' => hash('sha256', $token), 'now' => $now],
        );
        if ($row === null) {
            return null;
        }

        $tokenId = self::int($row['id'] ?? null);
        $userId = self::int($row['user_id'] ?? null);
        $this->slide($tokenId, self::date($row['created_at'] ?? null), self::date($row['expires_at'] ?? null), $now);
        $this->touch($userId, isset($row['last_seen_at']) ? self::date($row['last_seen_at']) : null, $now);

        return new AuthenticatedUser($userId, $tokenId, is_string($row['role'] ?? null) ? $row['role'] : 'player');
    }

    public function revoke(int $tokenId): void
    {
        $this->db->execute(
            'UPDATE auth_tokens SET revoked_at = :now WHERE id = :id AND revoked_at IS NULL',
            ['now' => $this->clock->now(), 'id' => $tokenId],
        );
    }

    /** Repousse l'échéance s'il reste moins de la moitié de la durée, dans la limite du plafond. */
    private function slide(int $tokenId, \DateTimeImmutable $createdAt, \DateTimeImmutable $expiresAt, \DateTimeImmutable $now): void
    {
        if ($expiresAt->getTimestamp() - $now->getTimestamp() >= intdiv($this->ttlSeconds, 2)) {
            return;
        }
        $wanted = $now->modify(sprintf('+%d seconds', $this->ttlSeconds));
        $cap = $createdAt->modify(sprintf('+%d seconds', $this->maxAgeSeconds));
        $next = $wanted < $cap ? $wanted : $cap;
        if ($next <= $expiresAt) {
            return;
        }
        $this->db->execute('UPDATE auth_tokens SET expires_at = :expires WHERE id = :id', ['expires' => $next, 'id' => $tokenId]);
    }

    private function touch(int $userId, ?\DateTimeImmutable $lastSeen, \DateTimeImmutable $now): void
    {
        if ($lastSeen !== null && $now->getTimestamp() - $lastSeen->getTimestamp() < self::PRESENCE_INTERVAL_SECONDS) {
            return;
        }
        $this->db->execute('UPDATE users SET last_seen_at = :now WHERE id = :id', ['now' => $now, 'id' => $userId]);
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new \UnexpectedValueException('Identifiant non entier dans auth_tokens.');
    }

    private static function date(mixed $value): \DateTimeImmutable
    {
        return is_string($value) ? new \DateTimeImmutable($value) : throw new \UnexpectedValueException('Date absente dans auth_tokens.');
    }
}
