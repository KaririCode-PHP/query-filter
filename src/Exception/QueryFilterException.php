<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: QueryFilterException ──────────────────────────────────
// What every exception of the package has in common.
// ─────────────────────────────────────────────────────────────────────

/**
 * Catches every failure of the package in one place. Each exception also
 * belongs to one kariricode/contract family through its kariricode/exception
 * base: Validation for a query the policy refuses, Configuration for a
 * policy or a compiler set up wrong.
 *
 * Preconditions: none.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $query = $parser->parse($request->getQueryParams());
 *     } catch (QueryFilterException $e) {
 *         // $e->errorCode is a QueryFilterCode
 *     }
 *
 * References: ADR-005.
 *
 * @api
 */
interface QueryFilterException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
