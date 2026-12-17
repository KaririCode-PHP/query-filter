<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Exception\InvalidQueryException;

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
 *     new Group(Logical::Or, [new Condition($status, Operator::Eq, 'paid'), new Condition($status, Operator::Eq, 'refunded')]);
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
     * @throws InvalidQueryException 4300 for no child, or a child that is not a node
     */
    public function __construct(
        public Logical $logical,
        array $children,
    ) {
        if ($children === [] || !array_is_list($children) || array_filter($children, static fn(mixed $child): bool => !$child instanceof Node) !== []) {
            throw InvalidQueryException::invalidInput('filter', "must give \"{$logical->value}\" a list of one or more conditions");
        }

        $this->children = $children;
    }
}
