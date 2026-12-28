<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;

// ── Compiler: ElasticsearchCompiler ──────────────────────────────────
// A query as a search body for Elasticsearch and OpenSearch.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes the body of a `_search` request in filter context, so results
 * are not scored: `term`, `terms`, `range`, `exists`, and for text matches
 * `wildcard` and `prefix` with `case_insensitive`, whose `*`, `?` and `\`
 * are escaped. `ne` and `nin` also require the field to exist, so they
 * never match a document without it, as in SQL. `and` is a `bool` filter,
 * `or` a `bool` should with `minimum_should_match: 1`. Dates travel as
 * RFC 3339 in UTC, to the millisecond. A sort puts documents without the
 * field first ascending and last descending (`missing`), as the other
 * compilers do. Text matches and sorts on text need keyword fields:
 * point the field's target at one (`status.keyword`).
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text, target: 'status.keyword')]);
 * $query = (new QueryParser($policy))->parse(['filter' => ['status' => 'paid']]);
 *
 * $body = (new ElasticsearchCompiler())->compile($query);   // the body of a _search request
 *
 * assert($body['query'] === ['bool' => ['filter' => [['term' => ['status.keyword' => 'paid']]]]]);
 * assert($body['from'] === 0 && $body['size'] === 20);
 * ```
 *
 * References: ADR-003; Elasticsearch Query DSL: "Term-level queries",
 * "Boolean query", "Wildcard query"; OWASP ASVS 5.0 V1.2.4.
 *
 * @api
 */
final readonly class ElasticsearchCompiler
{
    /**
     * @return array{query: array<string, mixed>, sort: list<array<string, array{order: string, missing: string}>>, from: int, size: int}
     *
     * @throws UnsupportedQueryException 4372 for a filter node that is neither a Condition nor a Group
     */
    public function compile(Query $query): array
    {
        return [
            'query' => $query->filter === null ? ['match_all' => (object) []] : ['bool' => ['filter' => [self::node($query->filter)]]],
            'sort' => array_map(static fn(Sort $sort): array => [$sort->field->storedAs() => ['order' => $sort->direction->value, 'missing' => $sort->direction === Direction::Asc ? '_first' : '_last']], $query->sorts),
            'from' => $query->page->offset(),
            'size' => $query->page->size,
        ];
    }

    /** @return array<string, mixed> */
    private static function node(Node $node): array
    {
        return match (true) {
            $node instanceof Group && $node->logical === Logical::And => ['bool' => ['filter' => array_map(self::node(...), $node->children)]],
            $node instanceof Group => ['bool' => ['should' => array_map(self::node(...), $node->children), 'minimum_should_match' => 1]],
            $node instanceof Condition => self::condition($node),
            default => throw UnsupportedQueryException::foreignNode(),
        };
    }

    /** @return array<string, mixed> */
    private static function condition(Condition $condition): array
    {
        $field = $condition->field->storedAs();
        $values = array_map(self::json(...), $condition->values);

        return match ($condition->operator) {
            Operator::Eq => ['term' => [$field => $values[0]]],
            Operator::Ne => self::present($field, ['term' => [$field => $values[0]]]),
            Operator::In => ['terms' => [$field => $values]],
            Operator::Nin => self::present($field, ['terms' => [$field => $values]]),
            Operator::Exists => $values[0] === true ? ['exists' => ['field' => $field]] : ['bool' => ['must_not' => [['exists' => ['field' => $field]]]]],
            Operator::StartsWith => ['prefix' => [$field => ['value' => $values[0], 'case_insensitive' => true]]],
            Operator::Contains, Operator::EndsWith => ['wildcard' => [$field => ['value' => self::wildcard($condition->operator, $values[0]), 'case_insensitive' => true]]],
            default => ['range' => [$field => [$condition->operator->value => $values[0]]]],
        };
    }

    /**
     * The field exists and the query does not match: how `ne` and `nin` leave out documents without the field.
     *
     * @param array<string, mixed> $excluded
     *
     * @return array<string, mixed>
     */
    private static function present(string $field, array $excluded): array
    {
        return ['bool' => ['filter' => [['exists' => ['field' => $field]]], 'must_not' => [$excluded]]];
    }

    private static function wildcard(Operator $operator, string|int|float|bool $text): string
    {
        $escaped = strtr(is_string($text) ? $text : '', ['\\' => '\\\\', '*' => '\\*', '?' => '\\?']);

        return $operator === Operator::Contains ? '*' . $escaped . '*' : '*' . $escaped;
    }

    private static function json(string|int|float|bool|DateTimeImmutable $value): string|int|float|bool
    {
        return $value instanceof DateTimeImmutable ? $value->format('Y-m-d\TH:i:s.v\Z') : $value;
    }
}
