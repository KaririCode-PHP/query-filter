<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Policy;

use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\PolicyException;

// ── Policy: Limits ───────────────────────────────────────────────────
// How much a single query may ask of the store.
// ─────────────────────────────────────────────────────────────────────

/**
 * The bounds a query must stay within, so a client cannot make one
 * request cost what a thousand do: conditions in a filter, nesting of
 * `and` and `or` groups, values in a list, characters in a text, sort
 * fields, and the window of a page (`offset + size`, which Elasticsearch
 * also bounds, at 10 000 by default).
 *
 * Preconditions: every limit at least 1; the default page size at most
 * the largest; the largest page size at most the window.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Core\Policy\Limits;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy(
 *     fields: [new Field('status', FieldType::Text)],
 *     limits: new Limits(defaultPageSize: 10, maxPageSize: 50),
 * );
 *
 * $query = (new QueryParser($policy))->parse([]);
 *
 * assert($query->page->size === 10);
 * ```
 *
 * References: ADR-002; OWASP ASVS 5.0 V2.4.1; SPEC-001 §2.
 *
 * @api
 */
final readonly class Limits
{
    /**
     * @throws PolicyException for a limit below 1, or page sizes that do not fit the window
     */
    public function __construct(
        public int $maxConditions = 20,
        public int $maxDepth = 2,
        public int $maxListSize = 100,
        public int $maxTextLength = 256,
        public int $maxSorts = 3,
        public int $defaultPageSize = 20,
        public int $maxPageSize = 100,
        public int $maxWindow = 10_000,
    ) {
        if (min($maxConditions, $maxDepth, $maxListSize, $maxTextLength, $maxSorts, $defaultPageSize, $maxPageSize, $maxWindow) < 1) {
            throw InvalidPolicyException::limitBelowOne();
        }

        if ($defaultPageSize > $maxPageSize || $maxPageSize > $maxWindow) {
            throw InvalidPolicyException::limitsOutOfOrder();
        }
    }
}
