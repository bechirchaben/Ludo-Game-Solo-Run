<?php

declare(strict_types=1);

namespace Nyx\Console;

use Nyx\Database\Connection;
use Nyx\Database\SeederInterface;

/** `seed` : charge les jeux de données de l'application, tous dans une seule transaction. */
final class SeedCommand implements CommandInterface
{
    /** @var list<SeederInterface> */
    private readonly array $seeders;

    public function __construct(private readonly Connection $db, SeederInterface ...$seeders)
    {
        $this->seeders = array_values($seeders);
    }

    public function name(): string
    {
        return 'seed';
    }

    public function description(): string
    {
        return 'Charge les jeux de données (démonstration), tout ou rien.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        if ($this->seeders === []) {
            $output->writeln('Aucun jeu de données à charger.');

            return 0;
        }
        // Les messages attendent le COMMIT : rien n'est annoncé pour un chargement annulé.
        $this->db->transaction(function (Connection $tx) use ($output): void {
            foreach ($this->seeders as $seeder) {
                $seeder->run($tx);
                $tx->afterCommit(static fn () => $output->writeln('Jeu de données chargé : ' . $seeder::class));
            }
        });
        $output->writeln(sprintf('%d jeu(x) de données chargé(s).', count($this->seeders)));

        return 0;
    }
}
