<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Nyx\Console\CommandInterface;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Support\ClockInterface;

/**
 * `rooms:expire` : annule les salles d'attente restées 30 minutes sans événement (transition
 * P6). Lancée toutes les 5 minutes par le planificateur ; muette quand il n'y a rien à faire.
 *
 * Sans elle, une salle dont tous les onglets sont fermés resterait dans le salon, et ses
 * joueurs ne pourraient plus créer ni rejoindre d'autre partie (409 ALREADY_IN_GAME).
 */
final class ExpireRoomsCommand implements CommandInterface
{
    private const IDLE_MINUTES = 30;

    public function __construct(
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'rooms:expire';
    }

    public function description(): string
    {
        return 'Annule les salles d\'attente restées 30 minutes sans événement.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $now = $this->clock->now();
        $cancelled = $this->rooms->cancelIdle($now->modify('-' . self::IDLE_MINUTES . ' minutes'), $now);
        if ($cancelled > 0) {
            $output->writeln(sprintf('%d salle(s) d\'attente annulée(s) après %d minutes sans événement.', $cancelled, self::IDLE_MINUTES));
        }

        return 0;
    }
}
