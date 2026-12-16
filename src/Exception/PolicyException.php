<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ConfigurationException;

// ── Exception: PolicyException ───────────────────────────────────────
// A policy or a compiler the application set up wrong.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown when a FilterPolicy, a Field or Limits are built with settings
 * out of the rules, and when a compiler lacks what it needs, such as
 * ext-mongodb for a date in a MongoDB filter. It is the application's to
 * fix, never the client's: a REST API answers it with 500.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Field('price', FieldType::Number, operators: [Operator::Contains]); // PolicyException 4370
 *
 * References: ADR-001; ADR-005.
 *
 * @api
 */
final class PolicyException extends ConfigurationException implements QueryFilterException
{
    private function __construct(QueryFilterCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidPolicy(string $setting, string $rule): self
    {
        return new self(QueryFilterCode::InvalidPolicy, "The policy setting \"{$setting}\" {$rule}.");
    }

    public static function extensionMissing(string $extension, string $use): self
    {
        return new self(QueryFilterCode::ExtensionMissing, "The {$extension} extension is needed for {$use}, and it is not loaded.");
    }
}
