<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

// ── Enum: SeekDirection ──────────────────────────────────────────────
// Which way a seek goes from its boundary.
// ─────────────────────────────────────────────────────────────────────

/**
 * Traversal relative to a boundary in the effective sort order: forward
 * follows the sorts, backward reverses every one of them, and SeekResult
 * restores the presentation order. The enum is pure (ARFA 1.3 E-003): no
 * outside contract reads its cases.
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
 * use KaririCode\QueryFilter\Core\Ast\KeysetPage;
 * use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
 * use KaririCode\QueryFilter\Core\Ast\Sort;
 * use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\Limits;
 * use KaririCode\QueryFilter\Enum\Direction;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\SeekDirection;
 * use KaririCode\QueryFilter\Query;
 *
 * $id = new Field('id', FieldType::Integer, sortable: true);
 * $previous = new KeysetPage(20, new SeekBoundary([42]), SeekDirection::Backward);
 *
 * $seek = (new SeekQuery())->build(new Query(sorts: [new Sort($id)]), $previous, 'id', new Limits());
 *
 * assert($seek->sorts[0]->direction === Direction::Desc);   // walks back from id 42
 * ```
 *
 * References: ADR-008; SPEC-001 §4.1.
 *
 * @experimental
 */
enum SeekDirection
{
    case Forward;
    case Backward;
}
