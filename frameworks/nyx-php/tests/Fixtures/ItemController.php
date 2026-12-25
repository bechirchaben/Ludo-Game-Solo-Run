<?php

declare(strict_types=1);

namespace Nyx\Tests\Fixtures;

use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;

/** Contrôleur factice : renvoie les attributs reçus, pour vérifier ce que le routeur a attaché. */
final class ItemController
{
    public function __construct(private readonly string $label = 'défaut')
    {
    }

    public function show(Request $request): Response
    {
        return JsonResponse::fromData([
            'label' => $this->label,
            'itemId' => $request->attribute('itemId'),
        ]);
    }

    public function notAResponse(Request $request): string
    {
        return 'pas une réponse';
    }
}
