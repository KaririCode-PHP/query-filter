<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

// ── Enum: Direction ──────────────────────────────────────────────────
// The order of a sort.
// ─────────────────────────────────────────────────────────────────────

/**
 * Ascending or descending; in the query a field is ascending, and
 * descending with a leading minus (`sort=-created_at`). The enum is
 * backed (ARFA 1.3 E-003): Elasticsearch reads the value as the order of
 * a sort, and SQL reads it in capitals.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\Direction;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $total = new Field('total', FieldType::Number, sortable: true);
 * $policy = new FilterPolicy([$total]);
 *
 * $query = (new QueryParser($policy))->parse(['sort' => '-total']);
 *
 * assert($query->sorts[0]->direction === Direction::Desc);
 * ```
 *
 * References: JSON:API 1.1, "Sorting"; SPEC-001 §4.
 *
 * @api
 */
enum Direction: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
