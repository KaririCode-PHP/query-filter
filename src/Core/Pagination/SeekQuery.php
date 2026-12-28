<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;

// ── Pagination: SeekQuery ────────────────────────────────────────────
// A seek turned into a query of the portable filter AST.
// ─────────────────────────────────────────────────────────────────────

/**
 * Transforms a trusted integer seek into the portable filter AST: the
 * filter of the query and the seek predicate joined by "and", every sort
 * reversed for a backward seek, and the first page one row longer than
 * the seek, the probe that tells whether more rows follow.
 *
 * Preconditions: the application guarantees non-null integer sort keys
 * and a unique immutable final key. The input query starts at offset zero.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\KeysetPage;
 * use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
 * use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
 * use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('id', FieldType::Integer, sortable: true)]);
 * $query = (new QueryParser($policy))->parse(['sort' => 'id']);
 * $page = new KeysetPage(size: 2, boundary: new SeekBoundary([2]));
 *
 * $seek = (new SeekQuery())->build($query, $page, uniqueKey: 'id', limits: $policy->limits);
 * $rows = (new ArrayFilter())->apply($seek, [['id' => 1], ['id' => 2], ['id' => 3], ['id' => 4]]);
 *
 * assert(array_column($rows, 'id') === [3, 4]);
 * assert($seek->page->size === 3);
 * ```
 *
 * References: ADR-008; SPEC-001 §4.1.
 *
 * @experimental
 */
final readonly class SeekQuery
{
    /**
     * @throws UnsupportedQueryException   4372 for sorts a seek cannot follow, a seek beyond the limits or a boundary of another arity
     * @throws OperatorNotAllowedException 4302 for a sort field that does not take the comparison of the seek
     */
    public function build(Query $query, KeysetPage $page, string $uniqueKey, Limits $limits): Query
    {
        $probe = self::probe(query: $query, page: $page, limits: $limits);
        $sorts = self::sorts(sorts: $query->sorts, uniqueKey: $uniqueKey, direction: $page->direction);
        $filter = $query->filter;

        if ($page->boundary !== null) {
            $seek = self::beyond(sorts: $sorts, boundary: $page->boundary);
            $filter = $filter === null ? $seek : new Group(Logical::And, [$filter, $seek]);
        }

        return new Query(filter: $filter, sorts: $sorts, page: $probe);
    }

    /** The first page, one row longer than the seek; the sorts, the size and the probe stay within the limits. */
    private static function probe(Query $query, KeysetPage $page, Limits $limits): Page
    {
        if ($query->page->number !== 1 || count($query->sorts) > $limits->maxSorts
            || $page->size > $limits->maxPageSize || $page->probeSize() > $limits->maxWindow) {
            throw UnsupportedQueryException::seekBeyondLimits();
        }

        return new Page(1, $page->probeSize());
    }

    /**
     * The sorts in the order of the traversal: integer fields with distinct
     * targets, the last of them the unique key.
     *
     * @param list<Sort> $sorts
     *
     * @return list<Sort>
     */
    private static function sorts(array $sorts, string $uniqueKey, SeekDirection $direction): array
    {
        $targets = array_map(static fn(Sort $sort): string => $sort->field->storedAs(), $sorts);

        if ($sorts === [] || $sorts[array_key_last($sorts)]->field->name !== $uniqueKey
            || !array_all($sorts, static fn(Sort $sort): bool => $sort->field->type === FieldType::Integer)
            || array_unique($targets) !== $targets) {
            throw UnsupportedQueryException::invalidSeekSorts();
        }

        return $direction === SeekDirection::Forward ? $sorts : array_map(self::reversed(...), $sorts);
    }

    private static function reversed(Sort $sort): Sort
    {
        return new Sort($sort->field, $sort->direction === Direction::Asc ? Direction::Desc : Direction::Asc);
    }

    /**
     * The rows past the boundary in the order of the sorts: for (a, b)
     * ascending, a > :a, or a = :a and b > :b. A key is compared for
     * equality only while a later key follows it.
     *
     * @param list<Sort> $sorts
     */
    private static function beyond(array $sorts, SeekBoundary $boundary): Group
    {
        $keys = $boundary->keys;

        if (count($keys) !== count($sorts)) {
            throw UnsupportedQueryException::invalidSeekBoundary();
        }

        $last = array_key_last($sorts);
        $branches = [];
        $equal = [];

        foreach ($sorts as $index => $sort) {
            $operator = $sort->direction === Direction::Asc ? Operator::Gt : Operator::Lt;
            $branches[] = new Group(Logical::And, [...$equal, new Condition(field: $sort->field, operator: $operator, value: $keys[$index])]);

            if ($index !== $last) {
                $equal[] = new Condition(field: $sort->field, operator: Operator::Eq, value: $keys[$index]);
            }
        }

        return new Group(Logical::Or, $branches);
    }
}
