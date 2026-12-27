<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Support\ClockInterface;

/**
 * Compteur de débit en base, à fenêtre glissante (table technique `nyx_rate_limits`).
 *
 * Chaque passage admis est une ligne (empreinte de la clé, instant en millisecondes). Pour
 * un nouveau passage, dans une transaction :
 * 1. sous PostgreSQL, un verrou consultatif par clé sérialise deux requêtes simultanées du
 *    même client (sans lui, les deux pourraient compter 119 et passer toutes les deux) ;
 * 2. toute ligne sortie de la fenêtre est supprimée, quelle que soit sa clé (registre RGPD,
 *    traitement T8 : rien n'est gardé plus longtemps que nécessaire) ;
 * 3. on compte les lignes de la clé : sous la limite, le passage est enregistré ; sinon il
 *    est refusé, **sans** être enregistré, avec l'attente jusqu'à la sortie du plus ancien.
 *
 * La clé n'est jamais stockée en clair : on enregistre son HMAC-SHA256 (clé APP_SECRET).
 * Un simple SHA-256 d'une IPv4 se retrouverait en essayant les 4 milliards d'adresses.
 *
 * Le SQL est portable : PostgreSQL en production, SQLite en mémoire pour les tests.
 */
final class SlidingWindowRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly ClockInterface $clock,
        #[\SensitiveParameter] private readonly string $secret,
        private readonly int $windowSeconds = 60,
    ) {
        if ($secret === '') {
            throw new \InvalidArgumentException('SlidingWindowRateLimiter : secret vide (APP_SECRET).');
        }
        if ($windowSeconds < 1) {
            throw new \InvalidArgumentException(sprintf('SlidingWindowRateLimiter : fenêtre invalide (%d s).', $windowSeconds));
        }
    }

    public function hit(string $key, int $limit): RateLimitResult
    {
        if ($limit < 1) {
            throw new \InvalidArgumentException(sprintf('Limite de débit invalide : %d (au moins 1).', $limit));
        }

        $now = (int) $this->clock->now()->format('Uv');
        $windowMs = $this->windowSeconds * 1000;
        $hash = hash_hmac('sha256', $key, $this->secret);

        $this->pdo->beginTransaction();
        try {
            if ($this->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql') {
                $this->run('SELECT pg_advisory_xact_lock(hashtextextended(:key, 0))', ['key' => $hash]);
            }
            $this->run('DELETE FROM nyx_rate_limits WHERE hit_at_ms <= :cutoff', ['cutoff' => $now - $windowMs]);

            $row = $this->run(
                'SELECT COUNT(*) AS hits, MIN(hit_at_ms) AS oldest FROM nyx_rate_limits WHERE key_hash = :key',
                ['key' => $hash],
            )->fetch(\PDO::FETCH_ASSOC);
            $hits = is_array($row) && is_numeric($row['hits'] ?? null) ? (int) $row['hits'] : 0;

            if ($hits < $limit) {
                $this->run('INSERT INTO nyx_rate_limits (key_hash, hit_at_ms) VALUES (:key, :now)', ['key' => $hash, 'now' => $now]);
                $result = RateLimitResult::allowed($limit - $hits - 1);
            } else {
                // Refus : au moins un passage existe, donc MIN(hit_at_ms) aussi.
                $oldest = is_array($row) && is_numeric($row['oldest'] ?? null) ? (int) $row['oldest'] : $now;
                $result = RateLimitResult::refused((int) ceil(($oldest + $windowMs - $now) / 1000));
            }

            $this->pdo->commit();

            return $result;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    /** @param array<string, int|string> $params */
    private function run(string $sql, array $params): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement;
    }
}
