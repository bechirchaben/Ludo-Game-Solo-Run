<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Fait de jeu, tel qu'il sera écrit dans `moves` (machines-a-etats.md § 7).
 *
 * `params` est public. `randomness` contient les tirages du serveur : il sert au rejeu et
 * n'est jamais envoyé à un joueur (règles § 10).
 */
final class GameEvent
{
    /**
     * @param int                       $round tour de table pendant lequel l'événement a lieu
     * @param int|null                  $seat  place concernée ; null pour un événement du serveur
     * @param array<string, mixed>      $params
     * @param array<string, mixed>|null $randomness
     */
    public function __construct(
        public readonly string $type,
        public readonly int $round,
        public readonly ?int $seat,
        public readonly array $params = [],
        public readonly ?array $randomness = null,
        public readonly bool $isAutomatic = false,
    ) {
    }
}
