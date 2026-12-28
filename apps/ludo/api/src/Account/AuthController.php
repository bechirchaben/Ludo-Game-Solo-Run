<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Database\Connection;
use Nyx\Database\UniqueViolationException;
use Nyx\Event\EventDispatcherInterface;
use Nyx\Http\EmptyResponse;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Rule\PatternRule;
use Nyx\Validation\Validator;

/**
 * Comptes (S2-02) : inscription, connexion, déconnexion — opérations 1 à 3 du contrat d'API.
 *
 * Ordre des contrôles, du moins coûteux au plus coûteux :
 * 1. débit (middleware de la route, 10 essais par minute et par IP) ;
 * 2. format des champs après normalisation → 422 VALIDATION_FAILED, tous les champs d'un coup ;
 * 3. unicité (base) → 409 VALUE_TAKEN, les deux champs d'un coup ;
 * 4. écriture dans une transaction, puis l'événement « nouveau joueur » après le COMMIT.
 *
 * La réponse `Session` est la **seule** à contenir un jeton en clair, une seule fois, pour son
 * propriétaire ; elle n'est jamais mise en cache (`Cache-Control: no-store`).
 */
final class AuthController
{
    /** Message unique des échecs de connexion : il ne dit pas quel champ est faux. */
    private const INVALID_CREDENTIALS = 'E-mail ou mot de passe incorrect.';

    /** Messages des valeurs déjà prises, affichés sous le champ (US-01). */
    private const TAKEN_MESSAGES = [
        'email' => 'Un compte utilise déjà cette adresse e-mail.',
        'nickname' => 'Ce pseudonyme est déjà pris.',
    ];

    /** Hash de comparaison pour un e-mail inconnu, calculé une fois (voir login()). */
    private ?string $decoyHash = null;

    public function __construct(
        private readonly Validator $validator,
        private readonly AccountRepositoryInterface $accounts,
        private readonly SessionTokensInterface $tokens,
        private readonly Connection $db,
        private readonly EventDispatcherInterface $events,
        private readonly ClockInterface $clock,
    ) {
    }

    /** POST /api/auth/register → 201 Session. */
    public function register(Request $request): Response
    {
        $data = $this->validator->validate(self::normalize($request->body()), [
            'email' => ['required', 'string', 'max_length:254', 'email'],
            // « supprime-… » est réservé aux comptes anonymisés (registre RGPD § 5).
            'nickname' => ['required', 'string', 'min_length:3', 'max_length:20', new PatternRule('/^(?!supprime-)[A-Za-z0-9_-]+$/')],
            'password' => ['required', 'string', 'min_length:12', 'max_length:64', new MaxBytesRule(72)],
        ]);
        $email = self::text($data, 'email');
        $nickname = self::text($data, 'nickname');

        $taken = $this->accounts->takenFields($email, $nickname);
        if ($taken !== []) {
            throw self::valueTaken($taken);
        }

        $hash = password_hash(self::text($data, 'password'), PASSWORD_DEFAULT);
        $now = $this->clock->now();
        try {
            [$userId, $issued] = $this->db->transaction(function () use ($email, $nickname, $hash, $now): array {
                $userId = $this->accounts->create($email, $nickname, $hash, $now);
                $issued = $this->tokens->issue($userId);
                // Après le COMMIT seulement : n8n ne doit jamais annoncer un compte annulé.
                $this->db->afterCommit(fn (): object => $this->events->dispatch(new UserRegistered($userId, $nickname, $now)));

                return [$userId, $issued];
            });
        } catch (UniqueViolationException $error) {
            // Deux inscriptions simultanées : la contrainte de la base tranche (dernier filet).
            throw self::valueTaken([str_contains($error->getMessage(), 'users_nickname_key') ? 'nickname' : 'email']);
        }

        return $this->session($userId, $issued, 201);
    }

    /** POST /api/auth/login → 200 Session, ou 401 INVALID_CREDENTIALS. */
    public function login(Request $request): Response
    {
        $data = $this->validator->validate(self::normalize($request->body()), [
            'email' => ['required', 'string', 'max_length:254', 'email'],
            'password' => ['required', 'string', 'max_length:64'],
        ]);
        $password = self::text($data, 'password');

        $account = $this->accounts->findCredentials(self::text($data, 'email'));
        // E-mail inconnu : on vérifie quand même un hash, pour que la réponse prenne le même
        // temps et ne révèle pas quels comptes existent.
        $valid = password_verify($password, $account['passwordHash'] ?? $this->decoyHash());
        if ($account === null || !$valid) {
            throw HttpException::unauthorized('INVALID_CREDENTIALS', self::INVALID_CREDENTIALS);
        }

        $issued = $this->db->transaction(function () use ($account, $password): IssuedToken {
            // Coût de bcrypt relevé par une version de PHP : le hash suit, à la connexion.
            if (password_needs_rehash($account['passwordHash'], PASSWORD_DEFAULT)) {
                $this->accounts->updatePasswordHash($account['id'], password_hash($password, PASSWORD_DEFAULT));
            }

            return $this->tokens->issue($account['id']);
        });

        return $this->session($account['id'], $issued, 200);
    }

    /** POST /api/auth/logout → 204 ; seule la session utilisée est révoquée. */
    public function logout(Request $request): Response
    {
        $identity = $request->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);
        if (!$identity instanceof AuthenticatedUser) {
            throw new \LogicException('POST /api/auth/logout doit passer par AuthMiddleware.');
        }
        $this->tokens->revoke($identity->tokenId);

        return EmptyResponse::noContent();
    }

    private function session(int $userId, IssuedToken $issued, int $status): Response
    {
        return JsonResponse::fromData([
            'token' => $issued->token,
            'expiresAt' => $issued->expiresAt->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'user' => $this->accounts->profile($userId),
        ], $status, ['Cache-Control' => 'no-store']);
    }

    private function decoyHash(): string
    {
        return $this->decoyHash ??= password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    }

    /**
     * Normalisation avant validation (registre RGPD § 5) : e-mail sans espaces autour et en
     * minuscules, pseudonyme sans espaces autour. Le mot de passe n'est jamais modifié.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private static function normalize(array $body): array
    {
        if (is_string($body['email'] ?? null)) {
            $body['email'] = mb_strtolower(trim($body['email']), 'UTF-8');
        }
        if (is_string($body['nickname'] ?? null)) {
            $body['nickname'] = trim($body['nickname']);
        }

        return $body;
    }

    /** @param array<string, mixed> $data champs déjà validés comme textes */
    private static function text(array $data, string $field): string
    {
        return is_string($data[$field] ?? null) ? $data[$field] : throw new \LogicException(sprintf('Champ %s non validé.', $field));
    }

    /** @param list<string> $fields */
    private static function valueTaken(array $fields): HttpException
    {
        $details = ['fields' => [], 'messages' => []];
        foreach ($fields as $field) {
            $details['fields'][$field] = ['taken'];
            $details['messages'][$field] = [self::TAKEN_MESSAGES[$field] ?? 'Valeur déjà utilisée.'];
        }

        return HttpException::conflict('VALUE_TAKEN', 'Certaines valeurs sont déjà utilisées.', $details);
    }
}
