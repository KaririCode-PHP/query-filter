<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter;

use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Parser\Filters;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Exception\InvalidPageException;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\InvalidSortException;

// ── QueryParser ──────────────────────────────────────────────────────
// Reads `filter`, `sort` and `page` from a request, against a policy.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns the query parameters of a request (`$request->getQueryParams()`,
 * `$_GET`, or a decoded JSON object of the same shape) into a Query,
 * refusing anything the policy does not allow with InvalidQueryException
 * (4300–4309), which a REST API answers with 400:
 *
 * - `filter`: fields and the groups `and` and `or` (SPEC-001 §3);
 * - `sort`: sortable fields in priority order, descending with a leading
 *   minus (`sort=-created_at,id`); the policy's default sort without it;
 * - `page`: `page[number]` from 1 and `page[size]`, within the limits.
 *
 * Other parameters are left to the application.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable; one parser serves every request of a policy.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([
 *     new Field('status', FieldType::Text),
 *     new Field('total', FieldType::Number, sortable: true),
 * ]);
 *
 * $query = (new QueryParser($policy))->parse([   // as in $_GET
 *     'filter' => ['status' => ['in' => 'paid,refunded'], 'total' => ['gte' => '100']],
 *     'sort' => '-total',
 *     'page' => ['number' => '2', 'size' => '50'],
 * ]);
 *
 * assert($query->page->offset() === 50);
 * assert($query->sorts[0]->field->name === 'total');
 * ```
 *
 * References: ADR-002; JSON:API 1.1, "Fetching Data"; SPEC-001 §3 and §4.
 *
 * @api
 */
final readonly class QueryParser
{
    private Filters $filters;

    public function __construct(private FilterPolicy $policy)
    {
        $this->filters = new Filters($policy);
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @throws InvalidQueryException 4300–4309 for a query the policy does not allow
     */
    public function parse(array $parameters): Query
    {
        return new Query(
            filter: array_key_exists('filter', $parameters) ? $this->filters->read($parameters['filter']) : null,
            sorts: array_key_exists('sort', $parameters) ? $this->sorts($parameters['sort']) : $this->policy->defaultSort,
            page: $this->page($parameters['page'] ?? []),
        );
    }

    /** @return list<Sort> */
    private function sorts(mixed $sort): array
    {
        $keys = is_string($sort) ? explode(',', $sort, min($this->policy->limits->maxSorts, PHP_INT_MAX - 2) + 2) : $sort;

        if (!is_array($keys) || $keys === [] || !array_is_list($keys)) {
            throw InvalidSortException::malformed();
        }

        if (count($keys) > $this->policy->limits->maxSorts) {
            throw InvalidSortException::aboveLimit($this->policy->limits->maxSorts);
        }

        return array_map($this->sort(...), $keys);
    }

    private function sort(mixed $key): Sort
    {
        $descending = is_string($key) && str_starts_with($key, '-');
        $name = is_string($key) ? ($descending ? substr($key, 1) : $key) : '';
        $field = $this->policy->fields[$name] ?? throw InvalidSortException::unknownField($name);

        return new Sort($field, $descending ? Direction::Desc : Direction::Asc);
    }

    private function page(mixed $page): Page
    {
        $limits = $this->policy->limits;

        if (!is_array($page) || array_diff(array_keys($page), ['number', 'size']) !== []) {
            throw InvalidPageException::unknownMember();
        }

        $number = self::count($page['number'] ?? 1) ?? throw InvalidPageException::numberNotCount();
        $size = self::count($page['size'] ?? $limits->defaultPageSize) ?? throw InvalidPageException::sizeNotCount();

        return match (true) {
            $size > $limits->maxPageSize => throw InvalidPageException::sizeAboveLimit($limits->maxPageSize),
            $number > intdiv($limits->maxWindow, $size) => throw InvalidPageException::beyondWindow($limits->maxWindow),
            default => new Page($number, $size),
        };
    }

    /** A whole number from 1, as an int or its decimal text; null otherwise. */
    private static function count(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        return is_string($value) && preg_match('/\A[1-9][0-9]{0,8}\z/', $value) === 1 ? (int) $value : null;
    }
}
