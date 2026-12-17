<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\Database\Core\Connection\DefaultConnection;
use KaririCode\Database\ValueObject\ConnectionParams;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use PHPUnit\Framework\Attributes\CoversClass;

/** The scenarios on SQLite, in memory: dates as UTC text, `Y-m-d H:i:s`, as SPEC-001 §5.1 asks. */
#[CoversClass(SqlCompiler::class)]
final class SqliteTest extends SqlTestCase
{
    #[\Override]
    protected static function open(): DefaultConnection
    {
        return self::factory()->createConnection(new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'));
    }

    #[\Override]
    protected static function table(): string
    {
        return 'CREATE TABLE qf_orders (id INTEGER PRIMARY KEY, status TEXT, customer TEXT, total REAL, items INTEGER, paid INTEGER, created_at TEXT, note TEXT, city TEXT)';
    }
}
