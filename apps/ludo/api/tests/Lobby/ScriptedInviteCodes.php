<?php

declare(strict_types=1);

namespace Ludo\Tests\Lobby;

use Ludo\Lobby\InviteCodeGeneratorInterface;
use Ludo\Lobby\RandomInviteCodeGenerator;

/**
 * Codes d'invitation choisis par le test (collision, valeur connue), puis tirés au hasard
 * une fois la liste épuisée.
 */
final class ScriptedInviteCodes implements InviteCodeGeneratorInterface
{
    /** @var list<string> */
    public array $next = [];

    /** Nombre de codes demandés depuis le début du test. */
    public int $calls = 0;

    private readonly RandomInviteCodeGenerator $random;

    public function __construct()
    {
        $this->random = new RandomInviteCodeGenerator();
    }

    public function generate(): string
    {
        ++$this->calls;

        return array_shift($this->next) ?? $this->random->generate();
    }
}
