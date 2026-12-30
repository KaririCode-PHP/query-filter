<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

// ── Enum: Logical ────────────────────────────────────────────────────
// How the conditions of a group join.
// ─────────────────────────────────────────────────────────────────────

/**
 * `and` matches when every member of a group matches, `or` when any
 * does. The conditions at the top of a filter join with `and`. The enum
 * is backed (ARFA 1.3 E-003): the query names a group by its value
 * (`filter[or][0][status][eq]=paid`), and MongoDB's `$and` and `$or` are
 * the values behind a dollar sign.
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
 * use KaririCode\QueryFilter\Core\Ast\Group;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Logical;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text)]);
 * $query = (new QueryParser($policy))->parse([
 *     'filter' => ['or' => [['status' => 'paid'], ['status' => 'refunded']]],
 * ]);
 *
 * $group = $query->filter;
 *
 * assert($group instanceof Group && $group->logical === Logical::Or);
 * ```
 *
 * References: SPEC-001 §3.
 *
 * @api
 */
enum Logical: string
{
    case And = 'and';
    case Or = 'or';
}
