<?php

declare(strict_types=1);

namespace Nyx\Console;

/**
 * La console `bin/nyx` : trouve la commande demandée, lui passe ses arguments et rend son
 * code de sortie.
 *
 * - Sans commande, ou avec `list` : liste des commandes, par ordre alphabétique.
 * - Commande inconnue : une ligne sur la sortie d'erreur (comment voir la liste), code 2.
 *   Pas de liste complète : le planificateur garde la sortie dans son journal.
 * - Exception dans une commande : son message sur la sortie d'erreur, sans trace, code 1.
 *
 * @pattern Command
 */
final class ConsoleApplication
{
    private const NAME = '/^[a-z][a-z0-9-]*(:[a-z][a-z0-9-]*)*$/';
    private const RESERVED = ['list'];

    /** @var array<string, CommandInterface> */
    private array $commands = [];

    public function __construct(private readonly string $name = 'nyx')
    {
    }

    public function register(CommandInterface ...$commands): void
    {
        foreach ($commands as $command) {
            $name = $command->name();
            if (preg_match(self::NAME, $name) !== 1 || in_array($name, self::RESERVED, true)) {
                throw new \InvalidArgumentException(sprintf('Nom de commande invalide ou réservé : « %s » (minuscules, groupes séparés par « : »).', $name));
            }
            if (isset($this->commands[$name])) {
                throw new \LogicException(sprintf('La commande « %s » est déjà enregistrée.', $name));
            }
            $this->commands[$name] = $command;
        }
    }

    /** @return list<string> */
    public function names(): array
    {
        $names = array_keys($this->commands);
        sort($names);

        return $names;
    }

    /** @param list<string> $argv Arguments du processus : $argv[0] est le script. */
    public function run(array $argv, ?ConsoleOutput $output = null): int
    {
        $output ??= ConsoleOutput::standard();
        $name = $argv[1] ?? 'list';
        if ($name === 'list') {
            $this->list($output);

            return 0;
        }
        $command = $this->commands[$name] ?? null;
        if ($command === null) {
            $output->error(sprintf('Commande inconnue : « %s ». « %s list » affiche les commandes.', $name, $this->name));

            return 2;
        }

        try {
            return $command->execute(ConsoleInput::fromTokens(array_slice($argv, 2)), $output);
        } catch (\Throwable $error) {
            $output->error('Erreur : ' . $error->getMessage());

            return 1;
        }
    }

    private function list(ConsoleOutput $output): void
    {
        $output->writeln(sprintf('Usage : %s <commande> [arguments] [--option[=valeur]]', $this->name));
        $output->writeln();
        $output->writeln('Commandes :');
        $width = max([4, ...array_map('mb_strlen', array_keys($this->commands))]);
        foreach ($this->names() as $name) {
            $output->writeln(sprintf('  %s  %s', $name . str_repeat(' ', $width - mb_strlen($name)), $this->commands[$name]->description()));
        }
    }
}
