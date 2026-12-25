<?php

declare(strict_types=1);

namespace Nyx\Config;

/**
 * Configuration de l'application, en lecture seule et **typée** : `int('AUTH_TOKEN_TTL')`
 * renvoie un entier ou échoue tout de suite, au lieu d'une chaîne qui casserait plus loin.
 *
 * Singleton : il en existe une seule instance par requête. Elle n'est pas obtenue par un
 * `getInstance()` statique (état global, impossible à remplacer dans un test) : le point
 * d'entrée la crée, puis le conteneur d'injection (S1-04) la partage avec `singleton()`.
 * Un test construit simplement la sienne avec `fromEnvironment([...])`.
 *
 * @pattern Singleton (géré par le conteneur, pas par un état statique)
 */
final class Config
{
    private const TRUE_VALUES = ['1', 'true', 'yes', 'on'];
    private const FALSE_VALUES = ['0', 'false', 'no', 'off', ''];

    /** @param array<string, string> $values */
    private function __construct(private readonly array $values)
    {
    }

    /**
     * @param array<array-key, mixed> $env  En pratique : `getenv() + $dotEnv->load(...)`.
     *                                     Avec `+`, la première source gagne : les variables
     *                                     réelles du processus (Docker) priment sur le fichier.
     */
    public static function fromEnvironment(array $env): self
    {
        $values = [];
        foreach ($env as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $values[$key] = (string) $value;
            }
        }

        return new self($values);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    /** @throws ConfigException si la clé manque et qu'aucune valeur par défaut n'est donnée */
    public function string(string $key, ?string $default = null): string
    {
        if (!$this->has($key)) {
            return $default ?? throw new ConfigException(sprintf('Variable de configuration manquante : %s', $key));
        }

        return $this->values[$key];
    }

    /** @throws ConfigException */
    public function int(string $key, ?int $default = null): int
    {
        if (!$this->has($key)) {
            return $default ?? throw new ConfigException(sprintf('Variable de configuration manquante : %s', $key));
        }

        $raw = trim($this->values[$key]);
        if (preg_match('/^-?\d+$/', $raw) !== 1) {
            throw new ConfigException(sprintf('%s doit être un entier, « %s » reçu.', $key, $raw));
        }

        return (int) $raw;
    }

    /** @throws ConfigException */
    public function bool(string $key, ?bool $default = null): bool
    {
        if (!$this->has($key)) {
            return $default ?? throw new ConfigException(sprintf('Variable de configuration manquante : %s', $key));
        }

        $raw = strtolower(trim($this->values[$key]));

        return match (true) {
            in_array($raw, self::TRUE_VALUES, true) => true,
            in_array($raw, self::FALSE_VALUES, true) => false,
            default => throw new ConfigException(sprintf('%s doit être un booléen (1/0, true/false…), « %s » reçu.', $key, $raw)),
        };
    }
}
