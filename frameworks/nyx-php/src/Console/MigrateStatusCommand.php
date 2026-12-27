<?php

declare(strict_types=1);

namespace Nyx\Console;

use Nyx\Database\Migrator;

/** `migrate:status` : état de chaque migration, sans rien appliquer. */
final class MigrateStatusCommand implements CommandInterface
{
    private const LABELS = [
        Migrator::APPLIED => 'appliquée',
        Migrator::PENDING => 'en attente',
        Migrator::MODIFIED => 'modifiée après application',
        Migrator::MISSING => 'fichier absent',
    ];

    public function __construct(private readonly Migrator $migrator)
    {
    }

    public function name(): string
    {
        return 'migrate:status';
    }

    public function description(): string
    {
        return 'Affiche l\'état des migrations (appliquée, en attente, modifiée, fichier absent).';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $rows = [];
        foreach ($this->migrator->status() as $migration) {
            $rows[] = [
                $migration['name'],
                self::LABELS[$migration['state']],
                $migration['appliedAt']?->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s') ?? '—',
            ];
        }
        if ($rows === []) {
            $output->writeln('Aucune migration.');

            return 0;
        }
        $output->table(['Migration', 'État', 'Appliquée le (UTC)'], $rows);

        return 0;
    }
}
