<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;
use KaririCode\QueryFilter\Enum\Logical;

// ── Exception: MalformedFilterException ──────────────────────────────
// A filter that is not of the form the parser reads (code 4300).
// ─────────────────────────────────────────────────────────────────────

/**
 * The filter of a query is not of the form QueryParser reads: not an
 * object of fields and groups, an "and" or "or" group that does not hold a
 * list of filters or holds only empty ones, or a field given neither a
 * value nor an object of operators.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4300
 * (QueryFilterCode::InvalidInput). Its private constructor fixes the code;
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
 * use KaririCode\QueryFilter\Exception\MalformedFilterException;
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['filter' => 'status:paid']);
 * } catch (MalformedFilterException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === QueryFilterCode::InvalidInput);
 * ```
 *
 * References: JSON:API 1.1, "Filtering"; ADR-002; SPEC-001 §3; KaririCode
 * Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class MalformedFilterException extends ValidationException implements InvalidQueryException
{
    /** The group, "and" or "or". */
    public private(set) Logical $group = Logical::And;

    /** The field, by its name in the policy. */
    public private(set) string $field = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::InvalidInput, message: $message);
    }

    public static function notAnObject(): self
    {
        return new self('A filter is an object of fields and "and" or "or" groups.');
    }

    public static function groupNotAList(Logical $group): self
    {
        $failure = new self('The "' . $group->value . '" group holds a list of filters.');
        $failure->group = $group;

        return $failure;
    }

    public static function emptyGroup(Logical $group): self
    {
        $failure = new self('The "' . $group->value . '" group holds at least one filter that is not empty.');
        $failure->group = $group;

        return $failure;
    }

    public static function fieldWithoutValue(string $field): self
    {
        $failure = new self('The field ' . self::quote($field) . ' takes a value or an object of operators.');
        $failure->field = $field;

        return $failure;
    }
}
