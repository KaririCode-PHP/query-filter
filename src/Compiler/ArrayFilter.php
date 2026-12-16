<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Compiler;

use DateTimeImmutable;
use DateTimeInterface;
use KaririCode\QueryFilter\Ast\Condition;
use KaririCode\QueryFilter\Ast\Group;
use KaririCode\QueryFilter\Ast\Node;
use KaririCode\QueryFilter\Ast\Sort;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Policy\Field;
use KaririCode\QueryFilter\Query;

// ── Compiler: ArrayFilter ────────────────────────────────────────────
// A query applied to rows in memory.
// ─────────────────────────────────────────────────────────────────────

/**
 * Filters, sorts and pages a list of rows (arrays; a target with dots
 * reads nested arrays) with the meaning every compiler shares (ADR-003):
 * a field that is absent or null matches only `exists: false`; numbers
 * compare by value, whatever their PHP type; texts compare byte by byte,
 * and text matches ignore case (`mb_strtolower`); dates compare as
 * moments, from a DateTimeInterface or its RFC 3339 text. Absent and null
 * values sort last in both directions; rows that tie keep their order.
 * It serves small collections, and the suites, where it is the
 * reference the other compilers are checked against.
 *
 * Preconditions: rows are arrays.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $page = (new ArrayFilter())->apply($query, $orders);
 *
 * References: ADR-003; SPEC-001 §5.4.
 *
 * @api
 */
final readonly class ArrayFilter
{
    /**
     * @param iterable<array-key, array<array-key, mixed>> $rows
     *
     * @return list<array<array-key, mixed>>
     *
     * @throws InvalidQueryException 4300 for a filter node that is neither a Condition nor a Group
     */
    public function apply(Query $query, iterable $rows): array
    {
        $kept = [];

        foreach ($rows as $row) {
            if ($query->filter === null || self::matches($query->filter, $row)) {
                $kept[] = $row;
            }
        }

        if ($query->sorts !== []) {
            usort($kept, static fn(array $a, array $b): int => self::compareRows($query->sorts, $a, $b));
        }

        return array_slice($kept, $query->page->offset(), $query->page->size);
    }

    /** @param array<array-key, mixed> $row */
    private static function matches(Node $node, array $row): bool
    {
        return match (true) {
            $node instanceof Group && $node->logical === Logical::And => array_filter($node->children, static fn(Node $child): bool => !self::matches($child, $row)) === [],
            $node instanceof Group => array_filter($node->children, static fn(Node $child): bool => self::matches($child, $row)) !== [],
            $node instanceof Condition => self::holds($node, self::read($node->field, $row)),
            default => throw InvalidQueryException::invalidInput('filter', 'must be built of Condition and Group nodes'),
        };
    }

    private static function holds(Condition $condition, mixed $value): bool
    {
        if ($condition->operator === Operator::Exists) {
            return $condition->values[0] === ($value !== null);
        }

        $compared = array_map(static fn(mixed $wanted): ?int => self::compare($value, $wanted), $condition->values);

        return match ($condition->operator) {
            Operator::Eq, Operator::In => in_array(needle: 0, haystack: $compared, strict: true),
            Operator::Ne, Operator::Nin => $value !== null && !in_array(needle: 0, haystack: $compared, strict: true),
            Operator::Gt => ($compared[0] ?? -1) > 0,
            Operator::Gte => ($compared[0] ?? -1) >= 0,
            Operator::Lt => ($compared[0] ?? 1) < 0,
            Operator::Lte => ($compared[0] ?? 1) <= 0,
            default => self::matchesText($condition->operator, $value, $condition->values[0]),
        };
    }

    /** How a value compares with a wanted one: -1, 0 or 1; null when they cannot be compared, as with an absent value. */
    private static function compare(mixed $value, mixed $wanted): ?int
    {
        return self::compareRead(self::moment($value, $wanted), $wanted);
    }

    private static function compareRead(mixed $value, mixed $wanted): ?int
    {
        return match (true) {
            $value === null => null,
            is_string($wanted) => is_string($value) ? strcmp($value, $wanted) <=> 0 : null,
            is_bool($wanted) => is_bool($value) ? $value <=> $wanted : null,
            $wanted instanceof DateTimeInterface => $value instanceof DateTimeInterface ? $value <=> $wanted : null,
            default => (is_int($value) || is_float($value)) ? $value <=> $wanted : null,
        };
    }

    /** A date read from its RFC 3339 text when a date is wanted; the value as it is otherwise. */
    private static function moment(mixed $value, mixed $wanted): mixed
    {
        if (!$wanted instanceof DateTimeInterface || !is_string($value)) {
            return $value;
        }

        $moment = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339_EXTENDED, $value) ?: DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339, $value);

        return $moment === false ? null : $moment;
    }

    private static function matchesText(Operator $operator, mixed $value, mixed $wanted): bool
    {
        if (!is_string($value) || !is_string($wanted)) {
            return false;
        }

        $text = mb_strtolower($value, 'UTF-8');
        $part = mb_strtolower($wanted, 'UTF-8');

        return match ($operator) {
            Operator::StartsWith => str_starts_with($text, $part),
            Operator::EndsWith => str_ends_with($text, $part),
            default => str_contains($text, $part),
        };
    }

    /**
     * @param list<Sort>              $sorts
     * @param array<array-key, mixed> $a
     * @param array<array-key, mixed> $b
     */
    private static function compareRows(array $sorts, array $a, array $b): int
    {
        foreach ($sorts as $sort) {
            $order = self::order($sort->direction, self::read($sort->field, $a), self::read($sort->field, $b));

            if ($order !== 0) {
                return $order;
            }
        }

        return 0;
    }

    /** Absent and null last, in either direction; texts byte by byte; anything else by PHP's order. */
    private static function order(Direction $direction, mixed $left, mixed $right): int
    {
        return match (true) {
            $left === null && $right === null => 0,
            $left === null => 1,
            $right === null => -1,
            default => ($direction === Direction::Desc ? -1 : 1) * (is_string($left) && is_string($right) ? strcmp($left, $right) <=> 0 : $left <=> $right),
        };
    }

    /**
     * The value at the field's target, through nested arrays; null when it is absent.
     *
     * @param array<array-key, mixed> $row
     */
    private static function read(Field $field, array $row): mixed
    {
        return self::dig(explode('.', $field->storedAs()), $row);
    }

    /** @param list<string> $path */
    private static function dig(array $path, mixed $value): mixed
    {
        $segment = array_shift($path);

        return match (true) {
            $segment === null => $value,
            is_array($value) && array_key_exists($segment, $value) => self::dig($path, $value[$segment]),
            default => null,
        };
    }
}
