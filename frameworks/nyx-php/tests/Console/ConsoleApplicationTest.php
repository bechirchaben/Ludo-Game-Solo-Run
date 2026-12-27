<?php

declare(strict_types=1);

namespace Nyx\Tests\Console;

use Nyx\Console\ConsoleApplication;
use Nyx\Console\ConsoleInput;
use Nyx\Console\MigrateCommand;
use Nyx\Console\MigrateStatusCommand;
use Nyx\Console\RoutesListCommand;
use Nyx\Console\SeedCommand;
use Nyx\Console\TestCommand;
use Nyx\Database\Migrator;
use Nyx\Routing\Router;
use Nyx\Support\FrozenClock;
use Nyx\Testing\TestCase;
use Nyx\Testing\TestRunner;
use Nyx\Tests\Fixtures\BrokenSeeder;
use Nyx\Tests\Fixtures\CapturedOutput;
use Nyx\Tests\Fixtures\EchoCommand;
use Nyx\Tests\Fixtures\FailingCommand;
use Nyx\Tests\Fixtures\NamedCommand;
use Nyx\Tests\Fixtures\NotesSeeder;
use Nyx\Tests\Fixtures\UsesTestDatabases;

require_once dirname(__DIR__) . '/Fixtures/console-classes.php';
require_once dirname(__DIR__) . '/Fixtures/database-classes.php';
require_once dirname(__DIR__) . '/Fixtures/middleware-classes.php';

/**
 * PHP-CLI-01 : la console (critère du ticket « au moins 3 commandes », commandes
 * enregistrables) ; PHP-CLI-04 : les commandes seed et routes:list.
 */
final class ConsoleApplicationTest extends TestCase
{
    use UsesTestDatabases;

    /**
     * @case PHP-CLI-01
     * Critère du ticket : le framework fournit 5 commandes (au moins 3 demandées). Sans
     * argument, ou avec « list », la console les liste par ordre alphabétique.
     */
    public function testFrameworkCommandsAreListed(): void
    {
        $db = $this->sqlite();
        $app = new ConsoleApplication('nyx');
        $app->register(
            new MigrateCommand(new Migrator($db, [], new FrozenClock())),
            new MigrateStatusCommand(new Migrator($db, [], new FrozenClock())),
            new SeedCommand($db),
            new RoutesListCommand(new Router()),
            new TestCommand(new TestRunner(), []),
        );
        $this->assertSame(['migrate', 'migrate:status', 'routes:list', 'seed', 'test'], $app->names());

        foreach ([['bin/nyx'], ['bin/nyx', 'list']] as $argv) {
            $captured = new CapturedOutput();
            $this->assertSame(0, $app->run($argv, $captured->output));
            $out = $captured->out();
            $this->assertStringContainsString('Usage : nyx <commande> [arguments] [--option[=valeur]]', $out);
            $this->assertMatchesRegularExpression('/^  migrate +Applique les migrations en attente/m', $out);
            $this->assertTrue(strpos($out, '  migrate ') < strpos($out, '  routes:list') && strpos($out, '  routes:list') < strpos($out, '  test '), 'ordre alphabétique');
            $this->assertSame('', $captured->err());
        }
    }

    /**
     * @case PHP-CLI-01
     * L'application ajoute ses commandes sans toucher au framework ; arguments et options
     * (--nom=valeur, --drapeau, « -- » pour la fin des options) arrivent à la commande.
     */
    public function testRegisteredCommandReceivesArgumentsAndOptions(): void
    {
        $app = new ConsoleApplication('nyx');
        $app->register(new EchoCommand());
        $captured = new CapturedOutput();

        $this->assertSame(0, $app->run(['bin/nyx', 'items:echo', 'alpha', '--limit=5', '--dry-run', 'beta', '--', '--pas-une-option'], $captured->output));
        $this->assertSame(
            "arguments : alpha | beta | --pas-une-option\npremier : alpha\nlimit : '5'\ndry-run : true\nabsente : NULL\n",
            $captured->out(),
        );

        $input = ConsoleInput::fromTokens(['x', '--limit=', '--a=b=c']);
        $this->assertSame('', $input->option('limit'), 'valeur vide gardée');
        $this->assertSame('b=c', $input->option('a'), 'seul le premier « = » sépare');
        $this->assertNull($input->argument(5));
    }

