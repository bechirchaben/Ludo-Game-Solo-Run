<?php

declare(strict_types=1);

namespace Ludo\Admin;

use Nyx\Http\HttpException;
use Nyx\Http\JsonResponse;
use Nyx\Http\Request;
use Nyx\Http\Response;
use Nyx\Support\ClockInterface;
use Nyx\Validation\Rule\InRule;
use Nyx\Validation\ValidationException;
use Nyx\Validation\Validator;

/**
 * Routes d'administration (S2-12), opérations 27 à 30 du contrat : signalements, masquage,
 * statistiques agrégées. Appelées par n8n avec la clé dédiée `X-Admin-Key` (ApiKeyMiddleware).
 *
 * @phpstan-import-type ReportedMessage from ModerationRepositoryInterface
 */
final class AdminController
{
    private const NO_STORE = ['Cache-Control' => 'no-store'];

    private const MAX_DAYS = 31;

    public function __construct(
        private readonly Validator $validator,
        private readonly ModerationRepositoryInterface $moderation,
        private readonly ClockInterface $clock,
    ) {
    }

    /** GET /api/admin/reports → 200 ReportedMessagePage. */
    public function reports(Request $request): Response
    {
        $query = $this->validator->validate($request->queryParams(), [
            'status' => ['string', new InRule(['pending', 'hidden', 'all'])],
            'page' => ['integer_between:1,100000'],
            'pageSize' => ['integer_between:1,50'],
        ]);
        $status = match ($query['status'] ?? null) {
            'hidden' => 'hidden',
            'all' => 'all',
            default => 'pending',
        };
        $page = is_numeric($query['page'] ?? null) ? (int) $query['page'] : 1;
        $pageSize = is_numeric($query['pageSize'] ?? null) ? (int) $query['pageSize'] : 20;
        $reports = $this->moderation->reports($status, $page, $pageSize);

        return JsonResponse::fromData([
            'data' => $reports['data'],
            'pagination' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'totalItems' => $reports['totalItems'],
                'totalPages' => intdiv($reports['totalItems'] + $pageSize - 1, $pageSize),
            ],
        ], 200, self::NO_STORE);
    }

    /** POST /api/admin/messages/{messageId}/hide → 200 ReportedMessage, même si déjà masqué. */
    public function hide(Request $request): Response
    {
        $messageId = self::messageId($request);
        $data = $this->validator->validate($request->body(), ['by' => ['required', 'string', new InRule(['auto', 'moderator'])]]);
        $this->moderation->hide($messageId, $data['by'] === 'auto' ? 'auto' : 'moderator', $this->clock->now());

        return $this->message($messageId);
    }

    /** POST /api/admin/messages/{messageId}/restore → 200 ReportedMessage, même si déjà visible. */
    public function restore(Request $request): Response
    {
        $messageId = self::messageId($request);
        $this->moderation->restore($messageId);

        return $this->message($messageId);
    }

    /** GET /api/admin/stats?from=&to= → 200 AdminStats ; jours UTC, les deux bornes comprises. */
    public function stats(Request $request): Response
    {
        $query = $this->validator->validate($request->queryParams(), ['from' => ['required', 'string'], 'to' => ['required', 'string']]);
        $from = self::day($query['from'] ?? null);
        $to = self::day($query['to'] ?? null);
        $errors = array_filter([
            'from' => $from === null ? 'Indiquez une date au format AAAA-MM-JJ.' : null,
            'to' => match (true) {
                $to === null => 'Indiquez une date au format AAAA-MM-JJ.',
                $from !== null && $to < $from => 'La fin doit suivre le début.',
                $from !== null && $to >= $from->modify('+' . self::MAX_DAYS . ' days') => 'La période est de ' . self::MAX_DAYS . ' jours au plus.',
                default => null,
            },
        ]);
        if ($errors !== [] || $from === null || $to === null) {
            throw new ValidationException(array_map(static fn (): array => ['date'], $errors), array_map(static fn (string $message): array => [$message], $errors));
        }

        return JsonResponse::fromData(
            ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')] + $this->moderation->stats($from, $to->modify('+1 day')),
            200,
            self::NO_STORE,
        );
    }

    private function message(int $messageId): Response
    {
        return JsonResponse::fromData(
            $this->moderation->report($messageId) ?? throw HttpException::notFound('MESSAGE_NOT_FOUND', 'Aucun message signalé ne correspond.'),
            200,
            self::NO_STORE,
        );
    }

    private static function messageId(Request $request): int
    {
        $id = $request->attribute('messageId');

        return is_int($id) ? $id : throw new \LogicException('La route doit déclarer {messageId:int}.');
    }

    /** Minuit UTC du jour demandé ; null pour une date mal écrite ou qui n'existe pas (30 février). */
    private static function day(mixed $value): ?\DateTimeImmutable
    {
        $day = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC')) : false;

        return $day !== false && $day->format('Y-m-d') === $value ? $day : null;
    }
}
