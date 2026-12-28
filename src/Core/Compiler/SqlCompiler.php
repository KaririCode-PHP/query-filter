<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

use KaririCode\Database\Contract\Platform;
use KaririCode\Database\Contract\QueryBuilder;
use KaririCode\Database\Enum\ParameterType;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\Sql\Predicates;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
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
 * NULL sorts as the smallest value. A date travels in UTC as
 * `Y-m-d H:i:s`, with `.v` when it has milliseconds, which is how SQLite
 * compares dates kept as text; on PostgreSQL `+00:00` follows. A number
 * with a fraction travels as text with all its digits.
 *
 * Preconditions: the platform of the connection the SQL runs on
 * (`SqlitePlatform`, `MySqlPlatform`, `PostgreSqlPlatform`); a
 * kariricode/database connection holds it as `$connection->platform`.
 * The application adds its tenant or ownership scope to the builder with
 * where() or andWhere(), never orWhere(), which would widen the filter.
 *
 * Thread-safety: immutable.
 *
 * Side effects: apply() adds a predicate, parameters, sorts and the page
 * to the builder it is given.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Database\Core\Connection\ConnectionFactory;
 * use KaririCode\Database\ValueObject\ConnectionParams;
 * use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $connection = (new ConnectionFactory())->createConnection(
 *     new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'),
 * );
 * $connection->executeStatement('CREATE TABLE orders (id INTEGER, status TEXT)');
 * $connection->executeStatement("INSERT INTO orders VALUES (1, 'open'), (2, 'paid')");
 *
 * $policy = new FilterPolicy([new Field('status', FieldType::Text)]);
 * $query = (new QueryParser($policy))->parse(['filter' => ['status' => 'paid']]);
 *
 * $builder = $connection->createQueryBuilder()->select('id')->from('orders');
 * (new SqlCompiler($connection->platform))->apply($query, $builder);
 *
 * assert(array_column($builder->executeQuery()->fetchAllAssociative(), 'id') === [2]);
 * ```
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
     * @throws UnsupportedQueryException 4372 for a filter node that is neither a Condition nor a Group
     */
    public function apply(Query $query, QueryBuilder $builder): QueryBuilder
    {
        $predicates = new Predicates($this->platform, static fn(string|int|float|bool $value, ParameterType $type): string => $builder->createNamedParameter($value, $type->value));

        if ($query->filter !== null) {
            $builder->andWhere($predicates->of($query->filter));
        }

        foreach ($query->sorts as $sort) {
            $builder->addOrderBy($predicates->column($sort->field), $predicates->direction($sort->direction));
        }

        return $builder->setMaxResults($query->page->size)->setFirstResult($query->page->offset());
    }

    /**
     * @throws UnsupportedQueryException 4372 for a filter node that is neither a Condition nor a Group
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
            orderBy: implode(', ', array_map(static fn(Sort $sort): string => $predicates->column($sort->field) . ' ' . $predicates->direction($sort->direction), $query->sorts)),
            limit: $query->page->size,
            offset: $query->page->offset(),
        );
    }
}
