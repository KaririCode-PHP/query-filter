<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter;

use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Exception\InvalidSortException;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;

// ── Query ────────────────────────────────────────────────────────────
// A filter, its sort and its page, checked against a policy.
// ─────────────────────────────────────────────────────────────────────

/**
 * What QueryParser returns and the compilers take: the filter tree (null
 * when the client asked for none), the sorts in priority order, and the
 * page. The compilers turn it into SQL, a MongoDB filter, an
 * Elasticsearch body, or apply it to rows in memory.
 *
 * Preconditions: a list of sorts, each field once.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Condition;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text)]);
 * $query = (new QueryParser($policy))->parse(['filter' => ['status' => 'paid']]);
 *
 * assert($query->filter instanceof Condition && $query->filter->values === ['paid']);
 * assert($query->sorts === [] && $query->page->size === 20);
 * ```
 *
 * References: ADR-001; SPEC-001 §1.
 *
 * @api
 */
final readonly class Query
{
    /** @var list<Sort> */
    public array $sorts;

    /**
     * @param list<Sort> $sorts
     *
     * @throws UnsupportedQueryException 4372 for sorts that are not a list of Sort
     * @throws InvalidSortException      4308 for a field sorted twice
     */
    public function __construct(
        public ?Node $filter = null,
        array $sorts = [],
        public Page $page = new Page(),
    ) {
        if (!array_is_list($sorts)) {
            throw UnsupportedQueryException::sortsNotAList();
        }

        $names = array_map(self::name(...), $sorts);
        $twice = array_diff_key($names, array_unique($names));

        if ($twice !== []) {
            throw InvalidSortException::fieldTwice(reset($twice));
        }

        $this->sorts = $sorts;
    }

    private static function name(mixed $sort): string
    {
        return $sort instanceof Sort ? $sort->field->name : throw UnsupportedQueryException::sortsNotAList();
    }
}
