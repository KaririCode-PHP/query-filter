<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: TooManyConditionsException ────────────────────────────
// A filter with more conditions than the policy allows (code 4304).
// ─────────────────────────────────────────────────────────────────────

/**
 * A filter holds more conditions than the limit of the policy. The limit
 * is the application's, so the message names it.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4304
 * (QueryFilterCode::TooManyConditions). Its private constructor fixes the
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
 * use KaririCode\QueryFilter\Core\Policy\Limits;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Exception\TooManyConditionsException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('total', FieldType::Number)], new Limits(maxConditions: 1));
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['total' => ['gte' => '10', 'lt' => '20']]]);
 * } catch (TooManyConditionsException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->limit === 1);
 * ```
 *
 * References: OWASP ASVS 5.0 V15.2.2; ADR-002; KaririCode Specification
 * 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class TooManyConditionsException extends ValidationException implements InvalidQueryException
{
    /** The limit of the policy. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::TooManyConditions, message: $message);
    }

    public static function aboveLimit(int $limit): self
    {
        $failure = new self('The filter holds more than ' . $limit . ' conditions.');
        $failure->limit = $limit;

        return $failure;
    }
}
