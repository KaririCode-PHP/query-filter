<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidSortException ──────────────────────────────────
// A sort the policy does not allow (code 4308).
// ─────────────────────────────────────────────────────────────────────

/**
 * The sort of a query is not one or more field names separated by commas,
 * holds more fields than the policy allows, names a field the policy does
 * not have or one that cannot be sorted, or names a field twice. A name
 * the client sent is typed data only (E-047).
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4308
 * (QueryFilterCode::InvalidSort). Its private constructor fixes the code;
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
 * use KaririCode\QueryFilter\Exception\InvalidSortException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['sort' => 'secret']);
 * } catch (InvalidSortException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->field === 'secret');
 * ```
 *
 * References: JSON:API 1.1, "Sorting"; ADR-002; SPEC-001 §4; KaririCode
 * Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidSortException extends ValidationException implements InvalidQueryException
{
    /** The field: as the client sent it for unknownField(), by its name in the policy otherwise. */
    public private(set) string $field = '';

    /** The limit of the policy. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::InvalidSort, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The sort is one or more field names, separated by commas.');
    }

    public static function aboveLimit(int $limit): self
    {
        $failure = new self('The sort holds more than ' . $limit . ' fields.');
        $failure->limit = $limit;

        return $failure;
    }

    public static function unknownField(string $field): self
    {
        $failure = new self('The sort names a field the policy does not have.');
        $failure->field = $field;

        return $failure;
    }

    public static function notSortable(string $field): self
    {
        $failure = new self('The field ' . self::quote($field) . ' cannot be sorted.');
        $failure->field = $field;

        return $failure;
    }

    public static function fieldTwice(string $field): self
    {
        $failure = new self('The sort names the field ' . self::quote($field) . ' twice.');
        $failure->field = $field;

        return $failure;
    }
}
