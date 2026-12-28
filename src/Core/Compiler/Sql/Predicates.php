<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler\Sql;

use Closure;
use DateTimeImmutable;
use KaririCode\Database\Contract\Platform;
use KaririCode\Database\Core\Platform\PostgreSqlPlatform;
use KaririCode\Database\Enum\ParameterType;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Compiler\Sql: Predicates ─────────────────────────────────────────
// Writes a filter tree as an SQL predicate with placeholders.
// ─────────────────────────────────────────────────────────────────────

/**
 * Every value becomes a parameter through the placeholder function it is
 * given, so no value is ever part of the SQL text; the only identifiers
 * are the targets of the policy, quoted by the platform segment by
 * segment (`o.status` → `"o"."status"`). Text matches compare
 * `LOWER(column)` with a lowercase pattern whose `%`, `_` and `!` are
 * escaped with `ESCAPE '!'`, which means the same on SQLite, MySQL and
 * PostgreSQL. Groups are always parenthesised. NULL sorts as the smallest
 * value, first ascending and last descending: SQLite and MySQL sort it so
 * themselves, PostgreSQL is told with `NULLS FIRST` and `NULLS LAST`.
 *
 * Preconditions: a placeholder function that binds the value it is given
 * and returns its placeholder.
 *
 * Thread-safety: immutable; the placeholder function holds the state.
 *
 * Side effects: calls the placeholder function once per value.
 *
 * Example:
 *
 *     (new Predicates($platform, $bind))->of($node); // ("total" >= :qf1 AND "status" IN (:qf2, :qf3))
 *
 * References: ADR-003; ADR-004; ISO/IEC 9075, `LIKE ... ESCAPE`; OWASP ASVS 5.0 V1.2.4.
 *
 * @internal
 */
final readonly class Predicates
{
    /**
     * @param Closure(string|int|float|bool, ParameterType): string $bind
     */
    public function __construct(
        private Platform $platform,
        private Closure $bind,
    ) {}

    /**
     * @throws UnsupportedQueryException 4372 for a node that is neither a Condition nor a Group
     */
    public function of(Node $node): string
    {
        return match (true) {
            $node instanceof Group => '(' . implode(' ' . strtoupper($node->logical->value) . ' ', array_map($this->of(...), $node->children)) . ')',
            $node instanceof Condition => $this->condition($node),
            default => throw UnsupportedQueryException::foreignNode(),
        };
    }

    /** The direction of a sort, with NULL as the smallest value on every platform. */
    public function direction(Direction $direction): string
    {
        $nulls = $direction === Direction::Asc ? ' NULLS FIRST' : ' NULLS LAST';

        return strtoupper($direction->value) . ($this->platform instanceof PostgreSqlPlatform ? $nulls : '');
    }

    /** The column of a field, quoted segment by segment. */
    public function column(Field $field): string
    {
        $name = $field->storedAs();

        if (!str_contains($name, '.')) {
            return $this->platform->quoteIdentifier($name);
        }

        return implode('.', array_map($this->platform->quoteIdentifier(...), explode('.', $name)));
    }

    private function condition(Condition $condition): string
    {
        $column = $this->column($condition->field);
        $value = $condition->values[0];

        return match ($condition->operator) {
            Operator::Exists => $column . ($value === true ? ' IS NOT NULL' : ' IS NULL'),
            Operator::In => $column . ' IN (' . implode(', ', array_map($this->bound(...), $condition->values)) . ')',
            Operator::Nin => $column . ' NOT IN (' . implode(', ', array_map($this->bound(...), $condition->values)) . ')',
            Operator::Contains, Operator::StartsWith, Operator::EndsWith => 'LOWER(' . $column . ') LIKE ' . $this->bound(self::pattern($condition->operator, is_string($value) ? $value : '')) . " ESCAPE '!'",
            default => $column . ' ' . self::comparison($condition->operator) . ' ' . $this->bound($value),
        };
    }

    private function bound(string|int|float|bool|DateTimeImmutable $value): string
    {
        return match (true) {
            is_bool($value) => ($this->bind)($value, ParameterType::BOOLEAN),
            is_int($value) => ($this->bind)($value, ParameterType::INTEGER),
            // With all its digits: PDO writes a float with those of `precision`, 14 in PHP's own php.ini.
            is_float($value) => ($this->bind)(json_encode($value, JSON_THROW_ON_ERROR), ParameterType::STRING),
            $value instanceof DateTimeImmutable => ($this->bind)($this->moment($value), ParameterType::STRING),
            default => ($this->bind)($value, ParameterType::STRING),
        };
    }

    /** For PostgreSQL with the offset: a timestamptz column reads it, a timestamp column ignores it. */
    private function moment(DateTimeImmutable $value): string
    {
        return $value->format('Y-m-d H:i:s' . ($value->format('v') === '000' ? '' : '.v') . ($this->platform instanceof PostgreSqlPlatform ? 'P' : ''));
    }

    private static function comparison(Operator $operator): string
    {
        return match ($operator) {
            Operator::Ne => '<>',
            Operator::Gt => '>',
            Operator::Gte => '>=',
            Operator::Lt => '<',
            Operator::Lte => '<=',
            default => '=',
        };
    }

    /** The LIKE pattern of a text match: lowercase, one letter for each letter as LOWER() writes it, its wildcards escaped with "!". */
    private static function pattern(Operator $operator, string $text): string
    {
        $escaped = strtr(mb_convert_case($text, MB_CASE_LOWER_SIMPLE, 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']);

        return match ($operator) {
            Operator::StartsWith => $escaped . '%',
            Operator::EndsWith => '%' . $escaped,
            default => '%' . $escaped . '%',
        };
    }
}
