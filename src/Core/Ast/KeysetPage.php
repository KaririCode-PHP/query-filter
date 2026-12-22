<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Ast: KeysetPage ──────────────────────────────────────────────────
// Which slice a seek wants: a size, a boundary and a direction.
// ─────────────────────────────────────────────────────────────────────

/**
 * A requested seek slice; a null boundary starts traversal.
 *
 * Preconditions: positive size with room for one extra row.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: new KeysetPage(20);
 *
 * References: ADR-008.
 *
 * @experimental
 */
final readonly class KeysetPage
{
    public function __construct(
        public int $size = 20,
        public ?SeekBoundary $boundary = null,
        public SeekDirection $direction = SeekDirection::Forward,
    ) {
        if ($size < 1 || $size === PHP_INT_MAX) {
            throw UnsupportedQueryException::invalidSeekSize();
        }
    }

    public function probeSize(): int
    {
        return $this->size + 1;
    }
}
