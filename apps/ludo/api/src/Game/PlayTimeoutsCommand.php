<?php

declare(strict_types=1);

namespace Ludo\Game;

use Nyx\Console\CommandInterface;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Http\HttpException;
use Nyx\Support\ClockInterface;

/**
 * `timers:tick` : joue l'action automatique des parties dont l'échéance est dépassée. Lancée
 * toutes les 15 secondes par le planificateur ; muette quand il n'y a rien à faire.
 *
 * Tant qu'un joueur regarde la partie, son interrogation suffit. Sans cette commande, une partie
 * dont tous les onglets sont fermés resterait figée, et ses joueurs bloqués dedans.
 */
final class PlayTimeoutsCommand implements CommandInterface
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly GameCommandHandler $commands,
        private readonly ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'timers:tick';
    }

    public function description(): string
    {
        return 'Joue l\'action automatique des parties dont le minuteur a expiré.';
    }

    /** Une partie en erreur est signalée, sans empêcher les suivantes. */
    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $played = 0;
        $failed = 0;
        foreach ($this->games->overdue($this->clock->now()) as $gameId) {
            try {
                $played += $this->commands->expire($gameId) ? 1 : 0;
            } catch (HttpException) {
                // Partie verrouillée (503 GAME_BUSY) : quelqu'un y joue, le prochain passage la reverra.
            } catch (\Throwable $error) {
                ++$failed;
                $output->error(sprintf('Partie %d : %s', $gameId, $error->getMessage()));
            }
        }
        if ($played > 0) {
            $output->writeln(sprintf('%d action(s) automatique(s) jouée(s).', $played));
        }

        return $failed === 0 ? 0 : 1;
    }
}
