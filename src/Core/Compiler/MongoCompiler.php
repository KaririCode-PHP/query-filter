<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\ExtensionMissingException;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use MongoDB\BSON\UTCDateTime;

// ── Compiler: MongoCompiler ──────────────────────────────────────────
// A query as a MongoDB filter document, for kariricode/nosql.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes the filter with MongoDB's query operators, values as BSON values
 * and never as operators: `$eq`, `$gt`…`$lte`, `$in`; `ne` and `nin`
 * become `$nin` with null added, so they never match an absent or null
 * field, as in SQL; text matches become `$regex` of the quoted text with
 * the `i` option; `exists` true becomes `$ne: null` and false `$eq: null`.
 * Every group is an explicit `$and` or `$or`, so two conditions on one
 * path never merge. Dates become `MongoDB\BSON\UTCDateTime`, which needs
 * ext-mongodb. MongoDB sorts an absent or null field as the smallest
 * value, the order the other compilers follow.
 *
 * Preconditions: ext-mongodb for a query with dates.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('total', FieldType::Number, sortable: true)]);
 * $query = (new QueryParser($policy))->parse(['filter' => ['total' => ['gte' => '100']]]);
 *
 * $mongo = (new MongoCompiler())->compile($query);
 *
 * assert($mongo->filter === ['total' => ['$gte' => 100.0]]);
 * ```
 *
 * References: ADR-003; MongoDB manual, "Query and Projection Operators"
 * and "$regex"; OWASP ASVS 5.0 V1.2.4.
 *
 * @api
 */
final readonly class MongoCompiler
{
    /**
     * @throws UnsupportedQueryException 4372 for a filter node that is neither a Condition nor a Group
     * @throws ExtensionMissingException 4371 for a date without ext-mongodb
     */
    public function compile(Query $query): MongoQuery
    {
        $sort = [];

        foreach ($query->sorts as $key) {
            $sort[$key->field->storedAs()] = $key->direction === Direction::Desc ? -1 : 1;
        }

        return new MongoQuery(
            filter: $query->filter === null ? [] : self::node($query->filter),
            sort: $sort,
            skip: $query->page->offset(),
            limit: $query->page->size,
        );
    }

    /** @return array<string, mixed> */
    private static function node(Node $node): array
    {
        return match (true) {
            $node instanceof Group => ['$' . $node->logical->value => array_map(self::node(...), $node->children)],
            $node instanceof Condition => [$node->field->storedAs() => self::operation($node)],
            default => throw UnsupportedQueryException::foreignNode(),
        };
    }

    /** @return array<string, mixed> */
    private static function operation(Condition $condition): array
    {
        $values = array_map(self::bson(...), $condition->values);

        return match ($condition->operator) {
            Operator::Exists => $values[0] === true ? ['$ne' => null] : ['$eq' => null],
            Operator::In => ['$in' => $values],
            Operator::Ne, Operator::Nin => ['$nin' => [...$values, null]],
            Operator::Contains, Operator::StartsWith, Operator::EndsWith => ['$regex' => self::pattern($condition->operator, $condition->values[0]), '$options' => 'i'],
            default => ['$' . $condition->operator->value => $values[0]],
        };
    }

    /** The regular expression of a text match: the text quoted, anchored as the operator asks. */
    private static function pattern(Operator $operator, string|int|float|bool|DateTimeImmutable $text): string
    {
        $quoted = preg_quote(is_string($text) ? $text : '');

        return match ($operator) {
            Operator::StartsWith => '^' . $quoted,
            Operator::EndsWith => $quoted . '\z',
            default => $quoted,
        };
    }

    private static function bson(string|int|float|bool|DateTimeImmutable $value): mixed
    {
        if (!$value instanceof DateTimeImmutable) {
            return $value;
        }

        return class_exists(UTCDateTime::class) ? new UTCDateTime($value) : throw ExtensionMissingException::mongodbForDates();
    }
}
