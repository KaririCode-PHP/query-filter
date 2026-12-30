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
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Exception\InvalidQueryException;
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['password' => 'x']]);
 * } catch (InvalidQueryException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * // the client's mistake: answer 400 Bad Request
 * assert($refused->errorCode === QueryFilterCode::UnknownField);
 * ```
 *
 * References: KaririCode Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface InvalidQueryException extends QueryFilterException {}