    /**
     * @case PHP-CLI-01
     * Codes de sortie : 0 succès, 1 échec, 2 mauvaise utilisation. Une exception donne son
     * message sur la sortie d'erreur, sans trace ; une commande inconnue, une seule ligne.
     */
    public function testExitCodesAndErrors(): void
    {
        $app = new ConsoleApplication('nyx');
        $app->register(new FailingCommand(), new NamedCommand('items:three', 3));

        $captured = new CapturedOutput();
        $this->assertSame(1, $app->run(['bin/nyx', 'items:fail'], $captured->output));
        $this->assertSame("Erreur : traitement impossible\n", $captured->err());
        $this->assertSame('', $captured->out());

        $captured = new CapturedOutput();
        $this->assertSame(3, $app->run(['bin/nyx', 'items:three'], $captured->output), 'le code de la commande est rendu tel quel');

        $captured = new CapturedOutput();
        $this->assertSame(2, $app->run(['bin/nyx', 'inconnue'], $captured->output));
        $this->assertSame("Commande inconnue : « inconnue ». « nyx list » affiche les commandes.\n", $captured->err());
        $this->assertSame('', $captured->out(), 'une seule ligne : le journal du planificateur reste lisible');

        $refused = [
            'nom vide' => '',
            'majuscules' => 'Items:run',
            'espace' => 'items run',
            'deux-points final' => 'items:',
            'réservé' => 'list',
        ];
        foreach ($refused as $label => $name) {
            $this->assertThrows(\InvalidArgumentException::class, fn () => $app->register(new NamedCommand($name)), $label);
        }
        $this->assertThrows(\LogicException::class, fn () => $app->register(new NamedCommand('items:fail')), 'doublon');
    }

    /**
     * @case PHP-CLI-04
     * routes:list affiche la table des routes, dans l'ordre de déclaration : méthode, chemin,
     * contrôleur, middlewares (nom court) et limite de débit.
     */
    public function testRoutesListCommand(): void
    {
        $router = new Router();
        $router->group('/api', ['Nyx\\Middleware\\AuthMiddleware'], static function (Router $r): void {
            $r->get('/items/{itemId:int}', ['App\\ItemController', 'show']);
            $r->post('/items', ['App\\ItemController', 'store'])->middleware('Nyx\\Middleware\\RateLimitMiddleware')->rateLimit(10);
        });
        $app = new ConsoleApplication('nyx');
        $app->register(new RoutesListCommand($router));

        $captured = new CapturedOutput();
        $this->assertSame(0, $app->run(['bin/nyx', 'routes:list'], $captured->output));
        // Colonnes séparées par deux espaces, chacune à la largeur de son plus long texte
        // (7, 23, 25, 35, 6 caractères) ; la dernière n'est pas complétée.
        $sp = static fn (int $n): string => str_repeat(' ', $n);
        $this->assertSame(
            'Méthode' . $sp(2) . 'Chemin' . $sp(17 + 2) . 'Contrôleur' . $sp(15 + 2) . 'Middlewares' . $sp(24 + 2) . "Débit\n"
            . str_repeat('-', 7) . $sp(2) . str_repeat('-', 23) . $sp(2) . str_repeat('-', 25) . $sp(2) . str_repeat('-', 35) . $sp(2) . str_repeat('-', 6) . "\n"
            . 'GET' . $sp(4 + 2) . '/api/items/{itemId:int}' . $sp(2) . 'App\\ItemController::show' . $sp(1 + 2) . 'AuthMiddleware' . $sp(21 + 2) . "—\n"
            . 'POST' . $sp(3 + 2) . '/api/items' . $sp(13 + 2) . 'App\\ItemController::store' . $sp(2) . 'AuthMiddleware, RateLimitMiddleware' . $sp(2) . "10/min\n"
            . "\n2 route(s).\n",
            $captured->out(),
        );

        $captured = new CapturedOutput();
        $app = new ConsoleApplication('nyx');
        $app->register(new RoutesListCommand(new Router()));
        $this->assertSame(0, $app->run(['bin/nyx', 'routes:list'], $captured->output));
        $this->assertSame("Aucune route déclarée.\n", $captured->out());
    }

    /**
     * @case PHP-CLI-04
     * seed charge les jeux de données dans une seule transaction : un échec n'en laisse rien.
     */
    public function testSeedCommand(): void
    {
        $db = $this->sqlite();
        $db->execute('CREATE TABLE nyx_test_notes (id INTEGER PRIMARY KEY AUTOINCREMENT, body TEXT NOT NULL)');

        $app = new ConsoleApplication('nyx');
        $app->register(new SeedCommand($db, new NotesSeeder()));
        $captured = new CapturedOutput();
        $this->assertSame(0, $app->run(['bin/nyx', 'seed'], $captured->output));
        $this->assertSame("Jeu de données chargé : Nyx\\Tests\\Fixtures\\NotesSeeder\n1 jeu(x) de données chargé(s).\n", $captured->out());
        $this->assertSame(2, $db->table('nyx_test_notes')->count());

        $app = new ConsoleApplication('nyx');
        $app->register(new SeedCommand($db, new NotesSeeder(), new BrokenSeeder()));
        $captured = new CapturedOutput();
        $this->assertSame(1, $app->run(['bin/nyx', 'seed'], $captured->output));
        $this->assertSame("Erreur : jeu de données incomplet\n", $captured->err());
        $this->assertSame(2, $db->table('nyx_test_notes')->count(), 'rien du second passage ne reste');

        $app = new ConsoleApplication('nyx');
        $app->register(new SeedCommand($db));
        $captured = new CapturedOutput();
        $this->assertSame(0, $app->run(['bin/nyx', 'seed'], $captured->output));
        $this->assertSame("Aucun jeu de données à charger.\n", $captured->out());
    }
}
