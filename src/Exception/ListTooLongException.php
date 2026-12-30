<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: ListTooLongException ──────────────────────────────────
// An "in" or "nin" list longer than the policy allows (code 4306).
// ─────────────────────────────────────────────────────────────────────

/**
 * The list for "in" or "nin" holds more values than the limit of the
 * policy.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4306
 * (QueryFilterCode::ListTooLong). Its private constructor fixes the code;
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
 * use KaririCode\QueryFilter\Core\Policy\Limits;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Exception\ListTooLongException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('id', FieldType::Integer)], new Limits(maxListSize: 3));
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['id' => ['in' => '1,2,3,4']]]);
 * } catch (ListTooLongException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->field === 'id' && $refused->limit === 3);
 * ```
 *
 * References: OWASP ASVS 5.0 V15.2.2; ADR-002; KaririCode Specification
 * 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ListTooLongException extends ValidationException implements InvalidQueryException
{
    /** The field, by its name in the policy. */
    public private(set) string $field = '';

    /** The limit of the policy. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::ListTooLong, message: $message);
    }

    public static function aboveLimit(string $field, int $limit): self
    {
        $failure = new self('The list for ' . self::quote($field) . ' holds more than ' . $limit . ' values.');
        $failure->field = $field;
        $failure->limit = $limit;

        return $failure;
    }
}
