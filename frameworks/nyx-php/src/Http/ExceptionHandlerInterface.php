<?php

declare(strict_types=1);

namespace Nyx\Http;

/**
 * Transforme n'importe quelle erreur en réponse. Une application peut fournir la sienne ;
 * celle du framework (JsonExceptionHandler) suffit dès qu'elle lève des HttpException.
 */
interface ExceptionHandlerInterface
{
    public function render(\Throwable $error, Request $request): Response;
}
