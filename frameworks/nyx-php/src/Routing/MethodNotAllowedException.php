<?php

declare(strict_types=1);

namespace Nyx\Routing;

use Nyx\Http\HttpException;

/**
 * 405 METHOD_NOT_ALLOWED : le chemin existe, mais pas pour cette méthode.
 *
 * L'en-tête `Allow` (RFC 9110 § 15.5.6) liste les méthodes admises pour ce chemin : un
 * client, ou un développeur qui lit la réponse, sait quoi envoyer à la place.
 */
final class MethodNotAllowedException extends HttpException
{
    /** @param list<string> $allowedMethods méthodes admises, dans l'ordre de déclaration */
    public function __construct(public readonly array $allowedMethods)
    {
        parent::__construct(
            405,
            'METHOD_NOT_ALLOWED',
            'Méthode non autorisée pour cette adresse.',
            [],
            ['Allow' => implode(', ', $allowedMethods)],
        );
    }
}
