<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: UnknownFieldException ─────────────────────────────────
// A filter on a field the policy does not have (code 4301).
// ─────────────────────────────────────────────────────────────────────

/**
 * A filter names a field the policy does not list. The name is the
 * client's, so it is typed data and the message does not repeat it
 * (E-047).
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4301
 * (QueryFilterCode::UnknownField). Its private constructor fixes the code;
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
 * use KaririCode\QueryFilter\Exception\UnknownFieldException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['filter' => ['password' => 'x']]);
 * } catch (UnknownFieldException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->field === 'password');
 * ```
 *
 * References: ADR-002 (the policy is an allow-list); KaririCode
 * Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class UnknownFieldException extends ValidationException implements InvalidQueryException
{
    /** The field the client named, as it sent it. */
    public private(set) string $field = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::UnknownField, message: $message);
    }

    public static function notInPolicy(string $field): self
    {
        $failure = new self('The filter names a field it does not take.');
        $failure->field = $field;

        return $failure;
    }
}
