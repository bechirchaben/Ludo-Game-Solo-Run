<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Action refusée par les règles. `errorCode` reprend les codes du contrat
 * (machines-a-etats.md § 6) ; le moteur ne connaît pas HTTP, le statut est choisi par l'API.
 */
final class IllegalActionException extends \DomainException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
