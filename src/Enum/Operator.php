<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

// ── Enum: Operator ───────────────────────────────────────────────────
// What a condition asks of a field.
// ─────────────────────────────────────────────────────────────────────

/**
 * The operators a filter can use, by the names the query takes
 * (`filter[age][gte]=18`). Their meaning is the same on every target
 * (ADR-003): comparisons and `ne` and `nin` never match a field that is
 * absent or null; `contains`, `starts_with` and `ends_with` ignore letter
 * case; `exists` takes true or false and is the only operator that
 * matches an absent or null field. The enum is backed (ARFA 1.3 E-003)
 * because the query names an operator by its value.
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
 * use KaririCode\QueryFilter\Enum\Operator;
 *
 * $operator = Operator::from('gte');   // filter[total][gte]=100
 *
 * assert($operator->ordersValues() && !$operator->takesList());
 * assert(Operator::In->takesList());
 * assert(Operator::Contains->matchesText());
 * ```
 *
 * References: ADR-003; SPEC-001 §3.
 *
 * @api
 */
enum Operator: string
{
    case Eq = 'eq';
    case Ne = 'ne';
    case Gt = 'gt';
    case Gte = 'gte';
    case Lt = 'lt';
    case Lte = 'lte';
    case In = 'in';
    case Nin = 'nin';
    case Contains = 'contains';
    case StartsWith = 'starts_with';
    case EndsWith = 'ends_with';
    case Exists = 'exists';

    /** `in` and `nin` take a list of values. */
    public function takesList(): bool
    {
        return $this === self::In || $this === self::Nin;
    }

    /** `contains`, `starts_with` and `ends_with` match part of a text, ignoring case. */
    public function matchesText(): bool
    {
        return $this === self::Contains || $this === self::StartsWith || $this === self::EndsWith;
    }

    /** `gt`, `gte`, `lt` and `lte` compare by order. */
    public function ordersValues(): bool
    {
        return in_array(needle: $this, haystack: [self::Gt, self::Gte, self::Lt, self::Lte], strict: true);
    }
}
