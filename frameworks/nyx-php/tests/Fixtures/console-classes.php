<?php

declare(strict_types=1);

/*
 * Classes d'essai de la console (PHP-CLI-01 à 04). Noms neutres (règle d'or).
 */

namespace Nyx\Tests\Fixtures;

use Nyx\Console\CommandInterface;
use Nyx\Console\ConsoleInput;
use Nyx\Console\ConsoleOutput;
use Nyx\Database\Connection;
use Nyx\Database\SeederInterface;

/** Renvoie ce qu'elle a reçu : arguments et options. */
final class EchoCommand implements CommandInterface
{
    public function name(): string
    {
        return 'items:echo';
    }

    public function description(): string
    {
        return 'Affiche ses arguments et ses options.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        $output->writeln('arguments : ' . implode(' | ', $input->arguments()));
        $output->writeln('premier : ' . ($input->argument(0) ?? '(aucun)'));
        $output->writeln('limit : ' . var_export($input->option('limit'), true));
        $output->writeln('dry-run : ' . var_export($input->option('dry-run'), true));
        $output->writeln('absente : ' . var_export($input->option('absente'), true));

        return 0;
    }
}

/** Échoue : la console doit répondre 1 avec le message, sans trace. */
final class FailingCommand implements CommandInterface
{
    public function name(): string
    {
        return 'items:fail';
    }

    public function description(): string
    {
        return 'Lève une exception.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        throw new \RuntimeException('traitement impossible');
    }
}

/** Commande dont le nom est fixé à la construction (noms invalides, doublons). */
final class NamedCommand implements CommandInterface
{
    public function __construct(private readonly string $name, private readonly int $exitCode = 0)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return 'Commande nommée.';
    }

    public function execute(ConsoleInput $input, ConsoleOutput $output): int
    {
        return $this->exitCode;
    }
}

/** Jeu de données d'essai : deux lignes dans nyx_test_notes. */
final class NotesSeeder implements SeederInterface
{
    public function run(Connection $db): void
    {
        $db->table('nyx_test_notes')->insert([['body' => 'un'], ['body' => 'deux']]);
    }
}

/** Jeu de données qui échoue après avoir écrit : rien ne doit rester. */
final class BrokenSeeder implements SeederInterface
{
    public function run(Connection $db): void
    {
        $db->table('nyx_test_notes')->insert(['body' => 'à moitié']);

        throw new \RuntimeException('jeu de données incomplet');
    }
}

/** Sortie de console en mémoire, relue par les tests. */
final class CapturedOutput
{
    /** @var resource */
    public $stdout;

    /** @var resource */
    public $stderr;

    public readonly ConsoleOutput $output;

    public function __construct()
    {
        $stdout = fopen('php://memory', 'w+');
        $stderr = fopen('php://memory', 'w+');
        if ($stdout === false || $stderr === false) {
            throw new \RuntimeException('Flux mémoire indisponible.');
        }
        $this->stdout = $stdout;
        $this->stderr = $stderr;
        $this->output = new ConsoleOutput($stdout, $stderr);
    }

    public function out(): string
    {
        return self::read($this->stdout);
    }

    public function err(): string
    {
        return self::read($this->stderr);
    }

    /** @param resource $stream */
    private static function read($stream): string
    {
        rewind($stream);

        return (string) stream_get_contents($stream);
    }
}

/** Dossier temporaire supprimé avec son contenu. */
final class TemporaryDirectory
{
    public readonly string $path;

    public function __construct()
    {
        $this->path = sys_get_temp_dir() . '/nyx-' . bin2hex(random_bytes(6));
        mkdir($this->path, 0777, true);
    }

    public function write(string $relative, string $content): string
    {
        $file = $this->path . '/' . $relative;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, $content);

        return $file;
    }

    public function remove(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->path);
    }
}
