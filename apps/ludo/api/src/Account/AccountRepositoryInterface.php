<?php

declare(strict_types=1);

namespace Ludo\Account;

/**
 * Accès aux comptes (table `users`). Les e-mails reçus sont déjà normalisés (minuscules).
 */
interface AccountRepositoryInterface
{
    /**
     * Champs déjà pris par un autre compte, dans l'ordre du formulaire.
     *
     * @return list<'email'|'nickname'>
     */
    public function takenFields(string $email, string $nickname): array;

    /**
     * Crée un compte actif (rôle player, avatar par défaut) et renvoie son identifiant.
     *
     * @throws \Nyx\Database\UniqueViolationException si l'e-mail ou le pseudonyme vient d'être pris
     */
    public function create(string $email, string $nickname, #[\SensitiveParameter] string $passwordHash, \DateTimeImmutable $createdAt): int;

    /**
     * Identifiant et hash du mot de passe d'un compte **actif**, ou null.
     *
     * @return array{id: int, passwordHash: string}|null
     */
    public function findCredentials(string $email): ?array;

    public function updatePasswordHash(int $userId, #[\SensitiveParameter] string $passwordHash): void;

    /**
     * Vue `Me` du contrat (openapi.yaml) : ce que le propriétaire du compte voit de lui-même.
     * Jamais le hash du mot de passe.
     *
     * @return array{id: int, nickname: string, avatar: array{id: int, code: string, label: string}, email: string, role: string, stats: array{gamesPlayed: int, wins: int, winRate: float|int}, createdAt: string, currentGameId: int|null}
     */
    public function profile(int $userId): array;
}
