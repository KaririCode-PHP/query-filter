<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\Database\Core\Connection\DefaultConnection;
use KaririCode\Database\DsnParser;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The scenarios on PostgreSQL, named by QUERY_FILTER_PGSQL_URL
 * (`pgsql://kc:kc@127.0.0.1:5432/kc_test`); the texts in the "C"
 * collation, dates as `timestamp(3)` in UTC. Without the variable, the
 * suite is skipped.
 */
#[CoversClass(SqlCompiler::class)]
final class PostgreSqlTest extends SqlTestCase
{
    #[\Override]
    protected static function open(): DefaultConnection
    {
        $url = getenv('QUERY_FILTER_PGSQL_URL');

        if (!is_string($url) || $url === '') {
            self::markTestSkipped('QUERY_FILTER_PGSQL_URL names no PostgreSQL server.');
        }

        return self::factory()->createConnection((new DsnParser())->parse($url));
    }

    #[\Override]
    protected static function table(): string
    {
        $text = 'TEXT COLLATE "C"';

        return "CREATE TABLE qf_orders (id INTEGER PRIMARY KEY, status {$text}, customer {$text}, total DOUBLE PRECISION, items INTEGER, paid BOOLEAN, created_at TIMESTAMP(3), note {$text}, city {$text})";
    }
}
