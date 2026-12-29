<?php

declare(strict_types=1);

namespace Ludo\Lobby;

use Ludo\Account\AuthenticatedUser;
use Nyx\Database\Connection;
use Nyx\Database\LockTimeoutException;
use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Middleware\AuthMiddleware;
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
 * délai d'attente de 2 s, puis 503 GAME_BUSY.
 *
 * @phpstan-import-type Room from GameRoomRepositoryInterface
 * @phpstan-import-type Member from GameRoomRepositoryInterface
 */
final class LobbyController
{
    /** Présence : joueurs vus dans les 2 dernières minutes (contrat, schéma Lobby). */
    private const ONLINE_WINDOW = '-2 minutes';

    private const ONLINE_LIMIT = 50;

    private const MAX_SEATS = 4;

    /** Essais de tirage d'un code libre ; une collision est déjà très improbable. */
    private const CODE_ATTEMPTS = 5;

    private const LOCK_TIMEOUT_MS = 2000;

    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(
        private readonly Validator $validator,
        private readonly GameRoomRepositoryInterface $rooms,
        private readonly InviteCodeGeneratorInterface $codes,
        private readonly Connection $db,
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
        $userId = self::userId($request);
        $data = $this->validator->validate($request->body(), [
            'visibility' => ['required', 'string', new InRule(['public', 'private'])],
        ]);
        $visibility = $data['visibility'] === 'private' ? 'private' : 'public';
        $now = $this->clock->now();

        $gameId = $this->write(function () use ($userId, $visibility, $now): int {
            $this->rooms->lockPlayer($userId);
            $this->refuseIfAlreadyPlaying($userId);
            $code = $visibility === 'private' ? $this->unusedCode() : null;

            return $this->rooms->create($userId, $visibility, $code, $now);
        });

        return JsonResponse::fromData($this->view($gameId, $userId), 201, self::NO_STORE + ['Location' => '/api/games/' . $gameId . '/state']);
    }

    /**
     * POST /api/games/join → 200 GameView.
     *
     * Ordre des refus : partie introuvable (404, sans dire si elle a existé), déjà membre
     * (200, idempotence), partie lancée (409), joueur déjà ailleurs (409), salle pleine (409).
     */
    public function join(Request $request): Response
    {
        $userId = self::userId($request);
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

        $gameId = $this->write(function () use ($userId, $byCode, $byId, $now): int {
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

        return JsonResponse::fromData($this->view($gameId, $userId), 200, self::NO_STORE);
    }

    /**
     * Transaction d'écriture avec délai d'attente des verrous (concurrence.md § 2.4).
     *
     * @param \Closure(): int $work
     */
    private function write(\Closure $work): int
    {
        try {
            return $this->db->transaction(static fn (): int => $work(), self::LOCK_TIMEOUT_MS);
        } catch (LockTimeoutException) {
            throw HttpException::serviceUnavailable('GAME_BUSY', 'La salle est occupée, réessayez dans un instant.', 1);
        }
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

    /**
     * Vue de la salle d'attente pour le joueur qui la demande (schéma GameView). Avant le
     * lancement, plateau, tour, événements et résultat sont vides ; seul un membre la reçoit,
     * donc le code d'une partie privée peut y figurer.
     *
     * @return array<string, mixed>
     */
    private function view(int $gameId, int $viewerId): array
    {
        $room = $this->rooms->room($gameId) ?? throw new \LogicException('Salle introuvable après écriture.');
        $players = [];
        $mySeat = null;
        foreach ($this->rooms->members($gameId) as $member) {
            if ($member['user']['id'] === $viewerId) {
                $mySeat = $member['seat'];
            }
            $players[] = [
                'seat' => $member['seat'],
                'color' => $member['color'],
                'user' => $member['user'],
                'isHost' => $member['user']['id'] === $room['hostUserId'],
                'isReady' => $member['isReady'],
                'status' => $member['status'],
                'cardCount' => 0,
                'isCursed' => false,
                'skipNextTurn' => false,
                'autoTurns' => 0,
            ];
        }

        return [
            'gameId' => $room['id'],
            'version' => $room['version'],
            'status' => $room['status'],
            'visibility' => $room['visibility'],
            'code' => $room['code'],
            'hostUserId' => $room['hostUserId'],
            'serverTime' => $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'turnDeadline' => null,
            'players' => $players,
            'me' => ['seat' => $mySeat ?? throw new \LogicException('Le demandeur n\'est pas dans la salle.'), 'hand' => [], 'lastStolenCard' => null],
            'board' => null,
            'turn' => null,
            'recentEvents' => [],
            'result' => null,
        ];
    }

    private static function userId(Request $request): int
    {
        $identity = $request->attribute(AuthMiddleware::IDENTITY_ATTRIBUTE);
        if (!$identity instanceof AuthenticatedUser) {
            throw new \LogicException('Les routes du salon doivent passer par AuthMiddleware.');
        }

        return $identity->userId;
    }
}
