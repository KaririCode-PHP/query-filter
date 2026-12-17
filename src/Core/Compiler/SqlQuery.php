<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

// ── Compiler: SqlQuery ───────────────────────────────────────────────
// A query compiled to SQL fragments and their parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * What SqlCompiler::compile() writes: the predicate for a WHERE clause
 * (empty without a filter) with named placeholders (`:qf1`, `:qf2`, …),
 * their values and kariricode/database parameter types, the ORDER BY list
 * (empty without a sort), and the limit and offset of the page. The SQL
 * holds no value: only placeholders, the policy's quoted columns and
 * keywords.
 *
 * Preconditions: none; SqlCompiler builds it.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $sql = 'SELECT * FROM orders' . ($q->where === '' ? '' : ' WHERE ' . $q->where)
 *         . ($q->orderBy === '' ? '' : ' ORDER BY ' . $q->orderBy) . " LIMIT {$q->limit} OFFSET {$q->offset}";
 *     $connection->executeQuery($sql, $q->parameters, $q->types);
 *
 * References: ADR-004; SPEC-001 §5.1.
 *
 * @api
 */
final readonly class SqlQuery
{
    /**
     * @param array<string, string|int|float|bool> $parameters by placeholder name, without the colon
     * @param array<string, int>                   $types      kariricode/database ParameterType values, by the same names
     */
    public function __construct(
        public string $where,
        public array $parameters,
        public array $types,
        public string $orderBy,
        public int $limit,
        public int $offset,
    ) {}
}
