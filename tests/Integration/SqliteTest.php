<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use DateTimeImmutable;
use KaririCode\Database\Connection\ConnectionFactory;
use KaririCode\Database\Contract\Connection;
use KaririCode\Database\Platform\SqlitePlatform;
use KaririCode\Database\ValueObject\ConnectionParams;
use KaririCode\Database\ValueObject\PlatformVersion;
use KaririCode\QueryFilter\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\Tests\Support\Orders;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * The scenarios on SQLite, in memory, through kariricode/database: once
 * with SqlCompiler::apply() on a QueryBuilder, and once with the SQL that
 * SqlCompiler::compile() writes, run by executeQuery(). Dates are stored
 * as UTC text, `Y-m-d H:i:s`, as SPEC-001 §5.1 asks of SQLite.
 */
#[CoversClass(SqlCompiler::class)]
final class SqliteTest extends BackendTestCase
{
    private static ?Connection $connection = null;

    #[Test]
    public function compileWritesTheSameQueryAsApply(): void
    {
        $query = (new \KaririCode\QueryFilter\QueryParser(Orders::policy()))->parse(['filter' => ['or' => [['customer' => ['contains' => 'ANA']], ['total' => ['lt' => '15']]]], 'sort' => '-total,id', 'page' => ['size' => '3']]);
        $compiled = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile($query);
        $sql = 'SELECT id FROM orders WHERE ' . $compiled->where . ' ORDER BY ' . $compiled->orderBy . " LIMIT {$compiled->limit} OFFSET {$compiled->offset}";
        $rows = self::connection()->executeQuery($sql, $compiled->parameters, $compiled->types)->fetchAllAssociative();

        self::assertSame([7, 1, 12], array_map(static fn(array $row): mixed => $row['id'], $rows));
        self::assertSame($this->idsFor($query), array_map(static fn(array $row): mixed => $row['id'], $rows));
    }

    #[\Override]
    protected function idsFor(Query $query): array
    {
        $builder = self::connection()->createQueryBuilder()->select('id')->from('orders');
        (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->apply($query, $builder);

        return array_map(static fn(array $row): mixed => $row['id'], $builder->executeQuery()->fetchAllAssociative());
    }

    private static function connection(): Connection
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $connection = (new ConnectionFactory())->createConnection(new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'));
        $connection->executeStatement('CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, customer TEXT, total REAL, items INTEGER, paid INTEGER, created_at TEXT, note TEXT, city TEXT)');

        foreach (Orders::rows() as $row) {
            $created = $row['created_at'];
            $connection->executeStatement(
                'INSERT INTO orders (id, status, customer, total, items, paid, created_at, note, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$row['id'], $row['status'], $row['customer'], $row['total'], $row['items'], isset($row['paid']) ? (int) $row['paid'] : null, $created instanceof DateTimeImmutable ? $created->format('Y-m-d H:i:s') : null, $row['note'] ?? null, $row['city'] ?? null],
            );
        }

        return self::$connection = $connection;
    }
}
