<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;
use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SeekQuery::class)]
#[CoversClass(MongoCompiler::class)]
#[CoversClass(ElasticsearchCompiler::class)]
final class SeekCompilerTest extends TestCase
{
    #[Test]
    public function mixedDirectionsProduceStrictLexicographicPredicates(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('rank', FieldType::Integer, sortable: true), Direction::Desc),
            new Sort(new Field('id', FieldType::Integer, sortable: true)),
        ]);
        $seek = (new SeekQuery())->build($query, new KeysetPage(2, new SeekBoundary([10, 5])), 'id', new Limits());
        $mongo = (new MongoCompiler())->compile($seek);
        self::assertSame(['rank' => -1, 'id' => 1], $mongo->sort);
        self::assertSame(0, $mongo->skip);
        self::assertSame(3, $mongo->limit);
        self::assertSame(['$or' => [
            ['$and' => [['rank' => ['$lt' => 10]]]],
            ['$and' => [['rank' => ['$eq' => 10]], ['id' => ['$gt' => 5]]]],
        ]], $mongo->filter);

        $search = (new ElasticsearchCompiler())->compile($seek);
        self::assertSame(0, $search['from']);
        self::assertSame(3, $search['size']);
        self::assertSame(['bool' => ['filter' => [['bool' => [
            'should' => [
                ['bool' => ['filter' => [['range' => ['rank' => ['lt' => 10]]]]]],
                ['bool' => ['filter' => [['term' => ['rank' => 10]], ['range' => ['id' => ['gt' => 5]]]]]],
            ],
            'minimum_should_match' => 1,
        ]]]]], $search['query']);
    }

    #[Test]
    public function backwardTraversalReversesEverySort(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('rank', FieldType::Integer, sortable: true), Direction::Desc),
            new Sort(new Field('id', FieldType::Integer, sortable: true)),
        ]);
        $seek = (new SeekQuery())->build($query, new KeysetPage(2, new SeekBoundary([10, 5]), SeekDirection::Backward), 'id', new Limits());
        $mongo = (new MongoCompiler())->compile($seek);
        self::assertSame(['rank' => 1, 'id' => -1], $mongo->sort);
        self::assertSame(['$or' => [
            ['$and' => [['rank' => ['$gt' => 10]]]],
            ['$and' => [['rank' => ['$eq' => 10]], ['id' => ['$lt' => 5]]]],
        ]], $mongo->filter);
    }
}
