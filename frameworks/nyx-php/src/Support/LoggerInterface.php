<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Journal minimal (idée de PSR-3). Le contexte ne doit jamais contenir de secret
 * (mot de passe, jeton) ni de donnée personnelle inutile (registre RGPD).
 */
interface LoggerInterface
{
    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void;

    /** @param array<string, mixed> $context */
    public function warning(string $message, array $context = []): void;

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void;
}
