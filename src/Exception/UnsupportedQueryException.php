<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ConfigurationException;
use KaririCode\QueryFilter\Enum\Logical;

// ── Exception: UnsupportedQueryException ─────────────────────────────
// A query object the application built of the wrong form (code 4372).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application built a query object of a form the package does not
 * take: a filter node other than Condition and Group given to a compiler,
 * a group without nodes, sorts that are not a list of Sort, or a page with
 * a number or a size below one. QueryParser never builds these, so the
 * application's code fixes them (E-076).
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code QF_4372
 * (QueryFilterCode::UnsupportedQuery). Its private constructor fixes the
 * code; each named constructor states one rule.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value a client supplied (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 * use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
 * use KaririCode\QueryFilter\Query;
 *
 * try {
 *     new Query(sorts: ['-created_at']);   // sorts are Sort objects, not the text of a request
 * } catch (UnsupportedQueryException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === QueryFilterCode::UnsupportedQuery);
 * ```
 *
 * References: ADR-001; SPEC-001 §3; KaririCode Specification 4.12.0 §8.4;
 * ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class UnsupportedQueryException extends ConfigurationException implements QueryFilterException
{
    /** The group, "and" or "or". */
    public private(set) Logical $group = Logical::And;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::UnsupportedQuery, message: $message);
    }

    public static function foreignNode(): self
    {
        return new self('A compiler takes filters built of Condition and Group nodes.');
    }

    public static function groupWithoutNodes(Logical $group): self
    {
        $failure = new self('The "' . $group->value . '" group holds a list of one or more Condition or Group nodes.');
        $failure->group = $group;

        return $failure;
    }

    public static function sortsNotAList(): self
    {
        return new self('The sorts of a query are a list of Sort.');
    }

    public static function pageOutOfRange(): self
    {
        return new self('A page number and size are 1 or more, and the offset fits in an int.');
    }

    public static function invalidSeekBoundary(): self
    {
        return new self('A seek boundary holds a non-empty list of integer keys, one for each sort.');
    }

    public static function invalidSeekSize(): self
    {
        return new self('A seek page size is positive and leaves room for a continuation probe.');
    }

    public static function invalidSeekSorts(): self
    {
        return new self('A seek sorts on integer fields with distinct targets and ends with its unique key.');
    }

    public static function seekBeyondLimits(): self
    {
        return new self('A seek starts at the first page, and its sorts, page size and probe row stay within the limits.');
    }

    public static function invalidSeekRows(): self
    {
        return new self('A seek result is a list of at most the page size and one probe row.');
    }
}
