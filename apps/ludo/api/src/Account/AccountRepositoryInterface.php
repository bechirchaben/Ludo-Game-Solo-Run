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

    /** Le pseudonyme appartient-il à un **autre** compte que $userId (supprimés compris) ? */
    public function nicknameTakenByOther(string $nickname, int $userId): bool;

    /**
     * Modifie le pseudonyme et/ou l'avatar d'un compte actif ; null : la valeur ne change pas.
     *
     * @throws \Nyx\Database\UniqueViolationException si le pseudonyme vient d'être pris
     */
    public function updateProfile(int $userId, ?string $nickname, ?int $avatarId): void;

    /**
     * Avatars proposés (donnée de référence), par identifiant croissant.
     *
     * @return list<array{id: int, code: string, label: string}>
     */
    public function avatars(): array;

    /**
     * Statistiques d'un joueur, calculées par une requête d'agrégation sur ses parties
     * **terminées** (US-03) ; une victoire est une première place.
     *
     * @return array{gamesPlayed: int, wins: int, winRate: float|int}
     */
    public function stats(int $userId): array;

    /**
     * Vue `Me` du contrat (openapi.yaml) : ce que le propriétaire du compte voit de lui-même.
     * Jamais le hash du mot de passe.
     *
     * @return array{id: int, nickname: string, avatar: array{id: int, code: string, label: string}, email: string, role: string, stats: array{gamesPlayed: int, wins: int, winRate: float|int}, createdAt: string, currentGameId: int|null}
     */
    public function profile(int $userId): array;
}
