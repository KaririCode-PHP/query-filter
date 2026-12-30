<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidPageException ──────────────────────────────────
// A page the policy does not allow (code 4309).
// ─────────────────────────────────────────────────────────────────────

/**
 * The page of a query takes members other than number and size, a number
 * or a size that is not a whole number from 1, a size above the largest
 * the policy allows, or a page past the window of results the policy lets
 * a client reach.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Validation failure, code QF_4309
 * (QueryFilterCode::InvalidPage). Its private constructor fixes the code;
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
 * use KaririCode\QueryFilter\Exception\InvalidPageException;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, sortable: true)]);
 * try {
 *     (new QueryParser($policy))->parse(['page' => ['size' => '500']]);
 * } catch (InvalidPageException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->limit === 100);
 * ```
 *
 * References: JSON:API 1.1, "Pagination"; OWASP ASVS 5.0 V15.2.2; ADR-002;
 * SPEC-001 §4; KaririCode Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidPageException extends ValidationException implements InvalidQueryException
{
    /** The limit of the policy: the largest page size, or the window of results. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::InvalidPage, message: $message);
    }

    public static function unknownMember(): self
    {
        return new self('The page takes only page[number] and page[size].');
    }

    public static function numberNotCount(): self
    {
        return new self('The page number is a whole number from 1.');
    }

    public static function sizeNotCount(): self
    {
        return new self('The page size is a whole number from 1.');
    }

    public static function sizeAboveLimit(int $limit): self
    {
        $failure = new self('The page size is at most ' . $limit . '.');
        $failure->limit = $limit;

        return $failure;
    }

    public static function beyondWindow(int $limit): self
    {
        $failure = new self('The page ends within the first ' . $limit . ' results.');
        $failure->limit = $limit;

        return $failure;
    }
}
