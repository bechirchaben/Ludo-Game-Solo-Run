<?php

declare(strict_types=1);

namespace Ludo\Lobby;

/**
 * Codes tirés avec `random_int` (générateur cryptographique) : 32⁶ ≈ 1,07 milliard de codes.
 * Deviner celui d'une salle ouverte est sans espoir avec 10 essais par minute (limite de
 * POST /api/games/join).
 */
final class RandomInviteCodeGenerator implements InviteCodeGeneratorInterface
{
    /** 32 signes : les chiffres et les lettres qui ne se confondent pas entre eux. */
    public const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public const LENGTH = 6;

    public function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; ++$i) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }
}
