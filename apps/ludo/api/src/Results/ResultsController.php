<?php

declare(strict_types=1);

namespace Ludo\Results;

use Ludo\Account\AuthenticatedUser;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\Validator;

/**
 * Historique du joueur et classement général (S3-06, US-23) : opérations listMyGames et
 * getLeaderboard du contrat, toutes deux paginées.
 */
final class ResultsController
{
    /** `private` : la réponse dépend du joueur connecté ; revalidée à chaque visite. */
    private const HEADERS = ['Cache-Control' => 'private, no-cache'];

    private const PAGES = ['page' => ['integer_between:1,100000'], 'pageSize' => ['integer_between:1,50']];

    public function __construct(
        private readonly Validator $validator,
        private readonly ResultsRepositoryInterface $results,
    ) {
    }

    /** GET /api/me/games → 200 HistoryPage. */
    public function history(Request $request): Response
    {
        [$page, $pageSize] = self::page($this->validator->validate($request->queryParams(), self::PAGES));
        $games = $this->results->history(AuthenticatedUser::of($request)->userId, $page, $pageSize);

        return JsonResponse::fromData(self::paginated($games, $page, $pageSize), 200, self::HEADERS);
    }

    /**
     * GET /api/leaderboard → 200 LeaderboardPage. `me` est la ligne du joueur connecté, sur
     * n'importe quelle page : il se situe sans parcourir le tableau (US-23).
     */
    public function leaderboard(Request $request): Response
    {
        $query = $this->validator->validate($request->queryParams(), self::PAGES + [
            'sort' => ['string', new InRule(['rank', 'gamesPlayed', 'wins', 'winRate'])],
        ]);
        [$page, $pageSize] = self::page($query);
        $sort = match ($query['sort'] ?? null) {
            'gamesPlayed' => 'gamesPlayed',
            'wins' => 'wins',
            'winRate' => 'winRate',
            default => 'rank',
        };
        $entries = $this->results->leaderboard($sort, $page, $pageSize);

        return JsonResponse::fromData(
            self::paginated($entries, $page, $pageSize) + ['me' => $this->results->standing(AuthenticatedUser::of($request)->userId)],
            200,
            self::HEADERS,
        );
    }

    /**
     * @param array<string, mixed> $query
     * @return array{int, int} page et taille de page
     */
    private static function page(array $query): array
    {
        return [
            is_numeric($query['page'] ?? null) ? (int) $query['page'] : 1,
            is_numeric($query['pageSize'] ?? null) ? (int) $query['pageSize'] : 20,
        ];
    }

    /**
     * @param array{data: list<mixed>, totalItems: int} $result
     * @return array{data: list<mixed>, pagination: array{page: int, pageSize: int, totalItems: int, totalPages: int}}
     */
    private static function paginated(array $result, int $page, int $pageSize): array
    {
        return [
            'data' => $result['data'],
            'pagination' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'totalItems' => $result['totalItems'],
                'totalPages' => intdiv($result['totalItems'] + $pageSize - 1, $pageSize),
            ],
        ];
    }
}
