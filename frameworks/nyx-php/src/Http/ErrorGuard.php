<?php

declare(strict_types=1);

namespace Nyx\Http;

use Nyx\Support\LoggerInterface;

/**
 * Filet de sécurité installé en tout premier par le point d'entrée, avant même la
 * configuration : il garantit une réponse JSON là où le noyau ne peut plus rien.
 *
 * 1. Avertissements et notices de PHP → ErrorException : rien n'est ignoré en silence,
 *    et l'erreur suit le chemin normal des exceptions (donc du JSON).
 * 2. Exception levée hors du noyau (configuration absente au démarrage…) → JSON 500.
 * 3. Erreur fatale (mémoire épuisée, délai dépassé…) : aucune exception n'est levée,
 *    seule une fonction d'arrêt s'exécute encore → JSON 500 si aucun en-tête n'est parti.
 *
 * Le détail va toujours au journal, jamais au client.
 */
final class ErrorGuard
{
    private const FATAL_ERRORS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;

    /**
     * Mémoire réservée puis libérée à l'arrêt : sans elle, après « mémoire épuisée »,
     * la fonction d'arrêt n'aurait même pas de quoi construire la réponse.
     */
    /** @phpstan-ignore property.onlyWritten (seule l'écriture compte : réserver, puis libérer) */
    private ?string $reservedMemory = null;

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function register(): void
    {
        $this->reservedMemory = str_repeat(' ', 64 * 1024);

        // Le filet écrit lui-même la réponse d'erreur en JSON : l'affichage natif de PHP la
        // corromprait (texte « Fatal error: … » avant le JSON) quand le php.ini de l'hôte ne le
        // coupe pas (serveur intégré, CLI, PHP installé par la CI). La journalisation reste active.
        ini_set('display_errors', '0');

        set_error_handler($this->handleError(...));
        set_exception_handler($this->handleUncaught(...));
        register_shutdown_function($this->handleShutdown(...));
    }

    /** @throws \ErrorException */
    public function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        // Erreur masquée par error_reporting ou par l'opérateur @ : on laisse PHP l'ignorer.
        if ((error_reporting() & $severity) === 0) {
            return false;
        }

        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    public function handleUncaught(\Throwable $error): void
    {
        $this->logger->error('Exception non gérée hors du noyau', ['exception' => $error]);
        $this->emitInternalError();
    }

    public function handleShutdown(): void
    {
        $this->reservedMemory = null;

        $error = error_get_last();
        if ($error === null || ($error['type'] & self::FATAL_ERRORS) === 0) {
            return;
        }

        $this->logger->error('Erreur fatale', [
            'message' => $error['message'],
            'file' => $error['file'] . ':' . $error['line'],
        ]);
        $this->emitInternalError();
    }

    private function emitInternalError(): void
    {
        if (headers_sent()) {
            return; // Trop tard pour changer le statut : le journal suffit.
        }
        // Ce qui a pu être écrit avant l'erreur ne doit pas précéder le JSON.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        JsonResponse::error(500, 'INTERNAL_ERROR', JsonExceptionHandler::INTERNAL_MESSAGE)->send();
    }
}
