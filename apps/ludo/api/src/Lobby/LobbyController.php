<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Ludo\Account\AuthenticatedUser;
use Ludo\Game\GameViewBuilder;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\ValidationException;
use Nyx\Validation\Validator;

/**
 * Salon (S2-04, US-04 à US-06) : opérations listOpenGames, createGame et joinGame du contrat.
 *
 * - GET /api/games : parties publiques ouvertes et joueurs en ligne ; interrogé toutes les
 *   3 s, il répond 304 tant que rien ne change (ETagMiddleware de la route).
 * - POST /api/games : créer une salle publique ou privée (transition P1).
 * - POST /api/games/join : rejoindre depuis le salon (identifiant) ou par code (transition P2).
 *
 * Les écritures suivent concurrence.md : une transaction, le verrou du joueur puis celui de la
 * partie (C5 : deux joueurs pour la dernière place ; C6 : un joueur dans deux salles), un
 * délai d'attente de 2 s, puis 503 GAME_BUSY (RoomTransaction).
 */
final class LobbyController
{
    /** Présence : joueurs vus dans les 2 dernières minutes (contrat, schéma Lobby). */
    private const ONLINE_WINDOW = '-2 minutes';

    private const ONLINE_LIMIT = 50;

    private const MAX_SEATS = 4;

    /** Essais de tirage d'un code libre ; une collision est déjà très improbable. */
    private const CODE_ATTEMPTS = 5;

    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly Validator $validator,
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly InviteCodeGeneratorInterface $codes,
        private readonly GameViewBuilder $views,
        private readonly RoomTransaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** GET /api/games → 200 Lobby (ou 304 par ETagMiddleware). */
    public function index(Request $request): Response
    {
        $query = $this->validator->validate($request->queryParams(), [
            'page' => ['integer_between:1,100000'],
            'pageSize' => ['integer_between:1,50'],
        ]);
        $page = is_numeric($query['page'] ?? null) ? (int) $query['page'] : 1;
        $pageSize = is_numeric($query['pageSize'] ?? null) ? (int) $query['pageSize'] : 20;

        $games = $this->rooms->openPublicGames($page, $pageSize);
        $online = $this->rooms->onlinePlayers($this->clock->now()->modify(self::ONLINE_WINDOW), self::ONLINE_LIMIT);

        // Pas d'heure du serveur dans le corps : l'empreinte ne change que si le salon change.
        return JsonResponse::fromData([
            'data' => $games['data'],
            'pagination' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'totalItems' => $games['totalItems'],
                'totalPages' => intdiv($games['totalItems'] + $pageSize - 1, $pageSize),
            ],
            'online' => $online,
        ], 200, ['Cache-Control' => 'private, no-cache']);
    }

    /** POST /api/games → 201 GameView, Location vers l'état de la salle. */
    public function create(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $data = $this->validator->validate($request->body(), [
            'visibility' => ['required', 'string', new InRule(['public', 'private'])],
        ]);
        $visibility = $data['visibility'] === 'private' ? 'private' : 'public';
        $now = $this->clock->now();

        $gameId = $this->transaction->run(function () use ($userId, $visibility, $now): int {
            $this->rooms->lockPlayer($userId);
            $this->refuseIfAlreadyPlaying($userId);
            $code = $visibility === 'private' ? $this->unusedCode() : null;

            return $this->rooms->create($userId, $visibility, $code, $now);
        });

        return JsonResponse::fromData($this->views->build($gameId, $userId), 201, self::NO_STORE + ['Location' => '/api/games/' . $gameId . '/state']);
    }

    /**
     * POST /api/games/join → 200 GameView.
     *
     * Ordre des refus : partie introuvable (404, sans dire si elle a existé), déjà membre
     * (200, idempotence), partie lancée (409), joueur déjà ailleurs (409), salle pleine (409).
     */
    public function join(Request $request): Response
    {
        $userId = AuthenticatedUser::of($request)->userId;
        $body = $request->body();
        if (is_string($body['code'] ?? null)) {
            // Le code se recopie depuis un message : espaces et minuscules sont tolérés.
            $body['code'] = strtoupper((string) preg_replace('/\s+/', '', $body['code']));
        }
        $data = $this->validator->validate($body, [
            // 2⁵³ − 1 : le plus grand entier que le client JavaScript représente sans perte.
            'gameId' => ['integer_between:1,9007199254740991'],
            'code' => ['string', 'pattern:/^[A-HJ-NP-Z2-9]{6}$/'],
        ]);
        if (isset($data['gameId']) === isset($data['code'])) {
            $message = 'Indiquez soit la partie choisie dans le salon, soit un code d\'invitation.';
            throw new ValidationException(['gameId' => ['required'], 'code' => ['required']], ['gameId' => [$message], 'code' => [$message]]);
        }
        $byCode = is_string($data['code'] ?? null) ? $data['code'] : null;
        $byId = is_numeric($data['gameId'] ?? null) ? (int) $data['gameId'] : null;
        $now = $this->clock->now();

        $gameId = $this->transaction->run(function () use ($userId, $byCode, $byId, $now): int {
            $this->rooms->lockPlayer($userId);
            $game = $byCode !== null ? $this->rooms->lockByCode($byCode) : $this->rooms->lockById((int) $byId);
            $member = $game !== null && $this->rooms->isActiveMember($game['id'], $userId);
            // Une partie privée ne se rejoint que par son code : par identifiant, elle « n'existe pas ».
            $hidden = $game !== null && $byCode === null && $game['visibility'] === 'private' && !$member;
            if ($game === null || $hidden || in_array($game['status'], ['finished', 'cancelled'], true)) {
                throw HttpException::notFound('GAME_NOT_FOUND', 'Aucune partie ouverte ne correspond. Vérifiez le code reçu.');
            }
            if ($member && $game['status'] !== 'in_progress') {
                return $game['id'];
            }
            if ($game['status'] === 'in_progress') {
                throw HttpException::conflict('GAME_ALREADY_STARTED', 'Cette partie a déjà commencé.');
            }
            $this->refuseIfAlreadyPlaying($userId);
            $free = array_values(array_diff(range(1, self::MAX_SEATS), $this->rooms->takenSeats($game['id'])));
            if ($free === []) {
                throw HttpException::conflict('GAME_FULL', 'Cette salle est complète : 4 joueurs au plus.');
            }
            $this->rooms->addPlayer($game['id'], $userId, $free[0], $now);

            return $game['id'];
        });

        return JsonResponse::fromData($this->views->build($gameId, $userId), 200, self::NO_STORE);
    }

    private function refuseIfAlreadyPlaying(int $userId): void
    {
        $current = $this->rooms->unfinishedGameOf($userId);
        if ($current !== null) {
            throw HttpException::conflict('ALREADY_IN_GAME', 'Vous êtes déjà dans une partie.', ['gameId' => $current]);
        }
    }

    /** Code qu'aucune partie n'utilise, même terminée (contrainte UNIQUE de `games.code`). */
    private function unusedCode(): string
    {
        for ($attempt = 0; $attempt < self::CODE_ATTEMPTS; ++$attempt) {
            $code = $this->codes->generate();
            if (!$this->rooms->codeExists($code)) {
                return $code;
            }
        }

        throw new \RuntimeException('Aucun code d\'invitation libre après ' . self::CODE_ATTEMPTS . ' tirages.');
    }
}
