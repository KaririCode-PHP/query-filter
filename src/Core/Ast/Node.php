<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

// ── Ast: Node ────────────────────────────────────────────────────────
// A part of a filter: one condition, or a group of them.
// ─────────────────────────────────────────────────────────────────────

/**
 * The tree a filter becomes: Condition is a leaf, Group joins nodes with
 * `and` or `or`. The compilers walk it; nothing else implements it.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Condition;
 * use KaririCode\QueryFilter\Core\Ast\Group;
 * use KaririCode\QueryFilter\Core\Ast\Node;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Logical;
 * use KaririCode\QueryFilter\Enum\Operator;
 *
 * $status = new Field('status', FieldType::Text);
 * $count = static function (Node $node) use (&$count): int {
 *     return $node instanceof Group ? array_sum(array_map($count, $node->children)) : 1;
 * };
 *
 * $filter = new Group(Logical::Or, [
 *     new Condition($status, Operator::Eq, 'paid'),
 *     new Condition($status, Operator::Eq, 'refunded'),
 * ]);
 *
 * assert($count($filter) === 2);
 * ```
 *
 * References: ADR-003; SPEC-001 §3.
 *
 * @api
 */
interface Node {}
