<?php

declare(strict_types=1);

namespace Nyx\Database;

/**
 * Une page de résultats, au format de pagination du contrat d'API :
 * `{data, pagination: {page, pageSize, totalItems, totalPages}}`.
 *
 * @template T
 */
final class Page
{
    /** @param list<T> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $page,
        public readonly int $pageSize,
        public readonly int $totalItems,
    ) {
        if ($page < 1 || $pageSize < 1) {
            throw new \InvalidArgumentException('Le numéro et la taille de page commencent à 1.');
        }
        if ($totalItems < 0) {
            throw new \InvalidArgumentException('Le nombre total d\'éléments ne peut pas être négatif.');
        }
    }

    /** Nombre de pages ; 0 quand il n'y a aucun élément (minimum du contrat). */
    public function totalPages(): int
    {
        return intdiv($this->totalItems + $this->pageSize - 1, $this->pageSize);
    }

    /**
     * @param (\Closure(T): mixed)|null $map Transformation de chaque élément (entité → tableau de réponse).
     *
     * @return array{data: list<mixed>, pagination: array{page: int, pageSize: int, totalItems: int, totalPages: int}}
     */
    public function toArray(?\Closure $map = null): array
    {
        return [
            'data' => $map === null ? $this->items : array_map($map, $this->items),
            'pagination' => [
                'page' => $this->page,
                'pageSize' => $this->pageSize,
                'totalItems' => $this->totalItems,
                'totalPages' => $this->totalPages(),
            ],
        ];
    }
}
