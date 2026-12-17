<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter;

use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Exception\InvalidQueryException;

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
 *     $query = (new QueryParser($policy))->parse(['filter' => ['status' => 'paid'], 'sort' => '-total']);
 *     $query->page->size; // the policy's default page size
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
     * @throws InvalidQueryException 4308 for sorts that are not a list of Sort, or a field sorted twice
     */
    public function __construct(
        public ?Node $filter = null,
        array $sorts = [],
        public Page $page = new Page(),
    ) {
        if (!array_is_list($sorts)) {
            throw InvalidQueryException::invalidSort('must be a list of sorts');
        }

        $names = array_map(self::name(...), $sorts);

        if (count(array_unique($names)) !== count($names)) {
            throw InvalidQueryException::invalidSort('names each field once');
        }

        $this->sorts = $sorts;
    }

    private static function name(mixed $sort): string
    {
        return $sort instanceof Sort ? $sort->field->name : throw InvalidQueryException::invalidSort('must be a list of sorts');
    }
}
