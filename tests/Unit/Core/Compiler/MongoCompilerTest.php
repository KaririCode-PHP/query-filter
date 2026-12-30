<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Compiler;

use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;
use KaririCode\QueryFilter\Core\Compiler\MongoQuery;
use KaririCode\QueryFilter\Exception\ExtensionMissingException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\Tests\Support\CompilerFixture;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(MongoCompiler::class)]
#[CoversClass(MongoQuery::class)]
final class MongoCompilerTest extends TestCase
{
    #[Test]
    #[RequiresPhpExtension('mongodb')]
    public function everyOperatorBecomesAQueryOperatorAndGroupsStayExplicit(): void
    {
        $query = (new MongoCompiler())->compile(CompilerFixture::query());
        $filter = $query->filter;

        self::assertSame(['total' => -1, 'c.full_name' => 1], $query->sort);
        self::assertSame([10, 10], [$query->skip, $query->limit]);
        self::assertSame(['$and'], array_keys($filter));
        self::assertIsArray($filter['$and']);
        [$in, $ne, $gte, $or, $lt, $gt, $exists, $nin] = $filter['$and'];
        self::assertSame(['status' => ['$in' => ['paid', 'open']]], $in);
        self::assertSame(['status' => ['$nin' => ['x', null]]], $ne);
        self::assertSame(['total' => ['$gte' => 10.5]], $gte);
        self::assertSame(['$or' => [
            ['c.full_name' => ['$regex' => '50%_off\\!', '$options' => 'i']],
            ['paid' => ['$eq' => true]],
            ['c.full_name' => ['$regex' => '^Ab', '$options' => 'i']],
            ['c.full_name' => ['$regex' => 'z\\z', '$options' => 'i']],
        ]], $or);
        self::assertEquals(['created_at' => ['$lt' => new UTCDateTime(1_777_629_600_250)]], $lt);
        self::assertEquals(['created_at' => ['$gt' => new UTCDateTime(1_767_225_600_000)]], $gt);
        self::assertSame(['id' => ['$ne' => null]], $exists);
        self::assertSame(['id' => ['$nin' => [1, 2, null]]], $nin);
    }

    #[Test]
    public function aQueryWithoutFilterOrSortMatchesEverything(): void
    {
        $query = (new MongoCompiler())->compile(new Query());

        self::assertSame([[], [], 0, 20], [$query->filter, $query->sort, $query->skip, $query->limit]);
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>}> */
    public static function conditions(): iterable
    {
        yield 'eq' => [['id' => '7'], ['id' => ['$eq' => 7]]];
        yield 'lte' => [['total' => ['lte' => '1.5']], ['total' => ['$lte' => 1.5]]];
        yield 'in' => [['id' => ['in' => '1,2']], ['id' => ['$in' => [1, 2]]]];
        yield 'exists false' => [['status' => ['exists' => 'false']], ['status' => ['$eq' => null]]];
        yield 'contains quotes every metacharacter' => [['status' => ['contains' => '.*+?^$()[]{}|\\/']], ['status' => ['$regex' => '\\.\\*\\+\\?\\^\\$\\(\\)\\[\\]\\{\\}\\|\\\\/', '$options' => 'i']]];
        yield 'an operator in a value stays a value' => [['status' => '$where'], ['status' => ['$eq' => '$where']]];
    }

    /**
     * @param array<string, mixed> $filter
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('conditions')]
    public function aConditionNamesItsFieldAndOperator(array $filter, array $expected): void
    {
        self::assertSame($expected, (new MongoCompiler())->compile(CompilerFixture::parse(['filter' => $filter]))->filter);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDateNeedsExtMongodb(): void
    {
        $query = CompilerFixture::parse(['filter' => ['created_at' => '2026-05-01']]);

        if (extension_loaded('mongodb')) {
            self::assertEquals(['created_at' => ['$eq' => new UTCDateTime(1_777_593_600_000)]], (new MongoCompiler())->compile($query)->filter);

            return;
        }

        try {
            (new MongoCompiler())->compile($query);
            self::fail('an ExtensionMissingException was expected');
        } catch (ExtensionMissingException $error) {
            self::assertSame(QueryFilterCode::ExtensionMissing, $error->errorCode);
            self::assertSame('[QF_4371] The mongodb extension is needed for dates in a MongoDB filter, and it is not loaded.', $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNodeOfAnotherKindIsRefused(): void
    {
        $this->expectExceptionObject(UnsupportedQueryException::foreignNode());

        (new MongoCompiler())->compile(new Query(new class implements Node {}));
    }
}
