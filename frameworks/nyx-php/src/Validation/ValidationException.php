<?php

declare(strict_types=1);

namespace Nyx\Validation;

use Nyx\Http\HttpException;

/**
 * 422 VALIDATION_FAILED, levée une seule fois après la vérification de **tous** les champs.
 *
 * `details` contient, par champ :
 * - `fields` : le nom de la règle en échec, comme dans le contrat (`{"nickname": ["min_length"]}`) ;
 * - `messages` : le message en français correspondant, affichable sous le champ.
 */
final class ValidationException extends HttpException
{
    /**
     * @param array<string, list<string>> $fields   règles en échec par champ
     * @param array<string, list<string>> $messages messages en français par champ
     */
    public function __construct(
        public readonly array $fields,
        public readonly array $messages,
    ) {
        parent::__construct(422, 'VALIDATION_FAILED', 'Certains champs sont invalides.', [
            'fields' => $fields,
            'messages' => $messages,
        ]);
    }
}
