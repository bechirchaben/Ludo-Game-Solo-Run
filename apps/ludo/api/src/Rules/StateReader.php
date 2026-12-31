<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Lecture typée d'un tableau issu de JSON : une clé absente ou d'un autre type est une erreur
 * immédiate, avec le nom de la clé, plutôt qu'une partie qui continue sur un état faux.
 */
final class StateReader
{
    /** @param array<mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function int(string $key): int
    {
        $value = $this->data[$key] ?? null;

        return is_int($value) ? $value : throw self::unexpected($key);
    }

    public function bool(string $key): bool
    {
        $value = $this->data[$key] ?? null;

        return is_bool($value) ? $value : throw self::unexpected($key);
    }

    /** Champ ajouté après les premières parties : absent, il vaut faux. */
    public function flag(string $key): bool
    {
        return array_key_exists($key, $this->data) && $this->bool($key);
    }

    /** Texte ou null ; un champ ajouté après les premières parties est absent, donc null. */
    public function optionalString(string $key): ?string
    {
        return isset($this->data[$key]) ? $this->string($key) : null;
    }

    /** Nombre ou null ; un champ ajouté après les premières parties est absent, donc null. */
    public function optionalInt(string $key): ?int
    {
        return isset($this->data[$key]) ? $this->int($key) : null;
    }

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) ? $value : throw self::unexpected($key);
    }

    /** @return list<string> */
    public function strings(string $key): array
    {
        return array_map(static fn (mixed $value): string => is_string($value) ? $value : throw self::unexpected($key), $this->list($key));
    }

    /** @return list<int> */
    public function ints(string $key): array
    {
        return array_map(static fn (mixed $value): int => is_int($value) ? $value : throw self::unexpected($key), $this->list($key));
    }

    /** Vrai si le champ est présent et n'est pas null. */
    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function child(string $key): self
    {
        return $this->optional($key) ?? throw self::unexpected($key);
    }

    /** Null seulement si la clé est présente et vaut null. */
    public function optional(string $key): ?self
    {
        if (!array_key_exists($key, $this->data)) {
            throw self::unexpected($key);
        }
        $value = $this->data[$key];

        return $value === null ? null : new self(is_array($value) ? $value : throw self::unexpected($key));
    }

    /** @return array<self> */
    public function children(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return array_map(
            static fn (mixed $child): self => new self(is_array($child) ? $child : throw self::unexpected($key)),
            is_array($value) ? $value : throw self::unexpected($key),
        );
    }

    /** @return list<int> clés entières (places), triées : JSONB ne garantit pas leur ordre */
    public function intKeys(): array
    {
        $keys = array_map(intval(...), array_keys($this->data));
        sort($keys);

        return $keys;
    }

    /** @return list<mixed> */
    private function list(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) && array_is_list($value) ? $value : throw self::unexpected($key);
    }

    private static function unexpected(string $key): \UnexpectedValueException
    {
        return new \UnexpectedValueException('État de partie illisible : « ' . $key . ' » absent ou de type inattendu.');
    }
}
