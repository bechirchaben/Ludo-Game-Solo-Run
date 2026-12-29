<?php

declare(strict_types=1);

namespace Ludo\Lobby;

/**
 * Tirage d'un code d'invitation de partie privée : 6 signes parmi `A-Z` et `2-9`, sans `0`,
 * `O`, `1` ni `I` (dictionnaire de données, `games.code`).
 *
 * Interface pour que les tests choisissent le code (collision, valeur connue).
 */
interface InviteCodeGeneratorInterface
{
    public function generate(): string;
}
