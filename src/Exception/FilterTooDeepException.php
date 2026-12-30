<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: FilterTooDeepException ────────────────────────────────
// Groups nested deeper than the policy allows (code 4305).
// ─────────────────────────────────────────────────────────────────────

/**
 * A filter nests "and" and "or" groups deeper than the limit of the
 * policy.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4305
 * (QueryFilterCode::TooDeep). Its private constructor fixes the code; each
 * named constructor states one rule. It implements InvalidQueryException,
 * so a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\QueryFilter\Exception\FilterTooDeepException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse([
 *         'filter' => ['or' => [['and' => [['or' => [['status' => 'paid']]]]]]],
 *     ]);
 * } catch (FilterTooDeepException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->limit === 2);
 * ```
 *
 * References: OWASP ASVS 5.0 V15.2.2; ADR-002; KaririCode Specification
 * 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class FilterTooDeepException extends ValidationException implements InvalidQueryException
{
    /** The limit of the policy. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::TooDeep, message: $message);
    }

    public static function aboveLimit(int $limit): self
    {
        $failure = new self('The filter nests "and" and "or" groups more than ' . $limit . ' levels deep.');
        $failure->limit = $limit;

        return $failure;
    }
}
