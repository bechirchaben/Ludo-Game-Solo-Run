<?php

declare(strict_types=1);

namespace Nyx\Tests\Config;

use Nyx\Config\Config;
use Nyx\Config\ConfigException;
use Nyx\Config\DotEnvLoader;
use Nyx\Testing\TestCase;

final class ConfigTest extends TestCase
{
    /**
     * @case PHP-KER-04
     * Toute la syntaxe acceptée par le chargeur .env, sur un seul fichier.
     */
    public function testDotEnvParsesTheSupportedSyntax(): void
    {
        $content = "\xEF\xBB\xBF# commentaire en tête\r\n"
            . "\r\n"
            . "APP_ENV=dev\r\n"
            . "export APP_DEBUG=1\n"
            . "  SPACED  =  valeur avec espaces   \n"
            . "INLINE=abc # commentaire de fin\n"
            . "URL=http://localhost:8080/#ancre\n"
            . "EMPTY=\n"
            . "DOUBLE=\"ligne 1\\nligne 2 # pas un commentaire\"\n"
            . "SINGLE='brut \\n \$HOME'\n"
            . "QUOTED_ESCAPE=\"il a dit \\\"oui\\\"\" # fin\n";

        $this->assertSame([
            'APP_ENV' => 'dev',
            'APP_DEBUG' => '1',
            'SPACED' => 'valeur avec espaces',
            'INLINE' => 'abc',
            'URL' => 'http://localhost:8080/#ancre',
            'EMPTY' => '',
            'DOUBLE' => "ligne 1\nligne 2 # pas un commentaire",
            'SINGLE' => 'brut \n $HOME',
            'QUOTED_ESCAPE' => 'il a dit "oui"',
        ], (new DotEnvLoader())->parse($content));
    }

    /**
     * @case PHP-KER-04
     * Une ligne illisible arrête le démarrage, avec son numéro : une faute de frappe se voit.
     */
    public function testDotEnvRejectsMalformedLinesWithTheirNumber(): void
    {
        $loader = new DotEnvLoader();

        $error = $this->assertThrows(ConfigException::class, static fn () => $loader->parse("A=1\nceci n'est pas une paire\n"));
        $this->assertStringContainsString('ligne 2', $error->getMessage());

        $error = $this->assertThrows(ConfigException::class, static fn () => $loader->parse("A=\"non fermé\n"));
        $this->assertStringContainsString('guillemet', $error->getMessage());

        $this->assertThrows(ConfigException::class, static fn () => $loader->parse("A='x' reste\n"));
        $this->assertThrows(ConfigException::class, static fn () => $loader->load('/chemin/inexistant/.env'));
    }

    /**
     * @case PHP-KER-04
     * Le .env.example du dépôt reste lisible par le chargeur (sinon la copie en .env casserait).
     */
    public function testTheRepositoryEnvExampleIsReadable(): void
    {
        $values = (new DotEnvLoader())->load(dirname(__DIR__, 4) . '/.env.example');

        $this->assertSame('db', $values['DB_HOST']);
        $this->assertSame('1', $values['APP_DEBUG']);
        $this->assertSame('', $values['ANTHROPIC_API_KEY']);
        $this->assertSame('120', $values['RATE_LIMIT_PER_MINUTE']);
    }

    /**
     * @case PHP-KER-04
     * Lecture typée ; les variables réelles du processus priment sur le fichier .env.
     */
    public function testConfigIsTypedAndRealEnvironmentWins(): void
    {
        $processEnv = ['APP_DEBUG' => '0', 'DB_PORT' => '5432'];
        $fileEnv = ['APP_DEBUG' => '1', 'APP_URL' => 'http://localhost:8080', 'AUTH_TOKEN_TTL' => '7200'];

        $config = Config::fromEnvironment($processEnv + $fileEnv + [0 => 'ignoré', 'ARRAY' => ['ignoré']]);

        $this->assertFalse($config->bool('APP_DEBUG'));
        $this->assertSame(5432, $config->int('DB_PORT'));
        $this->assertSame(7200, $config->int('AUTH_TOKEN_TTL'));
        $this->assertSame('http://localhost:8080', $config->string('APP_URL'));
        $this->assertSame('défaut', $config->string('ABSENT', 'défaut'));
        $this->assertSame(120, $config->int('ABSENT', 120));
        $this->assertTrue($config->bool('ABSENT', true));
        $this->assertFalse($config->has('ARRAY'));

        foreach (['yes', 'On', 'TRUE', '1'] as $true) {
            $this->assertTrue(Config::fromEnvironment(['F' => $true])->bool('F'), $true);
        }
    }

    /**
     * @case PHP-KER-04
     * Une variable manquante ou mal typée échoue tout de suite, en nommant la variable.
     */
    public function testMissingOrMistypedValuesFailLoudly(): void
    {
        $config = Config::fromEnvironment(['PORT' => '80a', 'DEBUG' => 'peut-être']);

        $error = $this->assertThrows(ConfigException::class, static fn () => $config->string('DB_PASSWORD'));
        $this->assertStringContainsString('DB_PASSWORD', $error->getMessage());
        $this->assertThrows(ConfigException::class, static fn () => $config->int('PORT'));
        $this->assertThrows(ConfigException::class, static fn () => $config->bool('DEBUG'));
    }
}
