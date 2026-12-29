<?php

declare(strict_types=1);

namespace Ludo\Webhook;

use Nyx\Support\ClockInterface;
use Nyx\Support\HmacSigner;
use Nyx\Support\HttpClientException;
use Nyx\Support\HttpClientInterface;

/**
 * Une tentative d'envoi vers n8n : signée, limitée à 3 s, journalisée (contrat d'API § 8).
 *
 * L'identifiant `X-Nyx-Delivery` reste le même d'une tentative à l'autre : n8n reconnaît un
 * doublon. L'horodatage et la signature sont refaits à chaque fois, sinon un nouvel essai
 * serait refusé comme trop ancien.
 *
 * @phpstan-import-type Envelope from WebhookLogInterface
 */
final class WebhookSender
{
    private const TIMEOUT_SECONDS = 3;

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly HmacSigner $signer,
        private readonly WebhookLogInterface $log,
        private readonly ClockInterface $clock,
        private readonly string $url,
    ) {
    }

    /**
     * @param Envelope $envelope sans le texte d'un message : il est ajouté ici, pas au journal
     * @return int|null statut HTTP reçu ; null si n8n n'a pas répondu
     */
    public function send(array $envelope, int $attempt): ?int
    {
        $body = json_encode($this->complete($envelope), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = $this->clock->now();
        $timestamp = (string) $now->getTimestamp();

        try {
            $response = $this->http->send('POST', $this->url, [
                'Content-Type' => 'application/json',
                'X-Nyx-Event' => $envelope['event'],
                'X-Nyx-Delivery' => $envelope['id'],
                'X-Nyx-Timestamp' => $timestamp,
                'X-Nyx-Signature' => $this->signer->sign($timestamp, $body),
            ], $body, self::TIMEOUT_SECONDS);
        } catch (HttpClientException $error) {
            $this->log->record($envelope, $attempt, null, null, $error->getMessage(), $now);

            return null;
        }
        $this->log->record($envelope, $attempt, $response->status, $response->durationMs, null, $now);

        return $response->status;
    }

    /**
     * @param Envelope $envelope
     * @return Envelope
     */
    private function complete(array $envelope): array
    {
        $messageId = $envelope['data']['messageId'] ?? null;
        if (is_int($messageId)) {
            $envelope['data']['body'] = $this->log->messageBody($messageId) ?? '';
        }

        return $envelope;
    }
}
