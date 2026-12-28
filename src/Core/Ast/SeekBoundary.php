<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Ast: SeekBoundary ────────────────────────────────────────────────
// Where a seek resumes: one integer key for each sort.
// ─────────────────────────────────────────────────────────────────────

/**
 * Typed integer keys in effective sort order.
 *
 * Preconditions: a non-empty list of integer keys.
 * Thread-safety: immutable.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
 *
 * // the sort keys of the last order shown: its date as a number, then its id
 * $boundary = new SeekBoundary([1767225600, 42]);
 *
 * assert($boundary->keys === [1767225600, 42]);
 * ```
 *
 * References: ADR-008.
 *
 * @experimental
 */
final readonly class SeekBoundary
{
    /** @var non-empty-list<int> */
    public array $keys;

    /** @param list<int> $keys */
    public function __construct(array $keys)
    {
        // The keys come from a cursor the application decoded: the types are
        // checked here, not trusted from the docblock.
        if ($keys === [] || !array_is_list($keys) || array_any($keys, static fn(mixed $key): bool => !is_int($key))) {
            throw UnsupportedQueryException::invalidSeekBoundary();
        }

        $this->keys = $keys;
    }
}
