<?php

declare(strict_types=1);

namespace Nyx\Console;

use Nyx\Database\Migrator;

/** `migrate` : applique les migrations en attente, chacune annoncée dès qu'elle est validée. */
final class MigrateCommand implements CommandInterface
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public function name(): string
    {
        return 'migrate';
    }

    public function description(): string
    {
        return 'Applique les migrations en attente (framework, puis application), une seule fois chacune.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $applied = $this->migrator->migrate(static function (string $name) use ($output): void {
            $output->writeln('Migration appliquée : ' . $name);
        });
        $output->writeln($applied === []
            ? 'Base à jour : aucune migration en attente.'
            : sprintf('%d migration(s) appliquée(s).', count($applied)));

        return 0;
    }
}
