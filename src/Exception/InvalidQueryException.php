<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

// ── Exception: InvalidQueryException ─────────────────────────────────
// A query the policy does not allow (codes 4300–4309).
// ─────────────────────────────────────────────────────────────────────

/**
 * A query the policy does not allow: a filter of the wrong form, a field,
 * an operator or a value it does not take, more conditions, depth, values
 * or characters than its limits, or a sort or a page it does not allow.
 * The client fixes these, and a REST API answers them with 400 Bad
 * Request.
 *
 * Implemented by the final failures FilterTooDeepException (QF_4305),
 * InvalidPageException (QF_4309), InvalidSortException (QF_4308),
 * InvalidValueException (QF_4303), ListTooLongException (QF_4306),
 * MalformedFilterException (QF_4300), OperatorNotAllowedException
 * (QF_4302), TextTooLongException (QF_4307), TooManyConditionsException
 * (QF_4304), UnknownFieldException (QF_4301). Since 3.0.0 it is an
 * interface: each failure is its own final class (ADR-006), and a catch of
 * this name keeps working.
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
 *     try { $query = $parser->parse($request->query()); } catch (InvalidQueryException $e) { return $problem->badRequest($e); }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidQueryException extends QueryFilterException {}
