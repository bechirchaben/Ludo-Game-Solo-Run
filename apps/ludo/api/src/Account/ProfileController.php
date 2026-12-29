<?php

declare(strict_types=1);

namespace Ludo\Account;

use Nyx\Database\UniqueViolationException;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\AuthMiddleware;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\ValidationException;
use Nyx\Validation\Validator;

/**
 * Profil (S2-03, US-03) : opérations 4, 5 et 12 du contrat d'API.
 *
 * - GET /api/me : le profil du joueur connecté, avec son e-mail et ses statistiques ;
 * - PATCH /api/me : modifier le pseudonyme et/ou l'avatar (droit de rectification, art. 16) ;
 * - GET /api/avatars : la liste des avatars proposés, publique et mise en cache un jour.
 *
 * Le profil contient l'e-mail : il n'est renvoyé qu'à son propriétaire, et jamais mis en
 * cache (`Cache-Control: no-store`).
 */
final class ProfileController
{
    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly Validator $validator,
        private readonly AccountRepositoryInterface $accounts,
    ) {
    }

    /** GET /api/me → 200 Me. */
    public function show(Request $request): Response
    {
        return JsonResponse::fromData($this->accounts->profile(self::userId($request)), 200, self::NO_STORE);
    }

    /**
     * PATCH /api/me → 200 Me.
     *
     * Ordre des contrôles, comme à l'inscription : format (422, tous les champs d'un coup),
     * puis unicité du pseudonyme (409), puis écriture. Un refus n'écrit rien : l'avatar envoyé
     * avec un pseudonyme déjà pris ne change pas non plus.
     */
    public function update(Request $request): Response
    {
        $userId = self::userId($request);
        $body = $request->body();
        if (is_string($body['nickname'] ?? null)) {
            $body['nickname'] = trim($body['nickname']);
        }

        $avatarIds = array_map(static fn (array $avatar): string => (string) $avatar['id'], $this->accounts->avatars());
        $data = $this->validator->validate($body, [
            'nickname' => AccountRules::NICKNAME,
            // Un entier d'abord (message clair pour « loup » ou 1.5), puis un avatar qui existe.
            'avatarId' => ['integer_between:1,32767', new InRule($avatarIds)],
        ]);
        if ($data === []) {
            // Le contrat exige au moins un champ (minProperties: 1) : un PATCH vide est une erreur.
            $message = 'Indiquez au moins un champ à modifier : pseudonyme ou avatar.';
            throw new ValidationException(['nickname' => ['required'], 'avatarId' => ['required']], ['nickname' => [$message], 'avatarId' => [$message]]);
        }

        $nickname = isset($data['nickname']) && is_string($data['nickname']) ? $data['nickname'] : null;
        $avatarId = isset($data['avatarId']) && is_numeric($data['avatarId']) ? (int) $data['avatarId'] : null;
        if ($nickname !== null && $this->accounts->nicknameTakenByOther($nickname, $userId)) {
            throw self::nicknameTaken();
        }

        try {
            // Une seule instruction UPDATE : atomique sans transaction explicite.
            $this->accounts->updateProfile($userId, $nickname, $avatarId);
        } catch (UniqueViolationException) {
            // Deux joueurs prennent le même pseudonyme au même instant : la base tranche.
            throw self::nicknameTaken();
        }

        return JsonResponse::fromData($this->accounts->profile($userId), 200, self::NO_STORE);
    }

    /** GET /api/avatars → 200 {data: Avatar[]} ; publique, car le formulaire d'inscription peut en avoir besoin. */
    public function avatars(): Response
    {
        return JsonResponse::fromData(['data' => $this->accounts->avatars()], 200, ['Cache-Control' => 'public, max-age=86400']);
    }

    private static function userId(Request $request): int
    {
        $identity = $request->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);
        if (!$identity instanceof AuthenticatedUser) {
            throw new \LogicException('Les routes du profil doivent passer par AuthMiddleware.');
        }

        return $identity->userId;
    }

    private static function nicknameTaken(): HttpException
    {
        return HttpException::conflict('VALUE_TAKEN', 'Certaines valeurs sont déjà utilisées.', [
            'fields' => ['nickname' => ['taken']],
            'messages' => ['nickname' => [AccountRules::NICKNAME_TAKEN]],
        ]);
    }
}
