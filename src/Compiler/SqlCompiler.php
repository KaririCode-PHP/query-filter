<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Compiler;

use KaririCode\Database\Contract\Platform;
use KaririCode\Database\Contract\QueryBuilder;
use KaririCode\Database\Enum\ParameterType;
use KaririCode\QueryFilter\Ast\Sort;
use KaririCode\QueryFilter\Compiler\Sql\Predicates;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Query;

// ── Compiler: SqlCompiler ────────────────────────────────────────────
// A query as SQL for kariricode/database: SQLite, MySQL, PostgreSQL.
// ─────────────────────────────────────────────────────────────────────

/**
 * Applies a query to a kariricode/database QueryBuilder, or compiles it to
 * an SqlQuery for SQL of the application's own. Values only ever travel
 * as parameters (`createNamedParameter()` on a builder, `:qfN` otherwise);
 * columns are the policy's targets, quoted by the platform of the
 * connection. The meaning of each operator is the one every compiler
 * shares (ADR-003): `ne` and `nin` never match NULL, text matches ignore
 * letter case through `LOWER()`, `exists` is `IS NOT NULL` or `IS NULL`.
 * A date travels in UTC as `Y-m-d H:i:s`, with `.u` when it has
 * fractions of a second, which is how SQLite compares dates as text.
 *
 * Preconditions: the platform of the connection the SQL runs on
 * (`SqlitePlatform`, `MySqlPlatform`, `PostgreSqlPlatform`).
 *
 * Thread-safety: immutable.
 *
 * Side effects: apply() adds a predicate, parameters, sorts and the page
 * to the builder it is given.
 *
 * Example:
 *
 *     $builder = $connection->createQueryBuilder()->select('*')->from('orders', 'o');
 *     (new SqlCompiler(new PostgreSqlPlatform()))->apply($query, $builder);
 *     $rows = $builder->executeQuery()->fetchAllAssociative();
 *
 * References: ADR-003; ADR-004; kariricode/database, QueryBuilder and
 * Platform; OWASP ASVS 5.0 V1.2.4.
 *
 * @api
 */
final readonly class SqlCompiler
{
    public function __construct(private Platform $platform) {}

    /**
     * @throws InvalidQueryException 4300 for a filter node that is neither a Condition nor a Group
     */
    public function apply(Query $query, QueryBuilder $builder): QueryBuilder
    {
        $predicates = new Predicates($this->platform, static fn(string|int|float|bool $value, ParameterType $type): string => $builder->createNamedParameter($value, $type->value));

        if ($query->filter !== null) {
            $builder->andWhere($predicates->of($query->filter));
        }

        foreach ($query->sorts as $sort) {
            $builder->addOrderBy($predicates->column($sort->field), strtoupper($sort->direction->value));
        }

        return $builder->setMaxResults($query->page->size)->setFirstResult($query->page->offset());
    }

    /**
     * @throws InvalidQueryException 4300 for a filter node that is neither a Condition nor a Group
     */
    public function compile(Query $query): SqlQuery
    {
        $parameters = [];
        $types = [];
        $predicates = new Predicates($this->platform, static function (string|int|float|bool $value, ParameterType $type) use (&$parameters, &$types): string {
            $name = 'qf' . (count($parameters) + 1);
            $parameters[$name] = $value;
            $types[$name] = $type->value;

            return ':' . $name;
        });
        $where = $query->filter === null ? '' : $predicates->of($query->filter);

        return new SqlQuery(
            where: $where,
            parameters: $parameters,
            types: $types,
            orderBy: implode(', ', array_map(static fn(Sort $sort): string => $predicates->column($sort->field) . ' ' . strtoupper($sort->direction->value), $query->sorts)),
            limit: $query->page->size,
            offset: $query->page->offset(),
        );
    }
}
