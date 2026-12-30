<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: OperatorNotAllowedException ───────────────────────────
// An operator a field does not take (code 4302).
// ─────────────────────────────────────────────────────────────────────

/**
 * A filter applies an operator the field does not take, or one that does
 * not exist. The field is the policy's and is quoted; the operator is the
 * client's, so it is typed data only (E-047).
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4302
 * (QueryFilterCode::OperatorNotAllowed). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * InvalidQueryException, so a catch of that name takes it with the other
 * failures of its block.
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
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['status' => ['like' => 'p%']]]);
 * } catch (OperatorNotAllowedException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->field === 'status' && $refused->operator === 'like');
 * ```
 *
 * References: ADR-002; SPEC-001 §3; KaririCode Specification 4.12.0 §8.4;
 * ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class OperatorNotAllowedException extends ValidationException implements InvalidQueryException
{
    /** The field, by its name in the policy. */
    public private(set) string $field = '';

    /** The operator as the client sent it. */
    public private(set) string $operator = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::OperatorNotAllowed, message: $message);
    }

    public static function forField(string $field, string $operator): self
    {
        $failure = new self('The field ' . self::quote($field) . ' does not take this operator.');
        $failure->field = $field;
        $failure->operator = $operator;

        return $failure;
    }
}
