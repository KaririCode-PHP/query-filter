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
 *     $node instanceof Group ? $node->children : [$node];
 *
 * References: ADR-003; SPEC-001 §3.
 *
 * @api
 */
interface Node {}
