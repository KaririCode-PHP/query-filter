<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Pagination: SeekResult ───────────────────────────────────────────
// The rows of a seek in presentation order, and whether more follow.
// ─────────────────────────────────────────────────────────────────────

/**
 * A seek slice in presentation order and its continuation indicator.
 *
 * Preconditions: rows are in effective traversal order.
 * Thread-safety: immutable container.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\KeysetPage;
 * use KaririCode\QueryFilter\Core\Pagination\SeekResult;
 *
 * // a page of 2 asked for 3 rows, and the store returned all 3
 * $result = new SeekResult(new KeysetPage(2), [['id' => 3], ['id' => 4], ['id' => 5]]);
 *
 * assert(array_column($result->rows, 'id') === [3, 4]);
 * assert($result->hasMore);
 * ```
 *
 * References: ADR-008.
 *
 * @experimental
 */
final readonly class SeekResult
{
    /** @var list<array<array-key, mixed>> */
    public array $rows;

    public bool $hasMore;

    /** @param list<array<array-key, mixed>> $rows */
    public function __construct(KeysetPage $page, array $rows)
    {
        if (!array_is_list($rows) || count($rows) > $page->probeSize()) {
            throw UnsupportedQueryException::invalidSeekRows();
        }

        $this->hasMore = count($rows) > $page->size;
        $slice = array_slice($rows, 0, $page->size);
        $this->rows = $page->direction === SeekDirection::Backward ? array_reverse($slice) : $slice;
    }
}
