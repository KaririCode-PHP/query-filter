<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;

/**
 * Transforms a trusted integer seek into the portable filter AST.
 *
 * Preconditions: the application guarantees non-null integer sort keys
 * and a unique immutable final key. The input query starts at offset zero.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: (new SeekQuery())->build(query: $query, page: $page, uniqueKey: 'id', limits: $limits);
 *
 * References: ADR-008.
 *
 * @api
 */
final readonly class SeekQuery
{
    public function build(Query $query, KeysetPage $page, string $uniqueKey, Limits $limits): Query
    {
        $sorts = $query->sorts;
        $last = $sorts[count($sorts) - 1] ?? null;

        if ($last === null || $last->field->name !== $uniqueKey || count($sorts) > $limits->maxSorts
            || $query->page->number !== 1 || $page->size > $limits->maxPageSize
            || $page->probeSize() > $limits->maxWindow) {
            throw UnsupportedQueryException::invalidSeekSize();
        }

        $targets = [];
        foreach ($sorts as $sort) {
            if ($sort->field->type !== FieldType::Integer || isset($targets[$sort->field->storedAs()])) {
                throw UnsupportedQueryException::invalidSeekBoundary();
            }
            $targets[$sort->field->storedAs()] = true;
        }

        if ($page->direction === SeekDirection::Backward) {
            $sorts = array_map(static fn(Sort $sort): Sort => new Sort(
                $sort->field,
                $sort->direction === Direction::Asc ? Direction::Desc : Direction::Asc,
            ), $sorts);
        }

        $filter = $query->filter;
        if ($page->boundary !== null) {
            $keys = $page->boundary->keys;
            if (count($keys) !== count($sorts)) {
                throw UnsupportedQueryException::invalidSeekBoundary();
            }
            $branches = [];
            $prefix = [];
            foreach ($sorts as $index => $sort) {
                $operator = $sort->direction === Direction::Asc ? Operator::Gt : Operator::Lt;
                $branch = [...$prefix, new Condition(field: $sort->field, operator: $operator, value: $keys[$index])];
                $branches[] = new Group(Logical::And, $branch);
                if ($index < count($sorts) - 1) {
                    $prefix[] = new Condition(field: $sort->field, operator: Operator::Eq, value: $keys[$index]);
                }
            }
            $seek = new Group(Logical::Or, $branches);
            $filter = $filter === null ? $seek : new Group(Logical::And, [$filter, $seek]);
        }

        return new Query(filter: $filter, sorts: $sorts, page: new Page(1, $page->probeSize()));
    }
}
