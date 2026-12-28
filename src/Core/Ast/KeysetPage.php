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
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\KeysetPage;
 * use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
 * use KaririCode\QueryFilter\Enum\SeekDirection;
 *
 * $page = new KeysetPage(size: 20, boundary: new SeekBoundary([42]));
 *
 * assert($page->direction === SeekDirection::Forward);
 * assert($page->probeSize() === 21);   // one more row tells whether there is a next page
 * ```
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
