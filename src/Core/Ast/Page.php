<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Ast: Page ────────────────────────────────────────────────────────
// Which slice of the results a query wants.
// ─────────────────────────────────────────────────────────────────────

/**
 * A page by number (from 1) and size; the offset is where it starts.
 *
 * Preconditions: a number and a size of 1 or more, whose offset fits in
 * an int.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Page;
 *
 * $page = new Page(number: 3, size: 20);
 *
 * assert($page->offset() === 40);
 * ```
 *
 * References: JSON:API 1.1, "Pagination"; SPEC-001 §4.
 *
 * @api
 */
final readonly class Page
{
    /**
     * @throws UnsupportedQueryException 4372 for a number or a size below 1, or an offset past PHP_INT_MAX
     */
    public function __construct(
        public int $number = 1,
        public int $size = 20,
    ) {
        if ($number < 1 || $size < 1 || $number - 1 > intdiv(PHP_INT_MAX, $size)) {
            throw UnsupportedQueryException::pageOutOfRange();
        }
    }

    public function offset(): int
    {
        return ($this->number - 1) * $this->size;
    }
}
