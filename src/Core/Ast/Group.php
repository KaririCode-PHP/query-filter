<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Ast: Group ───────────────────────────────────────────────────────
// Nodes joined by `and` or `or`.
// ─────────────────────────────────────────────────────────────────────

/**
 * A branch of the filter tree: its children all match (`and`), or any of
 * them does (`or`).
 *
 * Preconditions: a list of at least one node.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Condition;
 * use KaririCode\QueryFilter\Core\Ast\Group;
 * use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Logical;
 * use KaririCode\QueryFilter\Enum\Operator;
 * use KaririCode\QueryFilter\Query;
 *
 * $status = new Field('status', FieldType::Text);
 * $closed = new Group(Logical::Or, [
 *     new Condition($status, Operator::Eq, 'paid'),
 *     new Condition($status, Operator::Eq, 'refunded'),
 * ]);
 *
 * $orders = [['id' => 1, 'status' => 'open'], ['id' => 2, 'status' => 'refunded']];
 * $found = (new ArrayFilter())->apply(new Query(filter: $closed), $orders);
 *
 * assert(array_column($found, 'id') === [2]);
 * ```
 *
 * References: ADR-003; SPEC-001 §3.
 *
 * @api
 */
final readonly class Group implements Node
{
    /** @var list<Node> */
    public array $children;

    /**
     * @param list<Node> $children
     *
     * @throws UnsupportedQueryException 4372 for no child, or a child that is not a node
     */
    public function __construct(
        public Logical $logical,
        array $children,
    ) {
        if ($children === [] || !array_is_list($children) || array_filter($children, static fn(mixed $child): bool => !$child instanceof Node) !== []) {
            throw UnsupportedQueryException::groupWithoutNodes($logical);
        }

        $this->children = $children;
    }
}
