<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;

// ── Ast: Condition ───────────────────────────────────────────────────
// One field, one operator, one value: `total >= 100`.
// ─────────────────────────────────────────────────────────────────────

/**
 * A leaf of the filter tree, typed: the value is of the field's type
 * (text, int, float, bool or a UTC DateTimeImmutable), a non-empty list of
 * them for `in` and `nin`, and a bool for `exists`. `$values` holds it as
 * a list: one value, or the list. QueryParser builds conditions from a
 * query; an application may build them too, and the same rules hold.
 *
 * Preconditions: an operator the field takes and a value of its type.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Condition($total, Operator::Gte, 100.0);
 *
 * References: ADR-003; SPEC-001 §3.
 *
 * @api
 */
final readonly class Condition implements Node
{
    /** @var non-empty-list<string|int|float|bool|DateTimeImmutable> the value, or the values of `in` and `nin` */
    public array $values;

    /**
     * @param string|int|float|bool|DateTimeImmutable|list<string|int|float|bool|DateTimeImmutable> $value
     *
     * @throws InvalidQueryException 4302 for an operator the field does not take, 4303 for a value not of its type
     */
    public function __construct(
        public Field $field,
        public Operator $operator,
        string|int|float|bool|DateTimeImmutable|array $value,
    ) {
        if (!$field->takes($operator)) {
            throw InvalidQueryException::operatorNotAllowed($field->name, $operator->value);
        }

        $values = is_array($value) === $operator->takesList() ? (is_array($value) ? $value : [$value]) : [];
        $checked = [];

        foreach (array_is_list($values) ? $values : [] as $one) {
            $checked[] = self::checked(type: $field->type, operator: $operator, value: $one) ?? throw InvalidQueryException::invalidValue($field->name, self::expected($field->type, $operator));
        }

        $this->values = $checked === [] ? throw InvalidQueryException::invalidValue($field->name, self::expected($field->type, $operator)) : $checked;
    }

    /** What a value for the operator and type must be, for messages. */
    public static function expected(FieldType $type, Operator $operator): string
    {
        $one = match ($type) {
            FieldType::Text => 'a text',
            FieldType::Integer => 'an integer',
            FieldType::Number => 'a number',
            FieldType::Boolean => 'true or false',
            FieldType::DateTime => 'a date and time (RFC 3339, to the millisecond)',
        };

        return match (true) {
            $operator === Operator::Exists => 'true or false',
            $operator->takesList() => "a list of one or more values, each {$one}",
            default => $one,
        };
    }

    /** The value when it is of the type the operator and the field take; null otherwise. */
    private static function checked(FieldType $type, Operator $operator, mixed $value): string|int|float|bool|DateTimeImmutable|null
    {
        $fits = match (true) {
            $operator === Operator::Exists, $type === FieldType::Boolean => is_bool($value),
            $type === FieldType::Text => is_string($value),
            $type === FieldType::Integer => is_int($value),
            $type === FieldType::Number => (is_int($value) || is_float($value)) && is_finite((float) $value),
            default => $value instanceof DateTimeImmutable,
        };

        return $fits && (is_scalar($value) || $value instanceof DateTimeImmutable) ? $value : null;
    }
}
