<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

// ── Exception: PolicyException ───────────────────────────────────────
// A policy or a compiler set up wrong (codes 4370, 4371).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application set up a policy wrong, or a compiler needs a PHP
 * extension that is not loaded. The application fixes these, and a REST
 * API answers them with 500 Internal Server Error.
 *
 * Implemented by the final failures ExtensionMissingException (QF_4371),
 * InvalidPolicyException (QF_4370). Since 3.0.0 it is an interface: each
 * failure is its own final class (ADR-006), and a catch of this name keeps
 * working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Limits;
 * use KaririCode\QueryFilter\Exception\InvalidPolicyException;
 * use KaririCode\QueryFilter\Exception\PolicyException;
 *
 * try {
 *     new Limits(defaultPageSize: 200, maxPageSize: 100);
 * } catch (PolicyException $e) {
 *     $refused = $e;
 * }
 *
 * // the application's mistake: answer 500 and fix the setup
 * assert(isset($refused));
 * assert($refused instanceof InvalidPolicyException);
 * ```
 *
 * References: KaririCode Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface PolicyException extends QueryFilterException {}
