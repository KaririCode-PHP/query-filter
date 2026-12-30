<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

// ── Enum: FieldType ──────────────────────────────────────────────────
// The type a field's values are read as.
// ─────────────────────────────────────────────────────────────────────

/**
 * A field's type decides how a value from the query is read (a query
 * string holds only text) and which operators the field can take. A
 * value that does not read as the type is refused, so a filter never
 * compares a number with a text, which MongoDB and Elasticsearch would
 * answer differently from SQL.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Operator;
 *
 * assert(in_array(Operator::Gte, FieldType::Integer->operators(), true));
 * assert(!in_array(Operator::Gte, FieldType::Text->operators(), true));
 * ```
 *
 * References: ADR-002; SPEC-001 §2.
 *
 * @api
 */
enum FieldType
{
    case Text;
    case Integer;
    case Number;
    case Boolean;
    case DateTime;

    /**
     * The operators a field of the type can take; a Field takes all of them unless it names fewer.
     *
     * @return list<Operator>
     */
    public function operators(): array
    {
        return match ($this) {
            self::Text => [Operator::Eq, Operator::Ne, Operator::In, Operator::Nin, Operator::Contains, Operator::StartsWith, Operator::EndsWith, Operator::Exists],
            self::Boolean => [Operator::Eq, Operator::Ne, Operator::Exists],
            default => [Operator::Eq, Operator::Ne, Operator::Gt, Operator::Gte, Operator::Lt, Operator::Lte, Operator::In, Operator::Nin, Operator::Exists],
        };
    }
}
