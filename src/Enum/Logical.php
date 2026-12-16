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
 *     new Group(Logical::Or, [$paid, $refunded]);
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
