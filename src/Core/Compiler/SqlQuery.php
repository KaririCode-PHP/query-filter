<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Compiler;

// ── Compiler: SqlQuery ───────────────────────────────────────────────
// A query compiled to SQL fragments and their parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * What SqlCompiler::compile() writes: the predicate for a WHERE clause
 * (empty without a filter) with named placeholders (`:qf1`, `:qf2`, …),
 * their values and kariricode/database parameter types, the ORDER BY list
 * (empty without a sort), and the limit and offset of the page. The SQL
 * holds no value: only placeholders, the policy's quoted columns and
 * keywords.
 *
 * Preconditions: none; SqlCompiler builds it.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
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
 * $sql = (new SqlCompiler($connection->platform))->compile($query);
 * $where = $sql->where === '' ? '' : " WHERE {$sql->where}";   // empty without a filter
 * $rows = $connection->executeQuery(
 *     "SELECT id FROM orders{$where} LIMIT {$sql->limit}",
 *     $sql->parameters,
 *     $sql->types,
 * )->fetchAllAssociative();
 *
 * assert($sql->parameters === ['qf1' => 'paid']);   // the value is never part of the SQL text
 * assert(array_column($rows, 'id') === [2]);
 * ```
 *
 * References: ADR-004; SPEC-001 §5.1.
 *
 * @api
 */
final readonly class SqlQuery
{
    /**
     * @param array<string, string|int|float|bool> $parameters by placeholder name, without the colon; a float and a date are text
     * @param array<string, int>                   $types      kariricode/database ParameterType values, by the same names: bind each parameter with its type
     */
    public function __construct(
        public string $where,
        public array $parameters,
        public array $types,
        public string $orderBy,
        public int $limit,
        public int $offset,
    ) {}
}
