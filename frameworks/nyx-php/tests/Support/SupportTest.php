<?php

declare(strict_types=1);

namespace Nyx\Tests\Support;

use Nyx\Support\FrozenClock;
use Nyx\Support\StreamLogger;
use Nyx\Support\SystemClock;
use Nyx\Support\Uuid;
use Nyx\Testing\TestCase;

final class SupportTest extends TestCase
{
    /**
     * @case PHP-KER-07
     * UUID version 4 bien formés et distincts.
     */
    public function testUuidV4IsWellFormedAndUnique(): void
    {
        $ids = [];
        for ($i = 0; $i < 200; $i++) {
            $id = Uuid::v4();
            $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
            $ids[$id] = true;
        }
        $this->assertCount(200, $ids);
        $this->assertTrue(Uuid::isValid('3F2504E0-4F89-41D3-9A0C-0305E82C3301'));
        $this->assertFalse(Uuid::isValid('3f2504e0-4f89-41d3-9a0c-0305e82c330'));
        $this->assertFalse(Uuid::isValid('pas-un-uuid'));
    }

    /**
     * @case PHP-KER-07
     * L'horloge figée n'avance que sur ordre : un test lié au temps est reproductible.
     */
    public function testFrozenClockOnlyMovesWhenAsked(): void
    {
        $clock = new FrozenClock('2027-01-19T10:00:00Z');
        $this->assertSame('2027-01-19T10:00:00+00:00', $clock->now()->format(DATE_ATOM));
        $this->assertSame($clock->now(), $clock->now());

        $clock->advance('+31 seconds');
        $this->assertSame('2027-01-19T10:00:31+00:00', $clock->now()->format(DATE_ATOM));

        $this->assertSame('UTC', (new SystemClock())->now()->getTimezone()->getName());
    }

    /**
     * @case PHP-KER-07
     * Le journal écrit une ligne JSON par événement ; une exception y figure avec sa pile.
     */
    public function testStreamLoggerWritesOneJsonLinePerEvent(): void
    {
        $stream = fopen('php://memory', 'w+b');
        $logger = new StreamLogger(new FrozenClock('2027-01-19T10:00:00Z'), $stream);

        $logger->info('Démarrage', ['port' => 8080]);
        $logger->error('Échec', ['exception' => new \RuntimeException('cause')]);

        rewind($stream);
        $lines = explode("\n", trim((string) stream_get_contents($stream)));
        $this->assertCount(2, $lines);

        $first = json_decode($lines[0], true);
        $this->assertSame(['time' => '2027-01-19T10:00:00.000Z', 'level' => 'info', 'message' => 'Démarrage', 'context' => ['port' => 8080]], $first);

        $second = json_decode($lines[1], true);
        $this->assertSame('error', $second['level']);
        $this->assertSame(\RuntimeException::class, $second['context']['exception']['class']);
        $this->assertSame('cause', $second['context']['exception']['message']);
    }
}
