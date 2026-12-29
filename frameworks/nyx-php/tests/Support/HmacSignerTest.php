<?php

declare(strict_types=1);

namespace Nyx\Tests\Support;

use Nyx\Support\FrozenClock;
use Nyx\Support\HmacSigner;
use Nyx\Testing\TestCase;

/**
 * PHP-HMAC-01 : signature HMAC-SHA256 horodatée des webhooks (S2-12).
 */
final class HmacSignerTest extends TestCase
{
    private const SECRET = '0123456789abcdef0123456789abcdef';
    private const BODY = '{"nom":"é"}';

    private FrozenClock $clock;
    private HmacSigner $signer;

    public function setUp(): void
    {
        $this->clock = new FrozenClock('@1800000000');
        $this->signer = new HmacSigner(self::SECRET, $this->clock);
    }

    /**
     * @case PHP-HMAC-01
     * Valeur de référence calculée avec un autre outil (module crypto de Node) :
     * createHmac('sha256', secret).update(`1800000000.${corps}`).digest('hex').
     */
    public function testSignatureMatchesAnIndependentImplementation(): void
    {
        $this->assertSame('sha256=bd63028fa1ade70024596b32cc322396b052947ff6d2772231f36b5a93f95120', $this->signer->sign('1800000000', self::BODY));
    }

    /**
     * @case PHP-HMAC-01
     * Corps, horodatage, signature ou secret modifié d'un seul caractère : refusé.
     */
    public function testAnyChangeIsRefused(): void
    {
        $signature = $this->signer->sign('1800000000', self::BODY);
        $this->assertTrue($this->signer->verify('1800000000', self::BODY, $signature));

        $this->assertFalse($this->signer->verify('1800000000', self::BODY . ' ', $signature), 'corps');
        $this->assertFalse($this->signer->verify('1800000001', self::BODY, $signature), 'horodatage');
        $this->assertFalse($this->signer->verify('1800000000', self::BODY, substr($signature, 0, -1)), 'signature tronquée');
        $this->assertFalse($this->signer->verify('1800000000', self::BODY, substr($signature, 7)), 'préfixe absent');
        $this->assertFalse($this->signer->verify('1800000000', self::BODY, ''), 'signature vide');
        $other = new HmacSigner(strrev(self::SECRET), $this->clock);
        $this->assertFalse($other->verify('1800000000', self::BODY, $signature), 'secret');
    }

    /**
     * @case PHP-HMAC-01
     * Anti-rejeu : une signature juste mais vieille de plus de 5 minutes est refusée, comme
     * un horodatage dans le futur ou qui n'est pas un nombre.
     */
    public function testStaleTimestampIsRefused(): void
    {
        $signature = $this->signer->sign('1800000000', self::BODY);

        $this->clock->advance('+300 seconds');
        $this->assertTrue($this->signer->verify('1800000000', self::BODY, $signature), '5 minutes pile');
        $this->clock->advance('+1 second');
        $this->assertFalse($this->signer->verify('1800000000', self::BODY, $signature), '5 minutes et 1 seconde');
        $this->assertTrue($this->signer->verify('1800000000', self::BODY, $signature, 301), 'tolérance choisie');

        $this->clock->set(new \DateTimeImmutable('@1799999699'));
        $this->assertFalse($this->signer->verify('1800000000', self::BODY, $signature), 'futur');

        $this->clock->set(new \DateTimeImmutable('@1800000000'));
        foreach (['', 'abc', '1800000000.0', "1800000000\n", '-1800000000'] as $timestamp) {
            $this->assertFalse($this->signer->verify($timestamp, self::BODY, $this->signer->sign($timestamp, self::BODY)), 'horodatage « ' . $timestamp . ' »');
        }
    }

    /**
     * @case PHP-HMAC-01
     * Un secret absent ou trop court (moins de 32 caractères) est refusé au démarrage : une
     * signature devinable donnerait une fausse impression de sécurité.
     */
    public function testShortSecretIsRefused(): void
    {
        foreach (['', 'change-me', str_repeat('a', 31)] as $secret) {
            $error = $this->assertThrows(\InvalidArgumentException::class, fn () => new HmacSigner($secret, $this->clock));
            $this->assertStringContainsString('32', $error->getMessage());
        }
    }
}
