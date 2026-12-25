<?php

declare(strict_types=1);

namespace Nyx\Middleware;

use Nyx\Http\HttpException;
use Nyx\Http\Request;
use Nyx\Http\RequestHandlerInterface;
use Nyx\Http\Response;

/**
 * Lecture du corps JSON (nyx-php.md § 3.3, étape 5).
 *
 * Pour POST, PUT et PATCH avec un corps non vide :
 * - 415 UNSUPPORTED_MEDIA_TYPE si le type n'est pas application/json (paramètres comme
 *   charset et casse tolérés) ;
 * - 400 INVALID_JSON si le corps n'est pas un objet JSON lisible ;
 * - sinon, le tableau décodé est attaché à la requête (`$request->body()`).
 *
 * Un corps vide est accepté sans Content-Type (POST /…/start n'envoie rien). GET et DELETE
 * ne lisent pas de corps.
 */
final class JsonBodyMiddleware implements MiddlewareInterface
{
    private const METHODS_WITH_BODY = ['POST', 'PUT', 'PATCH'];

    public function process(Request $request, RequestHandlerInterface $next): Response
    {
        if (!in_array($request->method, self::METHODS_WITH_BODY, true) || trim($request->rawBody()) === '') {
            return $next->handle($request);
        }

        $mediaType = strtolower(trim(explode(';', $request->header('Content-Type') ?? '', 2)[0]));
        if ($mediaType !== 'application/json') {
            throw HttpException::unsupportedMediaType();
        }

        return $next->handle($request->withParsedBody($request->decodeJsonBody()));
    }
}
