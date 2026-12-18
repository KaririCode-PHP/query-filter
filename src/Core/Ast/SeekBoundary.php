<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

/**
 * Typed integer keys in effective sort order.
 *
 * Preconditions: a non-empty list of integer keys.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: new SeekBoundary([42]);
 *
 * References: ADR-008.
 *
 * @api
 */
final readonly class SeekBoundary
{
    /** @var non-empty-list<int> */
    public array $keys;

    /** @param list<int> $keys */
    public function __construct(array $keys)
    {
        if ($keys === [] || !array_is_list($keys)) {
            throw UnsupportedQueryException::invalidSeekBoundary();
        }

        foreach ($keys as $key) {
            if (!is_int($key)) {
                throw UnsupportedQueryException::invalidSeekBoundary();
            }
        }

        $this->keys = $keys;
    }
}
