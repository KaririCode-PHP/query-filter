<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use DateTimeImmutable;
use KaririCode\Database\Core\Connection\ConnectionFactory;
use KaririCode\Database\Core\Connection\DefaultConnection;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;
use KaririCode\QueryFilter\Tests\Support\Orders;
use PHPUnit\Framework\Attributes\Test;

/**
 * The scenarios on a SQL database through kariricode/database: each one
 * with SqlCompiler::apply() on a QueryBuilder, and one with the SQL that
 * SqlCompiler::compile() writes. The table holds the rows of Orders, with
 * dates in UTC and booleans as 1 and 0; texts use a binary collation, the
 * order every other target keeps (SPEC-001 §6).
 */
abstract class SqlTestCase extends BackendTestCase
{
    /** @var array<string, DefaultConnection> the connection of each database's suite */
    private static array $connections = [];

    /** A connection to the database, or a skipped test without one. */
    abstract protected static function open(): DefaultConnection;

    /** The CREATE TABLE of `qf_orders` in the database's dialect. */
    abstract protected static function table(): string;

    #[\Override]
    protected function setUp(): void
    {
        self::connection();
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        if (isset(self::$connections[static::class])) {
            self::$connections[static::class]->executeStatement('DROP TABLE IF EXISTS qf_orders');
            unset(self::$connections[static::class]);
        }
    }

    #[Test]
    public function compileWritesWhatApplyDoes(): void
    {
        $query = (new QueryParser(Orders::policy()))->parse(['filter' => ['or' => [['customer' => ['contains' => 'ANA']], ['total' => ['lt' => '15']]]], 'sort' => '-total,id', 'page' => ['size' => '3']]);
        $compiled = (new SqlCompiler(self::connection()->platform))->compile($query);
        $sql = "SELECT id FROM qf_orders WHERE {$compiled->where} ORDER BY {$compiled->orderBy} LIMIT {$compiled->limit} OFFSET {$compiled->offset}";

        self::assertSame([7, 1, 12], self::ids(self::connection()->executeQuery($sql, $compiled->parameters, $compiled->types)->fetchAllAssociative()));
        self::assertSame([7, 1, 12], $this->idsFor($query));
    }

    #[Test]
    public function aNumberIsComparedWithAllItsDigits(): void
    {
        $connection = self::connection();
        $connection->executeStatement('DROP TABLE IF EXISTS qf_numbers');
        $connection->executeStatement('CREATE TABLE qf_numbers (id INTEGER, amount NUMERIC(20, 2))');
        $connection->executeStatement("INSERT INTO qf_numbers VALUES (1, '1234567890123.45'), (2, '1234567890123.40'), (3, '100')");
        $parser = new QueryParser(new FilterPolicy([new Field('amount', FieldType::Number)]));
        $ids = static function (string $amount) use ($connection, $parser): array {
            $builder = $connection->createQueryBuilder()->select('id')->from('qf_numbers');
            (new SqlCompiler($connection->platform))->apply($parser->parse(['filter' => ['amount' => $amount]]), $builder);

            return self::ids($builder->executeQuery()->fetchAllAssociative());
        };

        self::assertSame([[1], [3]], [$ids('1234567890123.45'), $ids('100.0')]);
        $connection->executeStatement('DROP TABLE qf_numbers');
    }

    /** @return list<mixed> */
    #[\Override]
    protected function idsFor(Query $query): array
    {
        $builder = self::connection()->createQueryBuilder()->select('id')->from('qf_orders');
        (new SqlCompiler(self::connection()->platform))->apply($query, $builder);

        return self::ids($builder->executeQuery()->fetchAllAssociative());
    }

    protected static function factory(): ConnectionFactory
    {
        return new ConnectionFactory();
    }

    protected static function connection(): DefaultConnection
    {
        if (isset(self::$connections[static::class])) {
            return self::$connections[static::class];
        }

        $connection = static::open();
        $connection->executeStatement('DROP TABLE IF EXISTS qf_orders');
        $connection->executeStatement(static::table());

        foreach (Orders::rows() as $row) {
            $created = $row['created_at'] ?? null;
            $connection->executeStatement(
                'INSERT INTO qf_orders (id, status, customer, total, items, paid, created_at, note, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$row['id'], $row['status'], $row['customer'], $row['total'], $row['items'], is_bool($row['paid'] ?? null) ? (int) $row['paid'] : null, $created instanceof DateTimeImmutable ? Orders::sql($created) : null, $row['note'] ?? null, $row['city'] ?? null],
            );
        }

        return self::$connections[static::class] = $connection;
    }

    /**
     * The ids of the rows, as integers whatever type the driver returns them in.
     *
     * @param array<array-key, array<string, mixed>> $rows
     *
     * @return list<mixed>
     */
    protected static function ids(array $rows): array
    {
        return array_map(static fn(array $row): mixed => match (true) {
            is_int($row['id'] ?? null) => $row['id'],
            is_string($row['id'] ?? null) => (int) $row['id'],
            default => null,
        }, array_values($rows));
    }
}
