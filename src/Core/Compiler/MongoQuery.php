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
 * ```php
 * use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('total', FieldType::Number, sortable: true)]);
 * $query = (new QueryParser($policy))->parse(['sort' => '-total', 'page' => ['number' => '2']]);
 *
 * $mongo = (new MongoCompiler())->compile($query);
 *
 * assert($mongo->filter === []);   // matches every document
 * assert($mongo->sort === ['total' => -1]);
 * assert($mongo->skip === 20 && $mongo->limit === 20);
 * ```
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
