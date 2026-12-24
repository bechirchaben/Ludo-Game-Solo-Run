<?php

declare(strict_types=1);

namespace Nyx\Config;

/**
 * Lit un fichier `.env` et renvoie ses valeurs, **sans** modifier l'environnement du processus
 * (ni putenv, ni $_ENV) : c'est Config qui décide de l'ordre de priorité.
 *
 * Syntaxe acceptée, volontairement réduite à ce qu'utilise `.env.example` :
 * - lignes vides et commentaires `# …` ignorés ;
 * - `CLE=valeur`, éventuellement précédé de `export ` ;
 * - valeur sans guillemets : espaces de bord retirés, commentaire ` # …` en fin de ligne retiré ;
 * - `"…"` : séquences \n, \t, \" et \\ interprétées ;
 * - `'…'` : texte pris tel quel.
 * Pas d'interpolation `${AUTRE}` (inutile ici, et source d'erreurs). Une ligne illisible
 * lève une exception qui donne son numéro : une faute de frappe ne passe pas inaperçue.
 */
final class DotEnvLoader
{
    /**
     * @return array<string, string>
     * @throws ConfigException
     */
    public function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ConfigException(sprintf('Fichier de configuration introuvable : %s', $path));
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new ConfigException(sprintf('Fichier de configuration illisible : %s', $path));
        }

        return $this->parse($content, basename($path));
    }

    /**
     * @return array<string, string>
     * @throws ConfigException
     */
    public function parse(string $content, string $source = '.env'): array
    {
        $values = [];
        // Retire un éventuel BOM UTF-8 et accepte les fins de ligne Windows.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];

        foreach ($lines as $index => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $trimmed, $match) !== 1) {
                throw new ConfigException(sprintf('%s, ligne %d : « CLE=valeur » attendu.', $source, $index + 1));
            }

            $values[$match[1]] = $this->parseValue($match[2], $source, $index + 1);
        }

        return $values;
    }

    private function parseValue(string $raw, string $source, int $line): string
    {
        if ($raw === '') {
            return '';
        }

        $quote = $raw[0];
        if ($quote === '"' || $quote === "'") {
            $end = $this->closingQuote($raw, $quote);
            if ($end === null) {
                throw new ConfigException(sprintf('%s, ligne %d : guillemet fermant manquant.', $source, $line));
            }
            $rest = trim(substr($raw, $end + 1));
            if ($rest !== '' && !str_starts_with($rest, '#')) {
                throw new ConfigException(sprintf('%s, ligne %d : texte inattendu après la valeur.', $source, $line));
            }
            $inner = substr($raw, 1, $end - 1);

            return $quote === "'" ? $inner : strtr($inner, ['\\n' => "\n", '\\t' => "\t", '\\"' => '"', '\\\\' => '\\']);
        }

        // Valeur nue : un « # » précédé d'un espace commence un commentaire.
        $hash = preg_match('/\s#/', $raw, $m, PREG_OFFSET_CAPTURE) === 1 ? $m[0][1] : null;

        return trim($hash === null ? $raw : substr($raw, 0, $hash));
    }

    /** Position du guillemet fermant (en sautant \" entre guillemets doubles). */
    private function closingQuote(string $raw, string $quote): ?int
    {
        $length = strlen($raw);
        for ($i = 1; $i < $length; $i++) {
            if ($quote === '"' && $raw[$i] === '\\') {
                $i++;
                continue;
            }
            if ($raw[$i] === $quote) {
                return $i;
            }
        }

        return null;
    }
}
