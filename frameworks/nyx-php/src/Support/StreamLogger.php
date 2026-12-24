<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Écrit une ligne JSON par événement, par défaut sur la sortie d'erreur.
 *
 * Dans Docker, cette sortie devient le journal du conteneur (`docker compose logs php`) :
 * aucun fichier à créer, à faire tourner ni à purger.
 */
final class StreamLogger implements LoggerInterface
{
    /** @var resource */
    private $stream;

    /** @param resource|null $stream flux déjà ouvert (les tests passent php://memory) */
    public function __construct(
        private readonly ClockInterface $clock,
        $stream = null,
    ) {
        $stream ??= fopen('php://stderr', 'wb');
        if (!is_resource($stream)) {
            throw new \InvalidArgumentException('Flux de journal invalide.');
        }
        $this->stream = $stream;
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('error', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->write('warning', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('info', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private function write(string $level, string $message, array $context): void
    {
        $line = [
            'time' => $this->clock->now()->format('Y-m-d\TH:i:s.v\Z'),
            'level' => $level,
            'message' => $message,
        ];
        if ($context !== []) {
            $line['context'] = self::normalize($context);
        }

        // PARTIAL_OUTPUT : une valeur non encodable ne doit jamais faire perdre toute la ligne.
        $json = json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        fwrite($this->stream, ($json === false ? '{"level":"error","message":"journal illisible"}' : $json) . "\n");
    }

    /** Une exception devient un tableau lisible : classe, message, fichier, ligne, pile. */
    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof \Throwable) {
            return [
                'class' => $value::class,
                'message' => $value->getMessage(),
                'file' => $value->getFile() . ':' . $value->getLine(),
                'trace' => explode("\n", $value->getTraceAsString()),
            ];
        }
        if (is_array($value)) {
            return array_map(self::normalize(...), $value);
        }
        if (is_object($value)) {
            return $value instanceof \Stringable ? (string) $value : $value::class;
        }

        return $value;
    }
}
