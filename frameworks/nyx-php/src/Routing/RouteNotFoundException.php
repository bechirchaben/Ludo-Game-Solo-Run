<?php

declare(strict_types=1);

namespace Nyx\Routing;

use Nyx\Http\HttpException;

/** 404 ROUTE_NOT_FOUND : aucune route ne correspond au chemin, quelle que soit la méthode. */
final class RouteNotFoundException extends HttpException
{
    public function __construct()
    {
        parent::__construct(404, 'ROUTE_NOT_FOUND', 'Cette adresse n\'existe pas.');
    }
}
