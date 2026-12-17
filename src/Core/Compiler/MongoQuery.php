<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

// ── Compiler: MongoQuery ─────────────────────────────────────────────
// A query compiled to a MongoDB filter, sort, skip and limit.
// ─────────────────────────────────────────────────────────────────────

/**
 * What MongoCompiler writes: the filter document (`[]` matches every
 * document), the sort (path => 1 or -1, in priority order), and the skip
 * and limit of the page, ready for kariricode/nosql's
 * `MongoDocumentClient::find()` and `FindOptions`.
 *
 * Preconditions: none; MongoCompiler builds it.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $mongo->find('orders', $q->filter, new FindOptions(sort: $q->sort, skip: $q->skip, limit: $q->limit));
 *
 * References: ADR-003; SPEC-001 §5.2.
 *
 * @api
 */
final readonly class MongoQuery
{
    /**
     * @param array<string, mixed> $filter
     * @param array<string, int>   $sort
     */
    public function __construct(
        public array $filter,
        public array $sort,
        public int $skip,
        public int $limit,
    ) {}
}
