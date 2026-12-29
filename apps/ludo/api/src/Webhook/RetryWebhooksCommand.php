<?php

declare(strict_types=1);

namespace Ludo\Webhook;

use Nyx\Console\CommandInterface;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Support\ClockInterface;

/**
 * `webhooks:retry` : renvoie les webhooks en échec, 5 tentatives au plus par envoi. Lancée
 * chaque minute par le planificateur ; muette quand il n'y a rien à faire.
 *
 * Les nouveaux essais ne se font pas dans la requête du joueur : pendant une panne de n8n, les
 * attentes occuperaient les processus PHP et ralentiraient le jeu.
 */
final class RetryWebhooksCommand implements CommandInterface
{
    private const BATCH = 10;

    /** @param \Closure(): WebhookSender $sender créé au premier envoi */
    public function __construct(
        private readonly WebhookLogInterface $log,
        private readonly \Closure $sender,
        private readonly ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'webhooks:retry';
    }

    public function description(): string
    {
        return 'Renvoie les webhooks en échec (5 tentatives au plus par envoi).';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $sent = 0;
        $accepted = 0;
        foreach ($this->log->due($this->clock->now(), self::BATCH) as $pending) {
            $status = ($this->sender)()->send($pending['envelope'], $pending['attempt'] + 1);
            ++$sent;
            if ($status === null) {
                // n8n est injoignable : inutile d'attendre le même délai pour chaque envoi.
                break;
            }
            $accepted += $status >= 200 && $status <= 299 ? 1 : 0;
        }
        if ($sent > 0) {
            $output->writeln(sprintf('%d webhook(s) renvoyé(s), %d accepté(s).', $sent, $accepted));
        }

        return 0;
    }
}
