<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Parser;

use DateTimeImmutable;
use DateTimeZone;
use KaririCode\QueryFilter\Ast\Condition;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Policy\Field;
use KaririCode\QueryFilter\Policy\Limits;

// ── Parser: Values ───────────────────────────────────────────────────
// Reads a value from a query as the type of its field.
// ─────────────────────────────────────────────────────────────────────

/**
 * A query string holds only text, and a decoded JSON body holds JSON
 * types; both are read here as the field's type, strictly: an integer
 * field takes `42` or "42", never "42abc" or "4.2"; a boolean takes true,
 * false, "true", "false", "1" or "0"; a date takes RFC 3339 (`2026-12-16`,
 * `2026-12-16T10:30:00Z`, `2026-12-16T07:30:00-03:00`) and becomes UTC. A
 * list for `in` and `nin` is a JSON array or a comma-separated text.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     (new Values($limits))->read($field, Operator::In, 'BR,US'); // ['BR', 'US']
 *
 * References: ADR-002; RFC 3339; SPEC-001 §3.
 *
 * @internal
 */
final readonly class Values
{
    private const string INTEGER = '/\A-?(?:0|[1-9][0-9]{0,18})\z/';

    private const string NUMBER = '/\A-?(?:0|[1-9][0-9]{0,38})(?:\.[0-9]{1,38})?(?:[eE][-+]?[0-9]{1,3})?\z/';

    /** RFC 3339: a date, or a date and a time with its offset; seconds up to six decimals. */
    /** The parts of a date and time: a date without a time is at midnight, a time in `Z` at offset +00:00. */
    private const array PARTS = ['y' => '', 'mo' => '', 'd' => '', 'h' => '00', 'mi' => '00', 's' => '00', 'f' => '', 'sign' => '+', 'oh' => '00', 'om' => '00'];

    private const string DATE_TIME = '/\A(?<y>\d{4})-(?<mo>\d{2})-(?<d>\d{2})(?:[Tt ](?<h>\d{2}):(?<mi>\d{2}):(?<s>\d{2})(?:\.(?<f>\d{1,6}))?(?<z>[Zz]|(?<sign>[-+])(?<oh>\d{2}):(?<om>\d{2})))?\z/';

    public function __construct(private Limits $limits) {}

    /**
     * @return string|int|float|bool|DateTimeImmutable|list<string|int|float|DateTimeImmutable>
     *
     * @throws InvalidQueryException 4303, 4306 or 4307 for a value that does not fit
     */
    public function read(Field $field, Operator $operator, mixed $raw): string|int|float|bool|DateTimeImmutable|array
    {
        return match (true) {
            $operator === Operator::Exists => self::flag($raw) ?? throw InvalidQueryException::invalidValue($field->name, 'true or false'),
            $operator->takesList() => $this->list($field, $operator, $raw),
            default => $this->one($field, $operator, $raw),
        };
    }

    /**
     * @return list<string|int|float|DateTimeImmutable>
     */
    private function list(Field $field, Operator $operator, mixed $raw): array
    {
        $values = is_string($raw) ? explode(',', $raw) : $raw;

        if (!is_array($values) || $values === [] || !array_is_list($values)) {
            throw InvalidQueryException::invalidValue($field->name, Condition::expected($field->type, $operator));
        }

        if (count($values) > $this->limits->maxListSize) {
            throw InvalidQueryException::listTooLong($field->name, $this->limits->maxListSize);
        }

        return array_map(fn(mixed $value): string|int|float|DateTimeImmutable => $this->scalar($field, $operator, $value), $values);
    }

    private function scalar(Field $field, Operator $operator, mixed $raw): string|int|float|DateTimeImmutable
    {
        $value = $this->one($field, $operator, $raw);

        return is_bool($value) ? throw InvalidQueryException::invalidValue($field->name, Condition::expected($field->type, $operator)) : $value;
    }

    private function one(Field $field, Operator $operator, mixed $raw): string|int|float|bool|DateTimeImmutable
    {
        $value = match ($field->type) {
            FieldType::Text => $this->text($field, $raw),
            FieldType::Integer => self::integer($raw),
            FieldType::Number => self::number($raw),
            FieldType::Boolean => self::flag($raw),
            FieldType::DateTime => self::dateTime($raw),
        };

        return $value ?? throw InvalidQueryException::invalidValue($field->name, Condition::expected($field->type, $operator));
    }

    private function text(Field $field, mixed $raw): ?string
    {
        if (!is_string($raw) || preg_match('//u', $raw) !== 1) {
            return null;
        }

        return mb_strlen($raw, 'UTF-8') <= $this->limits->maxTextLength ? $raw : throw InvalidQueryException::textTooLong($field->name, $this->limits->maxTextLength);
    }

    private static function integer(mixed $raw): ?int
    {
        if (is_int($raw)) {
            return $raw;
        }

        $value = is_string($raw) && preg_match(self::INTEGER, $raw) === 1 ? filter_var($raw, FILTER_VALIDATE_INT) : false;

        return is_int($value) ? $value : null;
    }

    private static function number(mixed $raw): int|float|null
    {
        return match (true) {
            is_int($raw) => $raw,
            is_float($raw) => is_finite($raw) ? $raw : null,
            is_string($raw) && preg_match(self::NUMBER, $raw) === 1 => is_finite((float) $raw) ? (float) $raw : null,
            default => null,
        };
    }

    private static function flag(mixed $raw): ?bool
    {
        return match ($raw) {
            true, 'true', '1' => true,
            false, 'false', '0' => false,
            default => null,
        };
    }

    private static function dateTime(mixed $raw): ?DateTimeImmutable
    {
        if (!is_string($raw) || preg_match(self::DATE_TIME, $raw, $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }

        $parts = self::PARTS;

        foreach ($matches as $group => $value) {
            if ($value !== null) {
                $parts[$group] = $value;
            }
        }

        return self::exists($parts)
            ? (new DateTimeImmutable("{$parts['y']}-{$parts['mo']}-{$parts['d']}T{$parts['h']}:{$parts['mi']}:{$parts['s']}." . str_pad($parts['f'], 6, '0') . "{$parts['sign']}{$parts['oh']}:{$parts['om']}"))->setTimezone(new DateTimeZone('UTC'))
            : null;
    }

    /**
     * The date is in the calendar, the time on the clock, the offset within a day.
     *
     * @param array<array-key, string> $parts
     */
    private static function exists(array $parts): bool
    {
        return checkdate((int) $parts['mo'], (int) $parts['d'], (int) $parts['y'])
            && (int) $parts['h'] <= 23 && (int) $parts['mi'] <= 59 && (int) $parts['s'] <= 59
            && (int) $parts['oh'] <= 23 && (int) $parts['om'] <= 59;
    }
}
