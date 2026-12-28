<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Ast;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\InvalidValueException;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;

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
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Condition;
 * use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Operator;
 * use KaririCode\QueryFilter\Query;
 *
 * $total = new Field('total', FieldType::Number);
 * $large = new Condition($total, Operator::Gte, 100.0);
 *
 * $orders = [['id' => 1, 'total' => 40.0], ['id' => 2, 'total' => 250.0]];
 * $found = (new ArrayFilter())->apply(new Query(filter: $large), $orders);
 *
 * assert($large->values === [100.0]);
 * assert(array_column($found, 'id') === [2]);
 * ```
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
            throw OperatorNotAllowedException::forField($field->name, $operator->value);
        }

        $values = is_array($value) === $operator->takesList() ? (is_array($value) ? $value : [$value]) : [];
        $checked = [];

        foreach (array_is_list($values) ? $values : [] as $one) {
            $checked[] = self::checked(type: $field->type, operator: $operator, value: $one) ?? throw InvalidValueException::notOfType(field: $field->name, type: $field->type, operator: $operator);
        }

        $this->values = $checked === [] ? throw InvalidValueException::notOfType(field: $field->name, type: $field->type, operator: $operator) : $checked;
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
