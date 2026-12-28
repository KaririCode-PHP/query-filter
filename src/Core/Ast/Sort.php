<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\InvalidSortException;

// ── Ast: Sort ────────────────────────────────────────────────────────
// One sortable field and its direction.
// ─────────────────────────────────────────────────────────────────────

/**
 * A key of the order of the results; a query holds them in priority
 * order. Absent and null values sort as each store does: first or last
 * depends on the store and the direction (SPEC-001 §6).
 *
 * Preconditions: a sortable field.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Sort;
 * use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Enum\Direction;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Query;
 *
 * $id = new Field('id', FieldType::Integer, sortable: true);
 * $newest = new Sort($id, Direction::Desc);
 *
 * $found = (new ArrayFilter())->apply(new Query(sorts: [$newest]), [['id' => 7], ['id' => 9]]);
 *
 * assert(array_column($found, 'id') === [9, 7]);
 * ```
 *
 * References: JSON:API 1.1, "Sorting"; SPEC-001 §4.
 *
 * @api
 */
final readonly class Sort
{
    /**
     * @throws InvalidQueryException 4308 for a field that is not sortable
     */
    public function __construct(
        public Field $field,
        public Direction $direction = Direction::Asc,
    ) {
        if (!$field->sortable) {
            throw InvalidSortException::notSortable($field->name);
        }
    }
}
