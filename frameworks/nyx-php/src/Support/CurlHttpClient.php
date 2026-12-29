<?php

declare(strict_types=1);

namespace Nyx\Support;

/**
 * Client HTTP sur l'extension cURL : seul point de sortie réseau du framework.
 *
 * - Délai total obligatoire : un service lent ne retient jamais un processus PHP.
 * - http et https seulement (jamais file://), et aucune redirection suivie : la requête ne va
 *   qu'à l'adresse configurée. Le certificat TLS est vérifié (réglage par défaut de cURL).
 *
 * @pattern Adapter
 */
final class CurlHttpClient implements HttpClientInterface
{
    public function send(string $method, string $url, array $headers, string $body, int $timeoutSeconds): HttpClientResponse
    {
        if ($timeoutSeconds < 1) {
            throw new \InvalidArgumentException('Le délai d\'une requête sortante doit être d\'au moins 1 seconde.');
        }
        if ($method === '' || $url === '') {
            throw new \InvalidArgumentException('Méthode et adresse obligatoires.');
        }
        // « Expect » vide : sinon cURL attend un « 100 Continue » avant d'envoyer un gros corps.
        $lines = ['Expect:'];
        foreach ($headers as $name => $value) {
            if (preg_match('/[\r\n]/', $name . $value) === 1) {
                throw new \InvalidArgumentException(sprintf('Retour à la ligne interdit dans l\'en-tête « %s ».', trim($name)));
            }
            $lines[] = $name . ': ' . $value;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT => $timeoutSeconds,
        ]);
        if ($body !== '') {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        $start = hrtime(true);
        $received = curl_exec($curl);
        if (!is_string($received)) {
            throw new HttpClientException(sprintf('Aucune réponse : %s.', curl_error($curl)));
        }

        return new HttpClientResponse(
            curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
            $received,
            intdiv(hrtime(true) - $start, 1_000_000),
        );
    }
}
