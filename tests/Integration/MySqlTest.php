<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\Database\Core\Connection\DefaultConnection;
use KaririCode\Database\DsnParser;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The scenarios on MySQL or MariaDB, named by QUERY_FILTER_MYSQL_URL
 * (`mysql://kc:kc@127.0.0.1:3306/kc_test`); the texts in
 * `utf8mb4_bin`, dates as `DATETIME(3)` in UTC. Without the variable, the
 * suite is skipped.
 */
#[CoversClass(SqlCompiler::class)]
final class MySqlTest extends SqlTestCase
{
    #[\Override]
    protected static function open(): DefaultConnection
    {
        $url = getenv('QUERY_FILTER_MYSQL_URL');

        if (!is_string($url) || $url === '') {
            self::markTestSkipped('QUERY_FILTER_MYSQL_URL names no MySQL or MariaDB server.');
        }

        return self::factory()->createConnection((new DsnParser())->parse($url));
    }

    #[\Override]
    protected static function table(): string
    {
        $text = 'VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin';

        return "CREATE TABLE qf_orders (id INT PRIMARY KEY, status {$text}, customer {$text}, total DOUBLE, items INT, paid BOOLEAN, created_at DATETIME(3), note {$text}, city {$text})";
    }
}
