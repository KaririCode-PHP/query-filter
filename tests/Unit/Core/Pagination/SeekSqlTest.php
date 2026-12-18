<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Pagination;

use KaririCode\Database\Contract\Platform;
use KaririCode\Database\Core\Platform\MySqlPlatform;
use KaririCode\Database\Core\Platform\PostgreSqlPlatform;
use KaririCode\Database\Core\Platform\SqlitePlatform;
use KaririCode\Database\ValueObject\PlatformVersion;
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SeekQuery::class)]
#[CoversClass(SqlCompiler::class)]
final class SeekSqlTest extends TestCase
{
    /** @return iterable<string, array{Platform, string}> */
    public static function platforms(): iterable
    {
        yield 'SQLite' => [new SqlitePlatform(new PlatformVersion('sqlite', 3)), '"'];
        yield 'MySQL' => [new MySqlPlatform(new PlatformVersion('mysql', 8)), '`'];
        yield 'PostgreSQL' => [new PostgreSqlPlatform(new PlatformVersion('postgresql', 16)), '"'];
    }

    #[Test]
    #[DataProvider('platforms')]
    public function seekUsesBoundParameters(Platform $platform, string $quote): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('rank', FieldType::Integer, sortable: true), Direction::Desc),
            new Sort(new Field('id', FieldType::Integer, sortable: true)),
        ]);
        $seek = (new SeekQuery())->build($query, new KeysetPage(2, new SeekBoundary([10, 5])), 'id', new Limits());
        $sql = (new SqlCompiler($platform))->compile($seek);
        self::assertSame(['qf1' => 10, 'qf2' => 10, 'qf3' => 5], $sql->parameters);
        self::assertSame(['qf1' => 1, 'qf2' => 1, 'qf3' => 1], $sql->types);
        self::assertStringContainsString($quote . 'rank' . $quote . ' < :qf1', $sql->where);
        self::assertStringContainsString($quote . 'id' . $quote . ' > :qf3', $sql->where);
        self::assertSame([3, 0], [$sql->limit, $sql->offset]);
    }
}
