<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;

// ── Exception: InvalidValueException ─────────────────────────────────
// A value not of the type a field and operator take (code 4303).
// ─────────────────────────────────────────────────────────────────────

/**
 * A filter gives a field a value that is not of its type, or not of the
 * form its operator takes, such as a list for "in". The message states
 * what the value must be, from the field's type and the operator, and
 * never repeats the value (E-047).
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4303
 * (QueryFilterCode::InvalidValue). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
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
 * use KaririCode\QueryFilter\Enum\Operator;
 * use KaririCode\QueryFilter\Exception\InvalidValueException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('total', FieldType::Number)]);
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['total' => ['gte' => 'lots']]]);
 * } catch (InvalidValueException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->field === 'total' && $refused->operator === Operator::Gte);
 * ```
 *
 * References: ADR-003 (one meaning on every store); SPEC-001 §3;
 * KaririCode Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidValueException extends ValidationException implements InvalidQueryException
{
    /** The field, by its name in the policy. */
    public private(set) string $field = '';

    /** The field's type. */
    public private(set) FieldType $type = FieldType::Text;

    /** The operator the value is for. */
    public private(set) Operator $operator = Operator::Eq;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::InvalidValue, message: $message);
    }

    public static function notOfType(string $field, FieldType $type, Operator $operator): self
    {
        $failure = new self('The value for ' . self::quote($field) . ' must be ' . self::expectation($type, $operator) . '.');
        $failure->field = $field;
        $failure->type = $type;
        $failure->operator = $operator;

        return $failure;
    }

    /** What a value for the operator and the type must be. */
    private static function expectation(FieldType $type, Operator $operator): string
    {
        $one = match ($type) {
            FieldType::Text => 'a text',
            FieldType::Integer => 'an integer',
            FieldType::Number => 'a number',
            FieldType::Boolean => 'true or false',
            FieldType::DateTime => 'a date and time (RFC 3339, to the millisecond)',
        };

        return match (true) {
            $operator === Operator::Exists => 'true or false',
            $operator->takesList() => 'a list of one or more values, each ' . $one,
            default => $one,
        };
    }
}
