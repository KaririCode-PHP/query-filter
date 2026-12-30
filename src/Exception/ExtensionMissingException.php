<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: ExtensionMissingException ─────────────────────────────
// A PHP extension a compiler needs is not loaded (code 4371).
// ─────────────────────────────────────────────────────────────────────

/**
 * MongoCompiler builds a date for a MongoDB filter, and ext-mongodb, which
 * provides the date type, is not loaded.
 *
 * One final class per failure (KaririCode Specification 4.12.0 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code QF_4371
 * (QueryFilterCode::ExtensionMissing). Its private constructor fixes the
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
 * use KaririCode\QueryFilter\Exception\ExtensionMissingException;
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 *
 * // MongoCompiler throws this for a date filter when ext-mongodb is not loaded
 * $failure = ExtensionMissingException::mongodbForDates();
 *
 * assert($failure->errorCode === QueryFilterCode::ExtensionMissing);
 * assert(str_contains($failure->getMessage(), 'mongodb'));
 * ```
 *
 * References: ADR-004 (compilers and their dependencies); KaririCode
 * Specification 4.12.0 §8.4; ADR-005, ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class ExtensionMissingException extends ConfigurationException implements PolicyException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: QueryFilterCode::ExtensionMissing, message: $message);
    }

    public static function mongodbForDates(): self
    {
        return new self('The mongodb extension is needed for dates in a MongoDB filter, and it is not loaded.');
    }
}
