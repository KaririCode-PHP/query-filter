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
 *     new KeysetPage(20, new SeekBoundary([42]), SeekDirection::Backward);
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
