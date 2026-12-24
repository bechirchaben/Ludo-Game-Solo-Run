<?php

declare(strict_types=1);

namespace Nyx\Http;

use Nyx\Support\LoggerInterface;

/**
 * Gestionnaire d'exceptions par défaut : toute erreur devient une réponse au format unique
 * `{"error": {"code", "message", "details"?}}`.
 *
 * - HttpException : refus prévu ; son statut, son code et ses en-têtes sont repris tels quels.
 * - Toute autre erreur : imprévue. Le client reçoit un 500 générique, **sans** message
 *   ni fichier ni pile (ils peuvent révéler du SQL, des chemins ou des données) ; tout cela
 *   part dans le journal du serveur. Seul le mode débogage (APP_DEBUG=1, poste de
 *   développement) ajoute ces informations dans `details.debug`.
 */
final class JsonExceptionHandler implements ExceptionHandlerInterface
{
    public const INTERNAL_MESSAGE = 'Une erreur interne est survenue. Réessayez plus tard.';

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly bool $debug = false,
    ) {
    }

    public function render(\Throwable $error, Request $request): Response
    {
        if ($error instanceof HttpException) {
            if ($error->status >= 500) {
                $this->logger->warning($error->getMessage(), [
                    'code' => $error->errorCode,
                    'method' => $request->method,
                    'path' => $request->path,
                ]);
            }

            return JsonResponse::error($error->status, $error->errorCode, $error->getMessage(), $error->details, $error->headers);
        }

        $this->logger->error('Exception non gérée', [
            'exception' => $error,
            'method' => $request->method,
            'path' => $request->path,
        ]);

        return JsonResponse::error(500, 'INTERNAL_ERROR', self::INTERNAL_MESSAGE, $this->debug ? self::debugDetails($error) : []);
    }

    /**
     * Informations de débogage, réservées au poste de développement.
     *
     * @return array<string, mixed>
     */
    public static function debugDetails(\Throwable $error): array
    {
        return ['debug' => [
            'exception' => $error::class,
            'message' => $error->getMessage(),
            'file' => $error->getFile() . ':' . $error->getLine(),
            'trace' => array_slice(explode("\n", $error->getTraceAsString()), 0, 15),
        ]];
    }
}
