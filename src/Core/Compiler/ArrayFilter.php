<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

use DateTimeImmutable;
use DateTimeInterface;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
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
 * moments to the millisecond, from a DateTimeInterface or its RFC 3339
 * text. Absent and null sort as the smallest value, first ascending and
 * last descending; rows that tie keep their order.
 * It serves small collections, and the suites, where it is the
 * reference the other compilers are checked against.
 *
 * Preconditions: rows are arrays whose values have the field's PHP type:
 * int or float for a number (numeric text equals no number: only `ne`,
 * `nin` and `exists` match it), bool for a boolean, and for a date a
 * DateTimeInterface or RFC 3339 text with a time and an offset.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([
 *     new Field('status', FieldType::Text),
 *     new Field('total', FieldType::Number, sortable: true),
 * ]);
 * $query = (new QueryParser($policy))->parse(['filter' => ['status' => 'paid'], 'sort' => '-total']);
 *
 * $orders = [
 *     ['id' => 1, 'status' => 'paid', 'total' => 40],
 *     ['id' => 2, 'status' => 'open', 'total' => 90],
 *     ['id' => 3, 'status' => 'paid', 'total' => 250.5],
 * ];
 *
 * assert(array_column((new ArrayFilter())->apply($query, $orders), 'id') === [3, 1]);
 * ```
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
     * @throws UnsupportedQueryException 4372 for a filter node that is neither a Condition nor a Group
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
            usort($kept, static fn(array $a, array $b): int => self::compareRows(sorts: $query->sorts, a: $a, b: $b));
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
            default => throw UnsupportedQueryException::foreignNode(),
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
            default => self::matchesText(operator: $condition->operator, value: $value, wanted: $condition->values[0]),
        };
    }

    /** How a value compares with a wanted one: -1, 0 or 1; null when they cannot be compared, as with an absent value. */
    private static function compare(mixed $value, mixed $wanted): ?int
    {
        return match (true) {
            is_string($wanted) => is_string($value) ? strcmp($value, $wanted) <=> 0 : null,
            is_bool($wanted) => is_bool($value) ? $value <=> $wanted : null,
            $wanted instanceof DateTimeInterface => $value instanceof DateTimeInterface ? self::milliseconds($value) <=> self::milliseconds($wanted) : null,
            default => (is_int($value) || is_float($value)) ? $value <=> $wanted : null,
        };
    }

    /** A moment as milliseconds since 1970 in UTC: the precision MongoDB and Elasticsearch keep. */
    private static function milliseconds(DateTimeInterface $moment): int
    {
        return $moment->getTimestamp() * 1000 + intdiv((int) $moment->format('u'), 1000);
    }

    private static function matchesText(Operator $operator, mixed $value, mixed $wanted): bool
    {
        if (!is_string($value) || !is_string($wanted)) {
            return false;
        }

        $text = self::lowered($value);
        $part = self::lowered($wanted);

        return match ($operator) {
            Operator::StartsWith => str_starts_with($text, $part),
            Operator::EndsWith => str_ends_with($text, $part),
            default => str_contains($text, $part),
        };
    }

    /** Lowercase, with one small letter for each capital: `σ` for a last `Σ` too, and `i` for `İ`. */
    private static function lowered(string $text): string
    {
        return strtr(mb_strtolower($text, 'UTF-8'), ['ς' => 'σ', "i\u{307}" => 'i']);
    }

    /**
     * @param list<Sort>              $sorts
     * @param array<array-key, mixed> $a
     * @param array<array-key, mixed> $b
     */
    private static function compareRows(array $sorts, array $a, array $b): int
    {
        foreach ($sorts as $sort) {
            $order = self::order(direction: $sort->direction, left: self::read($sort->field, $a), right: self::read($sort->field, $b));

            if ($order !== 0) {
                return $order;
            }
        }

        return 0;
    }

    /** The order of two values in the sort's direction. */
    private static function order(Direction $direction, mixed $left, mixed $right): int
    {
        $rank = self::rank($left, $right);

        return $direction === Direction::Desc ? -$rank : $rank;
    }

    /** Ascending order: absent and null first, texts byte by byte, moments to the millisecond, anything else by PHP's order. */
    private static function rank(mixed $left, mixed $right): int
    {
        return match (true) {
            $left === null || $right === null => ($left !== null) <=> ($right !== null),
            is_string($left) && is_string($right) => strcmp($left, $right) <=> 0,
            $left instanceof DateTimeInterface && $right instanceof DateTimeInterface => self::milliseconds($left) <=> self::milliseconds($right),
            default => $left <=> $right,
        };
    }

    /**
     * The value at the field's target, through nested arrays; null when it is
     * absent. A date field's RFC 3339 text is read as its moment.
     *
     * @param array<array-key, mixed> $row
     */
    private static function read(Field $field, array $row): mixed
    {
        return self::typed($field->type, self::dig(explode('.', $field->storedAs()), $row));
    }

    /** A value as the field's type reads it: a date field's RFC 3339 text becomes its moment. */
    private static function typed(FieldType $type, mixed $value): mixed
    {
        return $type === FieldType::DateTime && is_string($value) ? self::moment($value) : $value;
    }

    /** The moment an RFC 3339 text names (`2026-05-01T10:00:00Z`, fractions up to microseconds); the text when it names none. */
    private static function moment(string $text): DateTimeImmutable|string
    {
        return DateTimeImmutable::createFromFormat('Y-m-d\\TH:i:s.uP', $text) ?: DateTimeImmutable::createFromFormat('Y-m-d\\TH:i:sP', $text) ?: $text;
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
