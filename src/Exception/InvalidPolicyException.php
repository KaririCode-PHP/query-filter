<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: InvalidPolicyException ────────────────────────────────
// A policy set up wrong (code 4370).
// ─────────────────────────────────────────────────────────────────────

/**
 * The application set up a policy wrong: no field, a list that is not of
 * Field or names a field twice, a field or a target name out of the rules,
 * operators the field's type does not take, a field that neither filters
 * nor sorts, a default sort too long or on fields that cannot be sorted, a
 * limit below one, or limits out of order. The names in messages are the
 * application's own.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code QF_4370
 * (QueryFilterCode::InvalidPolicy). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * PolicyException, so a catch of that name takes it with the other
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
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Exception\InvalidPolicyException;
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 *
 * try {
 *     new FilterPolicy([]);
 * } catch (InvalidPolicyException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === QueryFilterCode::InvalidPolicy);
 * ```
 *
 * References: ADR-002; SPEC-001 §2; KaririCode Specification 4.12.0 §8.4;
 * ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidPolicyException extends ConfigurationException implements PolicyException
{
    /** The field or target name the rule is about. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::InvalidPolicy, message: $message);
    }

    public static function noFields(): self
    {
        return new self('A policy holds at least one field.');
    }

    public static function notAFieldList(): self
    {
        return new self('The fields of a policy are a list of Field, each name once.');
    }

    public static function malformedName(string $name): self
    {
        $failure = new self('The field or target name ' . self::quote($name) . ' is not one to four dot-separated identifiers of letters, digits and "_".');
        $failure->name = $name;

        return $failure;
    }

    public static function operatorsNotOfType(string $name): self
    {
        $failure = new self('The field ' . self::quote($name) . ' lists operators its type takes, each once.');
        $failure->name = $name;

        return $failure;
    }

    public static function fieldWithoutUse(string $name): self
    {
        $failure = new self('The field ' . self::quote($name) . ' takes at least one operator, or is sortable.');
        $failure->name = $name;

        return $failure;
    }

    public static function defaultSortTooLong(): self
    {
        return new self('The default sort is a list of at most maxSorts sorts.');
    }

    public static function defaultSortNotOfPolicy(): self
    {
        return new self('The default sort sorts by sortable fields of the policy.');
    }

    public static function limitBelowOne(): self
    {
        return new self('Every limit is 1 or more.');
    }

    public static function limitsOutOfOrder(): self
    {
        return new self('The default page size is at most the largest, and the largest at most the window.');
    }
}
